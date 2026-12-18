<?php
declare(strict_types=1);
/**
 * Shared Top Navigation Bar — Shell Parity across Dashboard, Status, Verifikasi & Export
 * Expects $activePage (string)
 */
$activePage = $activePage ?? 'dashboard';
$admin = current_admin();
$flash = get_flash();
?>
<header class="bg-light-surface-container-lowest border-b border-light-outline-variant sticky top-0 z-30">
  <div class="max-w-7xl mx-auto px-page-margin py-gutter-md flex items-center justify-between gap-gutter-lg">
    <a href="<?= e(url('index.php')) ?>" class="flex items-center gap-gutter-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary rounded">
      <div class="w-10 h-10 rounded-md bg-light-primary text-light-on-primary flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">shield_person</span>
      </div>
      <div class="flex flex-col">
        <span class="font-title text-title-md text-light-on-surface"><?= e(APP_NAME) ?></span>
        <span class="font-label text-label-sm text-light-on-surface-variant"><?= e(APP_SUBTITLE) ?></span>
      </div>
    </a>

    <nav aria-label="Navigasi utama" class="hidden lg:flex items-center gap-gutter-xl">
      <a href="<?= e(url('index.php#ringkasan')) ?>" class="font-label text-label-lg <?= $activePage === 'dashboard' ? 'text-light-primary' : 'text-light-on-surface-variant hover:text-light-on-surface' ?> transition-colors duration-state-change">
        Ringkasan
      </a>
      <a href="<?= e(url('index.php#komisariat')) ?>" class="font-label text-label-lg text-light-on-surface-variant hover:text-light-on-surface transition-colors duration-state-change">
        12 Komisariat
      </a>
      <a href="<?= e(url('verifikasi.php')) ?>" <?= $activePage === 'verifikasi' ? 'aria-current="page"' : '' ?> class="font-label text-label-lg <?= $activePage === 'verifikasi' ? 'text-light-primary' : 'text-light-on-surface-variant hover:text-light-on-surface' ?> transition-colors duration-state-change">
        Verifikasi Admin
      </a>
      <a href="<?= e(url('index.php#kampus')) ?>" class="font-label text-label-lg text-light-on-surface-variant hover:text-light-on-surface transition-colors duration-state-change">
        Sebaran Kampus
      </a>
      <?php if ($admin !== null): ?>
      <a href="<?= e(url('export.php')) ?>" <?= $activePage === 'export' ? 'aria-current="page"' : '' ?> class="font-label text-label-lg <?= $activePage === 'export' ? 'text-light-primary' : 'text-light-on-surface-variant hover:text-light-on-surface' ?> transition-colors duration-state-change">
        Ekspor CSV
      </a>
      <?php endif; ?>
    </nav>

    <div class="flex items-center gap-gutter-sm">
      <a href="<?= e(url('status.php')) ?>" <?= $activePage === 'status' ? 'aria-current="page"' : '' ?> class="hidden sm:inline-flex items-center justify-center gap-gutter-sm min-h-[44px] px-gutter-md py-gutter-sm rounded <?= $activePage === 'status' ? 'bg-light-primary-container border border-light-primary text-light-on-primary-container' : 'bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface hover:bg-light-surface-container-low' ?> font-label text-label-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:ring-offset-2 transition-colors duration-state-change">
        Cek Status NIA
      </a>

      <?php if ($admin !== null): ?>
        <a href="<?= e(url('logout.php')) ?>" title="Keluar dari sesi admin (<?= e($admin['full_name']) ?>)" class="hidden sm:inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-md py-gutter-sm rounded bg-light-error-container text-light-on-error-container font-label text-label-lg hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-error transition-opacity duration-state-change">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
          <span>Keluar</span>
        </a>
      <?php else: ?>
        <button type="button" data-open-bot-modal class="hidden sm:inline-flex items-center justify-center gap-gutter-sm min-h-[44px] px-gutter-lg py-gutter-sm rounded bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:ring-offset-2 transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span>
          <span>Buka Bot Telegram</span>
        </button>
      <?php endif; ?>

      <button type="button" id="mobileMenuBtn" aria-expanded="false" aria-controls="mobileDrawer" aria-label="Buka menu navigasi" class="lg:hidden inline-flex items-center justify-center w-11 h-11 rounded bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface hover:bg-light-surface-container-low">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">menu</span>
      </button>
    </div>
  </div>

  <!-- Responsive Mobile Navigation Drawer -->
  <div id="mobileDrawer" class="hidden lg:hidden border-t border-light-outline-variant bg-light-surface-container-lowest px-page-margin py-gutter-md">
    <nav aria-label="Navigasi mobile" class="flex flex-col gap-gutter-sm">
      <a href="<?= e(url('index.php#ringkasan')) ?>" class="py-gutter-xs font-label text-label-lg text-light-on-surface">Ringkasan Dashboard</a>
      <a href="<?= e(url('index.php#komisariat')) ?>" class="py-gutter-xs font-label text-label-lg text-light-on-surface-variant">12 Komisariat</a>
      <a href="<?= e(url('index.php#kampus')) ?>" class="py-gutter-xs font-label text-label-lg text-light-on-surface-variant">Sebaran Kampus</a>
      <a href="<?= e(url('daftar.php')) ?>" class="py-gutter-xs font-label text-label-lg text-light-primary">Daftar Anggota Baru (/daftar)</a>
      <a href="<?= e(url('status.php')) ?>" class="py-gutter-xs font-label text-label-lg text-light-on-surface">Cek Status &amp; Kartu NIA (/status)</a>
      <a href="<?= e(url('verifikasi.php')) ?>" class="py-gutter-xs font-label text-label-lg text-light-on-surface">Verifikasi Admin</a>
      <a href="<?= e(url('export.php')) ?>" class="py-gutter-xs font-label text-label-lg text-light-on-surface">Ekspor Database CSV (/export)</a>
      <div class="pt-gutter-sm border-t border-light-outline-variant flex flex-wrap gap-gutter-sm">
        <button type="button" data-open-bot-modal class="flex-1 inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-md rounded bg-light-primary text-light-on-primary font-label text-label-lg">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span>
          <span>Bot Telegram</span>
        </button>
        <?php if ($admin !== null): ?>
          <a href="<?= e(url('logout.php')) ?>" class="inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-md rounded bg-light-error-container text-light-on-error-container font-label text-label-lg">Keluar</a>
        <?php else: ?>
          <a href="<?= e(url('login.php')) ?>" class="inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-md rounded border border-light-outline-variant text-light-on-surface font-label text-label-lg">Login Admin</a>
        <?php endif; ?>
      </div>
    </nav>
  </div>
