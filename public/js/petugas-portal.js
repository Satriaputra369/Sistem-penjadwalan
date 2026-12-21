const getDetailPanel = () => document.querySelector('[data-staff-detail-panel]');
let calendarRequest;
let detailRequest;
let detailTrigger;
let detailMode = null;
let detailScrollPosition = null;

const organizePersonalLegends = () => {
    const list = document.querySelector('[data-personal-legends]');
    const overflow = document.querySelector('[data-personal-overflow]');
    if (!list || !overflow) return;
    const items = [...document.querySelectorAll('[data-personal-legend]')];
    items.sort((a, b) => a.textContent.localeCompare(b.textContent, 'id'));
    items.forEach((item, index) => (index < 5 ? list : overflow).append(item));
    const more = overflow.closest('details');
    more.hidden = items.length <= 5;
    more.querySelector('summary').textContent = `+${Math.max(0, items.length - 5)}`;
};
organizePersonalLegends();

function setDetailMode(mode) {
    const scheduleLayout = document.querySelector('.staff-schedule-layout');
    const agenda = scheduleLayout?.querySelector('.staff-selected-day-agenda');
    const isProgramDetail = mode === 'program';

    if (isProgramDetail && detailMode !== 'program') {
        detailScrollPosition = { left: window.scrollX, top: window.scrollY };
    }

    detailMode = mode;
    scheduleLayout?.classList.toggle('has-program-detail', isProgramDetail);
    if (agenda) {
        agenda.hidden = isProgramDetail;
        if (!isProgramDetail) agenda.removeAttribute('aria-busy');
    }
}

function closePanelColorPicker(panel) {
    const picker = panel?.querySelector('[data-program-color-picker]');
    if (picker?.open) picker.open = false;
}

function closeDetailPanel(restoreFocus = true, restoreScroll = true) {
    const panel = getDetailPanel();
    if (!panel || panel.hidden) return;
    detailRequest?.abort();
    closePanelColorPicker(panel);
    panel.hidden = true;
    setDetailMode(null);
    document.querySelector('.staff-schedule-layout')?.classList.remove('row--with-panel');
    document.querySelectorAll('.staff-calendar-event-selected').forEach(bar => bar.classList.remove('staff-calendar-event-selected'));
    if (restoreFocus && detailTrigger?.isConnected) detailTrigger.focus({ preventScroll: true });
    detailTrigger = null;

    const scrollPosition = detailScrollPosition;
    if (restoreScroll && scrollPosition) {
        detailScrollPosition = null;
        requestAnimationFrame(() => window.scrollTo(scrollPosition.left, scrollPosition.top));
    } else if (!restoreScroll) {
        detailScrollPosition = scrollPosition;
    }
}

function showCalendarError(message) {
    const card = document.querySelector('.staff-schedule-card');
    if (!card) return;
    let status = card.querySelector('[data-staff-calendar-error]');
    if (!status) {
        status = document.createElement('p');
        status.className = 'mu staff-calendar-empty';
        status.dataset.staffCalendarError = '';
        status.setAttribute('role', 'status');
        card.prepend(status);
    }
    status.textContent = message;
}

async function loadSelectedDate(url, pushHistory = false) {
    const panel = getDetailPanel();
    if (panel && !panel.hidden) closeDetailPanel(false, false);
    const dateScrollPosition = detailScrollPosition ?? { left: window.scrollX, top: window.scrollY };

    calendarRequest?.abort();
    const request = new AbortController();
    calendarRequest = request;
    const agenda = document.querySelector('.staff-selected-day-agenda');
    agenda?.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(url, {
            signal: request.signal,
            headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!response.ok || response.redirected) throw new Error('Gagal memperbarui agenda.');
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const nextAgenda = page.querySelector('.staff-selected-day-agenda');
        const currentAgenda = document.querySelector('.staff-selected-day-agenda');
        if (!nextAgenda || !currentAgenda) throw new Error('Agenda tanggal tidak tersedia.');
        nextAgenda.hidden = Boolean(document.querySelector('.staff-schedule-layout')?.classList.contains('has-program-detail'));
        currentAgenda.replaceWith(nextAgenda);

        document.querySelectorAll('[data-staff-date-select]').forEach(dateLink => {
            const selected = dateLink.dataset.calendarDate === new URL(url, window.location.href).searchParams.get('tanggal');
            dateLink.classList.toggle('is-selected', selected);
            if (selected) dateLink.setAttribute('aria-current', 'date');
            else dateLink.removeAttribute('aria-current');
            dateLink.closest('.week-date-header')?.classList.toggle('is-selected', selected);
        });
        const selectedDate = new URL(url, window.location.href).searchParams.get('tanggal');
        const dateInput = document.querySelector('.staff-filters [name="tanggal"]');
        if (dateInput && selectedDate) dateInput.value = selectedDate;
        document.querySelector('[data-staff-calendar-error]')?.remove();
        if (pushHistory) history.pushState({ staffDateSelection: true }, '', url);
    } catch (error) {
        if (error.name !== 'AbortError') showCalendarError('Agenda tanggal belum dapat diperbarui. Silakan coba lagi.');
    } finally {
        if (calendarRequest === request) {
            const currentAgenda = document.querySelector('.staff-selected-day-agenda');
            if (currentAgenda) {
                const programDetailOpen = document.querySelector('.staff-schedule-layout')?.classList.contains('has-program-detail');
                currentAgenda.hidden = Boolean(programDetailOpen);
                currentAgenda.removeAttribute('aria-busy');
            }
            if (!document.querySelector('.staff-schedule-layout')?.classList.contains('has-program-detail')) {
                const scrollPosition = detailScrollPosition ?? dateScrollPosition;
                detailScrollPosition = null;
                requestAnimationFrame(() => window.scrollTo(scrollPosition.left, scrollPosition.top));
            }
        }
    }
}

