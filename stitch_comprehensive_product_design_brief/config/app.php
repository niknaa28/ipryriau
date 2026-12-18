<?php
declare(strict_types=1);

/**
 * Application Configuration — Sistem Pendataan Anggota IPR-Y Yogyakarta
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'IPR-Y Yogyakarta');
define('APP_SUBTITLE', 'Sistem Pendataan Anggota');
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_KTM_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'ktm');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB
define('LOCK_TIMEOUT_MINUTES', 15);
define('SLA_TARGET_HOURS', 24);

// Load local .env file without overwriting OS-level environment variables
(function (): void {
    $envFile = APP_ROOT . DIRECTORY_SEPARATOR . '.env';
    if (!is_file($envFile) || !is_readable($envFile)) {
        return;
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        if (str_starts_with($trimmed, 'export ')) {
            $trimmed = trim(substr($trimmed, 7));
        }
        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $eqPos));
        $val = trim(substr($trimmed, $eqPos + 1));

        if ($key === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
            continue;
        }

        if (strlen($val) >= 2) {
            $first = $val[0];
            $last = $val[strlen($val) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $val = substr($val, 1, -1);
            }
        }

        if (getenv($key) === false && !array_key_exists($key, $_ENV)) {
            putenv($key . '=' . $val);
            $_ENV[$key] = $val;
        }
    }
})();

// Auto-detect BASE_URL relative to Apache DOCUMENT_ROOT so the project runs in any htdocs subfolder
(function (): void {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/\\')) : '';
    $appRoot = str_replace('\\', '/', APP_ROOT);
    $baseUrl = '';

    if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
        $baseUrl = substr($appRoot, strlen($docRoot));
    } elseif (isset($_SERVER['SCRIPT_NAME'])) {
        $scriptDir = str_replace('\\', '/', dirname((string) $_SERVER['SCRIPT_NAME']));
        if (basename($scriptDir) === 'actions' || basename($scriptDir) === 'api') {
            $scriptDir = dirname($scriptDir);
        }
        $baseUrl = $scriptDir === '/' ? '' : rtrim($scriptDir, '/');
    }

    define('BASE_URL', $baseUrl === '/' ? '' : $baseUrl);
})();
