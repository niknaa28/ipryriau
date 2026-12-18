/**
 * 8-Step Student Registration Wizard (/daftar)
 */
(function () {
  'use strict';

  const form = document.getElementById('registrationWizardForm');
  if (!form) return;

  const DRAFT_KEY = 'ipry_registration_draft_v1';
  const TOTAL_STEPS = 8;

  const STEP_META = {
    1: {
      subtitle: 'Nama Lengkap',
      req: 'Wajib diisi',
      heading: 'Masukkan Nama Lengkap Sesuai KTP/KTM',
      desc: 'Gunakan nama lengkap resmi tanpa singkatan agar sesuai dengan dokumen Kartu Tanda Mahasiswa dan pencetakan NIA digital.',
      nextLabel: 'Lanjut ke NIK / NIM',
    },
    2: {
      subtitle: 'NIK / NIM',
      req: 'Kunci Unik',
      heading: 'Masukkan NIK atau NIM Mahasiswa',
      desc: 'Sistem akan memverifikasi keunikan NIK/NIM secara otomatis agar tidak terjadi pendaftaran ganda.',
      nextLabel: 'Lanjut ke Komisariat Asal',
    },
    3: {
      subtitle: 'Komisariat Asal',
      req: 'Wajib dipilih',
      heading: 'Pilih Kabupaten/Kota Asal (Komisariat)',
      desc: 'Pilih daerah asal di Provinsi Riau sesuai KTP atau asal sekolah menengah Anda untuk pengelompokan komisariat.',
      nextLabel: 'Lanjut ke Kampus DIY',
    },
    4: {
      subtitle: 'Perguruan Tinggi DIY',
      req: 'Wajib dipilih',
      heading: 'Pilih Perguruan Tinggi di Yogyakarta',
      desc: 'Pilih kampus tempat Anda sedang menempuh studi di Daerah Istimewa Yogyakarta.',
      nextLabel: 'Lanjut ke Jenjang & Angkatan',
    },
    5: {
      subtitle: 'Jenjang & Angkatan',
      req: 'Wajib diisi',
      heading: 'Jenjang, Program Studi & Angkatan',
      desc: 'Lengkapi jenjang pendidikan, nama program studi, dan tahun masuk perguruan tinggi.',
      nextLabel: 'Lanjut ke Kontak Aktif',
    },
    6: {
      subtitle: 'Nomor WhatsApp Aktif',
      req: 'Wajib diisi',
      heading: 'Masukkan Nomor WhatsApp & Telegram',
      desc: 'Nomor WhatsApp digunakan oleh pengurus komisariat untuk koordinasi kegiatan mahasiswa Riau di DIY.',
      nextLabel: 'Lanjut ke Domisili DIY',
    },
    7: {
      subtitle: 'Domisili di DIY',
      req: 'Wajib diisi',
      heading: 'Alamat Domisili Saat Ini di Yogyakarta',
      desc: 'Masukkan alamat kos, asrama, atau tempat tinggal Anda selama berkuliah di Yogyakarta.',
      nextLabel: 'Lanjut ke Unggah Bukti',
    },
    8: {
      subtitle: 'Unggah Bukti KTM / KTP',
      req: 'Wajib diunggah',
      heading: 'Unggah Foto KTM atau KTP Anda',
      desc: 'Unggah bukti identitas resmi (JPG, PNG, WEBP, atau PDF maksimal 5 MB) untuk diverifikasi pengurus dalam < 24 jam.',
      nextLabel: 'Kirim Pendaftaran',
    },
  };

  let currentStep = 1;
  let nikCheckPassed = false;

  // Elements
  const headerSubtitle = document.getElementById('wizardHeaderSubtitle');
  const progressBar = document.getElementById('wizardProgressBar');
  const progressFill = document.getElementById('wizardProgressFill');
  const stepCounterLabel = document.getElementById('stepCounterLabel');
  const stepReqLabel = document.getElementById('stepRequirementLabel');
  const stepHeading = document.getElementById('stepHeading');
  const stepDescription = document.getElementById('stepDescription');
  const errorBox = document.getElementById('stepErrorBox');
  const errorMsg = document.getElementById('stepErrorMessage');
  const prevBtn = document.getElementById('wizardPrevBtn');
  const headerBackBtn = document.getElementById('wizardHeaderBack');
  const nextBtn = document.getElementById('wizardNextBtn');
  const nextLabel = document.getElementById('wizardNextLabel');
  const cancelBtn = document.getElementById('wizardCancelBtn');

  // Form fields
  const fullNameInput = document.getElementById('fullNameInput');
  const nikNimInput = document.getElementById('nikNimInput');
  const nikCheckStatus = document.getElementById('nikCheckStatus');
  const inputKomisariatId = document.getElementById('inputKomisariatId');
  const inputUniversityId = document.getElementById('inputUniversityId');
  const universityCustomInput = document.getElementById('universityCustomInput');
  const customUniversityWrap = document.getElementById('customUniversityWrap');
  const univSearchInput = document.getElementById('univSearchInput');
  const degreeSelect = document.getElementById('degreeSelect');
  const cohortYearSelect = document.getElementById('cohortYearSelect');
  const studyProgramInput = document.getElementById('studyProgramInput');
  const whatsappInput = document.getElementById('whatsappInput');
  const telegramInput = document.getElementById('telegramInput');
  const domicileInput = document.getElementById('domicileInput');
  const ktmFileInput = document.getElementById('ktmFileInput');
  const ktmPreviewBox = document.getElementById('ktmPreviewBox');
  const ktmFileName = document.getElementById('ktmFileName');
  const ktmFileSize = document.getElementById('ktmFileSize');
  const ktmImagePreview = document.getElementById('ktmImagePreview');

  // Summary elements
  const sumFullName = document.getElementById('sumFullName');
  const sumNikNim = document.getElementById('sumNikNim');
  const sumKomisariat = document.getElementById('sumKomisariat');
  const sumUniversity = document.getElementById('sumUniversity');
  const sumContact = document.getElementById('sumContact');

  let selectedKomisariatName = '';
  let selectedUniversityName = '';

  function showError(msg) {
    errorMsg.textContent = msg;
    errorBox.classList.remove('hidden');
  }

  function clearError() {
    errorBox.classList.add('hidden');
    errorMsg.textContent = '';
  }

  function selectKomisariatCard(id) {
    const cards = document.querySelectorAll('.komisariat-card');
    cards.forEach((btn) => {
      const isMatch = btn.dataset.komisariatId === String(id);
      btn.setAttribute('aria-checked', isMatch ? 'true' : 'false');
      const checkIcon = btn.querySelector('.komisariat-check');
      const label = btn.querySelector('span');
      if (isMatch) {
        btn.classList.remove('bg-light-surface-container-lowest', 'border', 'border-light-outline-variant');
        btn.classList.add('bg-light-primary-container', 'border-2', 'border-light-primary');
        if (label) {
          label.classList.remove('text-light-on-surface');
          label.classList.add('text-light-on-primary-container');
        }
        if (checkIcon) checkIcon.classList.remove('hidden');
        inputKomisariatId.value = btn.dataset.komisariatId;
        selectedKomisariatName = btn.dataset.komisariatName || btn.dataset.komisariatShort || '';
      } else {
        btn.classList.add('bg-light-surface-container-lowest', 'border', 'border-light-outline-variant');
        btn.classList.remove('bg-light-primary-container', 'border-2', 'border-light-primary');
        if (label) {
          label.classList.add('text-light-on-surface');
          label.classList.remove('text-light-on-primary-container');
        }
        if (checkIcon) checkIcon.classList.add('hidden');
      }
    });
  }

  function selectUniversityCard(id) {
    const cards = document.querySelectorAll('.university-card');
    cards.forEach((btn) => {
      const isMatch = btn.dataset.universityId === String(id);
      btn.setAttribute('aria-checked', isMatch ? 'true' : 'false');
      const checkIcon = btn.querySelector('.university-check');
      if (isMatch) {
        btn.classList.remove('bg-light-surface-container-lowest', 'bg-light-surface-container-low', 'border', 'border-light-outline-variant');
        btn.classList.add('bg-light-primary-container', 'border-2', 'border-light-primary');
        if (checkIcon) checkIcon.classList.remove('hidden');
        inputUniversityId.value = btn.dataset.universityId;
        selectedUniversityName = btn.dataset.universityId === 'other'
          ? (universityCustomInput.value.trim() || 'Kampus Lainnya')
          : (btn.dataset.universityName || btn.dataset.universityShort || '');
      } else {
        btn.classList.add(btn.dataset.universityId === 'other' ? 'bg-light-surface-container-low' : 'bg-light-surface-container-lowest', 'border', 'border-light-outline-variant');
        btn.classList.remove('bg-light-primary-container', 'border-2', 'border-light-primary');
        if (checkIcon) checkIcon.classList.add('hidden');
      }
    });

    if (String(id) === 'other') {
      customUniversityWrap.classList.remove('hidden');
    } else {
      customUniversityWrap.classList.add('hidden');
    }
  }

  function updateSummaryAndChecklist() {
    sumFullName.textContent = fullNameInput.value.trim() || '—';
    sumNikNim.textContent = nikNimInput.value.trim() || '—';
    sumKomisariat.textContent = selectedKomisariatName || '—';

    const univText = inputUniversityId.value === 'other'
      ? universityCustomInput.value.trim()
      : selectedUniversityName;
    const progText = studyProgramInput.value.trim();
    if (univText) {
      sumUniversity.textContent = `${degreeSelect.value} ${progText ? progText + ' · ' : ''}${univText} (${cohortYearSelect.value})`;
    } else {
      sumUniversity.textContent = '—';
    }

    const wa = whatsappInput.value.trim();
    const dom = domicileInput.value.trim();
    if (wa || dom) {
      sumContact.textContent = [wa, dom].filter(Boolean).join(' · ');
    } else {
      sumContact.textContent = '—';
    }

    document.querySelectorAll('#wizardStepChecklist li').forEach((li) => {
      const stepNum = Number(li.dataset.checkStep);
      li.classList.remove('text-light-primary', 'font-semibold', 'text-success');
      if (stepNum === currentStep) {
        li.classList.add('text-light-primary', 'font-semibold');
      } else if (stepNum < currentStep) {
        li.classList.add('text-success');
      }
    });
  }

  function saveDraft() {
    const draft = {
      step: currentStep,
      full_name: fullNameInput.value,
      nik_nim: nikNimInput.value,
      komisariat_id: inputKomisariatId.value,
      university_id: inputUniversityId.value,
      university_custom: universityCustomInput.value,
      degree: degreeSelect.value,
      cohort_year: cohortYearSelect.value,
      study_program: studyProgramInput.value,
      whatsapp: whatsappInput.value,
      telegram_username: telegramInput.value,
      domicile_address: domicileInput.value,
    };
    try {
      localStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
    } catch (_) {}
  }

  function renderStep(step) {
    currentStep = Math.max(1, Math.min(TOTAL_STEPS, step));
    clearError();

    document.querySelectorAll('.wizard-step').forEach((el) => {
      el.classList.toggle('hidden', Number(el.dataset.step) !== currentStep);
    });

    const meta = STEP_META[currentStep];
    headerSubtitle.textContent = `Langkah ${currentStep} dari ${TOTAL_STEPS} · ${meta.subtitle}`;
    stepCounterLabel.textContent = `LANGKAH ${currentStep} / ${TOTAL_STEPS}`;
    stepReqLabel.textContent = meta.req;
    stepHeading.textContent = meta.heading;
    stepDescription.textContent = meta.desc;
    nextLabel.textContent = meta.nextLabel;

    const pct = (currentStep / TOTAL_STEPS) * 100;
    progressBar.setAttribute('aria-valuenow', String(currentStep));
    progressFill.style.width = `${pct}%`;

    prevBtn.textContent = currentStep === 1 ? 'Ke Beranda' : 'Kembali';
    updateSummaryAndChecklist();
    saveDraft();
  }

  async function verifyNikUnique() {
    const val = nikNimInput.value.trim();
    if (!/^[A-Za-z0-9\-\/\.]{6,32}$/.test(val)) {
      nikCheckStatus.className = 'text-label-sm text-light-error flex items-center gap-gutter-xs';
      nikCheckStatus.innerHTML = '<span class="material-symbols-outlined text-[16px]">error</span><span>NIK/NIM harus 6–32 karakter alfanumerik.</span>';
      nikCheckPassed = false;
      return false;
    }

    try {
      const res = await fetch(window.IPRY.buildUrl('actions/check_nik.php') + '?nik_nim=' + encodeURIComponent(val));
      const data = await res.json();
      if (data.available) {
        nikCheckStatus.className = 'text-label-sm text-success flex items-center gap-gutter-xs';
        nikCheckStatus.innerHTML = '<span class="material-symbols-outlined text-[16px]">check_circle</span><span>' + (data.message || 'Tersedia') + '</span>';
        nikCheckPassed = true;
        return true;
      }
      nikCheckStatus.className = 'text-label-sm text-light-error flex items-center gap-gutter-xs';
      nikCheckStatus.innerHTML = '<span class="material-symbols-outlined text-[16px]">error</span><span>' + (data.message || 'NIK/NIM sudah terdaftar.') + '</span>';
      nikCheckPassed = false;
      return false;
    } catch (_) {
      // Allow backend validation on submit if offline check fails
      nikCheckPassed = true;
      return true;
    }
  }

  async function validateCurrentStep() {
    clearError();
    switch (currentStep) {
      case 1:
        if (fullNameInput.value.trim().length < 3) {
          showError('Nama lengkap minimal 3 karakter.');
          fullNameInput.focus();
          return false;
        }
        return true;
      case 2: {
        const ok = await verifyNikUnique();
        if (!ok) {
          showError('Periksa kembali NIK/NIM Anda sebelum melanjutkan.');
          nikNimInput.focus();
        }
        return ok;
      }
      case 3:
        if (!inputKomisariatId.value) {
          showError('Pilih salah satu Komisariat Kabupaten/Kota asal Anda di Riau.');
          return false;
        }
        return true;
      case 4:
        if (!inputUniversityId.value) {
          showError('Pilih perguruan tinggi Anda di DIY.');
          return false;
        }
        if (inputUniversityId.value === 'other' && universityCustomInput.value.trim().length < 3) {
          showError('Tuliskan nama perguruan tinggi Anda secara lengkap.');
          universityCustomInput.focus();
          return false;
        }
        return true;
      case 5:
        if (studyProgramInput.value.trim().length < 2) {
          showError('Tuliskan nama program studi / jurusan Anda.');
          studyProgramInput.focus();
          return false;
        }
        return true;
      case 6: {
        const waClean = whatsappInput.value.trim().replace(/[\s\-]/g, '');
        if (!/^(\+62|62|0)8[1-9][0-9]{7,11}$/.test(waClean)) {
          showError('Masukkan nomor WhatsApp aktif yang valid (contoh: 081268112340).');
          whatsappInput.focus();
          return false;
        }
        return true;
      }
      case 7:
        if (domicileInput.value.trim().length < 10) {
          showError('Alamat domisili di DIY minimal 10 karakter.');
          domicileInput.focus();
          return false;
        }
        return true;
      case 8: {
        const file = ktmFileInput.files && ktmFileInput.files[0];
        if (!file) {
          showError('Silakan pilih file foto KTM atau KTP Anda terlebih dahulu.');
          return false;
        }
        if (file.size > 5 * 1024 * 1024) {
          showError('Ukuran file melebihi batas maksimal 5 MB.');
          return false;
        }
        return true;
      }
      default:
        return true;
    }
  }

  async function submitForm() {
    nextBtn.disabled = true;
    nextLabel.textContent = 'Mengirim Data...';

    try {
      const fd = new FormData(form);
      const res = await fetch(form.action, {
        method: 'POST',
        headers: { 'Accept': 'application/json' },
        body: fd,
      });
      const data = await res.json();
      if (!res.ok || !data.ok) {
        throw new Error(data.message || 'Gagal mengirim pendaftaran.');
      }
      try {
        localStorage.removeItem(DRAFT_KEY);
      } catch (_) {}
      window.IPRY.showToast('Pendaftaran berhasil dikirim!', 'success');
      window.location.href = data.redirect_url;
    } catch (err) {
      showError(err.message || 'Terjadi kesalahan saat mengirim formulir.');
      nextBtn.disabled = false;
      nextLabel.textContent = STEP_META[8].nextLabel;
    }
  }

  // Event bindings
  document.querySelectorAll('.komisariat-card').forEach((btn) => {
    btn.addEventListener('click', () => {
      selectKomisariatCard(btn.dataset.komisariatId);
      clearError();
      updateSummaryAndChecklist();
      saveDraft();
    });
  });

  document.querySelectorAll('.university-card').forEach((btn) => {
    btn.addEventListener('click', () => {
      selectUniversityCard(btn.dataset.universityId);
      clearError();
      updateSummaryAndChecklist();
      saveDraft();
    });
  });

  if (univSearchInput) {
    univSearchInput.addEventListener('input', () => {
      const q = univSearchInput.value.trim().toLowerCase();
      document.querySelectorAll('.university-card').forEach((btn) => {
        if (btn.dataset.universityId === 'other') return;
        const text = ((btn.dataset.universityName || '') + ' ' + (btn.dataset.universityShort || '')).toLowerCase();
        btn.classList.toggle('hidden', q !== '' && !text.includes(q));
      });
    });
  }

  [fullNameInput, nikNimInput, universityCustomInput, degreeSelect, cohortYearSelect, studyProgramInput, whatsappInput, telegramInput, domicileInput].forEach((el) => {
    if (!el) return;
    el.addEventListener('input', () => {
      updateSummaryAndChecklist();
      saveDraft();
    });
    el.addEventListener('change', () => {
      updateSummaryAndChecklist();
      saveDraft();
    });
  });

  nikNimInput.addEventListener('blur', () => {
    if (nikNimInput.value.trim() !== '') {
      verifyNikUnique();
    }
  });

  ktmFileInput.addEventListener('change', () => {
    const file = ktmFileInput.files && ktmFileInput.files[0];
    if (!file) {
      ktmPreviewBox.classList.add('hidden');
      return;
    }
    clearError();
    ktmFileName.textContent = file.name;
    ktmFileSize.textContent = (file.size / 1048576).toFixed(2) + ' MB';
    ktmPreviewBox.classList.remove('hidden');

    if (file.type.startsWith('image/')) {
      const reader = new FileReader();
      reader.onload = (e) => {
        ktmImagePreview.src = e.target.result;
        ktmImagePreview.classList.remove('hidden');
      };
      reader.readAsDataURL(file);
    } else {
      ktmImagePreview.classList.add('hidden');
    }
  });

  nextBtn.addEventListener('click', async () => {
    const ok = await validateCurrentStep();
    if (!ok) return;

    if (currentStep < TOTAL_STEPS) {
      renderStep(currentStep + 1);
    } else {
      await submitForm();
    }
  });

  function handleBack() {
    if (currentStep > 1) {
      renderStep(currentStep - 1);
    } else {
      window.location.href = window.IPRY.buildUrl('index.php');
    }
  }

  prevBtn.addEventListener('click', handleBack);
  headerBackBtn.addEventListener('click', handleBack);

  cancelBtn.addEventListener('click', () => {
    try {
      localStorage.removeItem(DRAFT_KEY);
    } catch (_) {}
    window.location.href = window.IPRY.buildUrl('index.php');
  });

  form.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA' && e.target.type !== 'button') {
      e.preventDefault();
      nextBtn.click();
    }
  });

  // Restore draft or reapply data
  if (window.IPRY_REAPPLY) {
    if (window.IPRY_REAPPLY.komisariat_id) {
      selectKomisariatCard(window.IPRY_REAPPLY.komisariat_id);
    }
    if (window.IPRY_REAPPLY.university_id) {
      selectUniversityCard(window.IPRY_REAPPLY.university_id);
    }
    renderStep(1);
  } else {
    try {
      const rawDraft = localStorage.getItem(DRAFT_KEY);
      if (rawDraft) {
        const d = JSON.parse(rawDraft);
        if (d.full_name) fullNameInput.value = d.full_name;
        if (d.nik_nim) nikNimInput.value = d.nik_nim;
        if (d.komisariat_id) selectKomisariatCard(d.komisariat_id);
        if (d.university_custom) universityCustomInput.value = d.university_custom;
        if (d.university_id) selectUniversityCard(d.university_id);
        if (d.degree) degreeSelect.value = d.degree;
        if (d.cohort_year) cohortYearSelect.value = d.cohort_year;
        if (d.study_program) studyProgramInput.value = d.study_program;
        if (d.whatsapp) whatsappInput.value = d.whatsapp;
        if (d.telegram_username) telegramInput.value = d.telegram_username;
        if (d.domicile_address) domicileInput.value = d.domicile_address;
        renderStep(Number(d.step) || 1);
      } else {
        renderStep(1);
      }
    } catch (_) {
      renderStep(1);
    }
  }
})();
