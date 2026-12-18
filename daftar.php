<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Registrasi Bertahap Mahasiswa (/daftar) — IPR-Y';
$pageScripts = ['assets/js/daftar.js'];

$komisariatList = [];
$universityList = [];
$prefill = null;

try {
    $pdo = db();
    $komisariatList = $pdo->query('SELECT id, code, name, short_name FROM komisariat ORDER BY short_name ASC')->fetchAll();
    $universityList = $pdo->query('SELECT id, name, short_name, type FROM universities ORDER BY id ASC')->fetchAll();

    $reapplyNik = trim((string) ($_GET['reapply'] ?? ''));
    if ($reapplyNik !== '') {
        $stmt = $pdo->prepare('SELECT * FROM members WHERE nik_nim = :nik AND status = "REJECTED" LIMIT 1');
        $stmt->execute([':nik' => $reapplyNik]);
        $prefill = $stmt->fetch() ?: null;
    }
} catch (Throwable $e) {
    set_flash('error', 'Database belum siap: ' . $e->getMessage());
}

require __DIR__ . '/includes/head.php';
?>

<!-- Task Flow Header + Step Progress -->
<header class="bg-light-surface-container-lowest border-b border-light-outline-variant sticky top-0 z-20">
  <div class="max-w-5xl mx-auto px-page-margin py-gutter-md flex flex-col gap-gutter-sm">
    <div class="flex items-center justify-between gap-gutter-md">
      <div class="flex items-center gap-gutter-md">
        <button id="wizardHeaderBack" type="button" aria-label="Kembali ke langkah sebelumnya" class="inline-flex items-center justify-center w-10 h-10 rounded bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface hover:bg-light-surface-container-low focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span>
        </button>
        <div class="flex flex-col">
          <span class="font-title text-title-md text-light-on-surface">Pendaftaran Anggota IPR-Y</span>
          <span id="wizardHeaderSubtitle" class="font-label text-label-sm text-light-on-surface-variant">Langkah 1 dari 8 · Nama Lengkap</span>
        </div>
      </div>

      <div class="flex items-center gap-gutter-sm sm:gap-gutter-md">
        <span id="draftStatusBadge" role="status" class="hidden sm:inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-success-container text-on-success-container font-label">
          <span class="material-symbols-outlined text-[14px]" aria-hidden="true">cloud_done</span>
          <span class="text-label-sm">Draf tersimpan otomatis</span>
        </span>

        <button id="wizardCancelBtn" type="button" class="px-gutter-sm py-gutter-xs rounded text-light-error hover:bg-light-error-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-error transition-colors duration-state-change">
          <span class="font-mono text-mono-md">/batal</span>
        </button>
      </div>
    </div>

    <!-- Progress Bar -->
    <div id="wizardProgressBar" role="progressbar" aria-label="Progres pendaftaran anggota" aria-valuenow="1" aria-valuemin="1" aria-valuemax="8" class="w-full h-2 rounded-full bg-light-surface-container overflow-hidden">
      <div id="wizardProgressFill" class="h-full rounded-full bg-light-primary transition-all duration-surface-enter" style="width: 12.5%"></div>
    </div>
  </div>
</header>

<?php if ($prefill !== null): ?>
  <div class="max-w-5xl w-full mx-auto px-page-margin pt-gutter-md">
    <div class="rounded-lg border border-warning/30 bg-warning-container text-on-warning-container px-gutter-md py-gutter-sm flex items-start gap-gutter-sm">
      <span class="material-symbols-outlined text-[20px] shrink-0 mt-0.5" aria-hidden="true">restart_alt</span>
      <div class="text-body-md">
        <strong>Mode Pendaftaran Ulang:</strong> Data Anda sebelumnya telah dimuat. Perbaiki informasi atau unggah ulang foto KTM/KTP yang jelas pada langkah ke-8.
      </div>
    </div>
  </div>
<?php endif; ?>

