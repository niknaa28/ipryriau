<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$isAjax = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
    || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

function register_fail(string $message, bool $isAjax, int $code = 422): never
{
    if ($isAjax) {
        json_response(['ok' => false, 'message' => $message], $code);
    }
    set_flash('error', $message);
    header('Location: ' . url('daftar.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    register_fail('Metode pengiriman tidak valid.', $isAjax, 405);
}

$csrf = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!verify_csrf(is_string($csrf) ? $csrf : null)) {
    register_fail('Sesi keamanan kedaluwarsa. Muat ulang halaman dan coba lagi.', $isAjax, 403);
}

$fullName         = trim((string) ($_POST['full_name'] ?? ''));
$nikNim           = trim((string) ($_POST['nik_nim'] ?? ''));
$komisariatId     = (int) ($_POST['komisariat_id'] ?? 0);
$universityIdRaw  = trim((string) ($_POST['university_id'] ?? ''));
$universityCustom = trim((string) ($_POST['university_custom'] ?? ''));
$degree           = strtoupper(trim((string) ($_POST['degree'] ?? 'S1')));
$studyProgram     = trim((string) ($_POST['study_program'] ?? ''));
$cohortYear       = (int) ($_POST['cohort_year'] ?? 0);
$whatsapp         = preg_replace('/[\s\-]/', '', trim((string) ($_POST['whatsapp'] ?? '')));
$telegramUsername = trim((string) ($_POST['telegram_username'] ?? ''));
$domicileAddress  = trim((string) ($_POST['domicile_address'] ?? ''));

if (mb_strlen($fullName) < 3 || mb_strlen($fullName) > 150) {
    register_fail('Nama lengkap wajib diisi (minimal 3 karakter).', $isAjax);
}
if (!preg_match('/^[A-Za-z0-9\-\/\.]{6,32}$/', $nikNim)) {
    register_fail('NIK / NIM wajib 6–32 karakter alfanumerik.', $isAjax);
}
if ($komisariatId <= 0) {
    register_fail('Silakan pilih Komisariat Kabupaten/Kota asal di Riau.', $isAjax);
}
if (!in_array($degree, ['D3', 'D4', 'S1', 'S2', 'S3'], true)) {
    register_fail('Jenjang pendidikan tidak valid.', $isAjax);
}
if (mb_strlen($studyProgram) < 2 || mb_strlen($studyProgram) > 120) {
    register_fail('Program studi / jurusan wajib diisi.', $isAjax);
}
$currentYear = (int) date('Y');
if ($cohortYear < 2015 || $cohortYear > ($currentYear + 1)) {
    register_fail('Tahun angkatan harus antara 2015 hingga ' . ($currentYear + 1) . '.', $isAjax);
}
if (!preg_match('/^(\+62|62|0)8[1-9][0-9]{7,11}$/', (string) $whatsapp)) {
    register_fail('Nomor WhatsApp aktif tidak valid (contoh: 081234567890).', $isAjax);
}
if ($telegramUsername !== '') {
    $telegramUsername = '@' . ltrim($telegramUsername, '@');
    if (!preg_match('/^@[A-Za-z0-9_]{3,50}$/', $telegramUsername)) {
        register_fail('Username Telegram tidak valid (gunakan huruf, angka, atau garis bawah).', $isAjax);
    }
} else {
    $telegramUsername = null;
}
if (mb_strlen($domicileAddress) < 10 || mb_strlen($domicileAddress) > 500) {
    register_fail('Alamat domisili di DIY wajib diisi minimal 10 karakter.', $isAjax);
}

$uploadCheck = validate_ktm_upload($_FILES['ktm_file'] ?? []);
if (!$uploadCheck['ok']) {
    register_fail((string) ($uploadCheck['error'] ?? 'Dokumen KTM/KTP tidak valid.'), $isAjax);
}

try {
    $pdo = db();

    // Verify komisariat exists
    $kStmt = $pdo->prepare('SELECT id, name FROM komisariat WHERE id = :id LIMIT 1');
    $kStmt->execute([':id' => $komisariatId]);
    $komisariat = $kStmt->fetch();
    if (!$komisariat) {
        register_fail('Komisariat yang dipilih tidak ditemukan.', $isAjax);
    }

    // Resolve university
    $universityId = null;
    $universityName = '';
    if ($universityIdRaw !== '' && $universityIdRaw !== 'other' && ctype_digit($universityIdRaw)) {
        $uStmt = $pdo->prepare('SELECT id, name FROM universities WHERE id = :id LIMIT 1');
        $uStmt->execute([':id' => (int) $universityIdRaw]);
        $univ = $uStmt->fetch();
        if ($univ) {
            $universityId = (int) $univ['id'];
            $universityName = (string) $univ['name'];
        }
    }
    if ($universityName === '') {
        if (mb_strlen($universityCustom) < 3 || mb_strlen($universityCustom) > 150) {
            register_fail('Silakan pilih Perguruan Tinggi di DIY atau tulis nama kampus Anda.', $isAjax);
        }
        $universityName = $universityCustom;
    }

    // Check duplicate NIK/NIM
    $dupStmt = $pdo->prepare('SELECT id, status, document_path FROM members WHERE nik_nim = :nik LIMIT 1');
    $dupStmt->execute([':nik' => $nikNim]);
    $existing = $dupStmt->fetch();

    if ($existing && $existing['status'] !== 'REJECTED') {
        $msg = $existing['status'] === 'VERIFIED'
            ? 'NIK/NIM ini sudah terverifikasi sebagai anggota resmi.'
            : 'NIK/NIM ini sedang dalam antrean verifikasi (PENDING).';
        register_fail($msg, $isAjax, 409);
    }

    if (!is_dir(UPLOAD_KTM_DIR) && !mkdir(UPLOAD_KTM_DIR, 0755, true) && !is_dir(UPLOAD_KTM_DIR)) {
        register_fail('Direktori penyimpanan berkas gagal dibuat.', $isAjax, 500);
    }

    $newFilename = 'ktm_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $uploadCheck['ext'];
    $destPath = UPLOAD_KTM_DIR . DIRECTORY_SEPARATOR . $newFilename;
    if (!move_uploaded_file((string) $_FILES['ktm_file']['tmp_name'], $destPath)) {
        register_fail('Gagal menyimpan file bukti KTM/KTP ke server.', $isAjax, 500);
    }

    $origName = basename((string) ($_FILES['ktm_file']['name'] ?? $newFilename));
    if (mb_strlen($origName) > 180) {
        $origName = mb_substr($origName, 0, 180);
    }

    $pdo->beginTransaction();

    if ($existing && $existing['status'] === 'REJECTED') {
        $memberId = (int) $existing['id'];
        $upd = $pdo->prepare(
            'UPDATE members SET
                full_name = :full_name,
                komisariat_id = :komisariat_id,
                university_id = :university_id,
                university_name = :university_name,
                degree = :degree,
                study_program = :study_program,
                cohort_year = :cohort_year,
                whatsapp = :whatsapp,
                telegram_username = :telegram_username,
                domicile_address = :domicile_address,
                document_path = :document_path,
                document_original_name = :document_original_name,
                document_size = :document_size,
                document_mime = :document_mime,
                status = "PENDING",
                rejection_reason = NULL,
                verified_by = NULL,
                verified_at = NULL,
                locked_by = NULL,
                locked_at = NULL,
                submitted_at = NOW()
             WHERE id = :id'
        );
        $upd->execute([
            ':full_name' => $fullName,
            ':komisariat_id' => $komisariatId,
            ':university_id' => $universityId,
            ':university_name' => $universityName,
            ':degree' => $degree,
            ':study_program' => $studyProgram,
            ':cohort_year' => $cohortYear,
            ':whatsapp' => $whatsapp,
            ':telegram_username' => $telegramUsername,
            ':domicile_address' => $domicileAddress,
            ':document_path' => $newFilename,
            ':document_original_name' => $origName,
            ':document_size' => (int) $uploadCheck['size'],
            ':document_mime' => (string) $uploadCheck['mime'],
            ':id' => $memberId,
        ]);

        // Clean up previous uploaded file if it is not a seeded sample
        $oldFile = basename((string) $existing['document_path']);
        if ($oldFile !== '' && !str_starts_with($oldFile, 'sample_ktm_')) {
            $oldFullPath = UPLOAD_KTM_DIR . DIRECTORY_SEPARATOR . $oldFile;
            if (is_file($oldFullPath)) {
                @unlink($oldFullPath);
            }
        }

        $logDesc = 'Pendaftaran Ulang Dikirim (PENDING)';
    } else {
        $ins = $pdo->prepare(
            'INSERT INTO members (
                full_name, nik_nim, komisariat_id, university_id, university_name,
                degree, study_program, cohort_year, whatsapp, telegram_username, domicile_address,
                document_path, document_original_name, document_size, document_mime,
                status, submitted_at
            ) VALUES (
                :full_name, :nik_nim, :komisariat_id, :university_id, :university_name,
                :degree, :study_program, :cohort_year, :whatsapp, :telegram_username, :domicile_address,
                :document_path, :document_original_name, :document_size, :document_mime,
                "PENDING", NOW()
            )'
        );
        $ins->execute([
            ':full_name' => $fullName,
            ':nik_nim' => $nikNim,
            ':komisariat_id' => $komisariatId,
            ':university_id' => $universityId,
            ':university_name' => $universityName,
            ':degree' => $degree,
            ':study_program' => $studyProgram,
            ':cohort_year' => $cohortYear,
            ':whatsapp' => $whatsapp,
            ':telegram_username' => $telegramUsername,
            ':domicile_address' => $domicileAddress,
            ':document_path' => $newFilename,
            ':document_original_name' => $origName,
            ':document_size' => (int) $uploadCheck['size'],
            ':document_mime' => (string) $uploadCheck['mime'],
        ]);
        $memberId = (int) $pdo->lastInsertId();
        $logDesc = 'Berkas Pendaftaran Dikirim (PENDING)';
    }

    $logStmt = $pdo->prepare(
        'INSERT INTO verification_logs (member_id, admin_id, action, description, created_at)
         VALUES (:mid, NULL, "SUBMITTED", :desc, NOW())'
    );
    $logStmt->execute([':mid' => $memberId, ':desc' => $logDesc]);

    $pdo->commit();

    $redirectUrl = url('status.php') . '?q=' . urlencode($nikNim) . '&registered=1';
    if ($isAjax) {
        json_response([
            'ok' => true,
            'message' => 'Pendaftaran berhasil dikirim dan masuk antrean verifikasi pengurus.',
            'nik_nim' => $nikNim,
            'redirect_url' => $redirectUrl,
        ]);
    }

    set_flash('success', 'Pendaftaran berhasil dikirim! Status Anda saat ini PENDING dan akan diverifikasi dalam < 24 jam.');
    header('Location: ' . $redirectUrl);
    exit;
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (isset($destPath) && is_file($destPath)) {
        @unlink($destPath);
    }
    error_log('register_submit error: ' . $e->getMessage());
    register_fail('Terjadi kesalahan sistem saat menyimpan pendaftaran.', $isAjax, 500);
}
