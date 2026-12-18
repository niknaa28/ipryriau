/**
 * Status & Digital NIA Card Interactions (/status)
 */
(function () {
  'use strict';

  const copyBtn = document.getElementById('copyNiaBtn');
  if (copyBtn) {
    copyBtn.addEventListener('click', async () => {
      const nia = copyBtn.dataset.nia || '';
      if (!nia) return;
      try {
        await navigator.clipboard.writeText(nia);
        window.IPRY.showToast('Nomor NIA ' + nia + ' berhasil disalin!', 'success');
      } catch (_) {
        const tmp = document.createElement('input');
        tmp.value = nia;
        document.body.appendChild(tmp);
        tmp.select();
        document.execCommand('copy');
        tmp.remove();
        window.IPRY.showToast('Nomor NIA ' + nia + ' berhasil disalin!', 'success');
      }
    });
  }

  // Domicile Modal
  const domicileModal = document.getElementById('domicileModal');
  const openDomBtn = document.getElementById('openDomicileModalBtn');
  const domicileForm = document.getElementById('domicileUpdateForm');

  if (domicileModal && openDomBtn) {
    openDomBtn.addEventListener('click', () => domicileModal.classList.remove('hidden'));
    document.querySelectorAll('[data-close-domicile]').forEach((btn) => {
      btn.addEventListener('click', () => domicileModal.classList.add('hidden'));
    });
    domicileModal.addEventListener('click', (e) => {
      if (e.target === domicileModal) domicileModal.classList.add('hidden');
    });
  }

  if (domicileForm) {
    domicileForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const saveBtn = document.getElementById('saveDomicileBtn');
      const fd = new FormData(domicileForm);
      saveBtn.disabled = true;
      saveBtn.textContent = 'Menyimpan...';

      try {
        const res = await window.IPRY.postJson('actions/update_domicile.php', {
          member_id: fd.get('member_id'),
          nik_nim: fd.get('nik_nim'),
          whatsapp: fd.get('whatsapp'),
          domicile_address: fd.get('domicile_address'),
        });

        const dispDom = document.getElementById('displayDomicile');
        const dispWa = document.getElementById('displayWhatsapp');
        if (dispDom) dispDom.textContent = res.domicile_address;
        if (dispWa) dispWa.textContent = res.whatsapp;

        domicileModal.classList.add('hidden');
        window.IPRY.showToast(res.message || 'Domisili berhasil diperbarui.', 'success');
      } catch (err) {
        window.IPRY.showToast(err.message || 'Gagal memperbarui domisili.', 'error');
      } finally {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Simpan Perubahan';
      }
    });
  }

  // Document Preview Modal
  const docModal = document.getElementById('statusDocModal');
  const openDocBtn = document.getElementById('openDocPreviewBtn');
  if (docModal && openDocBtn) {
    openDocBtn.addEventListener('click', () => docModal.classList.remove('hidden'));
    document.querySelectorAll('[data-close-doc]').forEach((btn) => {
      btn.addEventListener('click', () => docModal.classList.add('hidden'));
    });
    docModal.addEventListener('click', (e) => {
      if (e.target === docModal) docModal.classList.add('hidden');
    });
  }
})();
