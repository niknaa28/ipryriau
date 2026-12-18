<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (is_admin_logged_in()) {
    header('Location: ' . url('verifikasi.php'));
    exit;
}

$pageTitle = 'Login Pengurus Admin — IPR-Y';
$activePage = 'login';
$redirect = trim((string) ($_GET['redirect'] ?? ''));

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/navbar.php';
?>

<main class="flex-1 max-w-7xl w-full mx-auto px-page-margin py-gutter-xl flex items-center justify-center">
  <div class="w-full max-w-md flex flex-col gap-gutter-lg">

    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-xl p-gutter-xl shadow-sm flex flex-col gap-gutter-lg">
      <div class="flex flex-col gap-gutter-xs">
        <span class="inline-flex w-fit items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-light-primary-container text-light-on-primary-container font-label text-label-sm">
          <span class="material-symbols-outlined text-[14px]" aria-hidden="true">admin_panel_settings</span>
          <span>AKSES PENGURUS IPR-Y</span>
        </span>
        <h1 class="font-headline text-headline-lg text-light-on-surface">Masuk Verifikator</h1>
        <p class="text-body-md text-light-on-surface-variant">
          Silakan masuk menggunakan akun pengurus untuk mengakses antrean verifikasi dan ekspor database anggota.
        </p>
      </div>

      <form method="POST" action="<?= e(url('actions/auth_login.php')) ?>" class="flex flex-col gap-gutter-md">
        <?= csrf_field() ?>
        <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

        <div class="flex flex-col gap-gutter-xs">
          <label for="identity" class="font-label text-label-lg text-light-on-surface">Email atau Username</label>
          <input
            type="text"
            id="identity"
            name="identity"
            required
            autocomplete="username"
            placeholder="sekum@ipry.or.id"
            class="min-h-[44px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-body-md text-light-on-surface focus:outline-none focus:ring-2 focus:ring-light-primary focus:border-light-primary"
          >
        </div>

        <div class="flex flex-col gap-gutter-xs">
          <label for="password" class="font-label text-label-lg text-light-on-surface">Kata Sandi</label>
          <input
            type="password"
            id="password"
            name="password"
            required
            autocomplete="current-password"
            placeholder="••••••••"
            class="min-h-[44px] px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-body-md text-light-on-surface focus:outline-none focus:ring-2 focus:ring-light-primary focus:border-light-primary"
          >
        </div>

        <button type="submit" class="mt-gutter-xs w-full inline-flex items-center justify-center gap-gutter-sm min-h-[44px] px-gutter-lg py-gutter-sm rounded bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:ring-offset-2 transition-opacity">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
          <span>Masuk ke Workspace Admin</span>
        </button>
      </form>
    </section>

    <aside class="bg-light-surface-container-low border border-light-outline-variant rounded-lg p-gutter-md flex flex-col gap-gutter-xs">
      <div class="flex items-center gap-gutter-xs font-label text-label-sm text-light-on-surface">
        <span class="material-symbols-outlined text-[16px] text-light-primary" aria-hidden="true">key</span>
        <span>Akun Demo Lokal (XAMPP)</span>
      </div>
      <div class="text-body-md text-light-on-surface-variant font-mono text-mono-md flex flex-col gap-1">
        <span>Sekum: sekum@ipry.or.id / admin123</span>
        <span>Verifikator: verifikator@ipry.or.id / admin123</span>
      </div>
    </aside>

  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
