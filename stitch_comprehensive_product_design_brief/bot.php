<?php
declare(strict_types=1);

/**
 * Telegram Bot Long-Polling Runner (CLI) — IPR-Y Sistem Pendataan Anggota
 * Jalankan dari terminal: d:\xampp\php\php.exe bot.php
 * Tidak memerlukan ngrok, webhook, atau Admin Chat ID.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script ini hanya dijalankan melalui CLI (terminal).');
}

require_once __DIR__ . '/includes/functions.php';

if (!function_exists('curl_init')) {
    fwrite(STDERR, "Error: Ekstensi php_curl belum aktif di PHP/XAMPP.\n");
    exit(1);
}

$pdo = db();
$botToken = get_setting($pdo, 'telegram_bot_token', '');

if ($botToken === '') {
    fwrite(STDERR, "Error: TELEGRAM_BOT_TOKEN belum diisi di file .env.\n");
    fwrite(STDERR, "Buka file .env, isi TELEGRAM_BOT_TOKEN=..., lalu jalankan ulang.\n");
    exit(1);
}

function tg_api(string $token, string $method, array $params = []): array
{
    $ch = curl_init("https://api.telegram.org/bot{$token}/{$method}");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 35,
        CURLOPT_POSTFIELDS => $params,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'description' => $err];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : ['ok' => false, 'description' => 'Invalid JSON'];
}

function build_bot_reply(PDO $pdo, string $text): string
{
    if (str_starts_with($text, '/start')) {
        return "Assalamu'alaikum! Selamat datang di Bot Pendataan Anggota IPR-Y Yogyakarta.\n\n"
            . "Perintah tersedia:\n"
            . "• /daftar — Tautan pendaftaran anggota 8 langkah\n"
            . "• /status <NIA/NIK> — Cek status verifikasi & kartu anggota\n"
            . "• /statistik — Rekap 12 Komisariat Kab/Kota Riau";
    }

    if (str_starts_with($text, '/daftar')) {
        return "Silakan lengkapi pendaftaran bertahap 8 langkah melalui portal lokal:\n"
            . "http://localhost/ipryriau/stitch_comprehensive_product_design_brief/daftar.php";
    }

    if (preg_match('/^\/status(?:\s+(.+))?$/i', $text, $m)) {
        $q = trim((string) ($m[1] ?? ''));
        if ($q === '') {
            return "Format: /status IPRY-KPR-2025-0042 atau /status <NIK>";
        }

        $stmt = $pdo->prepare(
            'SELECT m.nia, m.full_name, m.status, m.rejection_reason, k.name AS komisariat_name, m.university_name
             FROM members m
             INNER JOIN komisariat k ON k.id = m.komisariat_id
             WHERE m.nia = :q1 OR m.nik_nim = :q2
             LIMIT 1'
        );
        $stmt->execute([':q1' => $q, ':q2' => $q]);
        $row = $stmt->fetch();

        if (!$row) {
            return "Data tidak ditemukan untuk: {$q}";
        }

        $reply = "Nama: {$row['full_name']}\n"
            . "Komisariat: {$row['komisariat_name']}\n"
            . "Kampus: {$row['university_name']}\n"
            . "Status: {$row['status']}";

        if ($row['status'] === 'VERIFIED') {
            $reply .= "\nNIA: {$row['nia']}";
        } elseif ($row['status'] === 'REJECTED' && !empty($row['rejection_reason'])) {
            $reply .= "\nAlasan: {$row['rejection_reason']}";
        }

        return $reply;
    }

    if (str_starts_with($text, '/statistik')) {
        $rows = $pdo->query(
            'SELECT k.short_name, COUNT(m.id) AS total
             FROM komisariat k
             LEFT JOIN members m ON m.komisariat_id = k.id AND m.status = "VERIFIED"
             GROUP BY k.id, k.short_name
             ORDER BY total DESC, k.id ASC'
        )->fetchAll();

        $lines = ["Rekap Anggota Aktif 12 Komisariat IPR-Y:"];
        $sum = 0;
        foreach ($rows as $r) {
            $cnt = (int) $r['total'];
            $sum += $cnt;
            $lines[] = "• {$r['short_name']}: {$cnt}";
        }
        $lines[] = "Total Terverifikasi: {$sum}";
        return implode("\n", $lines);
    }

    return "Perintah tidak dikenali. Gunakan:\n/start\n/daftar\n/status <NIA atau NIK>\n/statistik";
}

// Pastikan webhook lama dihapus agar long-polling getUpdates berjalan
tg_api($botToken, 'deleteWebhook');

echo "Bot Telegram IPR-Y berjalan (long-polling)... Tekan Ctrl+C untuk berhenti.\n";

$offset = 0;
while (true) {
    $res = tg_api($botToken, 'getUpdates', [
        'offset' => $offset,
        'timeout' => 25,
    ]);

    if (empty($res['ok'])) {
        fwrite(STDERR, 'Polling error: ' . ($res['description'] ?? 'unknown') . "\n");
        sleep(3);
        continue;
    }

    foreach ($res['result'] ?? [] as $update) {
        $offset = ((int) $update['update_id']) + 1;
        $msg = $update['message'] ?? null;
        if (!is_array($msg) || empty($msg['chat']['id'])) {
            continue;
        }

        $chatId = (string) $msg['chat']['id'];
        $text = trim((string) ($msg['text'] ?? ''));
        if ($text === '') {
            continue;
        }

        echo '[' . date('H:i:s') . "] Chat {$chatId}: {$text}\n";
        $reply = build_bot_reply($pdo, $text);
        tg_api($botToken, 'sendMessage', [
            'chat_id' => $chatId,
            'text' => $reply,
        ]);
    }
}
