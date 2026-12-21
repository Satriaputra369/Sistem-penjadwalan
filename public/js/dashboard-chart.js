(() => {
    document.querySelectorAll('[data-income-chart]').forEach((chart) => {
        const tooltip = chart.querySelector('.income-chart-tooltip');

        if (!tooltip) {
            return;
        }

        const monthLabel = tooltip.querySelector('[data-tooltip-month]');
        const receivedAmount = tooltip.querySelector('[data-tooltip-received]');
        const pendingAmount = tooltip.querySelector('[data-tooltip-pending]');
        const totalAmount = tooltip.querySelector('[data-tooltip-total]');
        let hideTimeout;

        const hideTooltip = () => {
            tooltip.classList.remove('is-visible');
            tooltip.setAttribute('aria-hidden', 'true');
        };

        const scheduleHideTooltip = (column) => {
            window.clearTimeout(hideTimeout);
            hideTimeout = window.setTimeout(() => {
                if (!column.matches(':focus')) {
                    hideTooltip();
                }
            }, 80);
        };

        const showTooltip = (column, pointerEvent = null) => {
            window.clearTimeout(hideTimeout);
            monthLabel.textContent = column.dataset.month;
            receivedAmount.textContent = column.dataset.received;
            pendingAmount.textContent = column.dataset.pending;
            totalAmount.textContent = column.dataset.total;
            tooltip.classList.add('is-visible');
            tooltip.setAttribute('aria-hidden', 'false');

            const chartBounds = chart.getBoundingClientRect();
            const columnBounds = column.getBoundingClientRect();
            const anchorX = pointerEvent?.clientX ?? columnBounds.left + columnBounds.width / 2;
            const anchorY = pointerEvent?.clientY ?? columnBounds.top + columnBounds.height / 2;
            const maxLeft = Math.max(8, chartBounds.width - tooltip.offsetWidth - 8);
            const left = Math.min(
                Math.max(8, anchorX - chartBounds.left + 12),
                maxLeft,
            );
            let top = anchorY - chartBounds.top - tooltip.offsetHeight - 12;

            if (top < 8) {
                top = anchorY - chartBounds.top + 12;
            }

            top = Math.min(Math.max(8, top), chartBounds.height - tooltip.offsetHeight - 8);
            tooltip.style.left = `${left}px`;
            tooltip.style.top = `${top}px`;
        };

        chart.querySelectorAll('[data-income-chart-column]').forEach((column) => {
            column.querySelectorAll('.income-chart-stack > span').forEach((barSegment) => {
                barSegment.addEventListener('pointerenter', (event) => showTooltip(column, event));
                barSegment.addEventListener('pointermove', (event) => showTooltip(column, event));
                barSegment.addEventListener('pointerleave', () => scheduleHideTooltip(column));
            });

            column.addEventListener('focus', () => showTooltip(column));
            column.addEventListener('blur', hideTooltip);
        });
    });
})();