</header>

<?php if ($flash !== null): ?>
  <?php
    $flashMap = [
      'success' => 'bg-success-container text-on-success-container border-success/30',
      'warning' => 'bg-warning-container text-on-warning-container border-warning/30',
      'error'   => 'bg-light-error-container text-light-on-error-container border-light-error/30',
      'info'    => 'bg-info-container text-on-info-container border-info/30',
    ];
    $flashClass = $flashMap[$flash['type'] ?? 'info'] ?? $flashMap['info'];
    $flashIcon = match ($flash['type'] ?? 'info') {
      'success' => 'check_circle',
      'warning' => 'warning',
      'error'   => 'error',
      default   => 'info',
    };
  ?>
  <div class="max-w-7xl w-full mx-auto px-page-margin pt-gutter-md" data-flash-banner>
    <div role="alert" class="rounded-lg border px-gutter-md py-gutter-sm flex items-center justify-between gap-gutter-md <?= e($flashClass) ?>">
      <div class="flex items-center gap-gutter-sm">
        <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true"><?= e($flashIcon) ?></span>
        <span class="text-body-md font-medium"><?= e((string) ($flash['message'] ?? '')) ?></span>
      </div>
      <button type="button" onclick="this.closest('[data-flash-banner]').remove()" aria-label="Tutup pemberitahuan" class="p-1 rounded hover:bg-black/5">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
      </button>
    </div>
  </div>
<?php endif; ?>