async function loadSchedule(url, pushHistory = false) {
    calendarRequest?.abort();
    const request = new AbortController();
    calendarRequest = request;
    document.querySelector('.staff-schedule-card')?.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(url, {
            signal: request.signal,
            headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!response.ok || response.redirected) throw new Error('Gagal memuat jadwal.');
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const nextLayout = page.querySelector('.staff-schedule-layout');
        const currentLayout = document.querySelector('.staff-schedule-layout');
        if (!nextLayout || !currentLayout) throw new Error('Jadwal tidak tersedia.');
        if (getDetailPanel() && !getDetailPanel().hidden) closeDetailPanel(false);
        currentLayout.replaceWith(nextLayout);
        if (pushHistory) history.pushState({ staffScheduleNavigation: true }, '', url);
        organizePersonalLegends();
    } catch (error) {
        if (error.name !== 'AbortError') showCalendarError('Jadwal belum dapat diperbarui. Silakan coba lagi.');
    } finally {
        if (calendarRequest === request) {
            document.querySelector('.staff-schedule-card')?.removeAttribute('aria-busy');
            const agenda = document.querySelector('.staff-selected-day-agenda');
            const programDetailOpen = document.querySelector('.staff-schedule-layout')?.classList.contains('has-program-detail');
            if (agenda && !programDetailOpen) {
                agenda.hidden = false;
                agenda.removeAttribute('aria-busy');
            }
        }
    }
}

