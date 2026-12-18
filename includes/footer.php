<?php
declare(strict_types=1);
/**
 * Shared Footer, Global Toast Container & Telegram Bot / Registration Modal
 */
$botUsername = 'ipry_pendataan_bot';
try {
    $botUsername = get_setting(db(), 'telegram_bot_username', 'ipry_pendataan_bot');
} catch (Throwable) {
    // Fallback if DB is not yet initialized
}
$botUsernameClean = ltrim($botUsername, '@');
$botUrl = 'https://t.me/' . $botUsernameClean;
?>
    <!-- Footer -->
    <footer class="bg-light-surface-container-lowest border-t border-light-outline-variant mt-gutter-xl">
      <div class="max-w-7xl mx-auto px-page-margin py-gutter-lg flex flex-col sm:flex-row items-start sm:items-center justify-between gap-gutter-md">
        <p class="text-body-md text-light-on-surface-variant">
          Ikatan Pelajar Riau Yogyakarta (IPR-Y) · Bidang Kesekretariatan &amp; Pendataan Anggota
        </p>
        <div class="flex flex-wrap items-center gap-gutter-sm font-mono text-mono-md text-light-on-surface-variant">
          <a href="<?= e(url('index.php')) ?>" class="hover:text-light-primary transition-colors">/start</a>
          <span>·</span>
          <a href="<?= e(url('daftar.php')) ?>" class="hover:text-light-primary transition-colors">/daftar</a>
          <span>·</span>
          <a href="<?= e(url('status.php')) ?>" class="hover:text-light-primary transition-colors">/status</a>
          <span>·</span>
          <a href="<?= e(url('index.php#komisariat')) ?>" class="hover:text-light-primary transition-colors">/statistik</a>
          <span>·</span>
          <a href="<?= e(url('export.php')) ?>" class="hover:text-light-primary transition-colors">/export</a>
        </div>
      </div>
    </footer>

  </div><!-- /.min-h-screen -->

  <!-- Toast Notification Container -->
  <div id="toastContainer" aria-live="polite" class="fixed bottom-5 right-5 z-50 flex flex-col gap-gutter-sm max-w-sm w-full pointer-events-none px-4 sm:px-0"></div>

  <!-- Telegram Bot & Registration Modal -->
  <div id="botTelegramModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-gutter-md bg-black/50 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="botModalTitle">
    <div class="modal-panel bg-light-surface-container-lowest border border-light-outline-variant rounded-xl max-w-lg w-full p-gutter-xl shadow-xl flex flex-col gap-gutter-lg">
      <div class="flex items-start justify-between gap-gutter-md">
        <div class="flex items-center gap-gutter-sm">
          <div class="w-10 h-10 rounded-md bg-light-primary text-light-on-primary flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">smart_toy</span>
          </div>
          <div>
            <h2 id="botModalTitle" class="font-headline text-headline-md text-light-on-surface">Bot Telegram &amp; Pendaftaran Web</h2>
            <p class="font-mono text-mono-md text-light-primary">@<?= e($botUsernameClean) ?></p>
          </div>
        </div>
        <button type="button" data-close-bot-modal aria-label="Tutup modal" class="w-9 h-9 rounded flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container-low">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
        </button>
      </div>

      <p class="text-body-md text-light-on-surface-variant">
        Anda dapat mendaftar anggota baru langsung melalui formulir bertahap 8 langkah di web ini, atau menggunakan Bot Telegram resmi IPR-Y yang terhubung ke database yang sama.
      </p>

      <div class="bg-light-surface-container-low border border-light-outline-variant rounded-lg p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant">Perintah Tersedia</span>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-xs text-body-md">
          <div><span class="font-mono text-mono-md text-light-primary">/daftar</span> — Registrasi 8 tahap</div>
          <div><span class="font-mono text-mono-md text-light-primary">/status</span> — Cek NIA digital</div>
          <div><span class="font-mono text-mono-md text-light-primary">/statistik</span> — Rekap 12 komisariat</div>
          <div><span class="font-mono text-mono-md text-light-primary">/export</span> — Unduh CSV (Admin)</div>
        </div>
      </div>

      <div class="flex flex-col sm:flex-row gap-gutter-sm pt-gutter-xs">
        <a href="<?= e(url('daftar.php')) ?>" class="flex-1 inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-lg py-gutter-sm rounded bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-90 transition-opacity">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">how_to_reg</span>
          <span>Daftar di Web Sekarang</span>
        </a>
        <a href="<?= e($botUrl) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-gutter-xs min-h-[44px] px-gutter-lg py-gutter-sm rounded bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface font-label text-label-lg hover:bg-light-surface-container-low transition-colors">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">open_in_new</span>
          <span>Buka Telegram</span>
        </a>
      </div>
    </div>
  </div>

  <script src="<?= e(url('assets/js/app.js')) ?>"></script>
  <?php if (!empty($pageScripts) && is_array($pageScripts)): ?>
    <?php foreach ($pageScripts as $scriptPath): ?>
      <script src="<?= e(url($scriptPath)) ?>"></script>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>
