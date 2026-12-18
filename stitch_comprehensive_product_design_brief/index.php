<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Landing Page Web Dashboard — IPR-Y';
$activePage = 'dashboard';
$admin = current_admin();

$dbError = null;
$verifiedCount = 0;
$pendingCount = 0;
$activeKomisariatCount = 0;
$activeUniversityCount = 0;
$featuredMember = null;
$komisariatStats = [];
$topPending = null;
$topUniversities = [];

try {
    $pdo = db();

    $verifiedCount = (int) $pdo->query('SELECT COUNT(*) FROM members WHERE status = "VERIFIED"')->fetchColumn();
    $pendingCount  = (int) $pdo->query('SELECT COUNT(*) FROM members WHERE status = "PENDING"')->fetchColumn();

    $activeKomisariatCount = (int) $pdo->query(
        'SELECT COUNT(DISTINCT komisariat_id) FROM members WHERE status = "VERIFIED"'
    )->fetchColumn();

    $activeUniversityCount = (int) $pdo->query(
        'SELECT COUNT(DISTINCT university_name) FROM members WHERE status = "VERIFIED"'
    )->fetchColumn();

    // Featured Digital Member Card Showcase (prefer Raka Pratama or latest VERIFIED)
    $featStmt = $pdo->query(
        'SELECT m.*, k.name AS komisariat_name, u.short_name AS university_short, a.title AS verifier_title
         FROM members m
         INNER JOIN komisariat k ON k.id = m.komisariat_id
         LEFT JOIN universities u ON u.id = m.university_id
         LEFT JOIN admins a ON a.id = m.verified_by
         WHERE m.status = "VERIFIED"
         ORDER BY (m.nia = "IPRY-KPR-2025-0042") DESC, m.verified_at DESC, m.id DESC
         LIMIT 1'
    );
    $featuredMember = $featStmt->fetch() ?: null;

    // 12 Komisariat breakdown
    $komisariatStats = $pdo->query(
        'SELECT k.id, k.code, k.name, k.short_name, COUNT(m.id) AS active_count
         FROM komisariat k
         LEFT JOIN members m ON m.komisariat_id = k.id AND m.status = "VERIFIED"
         GROUP BY k.id, k.code, k.name, k.short_name
         ORDER BY active_count DESC, k.id ASC'
    )->fetchAll();

    // Top pending applicant for preview card
    $pendStmt = $pdo->query(
        'SELECT m.*, k.name AS komisariat_name, u.short_name AS university_short
         FROM members m
         INNER JOIN komisariat k ON k.id = m.komisariat_id
         LEFT JOIN universities u ON u.id = m.university_id
         WHERE m.status = "PENDING"
         ORDER BY m.submitted_at DESC, m.id DESC
         LIMIT 1'
    );
    $topPending = $pendStmt->fetch() ?: null;

    // Top 5 Perguruan Tinggi di DIY
    $topUniversities = $pdo->query(
        'SELECT m.university_name, COALESCE(u.short_name, "") AS short_name, COUNT(m.id) AS total
         FROM members m
         LEFT JOIN universities u ON u.id = m.university_id
         WHERE m.status = "VERIFIED"
         GROUP BY m.university_name, u.short_name
         ORDER BY total DESC, m.university_name ASC
         LIMIT 5'
    )->fetchAll();
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$maxKomisariatCount = 1;
foreach ($komisariatStats as $row) {
    if ((int) $row['active_count'] > $maxKomisariatCount) {
        $maxKomisariatCount = (int) $row['active_count'];
    }
}

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/navbar.php';
?>

<main id="top" class="flex-1 max-w-7xl w-full mx-auto px-page-margin py-gutter-xl flex flex-col gap-section">

  <?php if ($dbError !== null): ?>
    <div role="alert" class="bg-light-error-container text-light-on-error-container border border-light-error/30 rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
      <div class="flex items-center gap-gutter-sm font-title text-title-md">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">database</span>
        <span>Database Belum Terhubung</span>
      </div>
      <p class="text-body-md"><?= e($dbError) ?></p>
      <p class="text-label-sm">Silakan jalankan MySQL di XAMPP, buat database <code class="font-mono">ipry_riau</code>, lalu import file <code class="font-mono">database/database.sql</code> melalui phpMyAdmin.</p>
    </div>
  <?php endif; ?>

  <!-- Hero Section + Digital NIA Card -->
  <section id="ringkasan" class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-center">
    <div class="lg:col-span-7 flex flex-col items-start gap-gutter-md">
      <span role="status" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-success-container text-on-success-container font-label">
        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">verified</span>
        <span class="text-label-sm">DATABASE TERPUSAT · REAL-TIME</span>
      </span>

      <h1 class="font-display text-display-lg-mobile lg:text-display-lg text-light-on-surface text-balance">
        Satu Pintu Data Mahasiswa Riau di Yogyakarta.
      </h1>

      <p class="text-body-lg text-light-on-surface-variant max-w-prose text-pretty">
        Pendaftaran anggota mandiri melalui portal web &amp; Telegram Bot tanpa instal aplikasi baru, dilengkapi verifikasi pengurus di bawah 24 jam dan rekap statistik 12 komisariat untuk pelaporan Pemprov Riau.
      </p>

      <div class="flex flex-wrap items-center gap-gutter-md pt-gutter-xs">
        <a href="<?= e(url('daftar.php')) ?>" class="inline-flex items-center justify-center gap-gutter-sm min-h-[44px] px-gutter-lg py-gutter-sm rounded bg-light-primary text-light-on-primary font-label hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:ring-offset-2 transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">how_to_reg</span>
          <span class="text-label-lg">Daftar Anggota Sekarang</span>
        </a>

        <a href="<?= e(url('export.php')) ?>" class="inline-flex items-center justify-center gap-gutter-sm min-h-[44px] px-gutter-lg py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface font-label hover:bg-light-surface-container-low focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:ring-offset-2 transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
          <span class="text-label-lg">Ekspor CSV Pengurus</span>
        </a>
      </div>
    </div>

    <!-- Digital Member Card Showcase -->
    <div class="lg:col-span-5">
      <?php if ($featuredMember !== null): ?>
        <?php
          $univLabel = $featuredMember['university_short'] ?: $featuredMember['university_name'];
          $verTitle = $featuredMember['verifier_title'] ?: 'Pengurus';
          $verDate = format_wib((string) $featuredMember['verified_at'], false);
        ?>
        <a href="<?= e(url('status.php?q=' . urlencode((string) $featuredMember['nia']))) ?>" class="block group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary rounded-xl">
          <div class="bg-light-primary text-light-on-primary rounded-xl p-gutter-lg shadow-lg border border-light-outline-variant flex flex-col gap-gutter-lg group-hover:opacity-95 transition-opacity">
            <div class="flex items-start justify-between gap-gutter-md">
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-label text-label-sm opacity-85">KARTU ANGGOTA DIGITAL · IPR-Y</span>
                <span class="font-mono text-mono-md tracking-wide"><?= e((string) $featuredMember['nia']) ?></span>
              </div>
              <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-warning-container text-on-warning-container font-label">
                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">verified</span>
                <span class="text-label-sm">VERIFIED</span>
              </span>
            </div>

            <div class="flex flex-col gap-gutter-xs">
              <span class="font-headline text-headline-md"><?= e((string) $featuredMember['full_name']) ?></span>
              <span class="text-body-md opacity-90">Komisariat <?= e((string) $featuredMember['komisariat_name']) ?></span>
            </div>

            <div class="grid grid-cols-2 gap-gutter-md pt-gutter-md border-t border-light-on-primary/20">
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-label text-label-sm opacity-75">Perguruan Tinggi</span>
                <span class="font-label text-label-lg"><?= e((string) $featuredMember['degree']) ?> · <?= e((string) $univLabel) ?> (<?= e((string) $featuredMember['cohort_year']) ?>)</span>
              </div>
              <div class="flex flex-col gap-gutter-xs">
                <span class="font-label text-label-sm opacity-75">Diverifikasi Oleh</span>
                <span class="font-label text-label-lg"><?= e((string) $verTitle) ?> · <?= e($verDate) ?></span>
              </div>
            </div>
          </div>
        </a>
      <?php else: ?>
        <div class="bg-light-primary text-light-on-primary rounded-xl p-gutter-lg shadow-lg border border-light-outline-variant flex flex-col gap-gutter-md">
          <span class="font-label text-label-sm opacity-85">KARTU ANGGOTA DIGITAL · IPR-Y</span>
          <p class="font-headline text-headline-md">Belum ada anggota terverifikasi</p>
          <p class="text-body-md opacity-90">Daftarkan anggota pertama dan lakukan verifikasi untuk menerbitkan NIA resmi.</p>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- KPI Summary Strip -->
  <section aria-label="Ringkasan statistik utama" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter-md items-stretch">
    <article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col justify-between gap-gutter-sm h-full">
      <header class="flex items-center justify-between gap-gutter-sm">
        <h2 class="font-label text-label-sm text-light-on-surface-variant">Mahasiswa Aktif</h2>
        <span class="material-symbols-outlined text-[20px] text-success" aria-hidden="true">groups</span>
      </header>
      <div>
        <p class="font-headline text-headline-lg text-light-on-surface tabular-nums"><?= e((string) $verifiedCount) ?></p>
        <p class="text-body-md text-light-on-surface-variant mt-gutter-xs">Terverifikasi dengan NIA resmi</p>
      </div>
    </article>

    <article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col justify-between gap-gutter-sm h-full">
      <header class="flex items-center justify-between gap-gutter-sm">
        <h2 class="font-label text-label-sm text-light-on-surface-variant">Menunggu Verifikasi</h2>
        <span class="material-symbols-outlined text-[20px] text-warning" aria-hidden="true">schedule</span>
      </header>
      <div>
        <p class="font-headline text-headline-lg text-light-on-surface tabular-nums"><?= e((string) $pendingCount) ?></p>
        <p class="text-body-md text-light-on-surface-variant mt-gutter-xs">Target persetujuan &lt; 24 jam</p>
      </div>
    </article>

    <article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col justify-between gap-gutter-sm h-full">
      <header class="flex items-center justify-between gap-gutter-sm">
        <h2 class="font-label text-label-sm text-light-on-surface-variant">Komisariat Asal</h2>
        <span class="material-symbols-outlined text-[20px] text-light-primary" aria-hidden="true">map</span>
      </header>
      <div>
        <p class="font-headline text-headline-lg text-light-on-surface tabular-nums"><?= e((string) $activeKomisariatCount) ?> / 12</p>
        <p class="text-body-md text-light-on-surface-variant mt-gutter-xs">Kab/Kota Riau terdata aktif</p>
      </div>
    </article>

    <article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col justify-between gap-gutter-sm h-full">
      <header class="flex items-center justify-between gap-gutter-sm">
        <h2 class="font-label text-label-sm text-light-on-surface-variant">Perguruan Tinggi DIY</h2>
        <span class="material-symbols-outlined text-[20px] text-info" aria-hidden="true">school</span>
      </header>
      <div>
        <p class="font-headline text-headline-lg text-light-on-surface tabular-nums"><?= e((string) $activeUniversityCount) ?></p>
        <p class="text-body-md text-light-on-surface-variant mt-gutter-xs">Kampus negeri &amp; swasta di DIY</p>
      </div>
    </article>
  </section>

  <!-- Main Dashboard Workspace: 12 Komisariat Table + Verification & Top Kampus -->
  <section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">

    <!-- Left 7 Cols: Sebaran 12 Komisariat -->
    <div id="komisariat" class="lg:col-span-7 flex flex-col gap-gutter-md">
      <div class="flex items-center justify-between gap-gutter-md">
        <div>
          <h2 class="font-headline text-headline-md text-light-on-surface">Sebaran 12 Komisariat Kabupaten/Kota</h2>
          <p class="text-body-md text-light-on-surface-variant">Rekap langsung via perintah <span class="font-mono text-mono-md">/statistik</span> (real-time database).</p>
        </div>
        <span class="font-mono text-mono-md text-light-primary tabular-nums">Total: <?= e((string) $verifiedCount) ?></span>
      </div>

      <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-hidden">
        <table class="w-full text-left border-collapse">
          <thead class="bg-light-surface-container-low border-b border-light-outline-variant">
            <tr>
              <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant font-label">
                <span class="text-label-sm">Komisariat Kab/Kota</span>
              </th>
              <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant font-label">
                <span class="text-label-sm">Proporsi</span>
              </th>
              <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant font-label text-right">
                <span class="text-label-sm">Aktif</span>
              </th>
            </tr>
          </thead>
          <tbody class="divide-y divide-light-outline-variant">
            <?php if (empty($komisariatStats)): ?>
              <tr>
                <td colspan="3" class="px-gutter-md py-gutter-lg text-center text-body-md text-light-on-surface-variant">Data komisariat belum tersedia.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($komisariatStats as $k): ?>
                <?php
                  $cnt = (int) $k['active_count'];
                  $pct = $cnt > 0 ? max(6, (int) round(($cnt / $maxKomisariatCount) * 100)) : 0;
                ?>
                <tr class="hover:bg-light-surface-container-low transition-colors duration-state-change">
                  <td class="px-gutter-md py-gutter-sm text-light-on-surface">
                    <span class="text-body-md"><?= e((string) $k['name']) ?></span>
                  </td>
                  <td class="px-gutter-md py-gutter-sm w-32 sm:w-44">
                    <div class="w-full h-2 rounded-full bg-light-surface-container overflow-hidden">
                      <div class="h-2 rounded-full bg-light-primary transition-all" style="width: <?= $pct ?>%"></div>
                    </div>
                  </td>
                  <td class="px-gutter-md py-gutter-sm text-light-on-surface font-mono tabular-nums text-right">
                    <span class="text-mono-md"><?= e((string) $cnt) ?></span>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Right 5 Cols: Admin Verification Queue + Top Kampus -->
    <div class="lg:col-span-5 flex flex-col gap-gutter-lg">

      <!-- Admin Verification Card -->
      <div id="verifikasi" class="flex flex-col gap-gutter-md">
        <div class="flex items-center justify-between gap-gutter-sm">
          <h2 class="font-headline text-headline-md text-light-on-surface">Antrean Verifikasi Admin</h2>
          <span role="status" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-warning-container text-on-warning-container font-label">
            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">schedule</span>
            <span class="text-label-sm"><?= e((string) $pendingCount) ?> PENDING</span>
          </span>
        </div>

        <?php if ($topPending !== null): ?>
          <?php
            $pUniv = $topPending['university_short'] ?: $topPending['university_name'];
            $pNik = $admin !== null ? (string) $topPending['nik_nim'] : mask_nik((string) $topPending['nik_nim']);
            $pSize = format_bytes((int) $topPending['document_size']);
            $pAgo = time_ago_id((string) $topPending['submitted_at']);
          ?>
          <article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col justify-between gap-gutter-md">
            <header class="flex items-start justify-between gap-gutter-sm">
              <div>
                <h3 class="font-title text-title-md text-light-on-surface"><?= e((string) $topPending['full_name']) ?></h3>
                <p class="text-body-md text-light-on-surface-variant">
                  <?= e((string) $topPending['komisariat_name']) ?> · <?= e((string) $topPending['degree']) ?> <?= e((string) $topPending['study_program']) ?> <?= e((string) $pUniv) ?> (<?= e((string) $topPending['cohort_year']) ?>)
                </p>
              </div>
              <span class="font-mono text-mono-md text-light-on-surface-variant shrink-0"><?= e($pNik) ?></span>
            </header>

            <div class="bg-light-surface-container-low border border-light-outline-variant rounded p-gutter-md flex items-center justify-between gap-gutter-md">
              <div class="flex items-center gap-gutter-sm min-w-0">
                <span class="material-symbols-outlined text-[22px] text-light-primary shrink-0" aria-hidden="true">badge</span>
                <div class="flex flex-col min-w-0">
                  <span class="font-label text-label-sm text-light-on-surface truncate"><?= e((string) $topPending['document_original_name']) ?></span>
                  <span class="text-body-md text-light-on-surface-variant">Diunggah <?= e($pAgo) ?> · <?= e($pSize) ?></span>
                </div>
              </div>
              <a href="<?= e(url('verifikasi.php?id=' . (int) $topPending['id'])) ?>" class="font-label text-label-sm text-light-primary hover:underline shrink-0">
                Pratinjau
              </a>
            </div>

            <footer class="flex items-center gap-gutter-sm pt-gutter-sm border-t border-light-outline-variant">
              <a href="<?= e(url('verifikasi.php?id=' . (int) $topPending['id'])) ?>" class="flex-1 inline-flex items-center justify-center min-h-[44px] px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary font-label hover:opacity-90 transition-opacity duration-state-change">
                <span class="text-label-lg">Buka Antrean Verifikasi</span>
              </a>
              <a href="<?= e(url('verifikasi.php?id=' . (int) $topPending['id'] . '&focus=reject')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-gutter-md py-gutter-sm rounded bg-light-error-container text-light-on-error-container font-label hover:opacity-90 transition-opacity duration-state-change">
                <span class="text-label-lg">Tolak</span>
              </a>
            </footer>
          </article>
        <?php else: ?>
          <article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col items-center text-center gap-gutter-sm">
            <span class="material-symbols-outlined text-[32px] text-success" aria-hidden="true">task_alt</span>
            <h3 class="font-title text-title-md text-light-on-surface">Semua Antrean Sudah Diverifikasi</h3>
            <p class="text-body-md text-light-on-surface-variant">Saat ini tidak ada pendaftar berstatus PENDING.</p>
            <a href="<?= e(url('verifikasi.php')) ?>" class="inline-flex items-center justify-center min-h-[40px] px-gutter-md rounded border border-light-outline-variant font-label text-label-sm text-light-on-surface hover:bg-light-surface-container-low">
              Lihat Riwayat Verifikasi
            </a>
          </article>
        <?php endif; ?>
      </div>

      <!-- Top Kampus DIY -->
      <div id="kampus" class="flex flex-col gap-gutter-md">
        <h2 class="font-headline text-headline-md text-light-on-surface">Top Perguruan Tinggi di DIY</h2>
        <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-sm">
          <?php if (empty($topUniversities)): ?>
            <p class="text-body-md text-light-on-surface-variant text-center py-gutter-sm">Belum ada data kampus terverifikasi.</p>
          <?php else: ?>
            <?php $lastIdx = count($topUniversities) - 1; ?>
            <?php foreach ($topUniversities as $idx => $u): ?>
              <?php
                $displayName = $u['university_name'];
                if ($u['short_name'] !== '' && !str_contains($displayName, (string) $u['short_name'])) {
                    $displayName .= ' (' . $u['short_name'] . ')';
                }
              ?>
              <div class="flex items-center justify-between py-gutter-xs <?= $idx < $lastIdx ? 'border-b border-light-outline-variant' : '' ?>">
                <span class="text-body-md text-light-on-surface"><?= e($displayName) ?></span>
                <span class="font-mono text-mono-md text-light-primary tabular-nums"><?= e((string) $u['total']) ?></span>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </section>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
