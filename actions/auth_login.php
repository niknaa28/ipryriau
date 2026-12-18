<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('login.php'));
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Sesi keamanan kedaluwarsa. Silakan coba masuk kembali.');
    header('Location: ' . url('login.php'));
    exit;
}

$identity = trim((string) ($_POST['identity'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$redirect = trim((string) ($_POST['redirect'] ?? ''));

if ($identity === '' || $password === '') {
    set_flash('error', 'Email/Username dan kata sandi wajib diisi.');
    header('Location: ' . url('login.php'));
    exit;
}

try {
    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, username, password_hash, role, title, is_active
         FROM admins
         WHERE (email = :id1 OR username = :id2)
         LIMIT 1'
    );
    $stmt->execute([':id1' => $identity, ':id2' => $identity]);
    $admin = $stmt->fetch();

    if (!$admin || (int) $admin['is_active'] !== 1 || !password_verify($password, (string) $admin['password_hash'])) {
        set_flash('error', 'Kredensial tidak valid atau akun pengurus sedang dinonaktifkan.');
        header('Location: ' . url('login.php') . ($redirect !== '' ? '?redirect=' . urlencode($redirect) : ''));
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['admin'] = [
        'id'        => (int) $admin['id'],
        'full_name' => (string) $admin['full_name'],
        'email'     => (string) $admin['email'],
        'username'  => (string) $admin['username'],
        'role'      => (string) $admin['role'],
        'title'     => (string) $admin['title'],
    ];

    $upd = $pdo->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = :id');
    $upd->execute([':id' => (int) $admin['id']]);

    set_flash('success', 'Selamat datang kembali, ' . $admin['full_name'] . ' (' . $admin['title'] . ').');

    // Prevent open redirect: allow only internal app paths
    $target = url('verifikasi.php');
    if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
        $target = $redirect;
    }

    header('Location: ' . $target);
    exit;
} catch (Throwable $e) {
    error_log('auth_login error: ' . $e->getMessage());
    set_flash('error', 'Terjadi kesalahan sistem saat proses login.');
    header('Location: ' . url('login.php'));
    exit;
}
