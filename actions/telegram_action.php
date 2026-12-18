<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

$admin = current_admin();
if ($admin === null) {
    json_response(['ok' => false, 'message' => 'Autentikasi admin diperlukan.'], 401);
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

try {
    $pdo = db();

    if ($action === 'save_settings') {
        $username = ltrim(trim((string) ($input['telegram_bot_username'] ?? 'ipry_pendataan_bot')), '@');
        $token    = trim((string) ($input['telegram_bot_token'] ?? ''));
        $chatId   = trim((string) ($input['telegram_admin_chat_id'] ?? ''));

        if ($username === '') {
            $username = 'ipry_pendataan_bot';
        }

        set_setting($pdo, 'telegram_bot_username', $username);
        if ($token !== '') {
            set_setting($pdo, 'telegram_bot_token', $token);
        }
        set_setting($pdo, 'telegram_admin_chat_id', $chatId);

        json_response([
            'ok' => true,
            'message' => 'Konfigurasi Bot Telegram berhasil disimpan.',
        ]);
    }

    if ($action === 'send_export') {
        $botToken = get_setting($pdo, 'telegram_bot_token', '');
        $chatId   = get_setting($pdo, 'telegram_admin_chat_id', '');

        if ($botToken === '' || $chatId === '') {
            json_response([
                'ok' => false,
                'needs_config' => true,
                'message' => 'Token Bot Telegram dan Chat ID Admin belum dikonfigurasi. Lengkapi pengaturan bot terlebih dahulu.',
            ], 422);
        }

        if (!function_exists('curl_init')) {
            json_response([
                'ok' => false,
                'message' => 'Ekstensi PHP cURL belum aktif di XAMPP. Aktifkan php_curl di php.ini atau gunakan tombol Unduh File CSV.',
            ], 500);
        }

        $komisariatId = isset($input['komisariat_id']) && ctype_digit((string) $input['komisariat_id'])
            ? (int) $input['komisariat_id']
            : 0;
        $cohortYear = isset($input['cohort_year']) && ctype_digit((string) $input['cohort_year'])
            ? (int) $input['cohort_year']
            : 0;

        $where = ['m.status = "VERIFIED"'];
        $params = [];
        if ($komisariatId > 0) {
            $where[] = 'm.komisariat_id = :kid';
            $params[':kid'] = $komisariatId;
        }
        if ($cohortYear > 0) {
            $where[] = 'm.cohort_year = :yr';
            $params[':yr'] = $cohortYear;
        }

        $sql = 'SELECT m.nia, m.full_name, m.nik_nim, k.name AS komisariat_name,
                       m.university_name, m.degree, m.study_program, m.cohort_year,
                       m.whatsapp, m.telegram_username, m.domicile_address, m.verified_at
                FROM members m
                INNER JOIN komisariat k ON k.id = m.komisariat_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY m.verified_at DESC, m.id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $tmpFile = tempnam(sys_get_temp_dir(), 'ipry_csv_');
        $fp = fopen($tmpFile, 'wb');
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, ['NIA', 'Nama Lengkap', 'NIK/NIM', 'Komisariat Asal', 'Perguruan Tinggi', 'Jenjang', 'Program Studi', 'Angkatan', 'No. WA', 'Telegram', 'Domisili DIY', 'Tanggal Verifikasi']);
        foreach ($rows as $row) {
            fputcsv($fp, [
                safe_csv_cell($row['nia']),
                safe_csv_cell($row['full_name']),
                safe_csv_cell("'" . $row['nik_nim']),
                safe_csv_cell($row['komisariat_name']),
                safe_csv_cell($row['university_name']),
                safe_csv_cell($row['degree']),
                safe_csv_cell($row['study_program']),
                safe_csv_cell($row['cohort_year']),
                safe_csv_cell($row['whatsapp']),
                safe_csv_cell($row['telegram_username'] ?? '-'),
                safe_csv_cell($row['domicile_address']),
                safe_csv_cell(format_wib((string) $row['verified_at'])),
            ]);
        }
        fclose($fp);

        $filename = 'database_ipry_' . date('Ymd') . '.csv';
        $caption = sprintf(
            "Rekap Database Anggota IPR-Y (VERIFIED)\nJumlah: %d anggota\nDiekspor oleh: %s (%s)\nWaktu: %s WIB",
            count($rows),
            $admin['full_name'],
            $admin['title'],
            date('d M Y H:i')
        );

        $ch = curl_init('https://api.telegram.org/bot' . $botToken . '/sendDocument');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_POSTFIELDS => [
                'chat_id'  => $chatId,
                'caption'  => $caption,
                'document' => new CURLFile($tmpFile, 'text/csv', $filename),
            ],
        ]);
        $responseBody = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        @unlink($tmpFile);

        if ($responseBody === false || $httpCode >= 400) {
            json_response([
                'ok' => false,
                'message' => 'Gagal mengirim ke Telegram API: ' . ($curlError !== '' ? $curlError : 'HTTP ' . $httpCode),
            ], 502);
        }

        $tgRes = json_decode((string) $responseBody, true);
        if (!is_array($tgRes) || empty($tgRes['ok'])) {
            json_response([
                'ok' => false,
                'message' => 'Telegram menolak permintaan: ' . ($tgRes['description'] ?? 'Periksa Token & Chat ID.'),
            ], 502);
        }

        $log = $pdo->prepare(
            'INSERT INTO export_logs (admin_id, export_type, record_count, filename, notes, created_at)
             VALUES (:aid, "telegram_push", :cnt, :fname, :notes, NOW())'
        );
        $log->execute([
            ':aid'   => (int) $admin['id'],
            ':cnt'   => count($rows),
            ':fname' => $filename,
            ':notes' => 'Dikirim ke Chat ID ' . $chatId,
        ]);

        json_response([
            'ok' => true,
            'message' => 'File ' . $filename . ' (' . count($rows) . ' baris) berhasil dikirim ke Chat Admin Telegram!',
        ]);
    }

    json_response(['ok' => false, 'message' => 'Aksi tidak dikenali.'], 422);
} catch (Throwable $e) {
    error_log('telegram_action error: ' . $e->getMessage());
    json_response(['ok' => false, 'message' => 'Terjadi kesalahan saat memproses permintaan Telegram.'], 500);
}
