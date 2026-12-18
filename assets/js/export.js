/**
 * Database CSV Export & Telegram Push Interactions (/export)
 */
(function () {
  'use strict';

  const sendTgBtn = document.getElementById('sendTelegramExportBtn');
  const tgModal = document.getElementById('tgSettingsModal');
  const openTgBtn = document.getElementById('openTgSettingsBtn');
  const tgForm = document.getElementById('tgSettingsForm');

  if (tgModal && openTgBtn) {
    openTgBtn.addEventListener('click', () => tgModal.classList.remove('hidden'));
    document.querySelectorAll('[data-close-tg-settings]').forEach((btn) => {
      btn.addEventListener('click', () => tgModal.classList.add('hidden'));
    });
    tgModal.addEventListener('click', (e) => {
      if (e.target === tgModal) tgModal.classList.add('hidden');
    });
  }

  if (tgForm) {
    tgForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const saveBtn = document.getElementById('saveTgSettingsBtn');
      const fd = new FormData(tgForm);
      saveBtn.disabled = true;
      saveBtn.textContent = 'Menyimpan...';

      try {
        const res = await window.IPRY.postJson('actions/telegram_action.php', {
          action: 'save_settings',
          telegram_bot_username: fd.get('telegram_bot_username'),
          telegram_bot_token: fd.get('telegram_bot_token'),
          telegram_admin_chat_id: fd.get('telegram_admin_chat_id'),
        });
        tgModal.classList.add('hidden');
        window.IPRY.showToast(res.message || 'Konfigurasi tersimpan.', 'success');
      } catch (err) {
        window.IPRY.showToast(err.message || 'Gagal menyimpan konfigurasi.', 'error');
      } finally {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Simpan Konfigurasi';
      }
    });
  }

  if (sendTgBtn) {
    sendTgBtn.addEventListener('click', async () => {
      const origHtml = sendTgBtn.innerHTML;
      sendTgBtn.disabled = true;
      sendTgBtn.querySelector('span:last-child').textContent = 'Mengirim ke Telegram...';

      try {
        const res = await window.IPRY.postJson('actions/telegram_action.php', {
          action: 'send_export',
          komisariat_id: sendTgBtn.dataset.komisariat || '0',
          cohort_year: sendTgBtn.dataset.year || '0',
        });
        window.IPRY.showToast(res.message || 'Berhasil dikirim ke Telegram!', 'success');
      } catch (err) {
        window.IPRY.showToast(err.message || 'Gagal mengirim ke Telegram.', 'warning');
        if (tgModal && String(err.message || '').includes('belum dikonfigurasi')) {
          tgModal.classList.remove('hidden');
        }
      } finally {
        sendTgBtn.disabled = false;
        sendTgBtn.innerHTML = origHtml;
      }
    });
  }
})();
