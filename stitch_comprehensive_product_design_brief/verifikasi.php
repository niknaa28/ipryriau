<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$admin = require_admin();
$pageTitle = 'Antrean & Detail Verifikasi Admin — IPR-Y';
$activePage = 'verifikasi';
$pageScripts = ['assets/js/verifikasi.js'];

$statusFilter = strtoupper(trim((string) ($_GET['status'] ?? 'PENDING')));
if (!in_array($statusFilter, ['PENDING', 'VERIFIED', 'REJECTED'], true)) {
    $statusFilter = 'PENDING';
}
$searchQ = trim((string) ($_GET['q'] ?? ''));
$selectedId = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;
$focusReject = ($_GET['focus'] ?? '') === 'reject';

$pendingCount = 0;
$queueList = [];
$activeMember = null;
$lockInfo = ['locked_by_self' => false, 'locked_by_other' => false, 'locker_name' => ''];
$dbError = null;

try {
    $pdo = db();

    $pendingCount = (int) $pdo->query('SELECT COUNT(*) FROM members WHERE status = "PENDING"')->fetchColumn();

    // If an explicit ?id is passed without explicit ?status, match the member's actual status
    if ($selectedId > 0 && !isset($_GET['status'])) {
        $stCheck = $pdo->prepare('SELECT status FROM members WHERE id = :id LIMIT 1');
        $stCheck->execute([':id' => $selectedId]);
        $foundStatus = $stCheck->fetchColumn();
        if (is_string($foundStatus) && in_array($foundStatus, ['PENDING', 'VERIFIED', 'REJECTED'], true)) {
            $statusFilter = $foundStatus;
        }
    }

    $where = ['m.status = :status'];
    $params = [':status' => $statusFilter];
    if ($searchQ !== '') {
        $where[] = '(m.full_name LIKE :q1 OR m.nik_nim LIKE :q2 OR m.university_name LIKE :q3 OR COALESCE(m.nia, "") LIKE :q4)';
        $like = '%' . $searchQ . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
        $params[':q4'] = $like;
    }

    $listSql = 'SELECT m.id, m.nia, m.full_name, m.nik_nim, m.degree, m.cohort_year, m.submitted_at, m.verified_at,
                       k.short_name AS komisariat_short,
                       COALESCE(u.short_name, m.university_name) AS campus_short
                FROM members m
                INNER JOIN komisariat k ON k.id = m.komisariat_id
                LEFT JOIN universities u ON u.id = m.university_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY m.submitted_at DESC, m.id DESC
                LIMIT 100';
    $listStmt = $pdo->prepare($listSql);
    $listStmt->execute($params);
    $queueList = $listStmt->fetchAll();

    if ($selectedId === 0 && !empty($queueList)) {
        $selectedId = (int) $queueList[0]['id'];
    }

    if ($selectedId > 0) {
        $detailStmt = $pdo->prepare(
            'SELECT m.*, k.name AS komisariat_name, k.short_name AS komisariat_short,
                    u.short_name AS university_short,
                    va.full_name AS verifier_name, va.title AS verifier_title,
                    la.full_name AS locker_name
             FROM members m
             INNER JOIN komisariat k ON k.id = m.komisariat_id
             LEFT JOIN universities u ON u.id = m.university_id
             LEFT JOIN admins va ON va.id = m.verified_by
             LEFT JOIN admins la ON la.id = m.locked_by
             WHERE m.id = :id LIMIT 1'
        );
        $detailStmt->execute([':id' => $selectedId]);
        $activeMember = $detailStmt->fetch() ?: null;

        // Acquire optimistic lock if PENDING
        if ($activeMember !== null && $activeMember['status'] === 'PENDING') {
            $lockedByOther = $activeMember['locked_by'] !== null
                && (int) $activeMember['locked_by'] !== (int) $admin['id']
                && $activeMember['locked_at'] !== null
                && strtotime((string) $activeMember['locked_at']) > (time() - (LOCK_TIMEOUT_MINUTES * 60));

            if ($lockedByOther) {
                $lockInfo['locked_by_other'] = true;
                $lockInfo['locker_name'] = (string) ($activeMember['locker_name'] ?: 'Admin lain');
            } else {
                $lockUpd = $pdo->prepare('UPDATE members SET locked_by = :aid, locked_at = NOW() WHERE id = :id');
                $lockUpd->execute([':aid' => (int) $admin['id'], ':id' => $selectedId]);
                $lockInfo['locked_by_self'] = true;
            }
        }
    }
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/navbar.php';
?>

<main id="verifikasi" class="flex-1 max-w-7xl w-full mx-auto px-page-margin py-gutter-xl flex flex-col gap-gutter-lg">

  <!-- Page Header -->
  <section class="flex flex-wrap items-center justify-between gap-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <h1 class="font-headline text-headline-lg text-light-on-surface">
        Antrean Verifikasi Pendaftar
      </h1>
      <p class="text-body-md text-light-on-surface-variant">
        Periksa kesesuaian foto KTM/KTP dengan biodata sebelum menerbitkan Nomor Induk Anggota (NIA). Target SLA &lt; 24 jam.
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-gutter-sm">
      <span id="pendingCountBadge" role="status" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-warning-container text-on-warning-container font-label">
        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">schedule</span>
        <span class="text-label-sm"><?= e((string) $pendingCount) ?> MENUNGGU VERIFIKASI</span>
      </span>

      <span role="status" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-success-container text-on-success-container font-label">
        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">lock</span>
        <span class="text-label-sm">ADMIN: <?= e(strtoupper((string) $admin['full_name'])) ?> (<?= e(strtoupper((string) $admin['title'])) ?>)</span>
      </span>
    </div>
  </section>

  <?php if ($dbError !== null): ?>
    <div role="alert" class="bg-light-error-container text-light-on-error-container rounded-lg p-gutter-lg"><?= e($dbError) ?></div>
  <?php endif; ?>

  <!-- Two-Column Workspace: Queue List (4 cols) + Active Verification Detail (8 cols) -->
  <section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">

    <!-- Left 4 Cols: Queue List -->
    <aside aria-label="Daftar antrean pendaftar" class="lg:col-span-4 bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-md flex flex-col gap-gutter-md">
      <div class="flex items-center justify-between gap-gutter-sm">
        <h2 class="font-title text-title-md text-light-on-surface">Daftar Pendaftar</h2>
        <span class="font-mono text-mono-md text-light-primary tabular-nums"><?= e((string) count($queueList)) ?></span>
      </div>

      <!-- Status Filter Tabs -->
      <div class="grid grid-cols-3 gap-1 bg-light-surface-container-low p-1 rounded border border-light-outline-variant">
        <?php foreach (['PENDING' => 'Antrean', 'VERIFIED' => 'Aktif', 'REJECTED' => 'Ditolak'] as $tabKey => $tabLabel): ?>
          <a href="<?= e(url('verifikasi.php?status=' . $tabKey . ($searchQ !== '' ? '&q=' . urlencode($searchQ) : ''))) ?>" class="text-center py-1.5 rounded-sm font-label text-label-sm transition-colors <?= $statusFilter === $tabKey ? 'bg-light-primary text-light-on-primary' : 'text-light-on-surface-variant hover:text-light-on-surface' ?>">
            <?= e($tabLabel) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <!-- Search Box -->
      <form method="GET" action="<?= e(url('verifikasi.php')) ?>" class="flex items-center gap-gutter-xs">
        <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
        <input
          type="search"
          name="q"
          value="<?= e($searchQ) ?>"
          placeholder="Cari nama, NIK, kampus..."
          class="flex-1 min-h-[38px] px-gutter-sm py-1 rounded bg-light-surface-container-lowest border border-light-outline-variant text-body-md focus:outline-none focus:ring-2 focus:ring-light-primary"
        >
        <button type="submit" aria-label="Cari pendaftar" class="min-h-[38px] px-gutter-sm rounded border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container text-light-on-surface">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
        </button>
      </form>

      <!-- Queue Items -->
      <div class="flex flex-col gap-gutter-sm max-h-[540px] overflow-y-auto custom-scroll pr-1">
        <?php if (empty($queueList)): ?>
          <div class="py-gutter-xl text-center text-body-md text-light-on-surface-variant flex flex-col items-center gap-gutter-xs">
            <span class="material-symbols-outlined text-[28px] opacity-60" aria-hidden="true">inbox</span>
            <span>Tidak ada data pada tab <?= e($statusFilter) ?>.</span>
          </div>
        <?php else: ?>
          <?php foreach ($queueList as $item): ?>
            <?php
              $isSelected = ((int) $item['id'] === $selectedId);
              $itemTime = $statusFilter === 'PENDING'
                ? time_ago_id((string) $item['submitted_at'])
                : ($item['nia'] ?: format_wib((string) ($item['verified_at'] ?: $item['submitted_at']), false));
            ?>
            <a
              href="<?= e(url('verifikasi.php?status=' . $statusFilter . '&id=' . (int) $item['id'] . ($searchQ !== '' ? '&q=' . urlencode($searchQ) : ''))) ?>"
              class="w-full text-left rounded-md p-gutter-md flex flex-col gap-gutter-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary transition-colors duration-state-change <?= $isSelected ? 'bg-light-primary-container border-2 border-light-primary' : 'bg-light-surface-container-lowest border border-light-outline-variant hover:bg-light-surface-container-low' ?>"
            >
              <div class="flex items-center justify-between gap-gutter-sm">
                <span class="font-label text-label-lg <?= $isSelected ? 'text-light-on-primary-container' : 'text-light-on-surface' ?> truncate"><?= e((string) $item['full_name']) ?></span>
                <span class="font-mono text-mono-md <?= $isSelected ? 'text-light-primary' : 'text-light-on-surface-variant' ?> shrink-0"><?= e((string) $itemTime) ?></span>
              </div>
              <span class="text-body-md <?= $isSelected ? 'text-light-on-primary-container' : 'text-light-on-surface-variant' ?>">
                <?= e((string) $item['komisariat_short']) ?> · <?= e((string) $item['degree']) ?> <?= e((string) $item['campus_short']) ?>
              </span>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </aside>

    <!-- Right 8 Cols: Active Applicant Detail & Decision Bar -->
    <section aria-label="Detail verifikasi pendaftar" class="lg:col-span-8 bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg sm:p-gutter-xl flex flex-col gap-gutter-lg">

      <?php if ($activeMember === null): ?>
        <div class="py-gutter-xl text-center flex flex-col items-center gap-gutter-sm text-light-on-surface-variant">
          <span class="material-symbols-outlined text-[40px] opacity-60" aria-hidden="true">fact_check</span>
          <h2 class="font-headline text-headline-md text-light-on-surface">Pilih Pendaftar di Sebelah Kiri</h2>
          <p class="text-body-md max-w-md">
            Tidak ada pendaftar yang dipilih atau antrean pada filter <span class="font-mono text-mono-md"><?= e($statusFilter) ?></span> saat ini kosong.
          </p>
        </div>
      <?php else: ?>
        <?php
          $mStatus = (string) $activeMember['status'];
          $mUnivShort = $activeMember['university_short'] ?: $activeMember['university_name'];
          $docUrl = url('file.php?id=' . (int) $activeMember['id']);
          $docExt = strtoupper(pathinfo((string) $activeMember['document_original_name'], PATHINFO_EXTENSION) ?: 'IMG');
          $docSizeLabel = format_bytes((int) $activeMember['document_size']);
        ?>

        <!-- Detail Header + Optimistic Lock Status -->
        <header class="flex flex-wrap items-start justify-between gap-gutter-md pb-gutter-md border-b border-light-outline-variant">
          <div class="flex flex-col gap-gutter-xs">
            <div class="flex flex-wrap items-center gap-gutter-sm">
              <h2 class="font-headline text-headline-md text-light-on-surface"><?= e((string) $activeMember['full_name']) ?></h2>
              <?php if ($mStatus === 'PENDING'): ?>
                <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-warning-container text-on-warning-container font-label text-label-sm">PENDING</span>
              <?php elseif ($mStatus === 'VERIFIED'): ?>
                <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-success-container text-on-success-container font-label text-label-sm">VERIFIED · <?= e((string) $activeMember['nia']) ?></span>
              <?php else: ?>
                <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-light-error-container text-light-on-error-container font-label text-label-sm">REJECTED</span>
              <?php endif; ?>
            </div>
            <span class="text-body-md text-light-on-surface-variant">
              Diajukan <?= e(format_wib((string) $activeMember['submitted_at'])) ?> WIB
              <?= $activeMember['telegram_username'] ? ' · Telegram ' . e((string) $activeMember['telegram_username']) : '' ?>
            </span>
          </div>

          <?php if ($mStatus === 'PENDING'): ?>
            <?php if ($lockInfo['locked_by_other']): ?>
              <div class="bg-light-error-container text-light-on-error-container px-gutter-sm py-gutter-xs rounded-sm flex items-center gap-gutter-xs">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">lock_person</span>
                <span class="text-label-sm">Sedang ditinjau: <?= e($lockInfo['locker_name']) ?></span>
              </div>
            <?php else: ?>
              <div class="bg-info-container text-on-info-container px-gutter-sm py-gutter-xs rounded-sm flex items-center gap-gutter-xs">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                <span class="text-label-sm">Terkunci untuk Anda (anti-dobel klik)</span>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        </header>

        <!-- Evidence First + Key Identity 2-Col Split -->
        <div class="grid grid-cols-1 md:grid-cols-12 gap-gutter-lg items-start">

          <!-- Left 6 Cols: Evidence Document Preview -->
          <div class="md:col-span-6 flex flex-col gap-gutter-sm">
            <div class="flex items-center justify-between gap-gutter-sm">
              <span class="font-label text-label-sm text-light-on-surface-variant">BUKTI IDENTITAS (KTM / KTP)</span>
              <span class="font-mono text-mono-md text-light-on-surface-variant"><?= e($docSizeLabel) ?> · <?= e($docExt) ?></span>
            </div>

            <div class="bg-light-surface-container-low border border-light-outline-variant rounded-lg p-gutter-md flex flex-col gap-gutter-md">
              <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden flex items-center justify-center min-h-[210px]">
                <?php if (($activeMember['document_mime'] ?? '') === 'application/pdf'): ?>
                  <div class="p-gutter-lg flex flex-col items-center gap-gutter-sm text-center">
                    <span class="material-symbols-outlined text-[48px] text-light-primary" aria-hidden="true">picture_as_pdf</span>
                    <span class="font-label text-label-lg text-light-on-surface">Dokumen PDF Terlampir</span>
                    <a href="<?= e($docUrl) ?>" target="_blank" class="font-label text-label-sm text-light-primary hover:underline">Buka PDF di Tab Baru</a>
                  </div>
                <?php else: ?>
                  <img src="<?= e($docUrl) ?>" alt="Bukti KTM/KTP <?= e((string) $activeMember['full_name']) ?>" class="w-full max-h-[260px] object-contain">
                <?php endif; ?>
              </div>

              <div class="flex items-center justify-between gap-gutter-sm">
                <span class="text-label-sm text-light-on-surface-variant truncate"><?= e((string) $activeMember['document_original_name']) ?></span>
                <button type="button" id="openLightboxBtn" class="inline-flex items-center gap-gutter-xs text-light-primary font-label hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary rounded shrink-0">
                  <span class="material-symbols-outlined text-[16px]" aria-hidden="true">zoom_in</span>
                  <span class="text-label-sm">Perbesar Foto</span>
                </button>
              </div>
            </div>
          </div>

          <!-- Right 6 Cols: Key Identity Block -->
          <div class="md:col-span-6 flex flex-col gap-gutter-sm">
            <span class="font-label text-label-sm text-light-on-surface-variant">BIODATA PENDAFTAR</span>

            <dl class="bg-light-surface-container-low border border-light-outline-variant rounded-lg p-gutter-md flex flex-col gap-gutter-sm">
              <div class="flex items-center justify-between gap-gutter-sm pb-gutter-xs border-b border-light-outline-variant">
                <dt class="text-label-sm text-light-on-surface-variant">NIK (Cek Duplikasi)</dt>
                <dd class="font-mono text-mono-md text-light-on-surface"><?= e((string) $activeMember['nik_nim']) ?></dd>
              </div>
              <div class="flex items-center justify-between gap-gutter-sm pb-gutter-xs border-b border-light-outline-variant">
                <dt class="text-label-sm text-light-on-surface-variant">Komisariat Asal</dt>
                <dd class="font-label text-label-lg text-light-on-surface"><?= e((string) $activeMember['komisariat_name']) ?></dd>
              </div>
              <div class="flex items-center justify-between gap-gutter-sm pb-gutter-xs border-b border-light-outline-variant">
                <dt class="text-label-sm text-light-on-surface-variant">Perguruan Tinggi</dt>
                <dd class="text-body-md text-light-on-surface text-right"><?= e((string) $mUnivShort) ?> · <?= e((string) $activeMember['degree']) ?> (<?= e((string) $activeMember['cohort_year']) ?>)</dd>
              </div>
              <div class="flex items-center justify-between gap-gutter-sm pb-gutter-xs border-b border-light-outline-variant">
                <dt class="text-label-sm text-light-on-surface-variant">Program Studi</dt>
                <dd class="text-body-md text-light-on-surface text-right"><?= e((string) $activeMember['study_program']) ?></dd>
              </div>
              <div class="flex items-center justify-between gap-gutter-sm pb-gutter-xs border-b border-light-outline-variant">
                <dt class="text-label-sm text-light-on-surface-variant">WhatsApp Aktif</dt>
                <dd class="font-mono text-mono-md text-light-primary"><?= e((string) $activeMember['whatsapp']) ?></dd>
              </div>
              <div class="flex flex-col gap-gutter-xs">
                <dt class="text-label-sm text-light-on-surface-variant">Domisili di DIY</dt>
                <dd class="text-body-md text-light-on-surface"><?= e((string) $activeMember['domicile_address']) ?></dd>
              </div>
            </dl>
          </div>

        </div>

        <!-- Decision Bar -->
        <?php if ($mStatus === 'PENDING'): ?>
          <footer id="decisionFooter" data-member-id="<?= e((string) $activeMember['id']) ?>" class="pt-gutter-md border-t border-light-outline-variant flex flex-col gap-gutter-md">
            <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
              <span class="text-label-sm text-light-on-surface-variant">Alasan penolakan (wajib jika menolak):</span>
              <div class="flex flex-wrap items-center gap-gutter-xs">
                <button type="button" data-reason-chip="Foto KTM buram dan NIM tidak terbaca jelas" class="px-gutter-sm py-gutter-xs rounded-sm bg-light-surface-container-low border border-light-outline-variant text-light-on-surface-variant hover:border-light-primary text-label-sm">
                  Foto KTM buram
                </button>
                <button type="button" data-reason-chip="Dokumen bukan KTP Riau atau KTM aktif di DIY" class="px-gutter-sm py-gutter-xs rounded-sm bg-light-surface-container-low border border-light-outline-variant text-light-on-surface-variant hover:border-light-primary text-label-sm">
                  Bukan KTP/KTM Riau
                </button>
                <button type="button" data-reason-chip="Biodata tidak sesuai dengan dokumen lampiran" class="px-gutter-sm py-gutter-xs rounded-sm bg-light-surface-container-low border border-light-outline-variant text-light-on-surface-variant hover:border-light-primary text-label-sm">
                  Data tidak sesuai
                </button>
              </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-gutter-md">
              <input
                type="text"
                id="rejectionReasonInput"
                aria-label="Catatan alasan penolakan"
                <?= $focusReject ? 'autofocus' : '' ?>
                placeholder="Tulis alasan penolakan jika dokumen tidak sesuai..."
                class="flex-1 min-w-[240px] min-h-[44px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-body-md text-light-on-surface focus:outline-none focus:ring-2 focus:ring-light-primary focus:border-light-primary"
              >

              <div class="flex flex-wrap items-center gap-gutter-sm">
                <button type="button" id="rejectApplicantBtn" <?= $lockInfo['locked_by_other'] ? 'disabled' : '' ?> class="inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-lg py-gutter-sm rounded bg-light-error-container text-light-on-error-container font-label hover:opacity-90 disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-error transition-opacity duration-state-change">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
                  <span class="text-label-lg">Tolak Pendaftar</span>
                </button>

                <button type="button" id="approveApplicantBtn" <?= $lockInfo['locked_by_other'] ? 'disabled' : '' ?> class="inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-xl py-gutter-sm rounded bg-light-primary text-light-on-primary font-label hover:opacity-90 disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:ring-offset-2 transition-opacity duration-state-change">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>
                  <span class="text-label-lg">Setujui &amp; Terbitkan NIA</span>
                </button>
              </div>
            </div>
          </footer>
        <?php elseif ($mStatus === 'VERIFIED'): ?>
          <footer class="pt-gutter-md border-t border-light-outline-variant flex flex-wrap items-center justify-between gap-gutter-md">
            <div class="text-body-md text-light-on-surface-variant">
              Diverifikasi oleh <strong><?= e((string) ($activeMember['verifier_name'] ?: 'Pengurus')) ?></strong> pada <?= e(format_wib((string) $activeMember['verified_at'])) ?> WIB.
            </div>
            <a href="<?= e(url('status.php?q=' . urlencode((string) $activeMember['nia']))) ?>" class="inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-lg rounded bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-90">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">badge</span>
              <span>Lihat Kartu NIA Digital</span>
            </a>
          </footer>
        <?php else: ?>
          <footer class="pt-gutter-md border-t border-light-outline-variant flex flex-wrap items-center justify-between gap-gutter-md">
            <div class="text-body-md text-light-on-error-container bg-light-error-container px-gutter-md py-gutter-sm rounded flex-1">
              <strong>Alasan Ditolak:</strong> <?= e((string) $activeMember['rejection_reason']) ?>
            </div>
            <button type="button" id="deleteRejectedBtn" data-member-id="<?= e((string) $activeMember['id']) ?>" class="inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-lg rounded bg-light-error text-light-on-error font-label text-label-lg hover:opacity-90">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
              <span>Hapus Arsip</span>
            </button>
          </footer>
        <?php endif; ?>

        <!-- Lightbox Modal for Evidence Photo -->
        <div id="evidenceLightbox" class="hidden fixed inset-0 z-50 flex items-center justify-center p-gutter-md bg-black/75" role="dialog" aria-modal="true" aria-labelledby="lightboxTitle">
          <div class="modal-panel bg-light-surface-container-lowest border border-light-outline-variant rounded-xl max-w-3xl w-full p-gutter-lg shadow-2xl flex flex-col gap-gutter-md">
            <div class="flex items-center justify-between gap-gutter-sm">
              <h3 id="lightboxTitle" class="font-title text-title-md text-light-on-surface">Perbesar Bukti Identitas · <?= e((string) $activeMember['document_original_name']) ?></h3>
              <button type="button" id="closeLightboxBtn" class="w-9 h-9 rounded flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container-low">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
              </button>
            </div>
            <div class="bg-light-surface-container-low rounded-lg p-gutter-md flex items-center justify-center max-h-[75vh] overflow-auto">
              <?php if (($activeMember['document_mime'] ?? '') === 'application/pdf'): ?>
                <iframe src="<?= e($docUrl) ?>" class="w-full h-[65vh] rounded" title="Dokumen PDF"></iframe>
              <?php else: ?>
                <img src="<?= e($docUrl) ?>" alt="Perbesaran dokumen bukti" class="max-h-[68vh] w-auto object-contain rounded">
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>

    </section>
  </section>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
