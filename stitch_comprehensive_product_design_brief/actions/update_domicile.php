<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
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
    json_response(['ok' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 403);
}

$memberId = (int) ($input['member_id'] ?? 0);
$nikNim = trim((string) ($input['nik_nim'] ?? ''));
$domicile = trim((string) ($input['domicile_address'] ?? ''));
$whatsapp = trim((string) ($input['whatsapp'] ?? ''));

if ($memberId <= 0 || $nikNim === '') {
    json_response(['ok' => false, 'message' => 'Identitas anggota tidak valid.'], 422);
}

if (mb_strlen($domicile) < 10 || mb_strlen($domicile) > 500) {
    json_response(['ok' => false, 'message' => 'Alamat domisili di DIY minimal 10 karakter.'], 422);
}

if (!preg_match('/^(\+62|62|0)8[1-9][0-9]{7,11}$/', preg_replace('/[\s\-]/', '', $whatsapp))) {
    json_response(['ok' => false, 'message' => 'Nomor WhatsApp aktif tidak valid (contoh: 081234567890).'], 422);
}

try {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, nik_nim, domicile_address, whatsapp FROM members WHERE id = :id AND nik_nim = :nik LIMIT 1');
    $stmt->execute([':id' => $memberId, ':nik' => $nikNim]);
    $member = $stmt->fetch();

    if (!$member) {
        json_response(['ok' => false, 'message' => 'Data anggota tidak ditemukan atau NIK/NIM tidak cocok.'], 404);
    }

    $cleanWa = preg_replace('/[\s\-]/', '', $whatsapp);

    $pdo->beginTransaction();
    $upd = $pdo->prepare('UPDATE members SET domicile_address = :dom, whatsapp = :wa WHERE id = :id');
    $upd->execute([
        ':dom' => $domicile,
        ':wa'  => $cleanWa,
        ':id'  => $memberId,
    ]);

    $log = $pdo->prepare(
        'INSERT INTO verification_logs (member_id, admin_id, action, description, created_at)
         VALUES (:mid, NULL, :act, :desc, NOW())'
    );
    $log->execute([
        ':mid'  => $memberId,
        ':act'  => 'DOMICILE_UPDATED',
        ':desc' => 'Pembaruan alamat domisili DIY & nomor WhatsApp mandiri oleh anggota',
    ]);
    $pdo->commit();

    json_response([
        'ok' => true,
        'message' => 'Domisili dan nomor WhatsApp berhasil diperbarui.',
        'domicile_address' => $domicile,
        'whatsapp' => $cleanWa,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('update_domicile error: ' . $e->getMessage());
    json_response(['ok' => false, 'message' => 'Gagal menyimpan pembaruan domisili.'], 500);
}
