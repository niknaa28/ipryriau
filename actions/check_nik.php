<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$nikNim = trim((string) ($_GET['nik_nim'] ?? $_POST['nik_nim'] ?? ''));
if ($nikNim === '') {
    json_response(['ok' => false, 'available' => false, 'message' => 'NIK / NIM wajib diisi.'], 422);
}

if (!preg_match('/^[A-Za-z0-9\-\/\.]{6,32}$/', $nikNim)) {
    json_response([
        'ok' => false,
        'available' => false,
        'message' => 'Format NIK/NIM harus 6–32 karakter alfanumerik.',
    ], 422);
}

try {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, full_name, status, nia, rejection_reason FROM members WHERE nik_nim = :nik LIMIT 1');
    $stmt->execute([':nik' => $nikNim]);
    $existing = $stmt->fetch();

    if (!$existing) {
        json_response([
            'ok' => true,
            'available' => true,
            'reapply' => false,
            'message' => 'NIK / NIM tersedia untuk pendaftaran.',
        ]);
    }

    if ($existing['status'] === 'REJECTED') {
        json_response([
            'ok' => true,
            'available' => true,
            'reapply' => true,
            'status' => 'REJECTED',
            'message' => 'NIK/NIM pernah ditolak sebelumnya. Anda dapat melanjutkan untuk mendaftar ulang.',
        ]);
    }

    $statusLabel = $existing['status'] === 'VERIFIED' ? 'TERVERIFIKASI (NIA: ' . $existing['nia'] . ')' : 'MENUNGGU VERIFIKASI (PENDING)';
    json_response([
        'ok' => true,
        'available' => false,
        'status' => $existing['status'],
        'message' => 'NIK/NIM ini sudah terdaftar dengan status ' . $statusLabel . '. Gunakan menu Cek Status NIA.',
    ]);
} catch (Throwable $e) {
    error_log('check_nik error: ' . $e->getMessage());
    json_response(['ok' => false, 'available' => false, 'message' => 'Gagal memeriksa keunikan NIK/NIM.'], 500);
}
