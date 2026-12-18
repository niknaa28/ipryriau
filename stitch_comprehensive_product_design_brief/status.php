<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Status & Kartu Anggota Digital (/status) — IPR-Y';
$activePage = 'status';
$pageScripts = ['assets/js/status.js'];

$query = trim((string) ($_GET['q'] ?? ''));
$isDefaultShowcase = false;
if ($query === '') {
    $query = 'IPRY-KPR-2025-0042';
    $isDefaultShowcase = true;
}

$member = null;
$logs = [];
$fileToken = '';
$dbError = null;

try {
    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT m.*, k.name AS komisariat_name, k.short_name AS komisariat_short,
                u.short_name AS university_short,
                a.full_name AS verifier_name, a.title AS verifier_title
         FROM members m
         INNER JOIN komisariat k ON k.id = m.komisariat_id
         LEFT JOIN universities u ON u.id = m.university_id
         LEFT JOIN admins a ON a.id = m.verified_by
         WHERE m.nia = :q1 OR m.nik_nim = :q2
         LIMIT 1'
    );
    $stmt->execute([':q1' => $query, ':q2' => $query]);
    $member = $stmt->fetch() ?: null;

    if ($member === null && $isDefaultShowcase) {
        $fallback = $pdo->query(
            'SELECT m.*, k.name AS komisariat_name, k.short_name AS komisariat_short,
                    u.short_name AS university_short,
                    a.full_name AS verifier_name, a.title AS verifier_title
             FROM members m
             INNER JOIN komisariat k ON k.id = m.komisariat_id
             LEFT JOIN universities u ON u.id = m.university_id
             LEFT JOIN admins a ON a.id = m.verified_by
             WHERE m.status = "VERIFIED"
             ORDER BY m.id ASC LIMIT 1'
        );
        $member = $fallback->fetch() ?: null;
        if ($member !== null) {
            $query = (string) ($member['nia'] ?: $member['nik_nim']);
        }
    }

    if ($member !== null) {
        $logStmt = $pdo->prepare(
            'SELECT action, description, created_at
             FROM verification_logs
             WHERE member_id = :mid
             ORDER BY created_at DESC, id DESC'
        );
        $logStmt->execute([':mid' => (int) $member['id']]);
        $logs = $logStmt->fetchAll();

        $fileToken = generate_file_token((int) $member['id'], (string) $member['nik_nim']);
    }
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/navbar.php';
?>

