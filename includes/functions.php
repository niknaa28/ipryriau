<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Build an application URL relative to BASE_URL.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return BASE_URL === '' ? '/' : BASE_URL . '/';
    }
    return BASE_URL . '/' . $clean;
}

/**
 * Escape HTML output to prevent XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate or return the current session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render hidden CSRF input field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validate submitted CSRF token in constant time.
 */
function verify_csrf(?string $token): bool
{
    $expected = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && $expected !== '' && hash_equals($expected, $token);
}

/**
 * Store a one-time flash message in session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash message.
 */
function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

/**
 * Return authenticated admin array from session or null.
 */
function current_admin(): ?array
{
    return isset($_SESSION['admin']) && is_array($_SESSION['admin']) ? $_SESSION['admin'] : null;
}

/**
 * Check whether an admin is currently logged in.
 */
function is_admin_logged_in(): bool
{
    return current_admin() !== null;
}

/**
 * Require an authenticated admin; redirects to login.php if unauthenticated.
 */
function require_admin(): array
{
    $admin = current_admin();
    if ($admin !== null) {
        return $admin;
    }

    $requestUri = $_SERVER['REQUEST_URI'] ?? url('verifikasi.php');
    set_flash('warning', 'Silakan masuk sebagai pengurus admin terlebih dahulu untuk mengakses halaman ini.');
    header('Location: ' . url('login.php') . '?redirect=' . urlencode((string) $requestUri));
    exit;
}

/**
 * Generate a unique Nomor Induk Anggota (NIA) in format IPRY-KOD-YYYY-NNNN.
 */
function generate_nia(PDO $pdo, string $komisariatCode, int $cohortYear): string
{
    $prefix = sprintf('IPRY-%s-%04d-', strtoupper($komisariatCode), $cohortYear);
    $stmt = $pdo->prepare('SELECT nia FROM members WHERE nia LIKE :prefix ORDER BY nia DESC LIMIT 1');
    $stmt->execute([':prefix' => $prefix . '%']);
    $lastNia = $stmt->fetchColumn();

    $nextSeq = 1;
    if (is_string($lastNia) && preg_match('/-(\d{4})$/', $lastNia, $m)) {
        $nextSeq = ((int) $m[1]) + 1;
    }

    return $prefix . sprintf('%04d', $nextSeq);
}

/**
 * Format datetime string in Indonesian WIB display format (e.g. 06 Des 2026 · 05:10).
 */
function format_wib(?string $datetime, bool $withTime = true): string
{
    if ($datetime === null || trim($datetime) === '') {
        return '-';
    }

    try {
        $dt = new DateTime($datetime, new DateTimeZone('Asia/Jakarta'));
    } catch (Throwable) {
        return $datetime;
    }

    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $day = $dt->format('d');
    $month = $months[(int) $dt->format('n')] ?? $dt->format('M');
    $year = $dt->format('Y');

    if (!$withTime) {
        return "$day $month $year";
    }

    return sprintf('%s %s %s · %s', $day, $month, $year, $dt->format('H:i'));
}

/**
 * Human-readable relative Indonesian timestamp (e.g. 18m lalu, 2j lalu).
 */
function time_ago_id(?string $datetime): string
{
    if ($datetime === null || trim($datetime) === '') {
        return '-';
    }

    $ts = strtotime($datetime);
    if ($ts === false) {
        return '-';
    }

    $diff = max(0, time() - $ts);
    if ($diff < 60) {
        return 'Baru saja';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . 'm lalu';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . 'j lalu';
    }
    $days = (int) floor($diff / 86400);
    if ($days < 30) {
        return $days . 'h lalu';
    }
    return format_wib($datetime, false);
}

/**
 * Format file bytes into MB/KB.
 */
function format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0) . ' KB';
    }
    return $bytes . ' B';
}

/**
 * Validate uploaded KTM/KTP file (JPG, PNG, WEBP, PDF up to 5 MB).
 *
 * @return array{ok:bool, error?:string, ext?:string, mime?:string, size?:int}
 */
function validate_ktm_upload(array $file): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Format unggahan berkas tidak valid.'];
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return ['ok' => false, 'error' => 'Silakan unggah foto KTM atau KTP Anda.'];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['ok' => false, 'error' => 'Ukuran file melebihi batas maksimal 5 MB.'];
        default:
            return ['ok' => false, 'error' => 'Terjadi kesalahan saat mengunggah file.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Ukuran file harus antara 1 KB hingga 5 MB.'];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'error' => 'Berkas unggahan tidak ditemukan di server.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmpName);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Format file harus JPG, PNG, WEBP, atau PDF.'];
    }

    return [
        'ok'   => true,
        'ext'  => $allowed[$mime],
        'mime' => $mime,
        'size' => $size,
    ];
}

/**
 * Fetch a system setting value, prioritizing non-empty .env variables before DB fallback.
 */
function get_setting(PDO $pdo, string $key, string $default = ''): string
{
    $envMap = [
        'telegram_bot_username'  => 'TELEGRAM_BOT_USERNAME',
        'telegram_bot_token'     => 'TELEGRAM_BOT_TOKEN',
        'telegram_admin_chat_id' => 'TELEGRAM_ADMIN_CHAT_ID',
    ];

    if (isset($envMap[$key])) {
        $envVal = $_ENV[$envMap[$key]] ?? getenv($envMap[$key]);
        if (is_string($envVal) && trim($envVal) !== '') {
            return trim($envVal);
        }
    }

    try {
        $stmt = $pdo->prepare('SELECT setting_value FROM system_settings WHERE setting_key = :k LIMIT 1');
        $stmt->execute([':k' => $key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (string) $val : $default;
    } catch (Throwable) {
        return $default;
    }
}

/**
 * Upsert a system setting value in DB.
 */
function set_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO system_settings (setting_key, setting_value) VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([':k' => $key, ':v' => $value]);
}

/**
 * Send JSON HTTP response and terminate.
 */
function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Neutralize spreadsheet formula injection characters for safe CSV export.
 */
function safe_csv_cell(mixed $value): string
{
    $str = (string) ($value ?? '');
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}

/**
 * Generate an HMAC-like session-bound token so `/status` users can preview their own uploaded document safely.
 */
function generate_file_token(int $memberId, string $nikNim): string
{
    if (empty($_SESSION['file_secret'])) {
        $_SESSION['file_secret'] = bin2hex(random_bytes(16));
    }
    return hash_hmac('sha256', $memberId . '|' . $nikNim, (string) $_SESSION['file_secret']);
}

/**
 * Verify file access token for `/status` preview.
 */
function verify_file_token(int $memberId, string $nikNim, string $token): bool
{
    if (empty($_SESSION['file_secret']) || $token === '') {
        return false;
    }
    $expected = hash_hmac('sha256', $memberId . '|' . $nikNim, (string) $_SESSION['file_secret']);
    return hash_equals($expected, $token);
}

/**
 * Mask sensitive numeric identifiers (NIK/WhatsApp) partially if needed, or format cleanly.
 */
function mask_nik(string $nik): string
{
    $len = strlen($nik);
    if ($len <= 8) {
        return $nik;
    }
    return substr($nik, 0, 6) . str_repeat('*', $len - 10) . substr($nik, -4);
}
