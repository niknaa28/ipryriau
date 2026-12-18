<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$admin = require_admin();

$komisariatId = isset($_GET['komisariat_id']) && ctype_digit((string) $_GET['komisariat_id'])
    ? (int) $_GET['komisariat_id']
    : 0;
$cohortYear = isset($_GET['cohort_year']) && ctype_digit((string) $_GET['cohort_year'])
    ? (int) $_GET['cohort_year']
    : 0;

try {
    $pdo = db();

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

    $filename = 'database_ipry_' . date('Ymd') . '.csv';

    $log = $pdo->prepare(
        'INSERT INTO export_logs (admin_id, export_type, record_count, filename, notes, created_at)
         VALUES (:aid, "csv_download", :cnt, :fname, :notes, NOW())'
    );
    $log->execute([
        ':aid'   => (int) $admin['id'],
        ':cnt'   => count($rows),
        ':fname' => $filename,
        ':notes' => 'Filter komisariat=' . $komisariatId . ', angkatan=' . $cohortYear,
    ]);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'wb');
    // UTF-8 BOM for Microsoft Excel compatibility
    fwrite($out, "\xEF\xBB\xBF");

    fputcsv($out, [
        'NIA',
        'Nama Lengkap',
        'NIK/NIM',
        'Komisariat Asal',
        'Perguruan Tinggi',
        'Jenjang',
        'Program Studi',
        'Angkatan',
        'No. WA',
        'Akun Telegram',
        'Domisili DIY',
        'Tanggal Verifikasi',
    ]);

    foreach ($rows as $row) {
        fputcsv($out, [
            safe_csv_cell($row['nia']),
            safe_csv_cell($row['full_name']),
            safe_csv_cell("'" . $row['nik_nim']), // keep leading/long digits intact in Excel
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

    fclose($out);
    exit;
} catch (Throwable $e) {
    error_log('export_csv error: ' . $e->getMessage());
    set_flash('error', 'Gagal mengekspor data CSV.');
    header('Location: ' . url('export.php'));
    exit;
}