document.addEventListener('click', async event => {
    const closeButton = event.target.closest('[data-close-staff-detail]');
    if (closeButton) {
        closeDetailPanel();
        return;
    }

    const accountButton = event.target.closest('[data-staff-account]');
    if (accountButton) {
        const panel = getDetailPanel();
        const accountSource = document.querySelector('.admin-account-popover');
        if (!panel || !accountSource) return;
        if (detailMode === 'program') closeDetailPanel(false);
        detailRequest?.abort();
        closePanelColorPicker(panel);
        setDetailMode('account');
        detailTrigger = accountButton;
        const account = accountSource.cloneNode(true);
        account.className = 'staff-account-panel';
        panel.querySelector('#staff-detail-panel-title').textContent = 'Akun saya';
        panel.querySelector('[data-staff-detail-content]').replaceChildren(account);
        const footer = panel.querySelector('[data-staff-detail-footer]');
        footer.replaceChildren();
        footer.hidden = true;
        panel.hidden = false;
        document.querySelector('.staff-schedule-layout')?.classList.add('row--with-panel');
        return;
    }

    const dateLink = event.target.closest('a[data-staff-date-select]');
    if (dateLink) {
        event.preventDefault();
        await loadSelectedDate(dateLink.href, true);
        return;
    }

    const detailLink = event.target.closest('a[data-staff-detail]');
    if (detailLink) {
        event.preventDefault();
        calendarRequest?.abort();
        calendarRequest = null;
        const panel = getDetailPanel();
        if (!panel) return;
        document.querySelectorAll('.staff-calendar-event-selected').forEach(bar => bar.classList.remove('staff-calendar-event-selected'));
        detailTrigger = detailLink;
        if (detailLink.matches('[data-calendar-event-id]')) detailLink.classList.add('staff-calendar-event-selected');
        panel.querySelector('#staff-detail-panel-title').textContent = 'Detail penugasan';
        detailRequest?.abort();
        const request = new AbortController();
        detailRequest = request;
        const content = panel.querySelector('[data-staff-detail-content]');
        const footer = panel.querySelector('[data-staff-detail-footer]');
        closePanelColorPicker(panel);
        footer.replaceChildren();
        footer.hidden = true;
        content.textContent = 'Memuat detail penugasan…';
        panel.hidden = false;
        setDetailMode('program');
        document.querySelector('.staff-schedule-layout')?.classList.add('row--with-panel');
        try {
            const response = await fetch(detailLink.href, {
                signal: request.signal,
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok || response.redirected) throw new Error('Gagal memuat detail.');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const detail = page.querySelector('.staff-program-page');
            if (!detail) throw new Error('Detail tidak tersedia.');
            detail.querySelector('.staff-program-back')?.remove();
            const actions = detail.querySelector('[data-staff-actions-source]');
            if (actions) {
                footer.replaceChildren(...actions.childNodes);
                actions.remove();
                footer.hidden = footer.childElementCount === 0;
            }
            content.replaceChildren(detail);
        } catch (error) {
            if (error.name === 'AbortError') return;
            content.textContent = 'Detail belum dapat dimuat. Silakan coba lagi.';
        }
        return;
    }

    const navigationLink = event.target.closest('a[data-staff-calendar-nav]');
    if (!navigationLink) return;
    event.preventDefault();
    await loadSchedule(navigationLink.href, true);
});

window.addEventListener('popstate', async event => {
    closeDetailPanel(false);
    if (!window.location.pathname.endsWith('/jadwal-petugas')) return;
    if (event.state?.staffDateSelection) await loadSelectedDate(window.location.href);
    else await loadSchedule(window.location.href);
});
document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-personal-highlight]');
    if (!form) return;
    event.preventDefault();
    const value = event.submitter?.value;
    if (value === undefined || form.dataset.saving === 'true') return;
    const status = form.querySelector('[data-highlight-status]');
    const buttons = [...form.querySelectorAll('button')];
    form.dataset.saving = 'true';
    buttons.forEach(button => { button.disabled = true; });
    status.textContent = 'Menyimpan warna pribadi…';
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value },
            body: JSON.stringify({ highlight_color: value === '' ? null : Number(value) }),
        });
        if (!response.ok) throw new Error('Warna belum tersimpan. Coba lagi.');
        const result = await response.json();
        const id = form.dataset.programId;
        const setColor = element => {
            [...element.classList].filter(name => /^program-color-\d+$/.test(name) || name === 'pl' || name === 'uj').forEach(name => element.classList.remove(name));
            element.classList.add(result.class);
        };
        document.querySelectorAll(`[data-calendar-event-id="program-${CSS.escape(id)}"]`).forEach(setColor);
        setColor(document.querySelector('[data-program-color-picker] .staff-personal-color'));
        buttons.filter(button => button.value !== '').forEach(button => {
            const selected = result.highlight_color !== null && Number(button.value) === result.highlight_color;
            button.setAttribute('aria-pressed', String(selected));
            button.replaceChildren();
            if (selected) {
                button.append(form.querySelector('[data-personal-check-icon]').content.cloneNode(true));
            }
        });
        let legend = document.querySelector(`[data-personal-legend="${CSS.escape(id)}"]`);
        if (result.highlight_color === null) legend?.remove();
        else if (document.querySelector('[data-personal-legends]')) {
            if (!legend) {
                legend = document.createElement('a');
                legend.dataset.personalLegend = id;
                legend.dataset.staffDetail = '';
                legend.className = 'tg calendar-legend-item';
                legend.href = form.dataset.detailUrl;
                legend.textContent = form.dataset.programName;
                document.querySelector('[data-personal-legends]').append(legend);
            }
            setColor(legend);
        }
        organizePersonalLegends();
        status.textContent = result.highlight_color === null ? 'Warna bawaan digunakan.' : 'Warna pribadi tersimpan.';
    } catch (error) {
        status.textContent = 'Warna belum tersimpan. Periksa koneksi lalu coba lagi.';
    } finally {
        form.dataset.saving = 'false';
        buttons.forEach(button => { button.disabled = false; });
    }
});

document.addEventListener('click', event => {
    document.querySelectorAll('.staff-legend-more[open]').forEach(more => {
        if (!more.contains(event.target)) more.open = false;
    });
});
document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('.staff-legend-more[open]').forEach(more => {
        more.open = false;
        more.querySelector('summary').focus();
    });
});
