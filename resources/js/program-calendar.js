import '../css/program-calendar.css';
import './petugas-scroll';

const initializedProgramColorPickers = new WeakSet();

const initializeProgramColorPicker = (programColorPicker) => {
    if (initializedProgramColorPickers.has(programColorPicker)) return;
    initializedProgramColorPickers.add(programColorPicker);

    const programColorSummary = programColorPicker.querySelector('summary');
    const programColorForm = programColorPicker.querySelector('[data-program-color-form]');
    if (!programColorSummary || !programColorForm) return;

    const programColorPlaceholder = document.createComment('program-color-form');
    let programColorPortal = null;
    let colorPositionFrame = null;
    programColorForm.before(programColorPlaceholder);

    const restoreProgramColorForm = () => {
        if (!programColorPortal) return;
        programColorPlaceholder.after(programColorForm);
        programColorPortal.remove();
        programColorPortal = null;
    };

    const positionProgramColorPicker = () => {
        if (!programColorPortal) return;

        const viewportWidth = document.documentElement.clientWidth || window.innerWidth;
        const viewportHeight = window.innerHeight;
        const edgePadding = 12;
        const gap = 8;
        const anchor = programColorSummary.getBoundingClientRect();
        const popupWidth = Math.min(280, Math.max(0, viewportWidth - edgePadding * 2));

        programColorPortal.style.width = `${popupWidth}px`;
        programColorPortal.style.maxHeight = `${Math.max(0, viewportHeight - edgePadding * 2)}px`;
        programColorForm.style.maxHeight = `${Math.max(0, Math.min(360, viewportHeight - edgePadding * 2))}px`;

        const popup = programColorPortal.getBoundingClientRect();
        const spaceBelow = viewportHeight - anchor.bottom - gap - edgePadding;
        const spaceAbove = anchor.top - gap - edgePadding;
        const placeAbove = popup.height > spaceBelow && spaceAbove > spaceBelow;
        const preferredTop = placeAbove ? anchor.top - popup.height - gap : anchor.bottom + gap;
        const left = Math.min(Math.max(anchor.left, edgePadding), Math.max(edgePadding, viewportWidth - popup.width - edgePadding));
        const top = Math.min(Math.max(preferredTop, edgePadding), Math.max(edgePadding, viewportHeight - popup.height - edgePadding));

        programColorPortal.style.left = `${left}px`;
        programColorPortal.style.top = `${top}px`;
    };

    const scheduleProgramColorPosition = () => {
        if (colorPositionFrame !== null) cancelAnimationFrame(colorPositionFrame);
        colorPositionFrame = requestAnimationFrame(() => {
            colorPositionFrame = null;
            positionProgramColorPicker();
        });
    };

    programColorPicker.addEventListener('toggle', () => {
        if (!programColorPicker.open) {
            restoreProgramColorForm();
            return;
        }

        programColorPortal = document.createElement('div');
        programColorPortal.className = 'program-color-picker-portal';
        programColorPortal.setAttribute('role', 'group');
        programColorPortal.setAttribute('aria-label', 'Pilih warna program');
        document.body.append(programColorPortal);
        programColorPortal.append(programColorForm);
        positionProgramColorPicker();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && programColorPicker.open) {
            programColorPicker.open = false;
            programColorSummary.focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (programColorPicker.open && !programColorPicker.contains(event.target) && !programColorPortal?.contains(event.target)) {
            programColorPicker.open = false;
        }
    });

    window.addEventListener('resize', scheduleProgramColorPosition, { passive: true });
    window.addEventListener('scroll', scheduleProgramColorPosition, { capture: true, passive: true });
    window.visualViewport?.addEventListener('resize', scheduleProgramColorPosition, { passive: true });
    window.visualViewport?.addEventListener('scroll', scheduleProgramColorPosition, { passive: true });
};

const initializeProgramColorPickers = (root = document) => {
    if (root.matches?.('[data-program-color-picker]')) initializeProgramColorPicker(root);
    root.querySelectorAll?.('[data-program-color-picker]').forEach(initializeProgramColorPicker);
};

