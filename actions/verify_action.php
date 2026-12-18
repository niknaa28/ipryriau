<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

$admin = current_admin();
if ($admin === null) {
    json_response(['ok' => false, 'message' => 'Autentikasi admin diperlukan.', 'auth_required' => true], 401);
}

$input = $_POST;
if (empty($input) && str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
    $decoded = json_decode((string) file_get_contents('php://input'), true);
    if (is_array($decoded)) {
        $input = $decoded;
    }
}

$csrf = $input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!verify_csrf(is_string($csrf) ? $csrf : null)) {
    json_response(['ok' => false, 'message' => 'Token keamanan tidak valid.'], 403);
}

$action = trim((string) ($input['action'] ?? ''));
$memberId = (int) ($input['member_id'] ?? 0);
$reason = trim((string) ($input['rejection_reason'] ?? ''));

if ($memberId <= 0 || !in_array($action, ['acquire_lock', 'approve', 'reject', 'delete'], true)) {
    json_response(['ok' => false, 'message' => 'Parameter aksi verifikasi tidak valid.'], 422);
}

try {
    $pdo = db();

    if ($action === 'acquire_lock') {
        $stmt = $pdo->prepare(
            'SELECT m.id, m.status, m.locked_by, m.locked_at, a.full_name AS locker_name
             FROM members m
             LEFT JOIN admins a ON a.id = m.locked_by
             WHERE m.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $memberId]);
        $row = $stmt->fetch();

        if (!$row) {
            json_response(['ok' => false, 'message' => 'Data pendaftar tidak ditemukan.'], 404);
        }

        if ($row['status'] !== 'PENDING') {
            json_response(['ok' => true, 'locked' => false, 'status' => $row['status']]);
        }

        $lockedByOther = $row['locked_by'] !== null
            && (int) $row['locked_by'] !== (int) $admin['id']
            && $row['locked_at'] !== null
            && strtotime((string) $row['locked_at']) > (time() - (LOCK_TIMEOUT_MINUTES * 60));

        if ($lockedByOther) {
            json_response([
                'ok' => true,
                'locked' => false,
                'locked_by_other' => true,
                'locker_name' => $row['locker_name'] ?: 'Admin lain',
                'message' => 'Sedang ditinjau oleh ' . ($row['locker_name'] ?: 'admin lain') . '.',
            ]);
        }

        $upd = $pdo->prepare('UPDATE members SET locked_by = :aid, locked_at = NOW() WHERE id = :id');
        $upd->execute([':aid' => (int) $admin['id'], ':id' => $memberId]);

        json_response([
            'ok' => true,
            'locked' => true,
            'locked_by_other' => false,
            'message' => 'Terkunci untuk Anda (anti-dobel klik)',
        ]);
    }

    if ($action === 'approve') {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'SELECT m.*, k.code AS komisariat_code, a.full_name AS locker_name
             FROM members m
             INNER JOIN komisariat k ON k.id = m.komisariat_id
             LEFT JOIN admins a ON a.id = m.locked_by
             WHERE m.id = :id FOR UPDATE'
        );
        $stmt->execute([':id' => $memberId]);
        $member = $stmt->fetch();

        if (!$member) {
            $pdo->rollBack();
            json_response(['ok' => false, 'message' => 'Data pendaftar tidak ditemukan.'], 404);
        }
        if ($member['status'] !== 'PENDING') {
            $pdo->rollBack();
            json_response(['ok' => false, 'message' => 'Pendaftar ini sudah diproses sebelumnya (' . $member['status'] . ').'], 409);
        }

        $lockedByOther = $member['locked_by'] !== null
            && (int) $member['locked_by'] !== (int) $admin['id']
            && $member['locked_at'] !== null
            && strtotime((string) $member['locked_at']) > (time() - (LOCK_TIMEOUT_MINUTES * 60));

        if ($lockedByOther) {
            $pdo->rollBack();
            json_response([
                'ok' => false,
                'message' => 'Data sedang dikunci oleh ' . ($member['locker_name'] ?: 'admin lain') . ' (anti-dobel klik).',
            ], 409);
        }

        $nia = generate_nia($pdo, (string) $member['komisariat_code'], (int) $member['cohort_year']);

        $upd = $pdo->prepare(
            'UPDATE members SET
                nia = :nia,
                status = "VERIFIED",
                rejection_reason = NULL,
                verified_by = :aid,
                verified_at = NOW(),
                locked_by = NULL,
                locked_at = NULL
             WHERE id = :id'
        );
        $upd->execute([
            ':nia' => $nia,
            ':aid' => (int) $admin['id'],
            ':id'  => $memberId,
        ]);

        $log = $pdo->prepare(
            'INSERT INTO verification_logs (member_id, admin_id, action, description, created_at)
             VALUES (:mid, :aid, "VERIFIED", :desc, NOW())'
        );
        $log->execute([
            ':mid'  => $memberId,
            ':aid'  => (int) $admin['id'],
            ':desc' => 'Disetujui & NIA Diterbitkan (' . $admin['full_name'] . ') — ' . $nia,
        ]);

        $pdo->commit();

        json_response([
            'ok' => true,
            'status' => 'VERIFIED',
            'nia' => $nia,
            'message' => 'Pendaftar disetujui! NIA resmi diterbitkan: ' . $nia,
        ]);
    }

    if ($action === 'reject') {
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 250) {
            json_response(['ok' => false, 'message' => 'Alasan penolakan wajib diisi minimal 5 karakter.'], 422);
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'SELECT m.*, a.full_name AS locker_name
             FROM members m
             LEFT JOIN admins a ON a.id = m.locked_by
             WHERE m.id = :id FOR UPDATE'
        );
        $stmt->execute([':id' => $memberId]);
        $member = $stmt->fetch();

        if (!$member) {
            $pdo->rollBack();
            json_response(['ok' => false, 'message' => 'Data pendaftar tidak ditemukan.'], 404);
        }
        if ($member['status'] !== 'PENDING') {
            $pdo->rollBack();
            json_response(['ok' => false, 'message' => 'Pendaftar ini sudah diproses sebelumnya (' . $member['status'] . ').'], 409);
        }

        $upd = $pdo->prepare(
            'UPDATE members SET
                status = "REJECTED",
                rejection_reason = :reason,
                verified_by = :aid,
                verified_at = NOW(),
                locked_by = NULL,
                locked_at = NULL
             WHERE id = :id'
        );
        $upd->execute([
            ':reason' => $reason,
            ':aid'    => (int) $admin['id'],
            ':id'     => $memberId,
        ]);

        $log = $pdo->prepare(
            'INSERT INTO verification_logs (member_id, admin_id, action, description, created_at)
             VALUES (:mid, :aid, "REJECTED", :desc, NOW())'
        );
        $log->execute([
            ':mid'  => $memberId,
            ':aid'  => (int) $admin['id'],
            ':desc' => 'Ditolak oleh ' . $admin['full_name'] . ': ' . $reason,
        ]);

        $pdo->commit();

        json_response([
            'ok' => true,
            'status' => 'REJECTED',
            'message' => 'Pendaftaran ditolak dengan catatan alasan tersimpan.',
        ]);
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare('SELECT id, status, document_path FROM members WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $memberId]);
        $member = $stmt->fetch();
        if (!$member) {
            json_response(['ok' => false, 'message' => 'Data tidak ditemukan.'], 404);
        }
        if ($member['status'] !== 'REJECTED') {
            json_response(['ok' => false, 'message' => 'Hanya data berstatus REJECTED yang dapat dihapus dari arsip.'], 422);
        }

        $del = $pdo->prepare('DELETE FROM members WHERE id = :id');
        $del->execute([':id' => $memberId]);

        $oldFile = basename((string) $member['document_path']);
        if ($oldFile !== '' && !str_starts_with($oldFile, 'sample_ktm_')) {
            $oldFullPath = UPLOAD_KTM_DIR . DIRECTORY_SEPARATOR . $oldFile;
            if (is_file($oldFullPath)) {
                @unlink($oldFullPath);
            }
        }

        json_response(['ok' => true, 'message' => 'Data pendaftar ditolak berhasil dihapus.']);
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('verify_action error: ' . $e->getMessage());
    json_response(['ok' => false, 'message' => 'Terjadi kesalahan saat memproses verifikasi.'], 500);
}
