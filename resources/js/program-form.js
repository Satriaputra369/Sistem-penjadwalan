const panelProgram = document.querySelector('.program-form');
const formProgram = panelProgram?.querySelector('.program-form__form');

if (panelProgram && formProgram) {
    const latitudeLocation = document.getElementById('program-latitude');
    const longitudeLocation = document.getElementById('program-longitude');
    const googlePlaceIdLocation = document.getElementById('program-google-place-id');
    const locationMapProvider = document.querySelector('[data-program-location-map]')?.dataset.mapProvider ?? 'osm';
    const locationAddress = document.getElementById('program-location-address');
    const locationError = document.querySelector('[data-location-error]');
    const locationButton = document.querySelector('[data-open-location-dialog]');
    const jenisInputs = [...formProgram.querySelectorAll('input[name="jenis"]')];
    const getJenis = () => formProgram.querySelector('input[name="jenis"]:checked')?.value ?? 'pelatihan';
    const labelPetugas = document.getElementById('fps-label');
    const daftarPetugas = document.getElementById('fps-list');
    const petugasTerpilih = document.getElementById('selected-petugas');
    const honorTerpilih = document.getElementById('selected-honor');
    const cariPetugas = document.getElementById('fps-search');
    const dialogPetugas = document.getElementById('staff-dialog');
    const mitra = document.getElementById('fmt');
    const cariMitra = document.getElementById('fm-search');
    const daftarMitra = document.getElementById('mitra-options');
    const mitraCombobox = document.getElementById('mitra-combobox');
    const fieldDp = document.getElementById('program-dp-field');
    const nominalDp = document.getElementById('program-nominal-dp');
    const tanggalMulai = document.getElementById('fd1');
    const tanggalSelesai = document.getElementById('fd2');
    const tanggalSertifikat = document.getElementById('fsr');
    const nilaiHonor = new Map([...daftarPetugas.querySelectorAll('.staff-option')]
        .map((option) => [option.querySelector('input').value, option.dataset.oldHonor || '']));

    const perbaruiChipPetugas = () => {
        petugasTerpilih.replaceChildren();
        honorTerpilih?.replaceChildren();

        daftarPetugas.querySelectorAll('.staff-option input:checked').forEach((input) => {
            const option = input.closest('.staff-option');
            const chip = document.createElement('span');
            chip.className = 'staff-chip';

            const photo = option.dataset.staffPhoto;
            if (photo) {
                const image = document.createElement('img');
                image.src = photo;
                image.alt = '';
                chip.append(image);
            } else {
                const avatar = document.createElement('span');
                avatar.className = 'staff-avatar';
                avatar.setAttribute('aria-hidden', 'true');
                avatar.textContent = option.dataset.staffInitials;
                chip.append(avatar);
            }

            const name = document.createElement('span');
            name.textContent = option.dataset.staffName;
            chip.append(name);

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'staff-chip__remove';
            remove.setAttribute('aria-label', `Hapus ${option.dataset.staffName}`);
            remove.append(document.getElementById('program-chip-remove-icon').content.cloneNode(true));
            remove.addEventListener('click', () => {
                input.checked = false;
                perbaruiChipPetugas();
                periksaKonflikJadwal();
                filterPetugas();
            });
            chip.append(remove);
            petugasTerpilih.append(chip);

            if (honorTerpilih) {
                const honorRow = document.createElement('label');
                honorRow.className = 'selected-honor__row';
                const honorName = document.createElement('span');
                honorName.textContent = option.dataset.staffName;
                const honorInput = document.createElement('input');
                honorInput.type = 'text';
                honorInput.inputMode = 'numeric';
                honorInput.className = 'selected-honor__amount input-rupiah';
                honorInput.dataset.honorId = input.value;
                honorInput.value = nilaiHonor.get(input.value) || '';
                honorInput.placeholder = '0';
                honorInput.setAttribute('aria-label', `Honor dalam rupiah untuk ${option.dataset.staffName}`);
                honorInput.readOnly = option.dataset.honorLocked === 'true';
                if (honorInput.readOnly) {
                    honorInput.title = 'Honor yang sudah dibayar tidak dapat diubah.';
                }
                honorInput.addEventListener('input', () => {
                    nilaiHonor.set(input.value, honorInput.value);
                });
                const honorCurrencyInput = document.createElement('span');
                honorCurrencyInput.className = 'currency-input currency-input--compact selected-honor__currency';
                honorCurrencyInput.dataset.rupiahField = '';
                const currencyPrefix = document.createElement('span');
                currencyPrefix.className = 'currency-input__prefix';
                currencyPrefix.setAttribute('aria-hidden', 'true');
                currencyPrefix.textContent = 'Rp';
                const honorRawInput = document.createElement('input');
                honorRawInput.type = 'hidden';
                honorRawInput.name = `honor[${input.value}]`;
                honorRawInput.dataset.rupiahValue = '';
                honorRawInput.value = option.dataset.honorRaw || '';
                honorCurrencyInput.append(currencyPrefix, honorInput, honorRawInput);
                honorRow.append(honorName, honorCurrencyInput);
                honorTerpilih.append(honorRow);
                honorInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
    };

    const filterPetugas = () => {
        const peran = getJenis() === 'ujk' ? 'asesor' : 'instruktur';
        const kata = cariPetugas.value.trim().toLocaleLowerCase();

        daftarPetugas.querySelectorAll('.staff-option').forEach((option) => {
            const cocokPeran = option.dataset.roles.split(',').includes(peran);
            const cocokNama = option.dataset.staffName.toLocaleLowerCase().includes(kata);
            option.hidden = !cocokPeran || !cocokNama;
        });
    };

    const perbaruiJenisPetugas = (hapusPeranLama = false) => {
        const peran = getJenis() === 'ujk' ? 'asesor' : 'instruktur';
        labelPetugas.textContent = peran === 'asesor' ? 'Asesor' : 'Instruktur';

        jenisInputs.forEach((input) => {
            input.closest('label').classList.toggle('is-selected', input.checked);
        });

        if (hapusPeranLama) {
            daftarPetugas.querySelectorAll('.staff-option').forEach((option) => {
                if (!option.dataset.roles.split(',').includes(peran)) {
                    option.querySelector('input').checked = false;
                }
            });
        }

        perbaruiChipPetugas();
        filterPetugas();
    };

    const tutupDaftarMitra = () => {
        daftarMitra.hidden = true;
        cariMitra.setAttribute('aria-expanded', 'false');
    };

    const tampilkanDaftarMitra = () => {
        const kata = cariMitra.value.trim().toLocaleLowerCase();
        const cocok = Array.from(mitra.options).filter((option) => option.value && option.textContent.toLocaleLowerCase().includes(kata));
        daftarMitra.replaceChildren();

        cocok.forEach((option) => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'searchable-option';
            item.setAttribute('role', 'option');
            item.textContent = option.textContent;
            item.addEventListener('click', () => {
                mitra.value = option.value;
                cariMitra.value = option.textContent.trim();
                mitra.dispatchEvent(new Event('change', { bubbles: true }));
                tutupDaftarMitra();
            });
            daftarMitra.append(item);
        });

        daftarMitra.hidden = false;
        cariMitra.setAttribute('aria-expanded', 'true');
    };

    if (mitra.selectedOptions[0]?.value) {
        cariMitra.value = mitra.selectedOptions[0].textContent.trim();
    }

    const perbaruiPreviewStatusBoard = () => {
        if (panelProgram.dataset.formMode !== 'create') {
            return;
        }

        const namaProgram = document.getElementById('fnp').value.trim() || 'Program baru';
        const jenisProgram = getJenis() === 'ujk' ? 'Sertifikasi' : 'Pelatihan';
        const kelasJenis = getJenis() === 'ujk' ? 'uj' : 'pl';
        const namaMitra = mitra.selectedOptions[0]?.value ? mitra.selectedOptions[0].textContent.trim() : 'Pilih mitra';
        const petugasDipilih = [...daftarPetugas.querySelectorAll('.staff-option input:checked')]
            .map((input) => input.closest('.staff-option').dataset.staffName);
        const formatTanggal = (tanggal) => tanggal
            ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' }).format(new Date(`${tanggal}T00:00:00Z`))
            : '';
        const rentangTanggal = tanggalMulai.value
            ? `${formatTanggal(tanggalMulai.value)} – ${formatTanggal(tanggalSelesai.value || tanggalMulai.value)}`
            : 'Pilih tanggal';

        document.querySelectorAll('[data-preview-name]').forEach((element) => { element.textContent = namaProgram; });
        document.querySelectorAll('[data-preview-type]').forEach((element) => {
            element.textContent = jenisProgram;
            element.classList.remove('pl', 'uj');
            element.classList.add(kelasJenis);
        });
        document.querySelectorAll('[data-preview-partner]').forEach((element) => { element.textContent = namaMitra; });
        document.querySelectorAll('[data-preview-dates]').forEach((element) => { element.textContent = rentangTanggal; });
        document.querySelectorAll('[data-preview-staff]').forEach((element) => {
            element.textContent = petugasDipilih.length ? petugasDipilih.join(', ') : 'Belum dipilih';
        });
    };

    const simpanDraftProgram = () => {
        const draft = {};
        formProgram.querySelectorAll('[name]').forEach((field) => {
            if (field.type === 'checkbox' || field.type === 'radio') {
                if (field.checked) (draft[field.name] ??= []).push(field.value);
            } else if (field.name !== '_token' && field.name !== '_method') {
                draft[field.name] = field.value;
            }
        });
        sessionStorage.setItem('program-form-draft', JSON.stringify(draft));
    };

    jenisInputs.forEach((input) => input.addEventListener('change', () => {
        perbaruiJenisPetugas(true);
        perbaruiPreviewStatusBoard();
    }));
    daftarPetugas.addEventListener('change', () => {
        perbaruiChipPetugas();
        periksaKonflikJadwal();
    });
    cariPetugas.addEventListener('input', filterPetugas);
    document.querySelector('[data-open-staff-dialog]').addEventListener('click', () => {
        dialogPetugas.showModal();
        cariPetugas.focus();
    });
    dialogPetugas.querySelectorAll('[data-close-staff-dialog], [data-done-staff-dialog]').forEach((button) => {
        button.addEventListener('click', () => dialogPetugas.close());
    });
    dialogPetugas.addEventListener('click', (event) => {
        if (event.target === dialogPetugas) dialogPetugas.close();
    });

    cariMitra.addEventListener('focus', tampilkanDaftarMitra);
    cariMitra.addEventListener('input', () => {
        mitra.value = '';
        tampilkanDaftarMitra();
    });
    cariMitra.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') tutupDaftarMitra();
        if (event.key === 'Enter' && !daftarMitra.hidden) {
            event.preventDefault();
            daftarMitra.querySelector('.searchable-option')?.click();
        }
    });
    document.addEventListener('click', (event) => {
        if (!mitraCombobox.contains(event.target)) tutupDaftarMitra();
    });

    mitra.addEventListener('change', () => {
        perbaruiPreviewStatusBoard();
    });

    const jamMulai = formProgram.elements.namedItem('jam_mulai');
    const jamSelesai = formProgram.elements.namedItem('jam_selesai');
    const panelKonflik = document.getElementById('program-schedule-conflicts');
    const daftarKonflik = panelKonflik?.querySelector('ul');
    const tombolSimpan = formProgram.querySelector('button[type="submit"]');
    let statusPemeriksaanKonflik = 'clear';
    let nomorPemeriksaanKonflik = 0;
    let timerPemeriksaanKonflik = null;

    const periksaKonflikJadwal = () => {
        window.clearTimeout(timerPemeriksaanKonflik);
        const nomorPemeriksaan = ++nomorPemeriksaanKonflik;
        const petugasIds = [...daftarPetugas.querySelectorAll('.staff-option input:checked')].map((input) => input.value);
        const jamLengkap = (!jamMulai.value && !jamSelesai.value) || (jamMulai.value && jamSelesai.value);

        if (!tanggalMulai.value || !tanggalSelesai.value || tanggalSelesai.value < tanggalMulai.value || !petugasIds.length || !jamLengkap) {
            statusPemeriksaanKonflik = 'clear';
            panelKonflik.hidden = true;
            tombolSimpan.disabled = false;
            return;
        }

        statusPemeriksaanKonflik = 'checking';
        tombolSimpan.disabled = true;
        panelKonflik.hidden = false;
        panelKonflik.querySelector('strong').textContent = 'Memeriksa jadwal petugas…';
        daftarKonflik.replaceChildren();

        timerPemeriksaanKonflik = window.setTimeout(async () => {
            try {
                const response = await fetch(formProgram.dataset.scheduleConflictsUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': formProgram.elements.namedItem('_token').value,
                    },
                    body: JSON.stringify({
                        tanggal_mulai: tanggalMulai.value,
                        tanggal_selesai: tanggalSelesai.value,
                        jam_mulai: jamMulai.value || null,
                        jam_selesai: jamSelesai.value || null,
                        petugas_ids: petugasIds,
                        program_id: formProgram.dataset.programId || null,
                    }),
                });

                if (!response.ok) {
                    throw new Error('Pemeriksaan konflik gagal.');
                }

                const result = await response.json();
                if (nomorPemeriksaan !== nomorPemeriksaanKonflik) {
                    return;
                }

                statusPemeriksaanKonflik = result.conflicts.length ? 'conflict' : 'clear';
                tombolSimpan.disabled = false;
                panelKonflik.hidden = !result.conflicts.length;
                panelKonflik.querySelector('strong').textContent = result.conflicts.length
                    ? 'Jadwal bentrok dengan program berikut:'
                    : '';
                result.conflicts.forEach((conflict) => {
                    const item = document.createElement('li');
                    item.textContent = `${conflict.nama} · ${conflict.mulai}–${conflict.selesai} · ${conflict.jam} · Petugas: ${conflict.petugas.join(', ')}`;
                    daftarKonflik.append(item);
                });
            } catch {
                if (nomorPemeriksaan !== nomorPemeriksaanKonflik) {
                    return;
                }

                statusPemeriksaanKonflik = 'unknown';
                tombolSimpan.disabled = false;
                panelKonflik.hidden = false;
                panelKonflik.querySelector('strong').textContent = 'Pemeriksaan konflik belum tersedia';
                daftarKonflik.replaceChildren();
                const item = document.createElement('li');
                item.textContent = 'Jadwal tetap akan diperiksa saat disimpan.';
                daftarKonflik.append(item);
            }
        }, 250);
    };

    const perbaruiValidasiWaktu = () => {
        jamMulai.required = Boolean(jamSelesai.value);
        jamSelesai.required = Boolean(jamMulai.value);
        jamMulai.setCustomValidity('');
        jamSelesai.setCustomValidity(
            jamMulai.value && jamSelesai.value && jamSelesai.value <= jamMulai.value
                ? 'Jam selesai harus setelah jam mulai.'
                : '',
        );
    };
    [jamMulai, jamSelesai].forEach((input) => input.addEventListener('input', () => {
        perbaruiValidasiWaktu();
        periksaKonflikJadwal();
    }));
    perbaruiValidasiWaktu();

    const perbaruiBatasTanggal = () => {
        tanggalSelesai.min = tanggalMulai.value;
        tanggalSertifikat.min = tanggalSelesai.value;
    };
    [tanggalMulai, tanggalSelesai].forEach((input) => input.addEventListener('change', () => {
        perbaruiBatasTanggal();
        periksaKonflikJadwal();
    }));
    periksaKonflikJadwal();
    perbaruiBatasTanggal();

    const perbaruiFieldDp = () => {
        if (!fieldDp || !nominalDp) {
            return;
        }

        const dpAktif = formProgram.querySelector('input[name="skema"]:checked')?.value === '1';
        fieldDp.hidden = !dpAktif;
        nominalDp.disabled = !dpAktif;
        fieldDp.querySelector('[data-rupiah-value]').disabled = !dpAktif;
        nominalDp.required = dpAktif;
    };
    formProgram.addEventListener('change', (event) => {
        if (event.target.matches('input[name="skema"]')) perbaruiFieldDp();
    });
    perbaruiFieldDp();

    formProgram.addEventListener('submit', (event) => {
        const latitude = Number(latitudeLocation.value);
        const longitude = Number(longitudeLocation.value);
        const latitudePrecision = latitudeLocation.value.split('.')[1]?.length ?? 0;
        const longitudePrecision = longitudeLocation.value.split('.')[1]?.length ?? 0;
        const pointValid = (locationMapProvider === 'google' && googlePlaceIdLocation.value.trim() !== '')
            || (latitudeLocation.value !== '' && longitudeLocation.value !== ''
            && Number.isFinite(latitude) && Number.isFinite(longitude)
            && latitudePrecision <= 7 && longitudePrecision <= 7
            && latitude >= -90 && latitude <= 90
            && longitude >= -180 && longitude <= 180);

        const addressValid = locationAddress.value.trim() !== '';

        if (!pointValid || !addressValid) {
            event.preventDefault();
            locationError.textContent = !pointValid
                ? 'Pilih lokasi di peta dulu.'
                : 'Alamat lokasi wajib diisi.';
            locationError.hidden = false;
            locationButton.focus();
            return;
        }

        locationError.hidden = true;
        locationError.textContent = '';

        if (statusPemeriksaanKonflik === 'checking' || statusPemeriksaanKonflik === 'conflict') {
            event.preventDefault();
            panelKonflik.hidden = false;
            panelKonflik.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        if (formProgram.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        formProgram.dataset.submitting = 'true';
        ['jam_mulai', 'jam_selesai'].forEach((fieldName) => {
            const field = formProgram.elements.namedItem(fieldName);
            field.value = field.value.replace('.', ':');
        });
        formProgram.setAttribute('aria-busy', 'true');
        formProgram.querySelector('button[type="submit"]').disabled = true;
        document.getElementById('program-save-status').textContent = 'Menyimpan program…';
    });
    formProgram.addEventListener('input', perbaruiPreviewStatusBoard);
    formProgram.addEventListener('change', perbaruiPreviewStatusBoard);

    document.querySelectorAll('.calendar-state-link').forEach((link) => link.addEventListener('click', simpanDraftProgram));
    document.querySelector('.program-filters')?.addEventListener('submit', simpanDraftProgram);

    const draftTersimpan = sessionStorage.getItem('program-form-draft');
    if (draftTersimpan) {
        const draft = JSON.parse(draftTersimpan);
        sessionStorage.removeItem('program-form-draft');
        formProgram.querySelectorAll('[name]').forEach((field) => {
            if (field.type === 'checkbox' || field.type === 'radio') {
                field.checked = (draft[field.name] ?? []).includes(field.value);
            } else if (Object.hasOwn(draft, field.name)) {
                field.value = draft[field.name];
            }
        });
        formProgram.querySelectorAll('[data-rupiah-value]').forEach((hiddenInput) => {
            const displayInput = hiddenInput.closest('[data-rupiah-field]')?.querySelector('.input-rupiah');
            if (displayInput && Object.hasOwn(draft, hiddenInput.name)) {
                displayInput.value = hiddenInput.value;
                displayInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
        [latitudeLocation, longitudeLocation].forEach((input) => {
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        cariMitra.value = mitra.selectedOptions[0]?.textContent.trim() ?? '';
        perbaruiJenisPetugas();
        formProgram.querySelectorAll('[data-rupiah-value]').forEach((hiddenInput) => {
            const displayInput = hiddenInput.closest('[data-rupiah-field]')?.querySelector('.input-rupiah');
            if (displayInput && Object.hasOwn(draft, hiddenInput.name)) {
                displayInput.value = hiddenInput.value;
                displayInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
        mitra.dispatchEvent(new Event('change'));
        perbaruiValidasiWaktu();
        perbaruiBatasTanggal();
    }

    perbaruiJenisPetugas();
    perbaruiFieldDp();
    perbaruiChipPetugas();
    perbaruiPreviewStatusBoard();
    periksaKonflikJadwal();
}