<main id="top" class="flex-1 max-w-7xl w-full mx-auto px-page-margin py-gutter-xl flex flex-col gap-gutter-xl">

  <!-- Page Header + Quick Lookup -->
  <section class="flex flex-wrap items-end justify-between gap-gutter-lg no-print">
    <div class="flex flex-col gap-gutter-xs">
      <h1 class="font-headline text-headline-lg text-light-on-surface">
        Status Keanggotaan &amp; Kartu NIA
      </h1>
      <p class="text-body-md text-light-on-surface-variant">
        Periksa status verifikasi pendaftaran atau tampilkan Kartu Anggota Digital resmi IPR-Y (<span class="font-mono text-mono-md">/status</span>).
      </p>
    </div>

    <form method="GET" action="<?= e(url('status.php')) ?>" class="flex items-center gap-gutter-sm w-full sm:w-auto">
      <input
        type="search"
        name="q"
        aria-label="Cari berdasarkan NIA atau NIK"
        value="<?= e($query) ?>"
        placeholder="Masukkan NIA atau NIK/NIM..."
        class="flex-1 sm:min-w-[260px] min-h-[44px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant font-mono text-mono-md text-light-on-surface focus:outline-none focus:ring-2 focus:ring-light-primary focus:border-light-primary"
      >
      <button type="submit" class="inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-lg py-gutter-sm rounded bg-light-primary text-light-on-primary font-label hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary transition-opacity duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
        <span class="text-label-lg">Cari Data</span>
      </button>
    </form>
  </section>

  <?php if ($dbError !== null): ?>
    <div role="alert" class="bg-light-error-container text-light-on-error-container rounded-lg p-gutter-lg">
      <?= e($dbError) ?>
    </div>
  <?php elseif ($member === null): ?>
    <!-- Empty / Not Found State -->
    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-xl p-gutter-xl flex flex-col items-center text-center gap-gutter-md">
      <div class="w-14 h-14 rounded-full bg-light-surface-container flex items-center justify-center text-light-on-surface-variant">
        <span class="material-symbols-outlined text-[30px]" aria-hidden="true">person_search</span>
      </div>
      <div class="flex flex-col gap-gutter-xs max-w-md">
        <h2 class="font-headline text-headline-md text-light-on-surface">Data Anggota Tidak Ditemukan</h2>
        <p class="text-body-md text-light-on-surface-variant">
          Tidak ada catatan keanggotaan dengan nomor NIA atau NIK/NIM <span class="font-mono text-mono-md text-light-on-surface"><?= e($query) ?></span>.
        </p>
      </div>
      <div class="flex flex-wrap gap-gutter-sm">
        <a href="<?= e(url('daftar.php')) ?>" class="inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-lg py-gutter-sm rounded bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-90">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">how_to_reg</span>
          <span>Daftar Anggota Baru</span>
        </a>
        <a href="<?= e(url('status.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-gutter-lg py-gutter-sm rounded border border-light-outline-variant text-light-on-surface font-label text-label-lg hover:bg-light-surface-container-low">
          Lihat Contoh Kartu NIA
        </a>
      </div>
    </section>
  <?php else: ?>
    <?php
      $status = (string) $member['status'];
      $univShort = $member['university_short'] ?: $member['university_name'];
      $docUrl = url('file.php?id=' . (int) $member['id'] . '&token=' . urlencode($fileToken));
    ?>

    <!-- Main Two-Column Profile & Digital Card -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-start">

      <!-- Left 6 Cols: Official Digital Member Card + Actions + Timeline -->
      <div class="lg:col-span-6 flex flex-col gap-gutter-lg">

        <?php if ($status === 'VERIFIED'): ?>
          <!-- Official Emerald Melayu NIA Card -->
          <article class="print-card bg-light-primary text-light-on-primary rounded-xl p-gutter-xl shadow-lg border border-light-outline-variant flex flex-col gap-gutter-xl">
            <header class="flex items-start justify-between gap-gutter-md">
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-label text-label-sm opacity-85">KARTU ANGGOTA DIGITAL · IPR-Y</span>
                <span id="niaCodeText" class="font-mono text-mono-md tracking-wide"><?= e((string) $member['nia']) ?></span>
              </div>
              <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-warning-container text-on-warning-container font-label shrink-0">
                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">verified</span>
                <span class="text-label-sm">VERIFIED · AKTIF</span>
              </span>
            </header>

            <div class="flex flex-col gap-gutter-xs">
              <h2 class="font-headline text-headline-lg"><?= e((string) $member['full_name']) ?></h2>
              <span class="text-body-lg opacity-90">Komisariat <?= e((string) $member['komisariat_name']) ?></span>
            </div>

            <div class="grid grid-cols-2 gap-gutter-md pt-gutter-md border-t border-light-on-primary/20">
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-label text-label-sm opacity-75">Perguruan Tinggi</span>
                <span class="font-label text-label-lg"><?= e((string) $member['degree']) ?> <?= e((string) $member['study_program']) ?> · <?= e((string) $univShort) ?></span>
              </div>
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-label text-label-sm opacity-75">Tahun Angkatan</span>
                <span class="font-mono text-mono-md"><?= e((string) $member['cohort_year']) ?></span>
              </div>
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-label text-label-sm opacity-75">Akun Telegram</span>
                <span class="font-mono text-mono-md"><?= e($member['telegram_username'] ?: '—') ?></span>
              </div>
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-label text-label-sm opacity-75">Diverifikasi Oleh</span>
                <span class="font-label text-label-lg"><?= e(($member['verifier_name'] ?: 'Pengurus') . ($member['verifier_title'] ? ' (' . $member['verifier_title'] . ')' : '')) ?></span>
              </div>
            </div>
          </article>

          <!-- Card Actions -->
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-gutter-sm no-print">
            <button type="button" id="copyNiaBtn" data-nia="<?= e((string) $member['nia']) ?>" class="inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface font-label hover:bg-light-surface-container-low focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary transition-colors duration-state-change">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">content_copy</span>
              <span class="text-label-lg">Salin NIA</span>
            </button>

            <button type="button" id="openDomicileModalBtn" class="inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface font-label hover:bg-light-surface-container-low focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary transition-colors duration-state-change">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit_location_alt</span>
              <span class="text-label-lg">Perbarui Domisili</span>
            </button>

            <button type="button" onclick="window.print()" class="inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface font-label hover:bg-light-surface-container-low focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary transition-colors duration-state-change">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
              <span class="text-label-lg">Cetak Kartu</span>
            </button>
          </div>

        <?php elseif ($status === 'PENDING'): ?>
          <!-- PENDING State Card -->
          <article class="bg-light-surface-container-lowest border-2 border-warning/40 rounded-xl p-gutter-xl shadow-sm flex flex-col gap-gutter-lg">
            <header class="flex items-start justify-between gap-gutter-md">
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-label text-label-sm text-light-on-surface-variant">STATUS PENDAFTARAN · IPR-Y</span>
                <span class="font-mono text-mono-md text-light-on-surface">NIK/NIM: <?= e((string) $member['nik_nim']) ?></span>
              </div>
              <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-warning-container text-on-warning-container font-label">
                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">schedule</span>
                <span class="text-label-sm">PENDING · ANTREAN</span>
              </span>
            </header>

            <div class="flex flex-col gap-gutter-xs">
              <h2 class="font-headline text-headline-lg text-light-on-surface"><?= e((string) $member['full_name']) ?></h2>
              <p class="text-body-md text-light-on-surface-variant">Komisariat <?= e((string) $member['komisariat_name']) ?> · <?= e((string) $member['degree']) ?> <?= e((string) $univShort) ?></p>
            </div>

            <div class="bg-warning-container/60 text-on-warning-container rounded-lg p-gutter-md text-body-md flex items-start gap-gutter-sm">
              <span class="material-symbols-outlined text-[20px] shrink-0 mt-0.5" aria-hidden="true">hourglass_top</span>
              <div>
                Berkas Anda diajukan pada <strong><?= e(format_wib((string) $member['submitted_at'])) ?> WIB</strong>. Estimasi SLA verifikasi pengurus adalah <strong>&lt; 24 jam</strong>. Nomor NIA akan diterbitkan otomatis setelah disetujui.
              </div>
            </div>
          </article>

          <div class="flex gap-gutter-sm no-print">
            <button type="button" id="openDomicileModalBtn" class="flex-1 inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface font-label hover:bg-light-surface-container-low">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit_location_alt</span>
              <span class="text-label-lg">Perbarui Domisili / WA</span>
            </button>
          </div>

        <?php else: ?>
          <!-- REJECTED State Card -->
          <article class="bg-light-surface-container-lowest border-2 border-light-error/40 rounded-xl p-gutter-xl shadow-sm flex flex-col gap-gutter-lg">
            <header class="flex items-start justify-between gap-gutter-md">
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-label text-label-sm text-light-on-surface-variant">STATUS PENDAFTARAN · IPR-Y</span>
                <span class="font-mono text-mono-md text-light-on-surface">NIK/NIM: <?= e((string) $member['nik_nim']) ?></span>
              </div>
              <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-light-error-container text-light-on-error-container font-label">
                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">cancel</span>
                <span class="text-label-sm">REJECTED · PERLU PERBAIKAN</span>
              </span>
            </header>

            <div class="flex flex-col gap-gutter-xs">
              <h2 class="font-headline text-headline-lg text-light-on-surface"><?= e((string) $member['full_name']) ?></h2>
              <p class="text-body-md text-light-on-surface-variant">Komisariat <?= e((string) $member['komisariat_name']) ?></p>
            </div>

            <div class="bg-light-error-container text-light-on-error-container rounded-lg p-gutter-md text-body-md flex flex-col gap-gutter-xs">
              <span class="font-label text-label-sm uppercase tracking-wide">Alasan Penolakan Pengurus:</span>
              <p class="font-medium"><?= e((string) ($member['rejection_reason'] ?: 'Dokumen belum memenuhi syarat verifikasi.')) ?></p>
            </div>

            <a href="<?= e(url('daftar.php?reapply=' . urlencode((string) $member['nik_nim']))) ?>" class="w-full inline-flex items-center justify-center gap-gutter-xs min-h-[48px] px-gutter-lg py-gutter-sm rounded bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-90">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">restart_alt</span>
              <span>Daftar Ulang Sekarang</span>
            </a>
          </article>
        <?php endif; ?>

        <!-- Verification Timeline -->
        <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
          <h3 class="font-title text-title-md text-light-on-surface">Riwayat Verifikasi</h3>
          <?php if (empty($logs)): ?>
            <p class="text-body-md text-light-on-surface-variant">Belum ada catatan riwayat.</p>
          <?php else: ?>
            <ol class="flex flex-col gap-gutter-sm">
              <?php $lastLogIdx = count($logs) - 1; ?>
              <?php foreach ($logs as $i => $log): ?>
                <?php
                  $icon = match ($log['action']) {
                    'VERIFIED' => 'check_circle',
                    'REJECTED' => 'cancel',
                    'DOMICILE_UPDATED' => 'edit_location_alt',
                    default => 'upload_file',
                  };
                  $iconColor = match ($log['action']) {
                    'VERIFIED' => 'text-success',
                    'REJECTED' => 'text-light-error',
                    'DOMICILE_UPDATED' => 'text-info',
                    default => 'text-light-primary',
                  };
                ?>
                <li class="flex items-center justify-between gap-gutter-md <?= $i < $lastLogIdx ? 'pb-gutter-sm border-b border-light-outline-variant' : '' ?>">
                  <div class="flex items-center gap-gutter-sm">
                    <span class="material-symbols-outlined text-[18px] <?= e($iconColor) ?> shrink-0" aria-hidden="true"><?= e($icon) ?></span>
                    <span class="text-body-md text-light-on-surface"><?= e((string) $log['description']) ?></span>
                  </div>
                  <span class="font-mono text-mono-md text-light-on-surface-variant shrink-0"><?= e(format_wib((string) $log['created_at'])) ?></span>
                </li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
        </section>

      </div>

      <!-- Right 6 Cols: Verified Biodata Details -->
      <div class="lg:col-span-6 flex flex-col gap-gutter-lg">

        <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl flex flex-col gap-gutter-md">
          <div class="flex items-center justify-between gap-gutter-sm pb-gutter-sm border-b border-light-outline-variant">
            <h2 class="font-headline text-headline-md text-light-on-surface">Ringkasan Biodata Terdaftar</h2>
            <?php if ($status === 'VERIFIED'): ?>
              <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-success-container text-on-success-container font-label">
                <span class="text-label-sm">TERVERIFIKASI</span>
              </span>
            <?php elseif ($status === 'PENDING'): ?>
              <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-warning-container text-on-warning-container font-label">
                <span class="text-label-sm">MENUNGGU</span>
              </span>
            <?php else: ?>
              <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-light-error-container text-light-on-error-container font-label">
                <span class="text-label-sm">DITOLAK</span>
              </span>
            <?php endif; ?>
          </div>

          <dl class="flex flex-col gap-gutter-md">
            <div class="flex items-center justify-between gap-gutter-md pb-gutter-sm border-b border-light-outline-variant">
              <dt class="text-label-sm text-light-on-surface-variant">Nama Lengkap</dt>
              <dd class="font-label text-label-lg text-light-on-surface text-right"><?= e((string) $member['full_name']) ?></dd>
            </div>
            <div class="flex items-center justify-between gap-gutter-md pb-gutter-sm border-b border-light-outline-variant">
              <dt class="text-label-sm text-light-on-surface-variant">NIK / NIM (Kunci Unik)</dt>
              <dd class="font-mono text-mono-md text-light-on-surface"><?= e((string) $member['nik_nim']) ?></dd>
            </div>
            <div class="flex items-center justify-between gap-gutter-md pb-gutter-sm border-b border-light-outline-variant">
              <dt class="text-label-sm text-light-on-surface-variant">Komisariat Asal</dt>
              <dd class="text-body-md text-light-on-surface"><?= e((string) $member['komisariat_name']) ?></dd>
            </div>
            <div class="flex items-center justify-between gap-gutter-md pb-gutter-sm border-b border-light-outline-variant">
              <dt class="text-label-sm text-light-on-surface-variant">Perguruan Tinggi &amp; Jenjang</dt>
              <dd class="text-body-md text-light-on-surface text-right">
                <?= e((string) $member['university_name']) ?> (<?= e((string) $member['degree']) ?> · <?= e((string) $member['cohort_year']) ?>)
              </dd>
            </div>
            <div class="flex items-center justify-between gap-gutter-md pb-gutter-sm border-b border-light-outline-variant">
              <dt class="text-label-sm text-light-on-surface-variant">Program Studi</dt>
              <dd class="text-body-md text-light-on-surface text-right"><?= e((string) $member['study_program']) ?></dd>
            </div>
            <div class="flex items-center justify-between gap-gutter-md pb-gutter-sm border-b border-light-outline-variant">
              <dt class="text-label-sm text-light-on-surface-variant">Nomor WhatsApp Aktif</dt>
              <dd id="displayWhatsapp" class="font-mono text-mono-md text-light-primary"><?= e((string) $member['whatsapp']) ?></dd>
            </div>
            <div class="flex flex-col gap-gutter-xs pb-gutter-sm border-b border-light-outline-variant">
              <dt class="text-label-sm text-light-on-surface-variant">Alamat Domisili di DIY</dt>
              <dd id="displayDomicile" class="text-body-md text-light-on-surface"><?= e((string) $member['domicile_address']) ?></dd>
            </div>
            <div class="flex items-center justify-between gap-gutter-md">
              <dt class="text-label-sm text-light-on-surface-variant">Dokumen Bukti</dt>
              <dd>
                <button type="button" id="openDocPreviewBtn" class="inline-flex items-center gap-gutter-xs font-mono text-mono-md text-light-primary hover:underline">
                  <span class="material-symbols-outlined text-[16px]" aria-hidden="true">description</span>
                  <span><?= e((string) $member['document_original_name']) ?></span>
                </button>
              </dd>
            </div>
          </dl>
        </section>

        <!-- State Reference Note -->
        <section class="bg-light-surface-container-low border border-light-outline-variant rounded-lg p-gutter-lg flex items-start gap-gutter-md no-print">
          <span class="material-symbols-outlined text-[22px] text-info shrink-0" aria-hidden="true">info</span>
          <div class="flex flex-col gap-gutter-xs">
            <h3 class="font-title text-title-md text-light-on-surface">Transparansi Status Otomatis</h3>
            <p class="text-body-md text-light-on-surface-variant">
              Jika pendaftaran masih <span class="font-mono text-mono-md">PENDING</span>, halaman ini menampilkan tanggal pengajuan dan estimasi SLA (&lt; 24 jam). Jika <span class="font-mono text-mono-md">REJECTED</span>, alasan penolakan pengurus dan tombol daftar ulang langsung muncul.
            </p>
          </div>
        </section>

      </div>
    </section>

    <!-- Modal Perbarui Domisili -->
    <div id="domicileModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-gutter-md bg-black/50" role="dialog" aria-modal="true" aria-labelledby="domicileModalTitle">
      <div class="modal-panel bg-light-surface-container-lowest border border-light-outline-variant rounded-xl max-w-md w-full p-gutter-xl shadow-xl flex flex-col gap-gutter-md">
        <div class="flex items-center justify-between gap-gutter-sm">
          <h2 id="domicileModalTitle" class="font-headline text-headline-md text-light-on-surface">Perbarui Domisili &amp; WhatsApp</h2>
          <button type="button" data-close-domicile class="w-9 h-9 rounded flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container-low">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
          </button>
        </div>
        <form id="domicileUpdateForm" class="flex flex-col gap-gutter-md">
          <input type="hidden" name="member_id" value="<?= e((string) $member['id']) ?>">
          <input type="hidden" name="nik_nim" value="<?= e((string) $member['nik_nim']) ?>">

          <div class="flex flex-col gap-gutter-xs">
            <label for="modalWhatsappInput" class="font-label text-label-lg text-light-on-surface">Nomor WhatsApp Aktif</label>
            <input type="tel" id="modalWhatsappInput" name="whatsapp" required value="<?= e((string) $member['whatsapp']) ?>" class="min-h-[44px] px-gutter-md py-gutter-sm rounded border border-light-outline-variant font-mono text-mono-md">
          </div>

          <div class="flex flex-col gap-gutter-xs">
            <label for="modalDomicileInput" class="font-label text-label-lg text-light-on-surface">Alamat Domisili Baru di DIY</label>
            <textarea id="modalDomicileInput" name="domicile_address" required rows="3" class="px-gutter-md py-gutter-sm rounded border border-light-outline-variant text-body-md"><?= e((string) $member['domicile_address']) ?></textarea>
          </div>

          <div class="flex justify-end gap-gutter-sm pt-gutter-xs">
            <button type="button" data-close-domicile class="min-h-[44px] px-gutter-md rounded border border-light-outline-variant font-label text-label-lg text-light-on-surface">Batal</button>
            <button type="submit" id="saveDomicileBtn" class="min-h-[44px] px-gutter-lg rounded bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-90">Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Pratinjau Dokumen Bukti -->
    <div id="statusDocModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-gutter-md bg-black/60" role="dialog" aria-modal="true" aria-labelledby="statusDocTitle">
      <div class="modal-panel bg-light-surface-container-lowest border border-light-outline-variant rounded-xl max-w-2xl w-full p-gutter-lg shadow-xl flex flex-col gap-gutter-md">
        <div class="flex items-center justify-between gap-gutter-sm">
          <h2 id="statusDocTitle" class="font-title text-title-md text-light-on-surface"><?= e((string) $member['document_original_name']) ?></h2>
          <button type="button" data-close-doc class="w-9 h-9 rounded flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container-low">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
          </button>
        </div>
        <div class="bg-light-surface-container-low rounded-lg p-gutter-md flex items-center justify-center max-h-[70vh] overflow-auto">
          <?php if (($member['document_mime'] ?? '') === 'application/pdf'): ?>
            <iframe src="<?= e($docUrl) ?>" class="w-full h-[60vh] rounded border border-light-outline-variant" title="Pratinjau Dokumen PDF"></iframe>
          <?php else: ?>
            <img src="<?= e($docUrl) ?>" alt="Dokumen Bukti KTM/KTP" class="max-h-[62vh] w-auto object-contain rounded">
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
