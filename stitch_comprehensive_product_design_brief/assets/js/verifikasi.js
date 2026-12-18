/**
 * Admin Verification Queue & Decision Interactions (/verifikasi)
 */
(function () {
  'use strict';

  const footer = document.getElementById('decisionFooter');
  const reasonInput = document.getElementById('rejectionReasonInput');
  const approveBtn = document.getElementById('approveApplicantBtn');
  const rejectBtn = document.getElementById('rejectApplicantBtn');
  const deleteBtn = document.getElementById('deleteRejectedBtn');

  // Quick reason chips
  document.querySelectorAll('[data-reason-chip]').forEach((chip) => {
    chip.addEventListener('click', () => {
      if (reasonInput) {
        reasonInput.value = chip.dataset.reasonChip || '';
        reasonInput.focus();
      }
    });
  });

  // Lightbox modal
  const lightbox = document.getElementById('evidenceLightbox');
  const openLightboxBtn = document.getElementById('openLightboxBtn');
  const closeLightboxBtn = document.getElementById('closeLightboxBtn');
  if (lightbox && openLightboxBtn) {
    openLightboxBtn.addEventListener('click', () => lightbox.classList.remove('hidden'));
    if (closeLightboxBtn) {
      closeLightboxBtn.addEventListener('click', () => lightbox.classList.add('hidden'));
    }
    lightbox.addEventListener('click', (e) => {
      if (e.target === lightbox) lightbox.classList.add('hidden');
    });
  }

  if (footer && approveBtn) {
    const memberId = footer.dataset.memberId;

    approveBtn.addEventListener('click', async () => {
      approveBtn.disabled = true;
      if (rejectBtn) rejectBtn.disabled = true;
      approveBtn.querySelector('span:last-child').textContent = 'Menerbitkan NIA...';

      try {
        const res = await window.IPRY.postJson('actions/verify_action.php', {
          action: 'approve',
          member_id: memberId,
        });
        window.IPRY.showToast(res.message || 'Pendaftar disetujui!', 'success');
        setTimeout(() => {
          window.location.href = window.IPRY.buildUrl('verifikasi.php?status=PENDING');
        }, 700);
      } catch (err) {
        window.IPRY.showToast(err.message || 'Gagal menyetujui pendaftar.', 'error');
        approveBtn.disabled = false;
        if (rejectBtn) rejectBtn.disabled = false;
        approveBtn.querySelector('span:last-child').textContent = 'Setujui & Terbitkan NIA';
      }
    });
  }

  if (footer && rejectBtn) {
    const memberId = footer.dataset.memberId;

    rejectBtn.addEventListener('click', async () => {
      const reason = (reasonInput ? reasonInput.value : '').trim();
      if (reason.length < 5) {
        window.IPRY.showToast('Tulis alasan penolakan minimal 5 karakter sebelum menolak.', 'warning');
        if (reasonInput) reasonInput.focus();
        return;
      }

      rejectBtn.disabled = true;
      if (approveBtn) approveBtn.disabled = true;

      try {
        const res = await window.IPRY.postJson('actions/verify_action.php', {
          action: 'reject',
          member_id: memberId,
          rejection_reason: reason,
        });
        window.IPRY.showToast(res.message || 'Pendaftar ditolak.', 'info');
        setTimeout(() => {
          window.location.href = window.IPRY.buildUrl('verifikasi.php?status=PENDING');
        }, 700);
      } catch (err) {
        window.IPRY.showToast(err.message || 'Gagal menolak pendaftar.', 'error');
        rejectBtn.disabled = false;
        if (approveBtn) approveBtn.disabled = false;
      }
    });
  }

  if (deleteBtn) {
    deleteBtn.addEventListener('click', async () => {
      const memberId = deleteBtn.dataset.memberId;
      if (!confirm('Hapus permanen data pendaftar berstatus REJECTED ini?')) {
        return;
      }
      deleteBtn.disabled = true;
      try {
        const res = await window.IPRY.postJson('actions/verify_action.php', {
          action: 'delete',
          member_id: memberId,
        });
        window.IPRY.showToast(res.message || 'Data dihapus.', 'success');
        setTimeout(() => {
          window.location.href = window.IPRY.buildUrl('verifikasi.php?status=REJECTED');
        }, 500);
      } catch (err) {
        window.IPRY.showToast(err.message || 'Gagal menghapus data.', 'error');
        deleteBtn.disabled = false;
      }
    });
  }
})();