initializeProgramColorPickers();
new MutationObserver((mutations) => {
    mutations.forEach((mutation) => mutation.addedNodes.forEach((node) => {
        if (node instanceof Element) initializeProgramColorPickers(node);
    }));
}).observe(document.body, { childList: true, subtree: true });

const calendar = document.getElementById('program-calendar');

const compactLegend = document.querySelector('[data-compact-legend]');
if (compactLegend) {
    const more = compactLegend.querySelector('.calendar-legend-more');
    const url = new URL(window.location.href);
    const selectedId = url.searchParams.get('detail')
        ?? (url.searchParams.get('buka') === 'detail' ? url.searchParams.get('program') : null);
    if (selectedId && calendar) {
        const eventId = CSS.escape(`program-${selectedId}`);
        calendar.querySelectorAll(`[data-calendar-event-id="${eventId}"]`).forEach((bar) => {
            bar.classList.add('is-legend-selected');
        });
        const hiddenEvent = calendar.querySelector(`[data-calendar-overflow-event="${eventId}"]`);
        if (hiddenEvent && !calendar.querySelector(`[data-calendar-event-id="${eventId}"]`)) {
            hiddenEvent.closest('details').open = true;
            hiddenEvent.classList.add('is-legend-selected');
        }
        compactLegend.querySelector(`[data-program-legend="${CSS.escape(selectedId)}"]`)?.setAttribute('aria-current', 'true');
    }
    if (more) {
        const summary = more.querySelector('summary');
        document.addEventListener('click', (event) => {
            if (!more.contains(event.target)) more.open = false;
        });
        more.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                more.open = false;
                summary.focus();
            }
        });
    }
}

