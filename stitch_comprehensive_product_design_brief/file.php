<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$memberId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$token = isset($_GET['token']) ? (string) $_GET['token'] : '';

if ($memberId <= 0) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}

try {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, nik_nim, document_path, document_original_name, document_mime FROM members WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $memberId]);
    $member = $stmt->fetch();

    if (!$member) {
        http_response_code(404);
        exit('Dokumen tidak ditemukan.');
    }

    $isAuthorized = is_admin_logged_in() || verify_file_token((int) $member['id'], (string) $member['nik_nim'], $token);
    if (!$isAuthorized) {
        http_response_code(403);
        exit('Akses dokumen ditolak.');
    }

    $filename = basename((string) $member['document_path']);
    $fullPath = UPLOAD_KTM_DIR . DIRECTORY_SEPARATOR . $filename;

    if (!is_file($fullPath)) {
        http_response_code(404);
        exit('File fisik tidak ditemukan.');
    }

    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $mimeMap = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
        'pdf'  => 'application/pdf',
        'svg'  => 'image/svg+xml',
    ];
    $mime = $mimeMap[$ext] ?? ((string) $member['document_mime'] ?: 'application/octet-stream');

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($fullPath));
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: inline; filename="' . str_replace('"', '', basename((string) $member['document_original_name'])) . '"');
    readfile($fullPath);
    exit;
} catch (Throwable $e) {
    error_log('file.php error: ' . $e->getMessage());
    http_response_code(500);
    exit('Gagal memuat dokumen.');
}