<!-- Main Desktop Two-Column Task Layout -->
<main class="flex-1 max-w-5xl w-full mx-auto px-page-margin py-gutter-xl grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-start">

  <!-- Left 8 Cols: Active Step Form Card -->
  <form id="registrationWizardForm" method="POST" action="<?= e(url('actions/register_submit.php')) ?>" enctype="multipart/form-data" class="lg:col-span-8 bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg sm:p-gutter-xl flex flex-col gap-gutter-lg" novalidate>
    <?= csrf_field() ?>

    <!-- Hidden inputs synced with JS state for full form submission -->
    <input type="hidden" name="komisariat_id" id="inputKomisariatId" value="<?= e((string) ($prefill['komisariat_id'] ?? '')) ?>">
    <input type="hidden" name="university_id" id="inputUniversityId" value="<?= e((string) ($prefill['university_id'] ?? '')) ?>">

    <div class="flex flex-col gap-gutter-xs">
      <div class="flex items-center justify-between gap-gutter-sm">
        <span id="stepCounterLabel" class="font-mono text-mono-md text-light-primary">LANGKAH 1 / 8</span>
        <span id="stepRequirementLabel" class="font-label text-label-sm text-light-on-surface-variant">Wajib diisi</span>
      </div>
      <h1 id="stepHeading" class="font-headline text-headline-lg text-light-on-surface text-balance">
        Masukkan Nama Lengkap Sesuai KTP/KTM
      </h1>
      <p id="stepDescription" class="text-body-md text-light-on-surface-variant text-pretty max-w-prose">
        Gunakan nama lengkap resmi tanpa singkatan agar sesuai dengan dokumen Kartu Tanda Mahasiswa dan pencetakan NIA digital.
      </p>
    </div>

    <!-- Validation Error Banner -->
    <div id="stepErrorBox" class="hidden rounded-lg bg-light-error-container text-light-on-error-container px-gutter-md py-gutter-sm text-body-md flex items-center gap-gutter-sm" role="alert">
      <span class="material-symbols-outlined text-[18px] shrink-0" aria-hidden="true">error</span>
      <span id="stepErrorMessage"></span>
    </div>

    <!-- STEP 1: Nama Lengkap -->
    <div data-step="1" class="wizard-step flex flex-col gap-gutter-md">
      <div class="flex flex-col gap-gutter-xs">
        <label for="fullNameInput" class="font-label text-label-lg text-light-on-surface">Nama Lengkap</label>
        <input
          type="text"
          id="fullNameInput"
          name="full_name"
          value="<?= e((string) ($prefill['full_name'] ?? '')) ?>"
          placeholder="Contoh: Raka Pratama"
          maxlength="150"
          class="min-h-[48px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-body-lg text-light-on-surface focus:outline-none focus:ring-2 focus:ring-light-primary focus:border-light-primary"
        >
        <span class="text-label-sm text-light-on-surface-variant">Minimal 3 karakter, sesuai identitas resmi mahasiswa.</span>
      </div>
    </div>

    <!-- STEP 2: NIK / NIM -->
    <div data-step="2" class="wizard-step hidden flex flex-col gap-gutter-md">
      <div class="flex flex-col gap-gutter-xs">
        <label for="nikNimInput" class="font-label text-label-lg text-light-on-surface">NIK (16 Digit) atau NIM</label>
        <input
          type="text"
          id="nikNimInput"
          name="nik_nim"
          value="<?= e((string) ($prefill['nik_nim'] ?? '')) ?>"
          placeholder="Contoh: 1401041205080001"
          maxlength="32"
          class="min-h-[48px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant font-mono text-mono-md text-light-on-surface focus:outline-none focus:ring-2 focus:ring-light-primary focus:border-light-primary"
        >
        <div id="nikCheckStatus" class="text-label-sm text-light-on-surface-variant flex items-center gap-gutter-xs">
          <span class="material-symbols-outlined text-[16px]" aria-hidden="true">fingerprint</span>
          <span>NIK/NIM digunakan sebagai kunci unik untuk mencegah duplikasi data anggota.</span>
        </div>
      </div>
    </div>

    <!-- STEP 3: 12 Komisariat Option Grid -->
    <div data-step="3" class="wizard-step hidden flex flex-col gap-gutter-md">
      <div role="radiogroup" aria-label="Kabupaten atau Kota Asal di Riau" class="grid grid-cols-2 sm:grid-cols-3 gap-gutter-sm">
        <?php foreach ($komisariatList as $kom): ?>
          <button
            type="button"
            role="radio"
            aria-checked="false"
            data-komisariat-id="<?= e((string) $kom['id']) ?>"
            data-komisariat-name="<?= e((string) $kom['name']) ?>"
            data-komisariat-short="<?= e((string) $kom['short_name']) ?>"
            class="komisariat-card min-h-[52px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-left flex items-center justify-between gap-gutter-xs hover:border-light-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary transition-colors duration-state-change"
          >
            <span class="font-label text-label-lg text-light-on-surface"><?= e((string) $kom['short_name']) ?></span>
            <span class="komisariat-check hidden material-symbols-outlined text-[18px] text-light-primary shrink-0" aria-hidden="true">check_circle</span>
          </button>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- STEP 4: Perguruan Tinggi di DIY -->
    <div data-step="4" class="wizard-step hidden flex flex-col gap-gutter-md">
      <div class="flex flex-col gap-gutter-xs">
        <label for="univSearchInput" class="font-label text-label-lg text-light-on-surface">Cari Perguruan Tinggi di DIY</label>
        <input
          type="search"
          id="univSearchInput"
          placeholder="Ketik nama kampus (misal: UGM, UNY, UMY, UIN, UII)..."
          class="min-h-[44px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-body-md text-light-on-surface focus:outline-none focus:ring-2 focus:ring-light-primary focus:border-light-primary"
        >
      </div>

      <div id="universityGrid" role="radiogroup" aria-label="Perguruan Tinggi di DIY" class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-sm max-h-72 overflow-y-auto custom-scroll pr-1">
        <?php foreach ($universityList as $univ): ?>
          <button
            type="button"
            role="radio"
            aria-checked="false"
            data-university-id="<?= e((string) $univ['id']) ?>"
            data-university-name="<?= e((string) $univ['name']) ?>"
            data-university-short="<?= e((string) $univ['short_name']) ?>"
            class="university-card min-h-[52px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-left flex items-center justify-between gap-gutter-xs hover:border-light-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary transition-colors duration-state-change"
          >
            <div class="flex flex-col">
              <span class="font-label text-label-lg text-light-on-surface"><?= e((string) $univ['short_name']) ?></span>
              <span class="text-label-sm text-light-on-surface-variant"><?= e((string) $univ['name']) ?></span>
            </div>
            <span class="university-check hidden material-symbols-outlined text-[18px] text-light-primary shrink-0" aria-hidden="true">check_circle</span>
          </button>
        <?php endforeach; ?>

        <button
          type="button"
          role="radio"
          aria-checked="false"
          data-university-id="other"
          data-university-name="Kampus Lainnya di DIY"
          data-university-short="Lainnya"
          class="university-card min-h-[52px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-low border border-light-outline-variant text-left flex items-center justify-between gap-gutter-xs hover:border-light-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary transition-colors duration-state-change"
        >
          <div class="flex flex-col">
            <span class="font-label text-label-lg text-light-on-surface">Kampus Lainnya</span>
            <span class="text-label-sm text-light-on-surface-variant">Tulis nama perguruan tinggi secara manual</span>
          </div>
          <span class="university-check hidden material-symbols-outlined text-[18px] text-light-primary shrink-0" aria-hidden="true">check_circle</span>
        </button>
      </div>

      <div id="customUniversityWrap" class="hidden flex flex-col gap-gutter-xs">
        <label for="universityCustomInput" class="font-label text-label-lg text-light-on-surface">Nama Perguruan Tinggi</label>
        <input
          type="text"
          id="universityCustomInput"
          name="university_custom"
          value="<?= e($prefill && empty($prefill['university_id']) ? (string) $prefill['university_name'] : '') ?>"
          placeholder="Contoh: Politeknik LPP Yogyakarta"
          maxlength="150"
          class="min-h-[44px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-body-md text-light-on-surface focus:outline-none focus:ring-2 focus:ring-light-primary focus:border-light-primary"
        >
      </div>
    </div>

    <!-- STEP 5: Jenjang, Program Studi & Tahun Angkatan -->
    <div data-step="5" class="wizard-step hidden flex flex-col gap-gutter-md">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
        <div class="flex flex-col gap-gutter-xs">
          <label for="degreeSelect" class="font-label text-label-lg text-light-on-surface">Jenjang Pendidikan</label>
          <select id="degreeSelect" name="degree" class="min-h-[48px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-body-md text-light-on-surface focus:outline-none focus:ring-2 focus:ring-light-primary focus:border-light-primary">
            <?php $selDegree = $prefill['degree'] ?? 'S1'; ?>
            <?php foreach (['D3', 'D4', 'S1', 'S2', 'S3'] as $deg): ?>
              <option value="<?= e($deg) ?>" <?= $selDegree === $deg ? 'selected' : '' ?>><?= e($deg) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="flex flex-col gap-gutter-xs">
          <label for="cohortYearSelect" class="font-label text-label-lg text-light-on-surface">Tahun Angkatan Masuk</label>
          <select id="cohortYearSelect" name="cohort_year" class="min-h-[48px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant font-mono text-mono-md text-light-on-surface focus:outline-none focus:ring-2 focus:ring-light-primary focus:border-light-primary">
            <?php $selYear = (int) ($prefill['cohort_year'] ?? 2025); ?>
            <?php for ($y = (int) date('Y') + 1; $y >= 2018; $y--): ?>
              <option value="<?= $y ?>" <?= $selYear === $y ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
          </select>
        </div>
      </div>

      <div class="flex flex-col gap-gutter-xs">
        <label for="studyProgramInput" class="font-label text-label-lg text-light-on-surface">Program Studi / Jurusan</label>
        <input
          type="text"
          id="studyProgramInput"
          name="study_program"
          value="<?= e((string) ($prefill['study_program'] ?? '')) ?>"
          placeholder="Contoh: Teknik Informatika / Psikologi"
          maxlength="120"
          class="min-h-[48px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-body-md text-light-on-surface focus:outline-none focus:ring-2 focus:ring-light-primary focus:border-light-primary"
        >
      </div>
    </div>

    <!-- STEP 6: Nomor WhatsApp Aktif & Akun Telegram -->
    <div data-step="6" class="wizard-step hidden flex flex-col gap-gutter-md">
      <div class="flex flex-col gap-gutter-xs">
        <label for="whatsappInput" class="font-label text-label-lg text-light-on-surface">Nomor WhatsApp Aktif</label>
        <input
          type="tel"
          id="whatsappInput"
          name="whatsapp"
          value="<?= e((string) ($prefill['whatsapp'] ?? '')) ?>"
          placeholder="081268112340"
          maxlength="20"
          class="min-h-[48px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant font-mono text-mono-md text-light-on-surface focus:outline-none focus:ring-2 focus:ring-light-primary focus:border-light-primary"
        >
        <span class="text-label-sm text-light-on-surface-variant">Digunakan pengurus untuk koordinasi komisariat dan pemberitahuan penting.</span>
      </div>

      <div class="flex flex-col gap-gutter-xs">
        <label for="telegramInput" class="font-label text-label-lg text-light-on-surface">Username Telegram <span class="text-label-sm text-light-on-surface-variant font-normal">(Opsional)</span></label>
        <input
          type="text"
          id="telegramInput"
          name="telegram_username"
          value="<?= e((string) ($prefill['telegram_username'] ?? '')) ?>"
          placeholder="@username_telegram"
          maxlength="64"
          class="min-h-[48px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant font-mono text-mono-md text-light-on-surface focus:outline-none focus:ring-2 focus:ring-light-primary focus:border-light-primary"
        >
      </div>
    </div>

    <!-- STEP 7: Alamat Domisili di DIY -->
    <div data-step="7" class="wizard-step hidden flex flex-col gap-gutter-md">
      <div class="flex flex-col gap-gutter-xs">
        <label for="domicileInput" class="font-label text-label-lg text-light-on-surface">Alamat Domisili Lengkap di Yogyakarta</label>
        <textarea
          id="domicileInput"
          name="domicile_address"
          rows="3"
          maxlength="500"
          placeholder="Contoh: Jl. Pogung Baru Blok D-12, Sinduadi, Mlati, Sleman, DIY"
          class="px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-body-md text-light-on-surface focus:outline-none focus:ring-2 focus:ring-light-primary focus:border-light-primary"
        ><?= e((string) ($prefill['domicile_address'] ?? '')) ?></textarea>
        <span class="text-label-sm text-light-on-surface-variant">Sertakan nama jalan/asrama/kos, kecamatan, dan kabupaten/kota di DIY.</span>
      </div>
    </div>

    <!-- STEP 8: Unggah Bukti KTM / KTP -->
    <div data-step="8" class="wizard-step hidden flex flex-col gap-gutter-md">
      <div class="flex flex-col gap-gutter-xs">
        <label for="ktmFileInput" class="font-label text-label-lg text-light-on-surface">Unggah Foto KTM atau KTP</label>
        <label for="ktmFileInput" class="cursor-pointer border-2 border-dashed border-light-outline-variant hover:border-light-primary rounded-lg p-gutter-xl bg-light-surface-container-low flex flex-col items-center justify-center text-center gap-gutter-sm transition-colors">
          <span class="material-symbols-outlined text-[36px] text-light-primary" aria-hidden="true">upload_file</span>
          <span class="font-label text-label-lg text-light-on-surface">Pilih file gambar (JPG, PNG, WEBP) atau PDF</span>
          <span class="text-label-sm text-light-on-surface-variant">Maksimal ukuran file 5 MB · Pastikan nama &amp; NIM terbaca jelas</span>
          <input type="file" id="ktmFileInput" name="ktm_file" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" class="sr-only">
        </label>
      </div>

      <div id="ktmPreviewBox" class="hidden bg-light-surface-container-low border border-light-outline-variant rounded-lg p-gutter-md flex flex-col gap-gutter-sm">
        <div class="flex items-center justify-between gap-gutter-sm">
          <div class="flex items-center gap-gutter-sm min-w-0">
            <span class="material-symbols-outlined text-[20px] text-light-primary shrink-0" aria-hidden="true">badge</span>
            <div class="flex flex-col min-w-0">
              <span id="ktmFileName" class="font-label text-label-sm text-light-on-surface truncate">-</span>
              <span id="ktmFileSize" class="font-mono text-mono-md text-light-on-surface-variant">-</span>
            </div>
          </div>
          <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-success-container text-on-success-container font-label text-label-sm">Siap diunggah</span>
        </div>
        <img id="ktmImagePreview" alt="Pratinjau dokumen KTM/KTP" class="hidden max-h-60 w-full object-contain rounded border border-light-outline-variant bg-white">
      </div>
    </div>

    <!-- Action Row -->
    <div class="flex items-center justify-between gap-gutter-md pt-gutter-md border-t border-light-outline-variant">
      <button id="wizardPrevBtn" type="button" class="inline-flex items-center justify-center min-h-[48px] px-gutter-lg py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface font-label hover:bg-light-surface-container-low focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary transition-colors duration-state-change">
        <span class="text-label-lg">Kembali</span>
      </button>

      <button id="wizardNextBtn" type="button" class="inline-flex items-center justify-center gap-gutter-sm min-h-[48px] px-gutter-xl py-gutter-sm rounded bg-light-primary text-light-on-primary font-label hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:ring-offset-2 transition-colors duration-state-change">
        <span id="wizardNextLabel" class="text-label-lg">Lanjut ke NIK / NIM</span>
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
      </button>
    </div>
  </form>

  <!-- Right 4 Cols: Persistent Summary & Step Checklist -->
  <aside class="lg:col-span-4 flex flex-col gap-gutter-md">

    <!-- Ringkasan Sementara -->
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
      <div class="flex items-center justify-between gap-gutter-sm">
        <h2 class="font-title text-title-md text-light-on-surface">Ringkasan Sementara</h2>
        <span class="font-mono text-mono-md text-light-primary">Unik</span>
      </div>

      <div class="flex flex-col gap-gutter-sm">
        <div class="flex flex-col gap-gutter-xs pb-gutter-sm border-b border-light-outline-variant">
          <span class="font-label text-label-sm text-light-on-surface-variant">1. Nama Lengkap</span>
          <span id="sumFullName" class="text-body-md text-light-on-surface">—</span>
        </div>
        <div class="flex flex-col gap-gutter-xs pb-gutter-sm border-b border-light-outline-variant">
          <span class="font-label text-label-sm text-light-on-surface-variant">2. NIK / NIM</span>
          <span id="sumNikNim" class="font-mono text-mono-md text-light-on-surface">—</span>
        </div>
        <div class="flex flex-col gap-gutter-xs pb-gutter-sm border-b border-light-outline-variant">
          <span class="font-label text-label-sm text-light-on-surface-variant">3. Komisariat Asal</span>
          <span id="sumKomisariat" class="font-label text-label-lg text-light-primary">—</span>
        </div>
        <div class="flex flex-col gap-gutter-xs pb-gutter-sm border-b border-light-outline-variant">
          <span class="font-label text-label-sm text-light-on-surface-variant">4–5. Kampus &amp; Angkatan</span>
          <span id="sumUniversity" class="text-body-md text-light-on-surface">—</span>
        </div>
        <div class="flex flex-col gap-gutter-xs">
          <span class="font-label text-label-sm text-light-on-surface-variant">6–7. WhatsApp &amp; Domisili</span>
          <span id="sumContact" class="text-body-md text-light-on-surface">—</span>
        </div>
      </div>

      <div class="bg-light-surface-container-low rounded p-gutter-sm flex items-center gap-gutter-xs text-light-on-surface-variant">
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">lock</span>
        <span class="text-label-sm">Data hanya diakses pengurus verifikator IPR-Y.</span>
      </div>
    </div>

    <!-- Daftar 8 Tahap -->
    <div class="bg-light-surface-container-low border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-sm">
      <h3 class="font-label text-label-sm text-light-on-surface-variant">Tahapan Pendaftaran (1–8)</h3>
      <ul id="wizardStepChecklist" class="flex flex-col gap-gutter-xs text-body-md text-light-on-surface-variant">
        <li data-check-step="1" class="flex items-center gap-gutter-xs">1. Nama Lengkap</li>
        <li data-check-step="2" class="flex items-center gap-gutter-xs">2. NIK / NIM</li>
        <li data-check-step="3" class="flex items-center gap-gutter-xs">3. Komisariat Asal</li>
        <li data-check-step="4" class="flex items-center gap-gutter-xs">4. Perguruan Tinggi di DIY</li>
        <li data-check-step="5" class="flex items-center gap-gutter-xs">5. Jenjang &amp; Tahun Angkatan</li>
        <li data-check-step="6" class="flex items-center gap-gutter-xs">6. Nomor WhatsApp Aktif</li>
        <li data-check-step="7" class="flex items-center gap-gutter-xs">7. Alamat Domisili di DIY</li>
        <li data-check-step="8" class="flex items-center gap-gutter-xs">8. Unggah Bukti KTM / KTP</li>
      </ul>
    </div>

  </aside>

</main>

<script>
  window.IPRY_REAPPLY = <?= $prefill !== null ? json_encode([
    'komisariat_id' => (string) $prefill['komisariat_id'],
    'university_id' => $prefill['university_id'] ? (string) $prefill['university_id'] : 'other',
    'university_name' => (string) $prefill['university_name'],
  ], JSON_UNESCAPED_UNICODE) : 'null' ?>;
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
