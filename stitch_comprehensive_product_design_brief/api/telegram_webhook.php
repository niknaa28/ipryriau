<?php
declare(strict_types=1);

/**
 * Telegram Bot Webhook Endpoint — IPR-Y Sistem Pendataan Anggota
 * Mendukung perintah: /start, /daftar, /status <NIA|NIK>, /statistik, /export
 */

require_once __DIR__ . '/../includes/functions.php';

$webhookSecret = trim((string) ($_ENV['TELEGRAM_WEBHOOK_SECRET'] ?? getenv('TELEGRAM_WEBHOOK_SECRET') ?: ''));
if ($webhookSecret !== '') {
    $headerSecret = (string) ($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '');
    if (!hash_equals($webhookSecret, $headerSecret)) {
        json_response(['ok' => false, 'message' => 'Unauthorized webhook request'], 403);
    }
}

$raw = file_get_contents('php://input');
$update = json_decode((string) $raw, true);

if (!is_array($update) || empty($update['message']['chat']['id'])) {
    json_response(['ok' => true, 'info' => 'Webhook ready']);
}

$chatId = (string) $update['message']['chat']['id'];
$text = trim((string) ($update['message']['text'] ?? ''));

try {
    $pdo = db();
    $botToken = get_setting($pdo, 'telegram_bot_token', '');
    $adminChatId = get_setting($pdo, 'telegram_admin_chat_id', '');

    $reply = "Perintah tidak dikenali. Gunakan:\n/start\n/daftar\n/status <NIA atau NIK>\n/statistik";

    if (str_starts_with($text, '/start')) {
        $reply = "Assalamu'alaikum! Selamat datang di Bot Pendataan Anggota IPR-Y Yogyakarta.\n\n"
            . "Perintah tersedia:\n"
            . "• /daftar — Tautan pendaftaran anggota 8 langkah\n"
            . "• /status <NIA/NIK> — Cek status verifikasi & kartu anggota\n"
            . "• /statistik — Rekap 12 Komisariat Kab/Kota Riau\n"
            . "• /export — Ekspor CSV khusus Admin";
    } elseif (str_starts_with($text, '/daftar')) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $reply = "Silakan lengkapi pendaftaran bertahap 8 langkah melalui portal resmi:\n"
            . $scheme . '://' . $host . url('daftar.php');
    } elseif (preg_match('/^\/status(?:\s+(.+))?$/i', $text, $m)) {
        $q = trim((string) ($m[1] ?? ''));
        if ($q === '') {
            $reply = "Format: /status IPRY-KPR-2025-0042 atau /status <NIK>";
        } else {
            $stmt = $pdo->prepare(
                'SELECT m.nia, m.full_name, m.status, m.rejection_reason, k.name AS komisariat_name, m.university_name
                 FROM members m INNER JOIN komisariat k ON k.id = m.komisariat_id
                 WHERE m.nia = :q1 OR m.nik_nim = :q2 LIMIT 1'
            );
            $stmt->execute([':q1' => $q, ':q2' => $q]);
            $row = $stmt->fetch();
            if (!$row) {
                $reply = "Data tidak ditemukan untuk: $q";
            } else {
                $reply = "Nama: {$row['full_name']}\nKomisariat: {$row['komisariat_name']}\nKampus: {$row['university_name']}\nStatus: {$row['status']}";
                if ($row['status'] === 'VERIFIED') {
                    $reply .= "\nNIA: {$row['nia']}";
                } elseif ($row['status'] === 'REJECTED' && $row['rejection_reason']) {
                    $reply .= "\nAlasan: {$row['rejection_reason']}";
                }
            }
        }
    } elseif (str_starts_with($text, '/statistik')) {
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
        $reply = implode("\n", $lines);
    } elseif (str_starts_with($text, '/export')) {
        if ($adminChatId !== '' && $chatId !== $adminChatId) {
            $reply = "Akses ditolak. Perintah /export hanya untuk Chat Admin resmi IPR-Y.";
        } else {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $reply = "Unduh database CSV terverifikasi melalui portal admin:\n" . $scheme . '://' . $host . url('export.php');
        }
    }

    if ($botToken !== '' && function_exists('curl_init')) {
        $ch = curl_init('https://api.telegram.org/bot' . $botToken . '/sendMessage');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_POSTFIELDS => [
                'chat_id' => $chatId,
                'text' => $reply,
            ],
        ]);
        curl_exec($ch);
        curl_close($ch);
    }

    json_response(['ok' => true, 'reply' => $reply]);
} catch (Throwable $e) {
    error_log('telegram_webhook error: ' . $e->getMessage());
    json_response(['ok' => false], 500);
}
