/**
 * Global UI Interactions — IPR-Y Sistem Pendataan Anggota
 */
(function () {
  'use strict';

  const config = window.IPRY_CONFIG || { baseUrl: '', csrfToken: '' };

  function buildUrl(path) {
    const clean = String(path || '').replace(/^\/+/, '');
    return (config.baseUrl || '') + '/' + clean;
  }

  function showToast(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const styles = {
      success: 'bg-success-container text-on-success-container border-success/30',
      warning: 'bg-warning-container text-on-warning-container border-warning/30',
      error: 'bg-light-error-container text-light-on-error-container border-light-error/30',
      info: 'bg-info-container text-on-info-container border-info/30',
    };
    const icons = {
      success: 'check_circle',
      warning: 'warning',
      error: 'error',
      info: 'info',
    };

    const el = document.createElement('div');
    el.className = `toast-item pointer-events-auto rounded-lg border px-4 py-3 shadow-lg flex items-center justify-between gap-3 ${styles[type] || styles.info}`;
    el.setAttribute('role', 'status');

    const left = document.createElement('div');
    left.className = 'flex items-center gap-2 text-body-md font-medium';

    const icon = document.createElement('span');
    icon.className = 'material-symbols-outlined text-[18px] shrink-0';
    icon.setAttribute('aria-hidden', 'true');
    icon.textContent = icons[type] || icons.info;

    const text = document.createElement('span');
    text.textContent = message;

    left.appendChild(icon);
    left.appendChild(text);

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'p-1 rounded hover:bg-black/5 shrink-0';
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.innerHTML = '<span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span>';
    closeBtn.addEventListener('click', () => el.remove());

    el.appendChild(left);
    el.appendChild(closeBtn);
    container.appendChild(el);

    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transition = 'opacity 150ms ease-out';
      setTimeout(() => el.remove(), 160);
    }, 4500);
  }

  async function postJson(endpoint, bodyObj) {
    const payload = Object.assign({ csrf_token: config.csrfToken }, bodyObj || {});
    const res = await fetch(buildUrl(endpoint), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': config.csrfToken,
      },
      body: JSON.stringify(payload),
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      throw new Error(data.message || 'Permintaan gagal diproses.');
    }
    return data;
  }

  // Mobile menu toggle
  const mobileBtn = document.getElementById('mobileMenuBtn');
  const mobileDrawer = document.getElementById('mobileDrawer');
  if (mobileBtn && mobileDrawer) {
    mobileBtn.addEventListener('click', () => {
      const isHidden = mobileDrawer.classList.contains('hidden');
      mobileDrawer.classList.toggle('hidden', !isHidden);
      mobileBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
    });
  }

  // Bot Telegram modal
  const botModal = document.getElementById('botTelegramModal');
  if (botModal) {
    document.querySelectorAll('[data-open-bot-modal]').forEach((btn) => {
      btn.addEventListener('click', () => {
        botModal.classList.remove('hidden');
      });
    });

    document.querySelectorAll('[data-close-bot-modal]').forEach((btn) => {
      btn.addEventListener('click', () => {
        botModal.classList.add('hidden');
      });
    });

    botModal.addEventListener('click', (e) => {
      if (e.target === botModal) {
        botModal.classList.add('hidden');
      }
    });
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      document.querySelectorAll('[role="dialog"]').forEach((dialog) => {
        if (!dialog.classList.contains('hidden')) {
          dialog.classList.add('hidden');
        }
      });
    }
  });

  window.IPRY = {
    buildUrl,
    showToast,
    postJson,
  };
})();