if (calendar || document.querySelector('[data-spotlight-toggle]')) {
    const updateSpotlightQuery = (ids) => {
        const url = new URL(window.location.href);
        const uniqueIds = [...new Set(ids.map(Number).filter(Number.isInteger))].slice(0, 3);
        if (uniqueIds.length) {
            url.searchParams.set('sorot', uniqueIds.join(','));
        } else {
            url.searchParams.delete('sorot');
        }
        window.location.assign(url);
    };

    const currentSpotlightIds = () => new URL(window.location.href).searchParams.get('sorot')
        ?.split(',').map(Number).filter(Number.isInteger) ?? [];

    document.addEventListener('change', (event) => {
        if (event.target.matches('[data-spotlight-choice]')) {
            const selected = [...document.querySelectorAll('[data-spotlight-choice]:checked')].map((input) => Number(input.value));
            if (selected.length > 3) {
                event.target.checked = false;
                return;
            }
            updateSpotlightQuery(selected);
        }

    });

    document.addEventListener('input', (event) => {
        if (!event.target.matches('[data-spotlight-search]')) return;
        const search = event.target.value.trim().toLocaleLowerCase('id');
        document.querySelectorAll('[data-spotlight-option]').forEach((option) => {
            option.hidden = !option.dataset.programName.toLocaleLowerCase('id').includes(search);
        });
    });

    document.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-spotlight-remove]');
        if (remove) {
            event.preventDefault();
            const removeId = Number(remove.dataset.spotlightRemove);
            updateSpotlightQuery(currentSpotlightIds().filter((id) => id !== removeId));
            return;
        }

        const toggle = event.target.closest('[data-spotlight-toggle]');
        if (toggle) {
            event.preventDefault();
            const id = Number(toggle.dataset.spotlightToggle);
            const selected = currentSpotlightIds();
            updateSpotlightQuery(selected.includes(id) ? selected.filter((selectedId) => selectedId !== id) : [...selected, id]);
        }
    });

    const setHoveredSpotlight = (id, active) => {
        document.querySelectorAll(`[data-spotlight-id="${CSS.escape(id)}"]`).forEach((bar) => {
            bar.classList.toggle('is-spotlight-hovered', active);
        });
    };
    document.addEventListener('pointerover', (event) => {
        const chip = event.target.closest('[data-spotlight-chip]');
        if (chip) setHoveredSpotlight(chip.dataset.spotlightChip, true);
    });
    document.addEventListener('pointerout', (event) => {
        const chip = event.target.closest('[data-spotlight-chip]');
        if (chip && !chip.contains(event.relatedTarget)) setHoveredSpotlight(chip.dataset.spotlightChip, false);
    });
    document.addEventListener('focusin', (event) => {
        const chip = event.target.closest('[data-spotlight-chip]');
        if (chip) setHoveredSpotlight(chip.dataset.spotlightChip, true);
    });
    document.addEventListener('focusout', (event) => {
        const chip = event.target.closest('[data-spotlight-chip]');
        if (chip && !chip.contains(event.relatedTarget)) setHoveredSpotlight(chip.dataset.spotlightChip, false);
    });

    if (calendar && calendar.dataset.readonly !== 'true') {
    const formPanel = document.querySelector('.program-form');
    const isCreateForm = formPanel?.dataset.formMode === 'create';
    const startInput = document.getElementById('fd1');
    const endInput = document.getElementById('fd2');
    const titleInput = document.getElementById('fnp');
    const partnerSelect = document.getElementById('fmt');
    const statusMessage = document.getElementById('calendar-status');
    let activeSelection = null;
    let activePointerId = null;
    let pointerMoveFrame = null;
    let queuedPointerPosition = null;
    const previewCards = new Map();

    const formatDate = (date) => new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: 'UTC',
    }).format(new Date(`${date}T00:00:00Z`));

    const getWeeks = () => Array.from(calendar.querySelectorAll('.wk'));

    const setWeekDaySpans = (week, laneCount) => {
        if (week.dataset.calendarMode === 'minggu') {
            week.querySelectorAll('.week-day-bg').forEach((background) => {
                background.style.gridRow = `2 / span ${laneCount}`;
            });
            return;
        }

        week.querySelectorAll('.dc[data-calendar-date]').forEach((day) => {
            day.style.gridRow = `1 / span ${laneCount + 1}`;
        });
    };

    const resetWeekGrid = (week) => {
        const baseLaneCount = Number(week.dataset.calendarBaseLanes);
        week.dataset.calendarLanes = String(baseLaneCount);
        week.style.gridTemplateRows = week.dataset.calendarBaseRows;
        setWeekDaySpans(week, baseLaneCount);
    };

    const clearSelectionPreview = (restoreRows = true) => {
        previewCards.forEach((preview) => preview.remove());
        previewCards.clear();

        if (restoreRows) {
            getWeeks().forEach(resetWeekGrid);
        }
    };

    const dateForPoint = (clientX, clientY) => {
        const week = getWeeks().find((weekElement) => {
            const bounds = weekElement.getBoundingClientRect();

            return clientX >= bounds.left && clientX <= bounds.right
                && clientY >= bounds.top && clientY <= bounds.bottom;
        });

        if (!week) {
            return null;
        }

        const uniqueDates = new Map();
        week.querySelectorAll('[data-calendar-date]').forEach((cell) => {
            const date = cell.dataset.calendarDate;
            if (!uniqueDates.has(date)) {
                uniqueDates.set(date, cell.getBoundingClientRect());
            }
        });

        let nearestDate = null;
        let nearestDistance = Number.POSITIVE_INFINITY;
        uniqueDates.forEach((bounds, date) => {
            const center = bounds.left + (bounds.width / 2);
            const distance = Math.abs(clientX - center);
            if (distance < nearestDistance) {
                nearestDistance = distance;
                nearestDate = date;
            }
        });

        return nearestDate;
    };

    const weekDates = (week) => [...new Set(
        Array.from(week.querySelectorAll('[data-calendar-date]'), (cell) => cell.dataset.calendarDate),
    )].sort();

    const columnRangeFor = (week, startDate, endDate) => {
        const dates = weekDates(week);
        const firstIndex = dates.findIndex((date) => date >= startDate && date <= endDate);
        const lastIndex = dates.findLastIndex((date) => date >= startDate && date <= endDate);

        if (firstIndex < 0 || lastIndex < firstIndex) {
            return null;
        }

        return { first: firstIndex + 1, last: lastIndex + 1 };
    };

    const getFreeLane = (week, firstColumn, lastColumn) => {
        const occupied = Array.from(week.querySelectorAll('.bar:not(.calendar-selection-preview)'), (bar) => ({
            lane: Number(bar.dataset.calendarLane),
            first: Number(bar.dataset.calendarCol),
            last: Number(bar.dataset.calendarCol) + Number(bar.dataset.calendarSpan) - 1,
        }));
        let lane = 0;

        while (occupied.some((item) => item.lane === lane && !(lastColumn < item.first || firstColumn > item.last))) {
            lane++;
        }

        return lane;
    };

    const setWeekLaneCount = (week, laneCount) => {
        const nextCount = Math.max(Number(week.dataset.calendarBaseLanes), laneCount);
        week.dataset.calendarLanes = String(nextCount);
        week.style.gridTemplateRows = week.dataset.calendarMode === 'minggu'
            ? `auto repeat(${nextCount}, minmax(72px, auto))`
            : `26px repeat(${nextCount}, 28px)`;
        setWeekDaySpans(week, nextCount);
    };

    const previewDetails = () => ({
        title: titleInput?.value.trim() || 'Program baru',
        partner: partnerSelect?.selectedOptions[0]?.textContent.trim() || 'Pilih mitra',
    });

    const updatePreviewCard = (week, firstColumn, span, lane, startDate, endDate, title, partner) => {
        let preview = previewCards.get(week);
        const isNew = !preview;
        const previousBounds = preview?.getBoundingClientRect();

        if (!preview) {
            preview = document.createElement('div');
            preview.className = `bar calendar-program-preview calendar-selection-preview calendar-selection-preview--entering${week.dataset.calendarMode === 'minggu' ? ' week-event' : ''}`;
            previewCards.set(week, preview);
        }

        setWeekLaneCount(week, lane + 1);
        preview.dataset.calendarCol = String(firstColumn);
        preview.dataset.calendarSpan = String(span);
        preview.dataset.calendarLane = String(lane);
        preview.style.gridColumn = `${firstColumn} / span ${span}`;
        preview.style.gridRow = String(lane + 2);
        preview.setAttribute('aria-label', `Pratinjau ${title}, ${formatDate(startDate)} sampai ${formatDate(endDate)}`);

        if (week.dataset.calendarMode === 'minggu') {
            let heading = preview.querySelector('strong');
            let details = preview.querySelector('span');
            if (!heading || !details) {
                heading = document.createElement('strong');
                details = document.createElement('span');
                preview.replaceChildren(heading, details);
            }
            heading.textContent = `${title} · ${partner}`;
            details.textContent = `${formatDate(startDate)} – ${formatDate(endDate)}`;
        } else {
            preview.textContent = title;
        }

        if (isNew) {
            week.append(preview);
            preview.addEventListener('animationend', () => preview.classList.remove('calendar-selection-preview--entering'), { once: true });
            return;
        }

        const nextBounds = preview.getBoundingClientRect();
        const offsetX = previousBounds.left - nextBounds.left;
        const offsetY = previousBounds.top - nextBounds.top;
        if (Math.abs(offsetX) > 1 || Math.abs(offsetY) > 1) {
            preview.style.transition = 'none';
            preview.style.transform = `translate(${offsetX}px, ${offsetY}px)`;
            preview.getBoundingClientRect();
            requestAnimationFrame(() => {
                preview.style.transition = '';
                preview.style.transform = '';
            });
        }
    };

    const renderRangePreview = (startDate, endDate) => {
        const firstDate = startDate < endDate ? startDate : endDate;
        const lastDate = startDate > endDate ? startDate : endDate;
        const { title, partner } = previewDetails();
        const activeWeeks = new Set();

        getWeeks().forEach((week) => {
            const columns = columnRangeFor(week, firstDate, lastDate);
            if (!columns) {
                return;
            }

            const lane = getFreeLane(week, columns.first, columns.last);
            activeWeeks.add(week);
            updatePreviewCard(week, columns.first, columns.last - columns.first + 1, lane, firstDate, lastDate, title, partner);
        });

        previewCards.forEach((preview, week) => {
            if (!activeWeeks.has(week)) {
                preview.remove();
                previewCards.delete(week);
                resetWeekGrid(week);
            }
        });
    };

    const renderFormPreview = () => {
        if (!isCreateForm || !startInput?.value || !endInput?.value || endInput.value < startInput.value) {
            clearSelectionPreview();
            return;
        }

        renderRangePreview(startInput.value, endInput.value);
    };

    const openProgramPanel = (startDate, endDate) => {
        if (isCreateForm) {
            startInput.value = startDate;
            endInput.value = endDate;
            startInput.dispatchEvent(new Event('input', { bubbles: true }));
            startInput.dispatchEvent(new Event('change', { bubbles: true }));
            endInput.dispatchEvent(new Event('input', { bubbles: true }));
            endInput.dispatchEvent(new Event('change', { bubbles: true }));
            renderFormPreview();
            startInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
            startInput.focus({ preventScroll: true });
            statusMessage.textContent = `Tanggal program terpilih: ${formatDate(startDate)} sampai ${formatDate(endDate)}.`;
            return;
        }

        const destination = new URL(calendar.dataset.addProgramUrl, window.location.origin);
        destination.searchParams.set('tanggal_mulai', startDate);
        destination.searchParams.set('tanggal_selesai', endDate);
        window.location.assign(destination);
    };

    calendar.addEventListener('pointerdown', (event) => {
        if (event.button !== 0 || event.target.closest('.bar, .calendar-day-overflow')) {
            return;
        }

        const dateCell = event.target.closest('[data-calendar-date]');
        if (!dateCell) {
            return;
        }

        event.preventDefault();
        activePointerId = event.pointerId;
        activeSelection = {
            start: dateCell.dataset.calendarDate,
            end: dateCell.dataset.calendarDate,
        };
        calendar.classList.add('calendar-is-selecting');
        renderRangePreview(activeSelection.start, activeSelection.end);
    });

    const updateSelectionFromPointer = () => {
        pointerMoveFrame = null;
        if (!activeSelection || !queuedPointerPosition) {
            return;
        }

        const { x, y } = queuedPointerPosition;
        queuedPointerPosition = null;
        const date = dateForPoint(x, y);
        if (date && date !== activeSelection.end) {
            activeSelection.end = date;
            renderRangePreview(activeSelection.start, activeSelection.end);
        }
    };

    document.addEventListener('pointermove', (event) => {
        if (activePointerId !== event.pointerId || !activeSelection) {
            return;
        }

        queuedPointerPosition = { x: event.clientX, y: event.clientY };
        if (pointerMoveFrame === null) {
            pointerMoveFrame = requestAnimationFrame(updateSelectionFromPointer);
        }
    });

    document.addEventListener('pointerup', (event) => {
        if (activePointerId !== event.pointerId || !activeSelection) {
            return;
        }

        if (pointerMoveFrame !== null) {
            cancelAnimationFrame(pointerMoveFrame);
            pointerMoveFrame = null;
        }
        const date = dateForPoint(event.clientX, event.clientY)
            || (queuedPointerPosition ? dateForPoint(queuedPointerPosition.x, queuedPointerPosition.y) : null)
            || activeSelection.end;
        queuedPointerPosition = null;
        const startDate = activeSelection.start < date ? activeSelection.start : date;
        const endDate = activeSelection.start > date ? activeSelection.start : date;
        activePointerId = null;
        activeSelection = null;
        calendar.classList.remove('calendar-is-selecting');
        openProgramPanel(startDate, endDate);
    });

    document.addEventListener('pointercancel', (event) => {
        if (activePointerId === event.pointerId) {
            if (pointerMoveFrame !== null) {
                cancelAnimationFrame(pointerMoveFrame);
                pointerMoveFrame = null;
            }
            queuedPointerPosition = null;
            activePointerId = null;
            activeSelection = null;
            calendar.classList.remove('calendar-is-selecting');
            if (isCreateForm) {
                renderFormPreview();
            } else {
                clearSelectionPreview();
            }
        }
    });

    [startInput, endInput, titleInput].forEach((input) => {
        input?.addEventListener('input', renderFormPreview);
        input?.addEventListener('change', renderFormPreview);
    });
    partnerSelect?.addEventListener('change', renderFormPreview);
    renderFormPreview();
    }
}
