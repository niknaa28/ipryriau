<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$admin = require_admin();
$pageTitle = 'Ekspor Database CSV (/export) — IPR-Y';
$activePage = 'export';
$pageScripts = ['assets/js/export.js'];

$komisariatId = isset($_GET['komisariat_id']) && ctype_digit((string) $_GET['komisariat_id']) ? (int) $_GET['komisariat_id'] : 0;
$cohortYear = isset($_GET['cohort_year']) && ctype_digit((string) $_GET['cohort_year']) ? (int) $_GET['cohort_year'] : 0;
$page = isset($_GET['page']) && ctype_digit((string) $_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$perPage = 6;

$komisariatList = [];
$cohortYears = [];
$totalVerified = 0;
$previewRows = [];
$exportHistory = [];
$botUsername = 'ipry_pendataan_bot';
$botTokenSet = false;
$adminChatId = '';
$dbError = null;

try {
    $pdo = db();

    $komisariatList = $pdo->query('SELECT id, short_name FROM komisariat ORDER BY short_name ASC')->fetchAll();
    $cohortYears = $pdo->query('SELECT DISTINCT cohort_year FROM members WHERE status = "VERIFIED" ORDER BY cohort_year DESC')->fetchAll(PDO::FETCH_COLUMN);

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
    $whereSql = implode(' AND ', $where);

    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM members m WHERE $whereSql");
    $cntStmt->execute($params);
    $totalVerified = (int) $cntStmt->fetchColumn();

    $totalPages = max(1, (int) ceil($totalVerified / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $prevStmt = $pdo->prepare(
        "SELECT m.nia, m.full_name, m.cohort_year, k.short_name AS komisariat_short,
                COALESCE(u.short_name, m.university_name) AS campus_short
         FROM members m
         INNER JOIN komisariat k ON k.id = m.komisariat_id
         LEFT JOIN universities u ON u.id = m.university_id
         WHERE $whereSql
         ORDER BY m.verified_at DESC, m.id DESC
         LIMIT :lim OFFSET :off"
    );
    foreach ($params as $k => $v) {
        $prevStmt->bindValue($k, $v, PDO::PARAM_INT);
    }
    $prevStmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
    $prevStmt->bindValue(':off', $offset, PDO::PARAM_INT);
    $prevStmt->execute();
    $previewRows = $prevStmt->fetchAll();

    $exportHistory = $pdo->query(
        'SELECT e.export_type, e.record_count, e.filename, e.created_at, a.full_name AS admin_name
         FROM export_logs e
         INNER JOIN admins a ON a.id = e.admin_id
         ORDER BY e.created_at DESC, e.id DESC
         LIMIT 5'
    )->fetchAll();

    $botUsername = get_setting($pdo, 'telegram_bot_username', 'ipry_pendataan_bot');
    $botTokenSet = get_setting($pdo, 'telegram_bot_token', '') !== '';
    $adminChatId = get_setting($pdo, 'telegram_admin_chat_id', '');
} catch (Throwable $e) {
    $dbError = $e->getMessage();
    $totalPages = 1;
}

$filename = 'database_ipry_' . date('Ymd') . '.csv';
$downloadUrl = url('actions/export_csv.php?komisariat_id=' . $komisariatId . '&cohort_year=' . $cohortYear);

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/navbar.php';
?>

<main id="top" class="flex-1 max-w-7xl w-full mx-auto px-page-margin py-gutter-xl flex flex-col gap-gutter-xl">

  <!-- Page Header -->
  <section class="flex flex-wrap items-center justify-between gap-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <h1 class="font-headline text-headline-lg text-light-on-surface">
        Ekspor Database Anggota
      </h1>
      <p class="text-body-md text-light-on-surface-variant">
        Unduh arsip anggota resmi berstatus <span class="font-mono text-mono-md">VERIFIED</span> dalam format CSV untuk laporan kelembagaan dan Pemprov Riau (<span class="font-mono text-mono-md">/export</span>).
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-gutter-sm">
      <span role="status" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-success-container text-on-success-container font-label">
        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">admin_panel_settings</span>
        <span class="text-label-sm">KHUSUS ADMIN · <?= e(strtoupper((string) $admin['full_name'])) ?> (<?= e(strtoupper((string) $admin['title'])) ?>)</span>
      </span>
      <button type="button" id="openTgSettingsBtn" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface font-label text-label-sm hover:bg-light-surface-container-low">
        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">tune</span>
        <span>Pengaturan Bot</span>
      </button>
    </div>
  </section>

  <?php if ($dbError !== null): ?>
    <div role="alert" class="bg-light-error-container text-light-on-error-container rounded-lg p-gutter-lg"><?= e($dbError) ?></div>
  <?php endif; ?>

  <!-- Filter Bar -->
  <form method="GET" action="<?= e(url('export.php')) ?>" class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-md flex flex-wrap items-end gap-gutter-md">
    <div class="flex flex-col gap-gutter-xs min-w-[200px] flex-1">
      <label for="filterKomisariat" class="font-label text-label-sm text-light-on-surface-variant">Filter Komisariat Asal</label>
      <select id="filterKomisariat" name="komisariat_id" class="min-h-[42px] px-gutter-md rounded border border-light-outline-variant text-body-md bg-light-surface-container-lowest">
        <option value="0">Semua 12 Komisariat</option>
        <?php foreach ($komisariatList as $k): ?>
          <option value="<?= e((string) $k['id']) ?>" <?= $komisariatId === (int) $k['id'] ? 'selected' : '' ?>><?= e((string) $k['short_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="flex flex-col gap-gutter-xs min-w-[160px]">
      <label for="filterYear" class="font-label text-label-sm text-light-on-surface-variant">Filter Angkatan</label>
      <select id="filterYear" name="cohort_year" class="min-h-[42px] px-gutter-md rounded border border-light-outline-variant font-mono text-mono-md bg-light-surface-container-lowest">
        <option value="0">Semua Angkatan</option>
        <?php foreach ($cohortYears as $yr): ?>
          <option value="<?= e((string) $yr) ?>" <?= $cohortYear === (int) $yr ? 'selected' : '' ?>><?= e((string) $yr) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="flex items-center gap-gutter-sm">
      <button type="submit" class="min-h-[42px] px-gutter-lg rounded bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-90">
        Terapkan Filter
      </button>
      <?php if ($komisariatId > 0 || $cohortYear > 0): ?>
        <a href="<?= e(url('export.php')) ?>" class="inline-flex items-center min-h-[42px] px-gutter-md rounded border border-light-outline-variant font-label text-label-lg text-light-on-surface hover:bg-light-surface-container-low">
          Reset
        </a>
      <?php endif; ?>
    </div>
  </form>

  <!-- Main Two-Column Export Layout -->
  <section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-start">

    <!-- Left 5 Cols: Export File Card & Actions -->
    <div class="lg:col-span-5 flex flex-col gap-gutter-lg">
      <article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl flex flex-col gap-gutter-lg">
        <header class="flex items-start justify-between gap-gutter-md pb-gutter-md border-b border-light-outline-variant">
          <div class="flex items-center gap-gutter-md">
            <div class="w-12 h-12 rounded-md bg-light-primary-container text-light-on-primary-container flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-[24px]" aria-hidden="true">table_view</span>
            </div>
            <div class="flex flex-col gap-gutter-xs">
              <span class="font-mono text-mono-md text-light-on-surface"><?= e($filename) ?></span>
              <span class="text-label-sm text-light-on-surface-variant">UTF-8 CSV · Siap diolah Excel / Sheets</span>
            </div>
          </div>
        </header>

        <dl class="flex flex-col gap-gutter-sm">
          <div class="flex items-center justify-between gap-gutter-sm pb-gutter-sm border-b border-light-outline-variant">
            <dt class="text-label-sm text-light-on-surface-variant">Cakupan Data</dt>
            <dd class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-success-container text-on-success-container font-label">
              <span class="text-label-sm">Hanya VERIFIED</span>
            </dd>
          </div>
          <div class="flex items-center justify-between gap-gutter-sm pb-gutter-sm border-b border-light-outline-variant">
            <dt class="text-label-sm text-light-on-surface-variant">Jumlah Baris</dt>
            <dd class="font-mono text-mono-md text-light-primary tabular-nums"><?= e((string) $totalVerified) ?> Anggota</dd>
          </div>
          <div class="flex items-center justify-between gap-gutter-sm pb-gutter-sm border-b border-light-outline-variant">
            <dt class="text-label-sm text-light-on-surface-variant">Waktu Pembuatan</dt>
            <dd class="font-mono text-mono-md text-light-on-surface"><?= e(format_wib(date('Y-m-d H:i:s'))) ?> WIB</dd>
          </div>
          <div class="flex flex-col gap-gutter-xs">
            <dt class="text-label-sm text-light-on-surface-variant">Kolom Tersedia</dt>
            <dd class="text-body-md text-light-on-surface">NIA, Nama Lengkap, NIK/NIM, Komisariat Asal, Perguruan Tinggi, Jenjang, Program Studi, Angkatan, No. WA, Telegram, Domisili DIY, Tanggal Verifikasi</dd>
          </div>
        </dl>

        <footer class="flex flex-col gap-gutter-sm pt-gutter-sm border-t border-light-outline-variant">
          <a href="<?= e($downloadUrl) ?>" class="w-full inline-flex items-center justify-center gap-gutter-sm min-h-[44px] px-gutter-lg py-gutter-sm rounded bg-light-primary text-light-on-primary font-label hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:ring-offset-2 transition-colors duration-state-change">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
            <span class="text-label-lg">Unduh File CSV (<?= e((string) $totalVerified) ?> Baris)</span>
          </a>

          <button type="button" id="sendTelegramExportBtn" data-komisariat="<?= e((string) $komisariatId) ?>" data-year="<?= e((string) $cohortYear) ?>" class="w-full inline-flex items-center justify-center gap-gutter-sm min-h-[44px] px-gutter-lg py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface font-label hover:bg-light-surface-container-low focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary transition-colors duration-state-change">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span>
            <span class="text-label-lg">Kirim ke Chat Admin Telegram</span>
          </button>
        </footer>
      </article>
    </div>

    <!-- Right 7 Cols: CSV Data Preview Table -->
    <div class="lg:col-span-7 flex flex-col gap-gutter-md">
      <div class="flex items-center justify-between gap-gutter-md">
        <h2 class="font-headline text-headline-md text-light-on-surface">Pratinjau Isi File CSV</h2>
        <span class="text-label-sm text-light-on-surface-variant">
          Menampilkan <?= e((string) count($previewRows)) ?> dari <?= e((string) $totalVerified) ?> baris terverifikasi
        </span>
      </div>

      <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead class="bg-light-surface-container-low border-b border-light-outline-variant">
              <tr>
                <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant font-label">
                  <span class="text-label-sm">NIA</span>
                </th>
                <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant font-label">
                  <span class="text-label-sm">Nama Lengkap</span>
                </th>
                <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant font-label">
                  <span class="text-label-sm">Komisariat</span>
                </th>
                <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant font-label text-right">
                  <span class="text-label-sm">Kampus</span>
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-light-outline-variant">
              <?php if (empty($previewRows)): ?>
                <tr>
                  <td colspan="4" class="px-gutter-md py-gutter-xl text-center text-body-md text-light-on-surface-variant">
                    Tidak ada data anggota terverifikasi untuk filter yang dipilih.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($previewRows as $row): ?>
                  <tr class="hover:bg-light-surface-container-low transition-colors duration-state-change">
                    <td class="px-gutter-md py-gutter-sm font-mono text-light-primary whitespace-nowrap">
                      <a href="<?= e(url('status.php?q=' . urlencode((string) $row['nia']))) ?>" class="text-mono-md hover:underline"><?= e((string) $row['nia']) ?></a>
                    </td>
                    <td class="px-gutter-md py-gutter-sm text-light-on-surface">
                      <span class="text-body-md"><?= e((string) $row['full_name']) ?></span>
                    </td>
                    <td class="px-gutter-md py-gutter-sm text-light-on-surface-variant">
                      <span class="text-body-md"><?= e((string) $row['komisariat_short']) ?></span>
                    </td>
                    <td class="px-gutter-md py-gutter-sm text-light-on-surface text-right whitespace-nowrap">
                      <span class="text-body-md"><?= e((string) $row['campus_short']) ?> (<?= e((string) $row['cohort_year']) ?>)</span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Pagination -->
      <?php if ($totalPages > 1): ?>
        <div class="flex items-center justify-between gap-gutter-sm">
          <span class="text-label-sm text-light-on-surface-variant">Halaman <?= $page ?> dari <?= $totalPages ?></span>
          <div class="flex items-center gap-gutter-xs">
            <?php if ($page > 1): ?>
              <a href="<?= e(url('export.php?komisariat_id=' . $komisariatId . '&cohort_year=' . $cohortYear . '&page=' . ($page - 1))) ?>" class="px-gutter-md py-1.5 rounded border border-light-outline-variant bg-light-surface-container-lowest text-label-sm font-label hover:bg-light-surface-container-low">Sebelumnya</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
              <a href="<?= e(url('export.php?komisariat_id=' . $komisariatId . '&cohort_year=' . $cohortYear . '&page=' . ($page + 1))) ?>" class="px-gutter-md py-1.5 rounded border border-light-outline-variant bg-light-surface-container-lowest text-label-sm font-label hover:bg-light-surface-container-low">Berikutnya</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="bg-light-surface-container-low border border-light-outline-variant rounded-lg p-gutter-md flex items-center gap-gutter-sm text-light-on-surface-variant">
        <span class="material-symbols-outlined text-[18px] text-light-primary shrink-0" aria-hidden="true">verified_user</span>
        <span class="text-label-sm">Pendaftar berstatus PENDING dan REJECTED otomatis dikecualikan dari ekspor untuk menjaga akurasi database.</span>
      </div>

      <?php if (!empty($exportHistory)): ?>
        <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-md flex flex-col gap-gutter-sm">
          <h3 class="font-title text-title-md text-light-on-surface">Riwayat Ekspor Terakhir</h3>
          <ul class="flex flex-col gap-gutter-xs text-label-sm text-light-on-surface-variant">
            <?php foreach ($exportHistory as $eh): ?>
              <li class="flex items-center justify-between gap-gutter-sm">
                <span><?= e((string) $eh['filename']) ?> (<?= e((string) $eh['record_count']) ?> baris · <?= e((string) $eh['admin_name']) ?>)</span>
                <span class="font-mono"><?= e(format_wib((string) $eh['created_at'])) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </div>

  </section>

  <!-- Modal Pengaturan Bot Telegram -->
  <div id="tgSettingsModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-gutter-md bg-black/50" role="dialog" aria-modal="true" aria-labelledby="tgSettingsTitle">
    <div class="modal-panel bg-light-surface-container-lowest border border-light-outline-variant rounded-xl max-w-md w-full p-gutter-xl shadow-xl flex flex-col gap-gutter-md">
      <div class="flex items-center justify-between gap-gutter-sm">
        <h2 id="tgSettingsTitle" class="font-headline text-headline-md text-light-on-surface">Pengaturan Bot Telegram</h2>
        <button type="button" data-close-tg-settings class="w-9 h-9 rounded flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container-low">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
        </button>
      </div>
      <form id="tgSettingsForm" class="flex flex-col gap-gutter-md">
        <div class="flex flex-col gap-gutter-xs">
          <label for="tgBotUsername" class="font-label text-label-lg text-light-on-surface">Username Bot</label>
          <input type="text" id="tgBotUsername" name="telegram_bot_username" value="<?= e($botUsername) ?>" class="min-h-[42px] px-gutter-md rounded border border-light-outline-variant font-mono text-mono-md">
        </div>
        <div class="flex flex-col gap-gutter-xs">
          <label for="tgBotToken" class="font-label text-label-lg text-light-on-surface">Bot Token (dari @BotFather)</label>
          <input type="password" id="tgBotToken" name="telegram_bot_token" placeholder="<?= $botTokenSet ? '•••••••• (tersimpan, isi untuk mengganti)' : '123456789:ABC...' ?>" class="min-h-[42px] px-gutter-md rounded border border-light-outline-variant font-mono text-mono-md">
        </div>
        <div class="flex flex-col gap-gutter-xs">
          <label for="tgAdminChatId" class="font-label text-label-lg text-light-on-surface">Admin Chat / Group ID</label>
          <input type="text" id="tgAdminChatId" name="telegram_admin_chat_id" value="<?= e($adminChatId) ?>" placeholder="-1001234567890" class="min-h-[42px] px-gutter-md rounded border border-light-outline-variant font-mono text-mono-md">
        </div>
        <div class="flex justify-end gap-gutter-sm pt-gutter-xs">
          <button type="button" data-close-tg-settings class="min-h-[42px] px-gutter-md rounded border border-light-outline-variant font-label text-label-lg">Batal</button>
          <button type="submit" id="saveTgSettingsBtn" class="min-h-[42px] px-gutter-lg rounded bg-light-primary text-light-on-primary font-label text-label-lg">Simpan Konfigurasi</button>
        </div>
      </form>
    </div>
  </div>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
