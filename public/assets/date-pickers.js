(() => {
    const locale = () => window.flatpickr?.l10ns?.vn || 'default';

    window.initDatePickers = (root = document) => {
        if (!window.flatpickr) return;
        root.querySelectorAll('input[type="date"], input[type="time"], input[type="month"]').forEach(input => {
            if (input._flatpickr) return;
            const isTime = input.type === 'time';
            const isMonth = input.type === 'month';
            const picker = window.flatpickr(input, {
                locale: locale(),
                disableMobile: true,
                allowInput: false,
                appendTo: document.body,
                position: 'auto',
                monthSelectorType: 'static',
                onReady: (_dates, _value, picker) => {
                    const actions = document.createElement('div');
                    actions.className = 'ec-flatpickr-actions';
                    const clear = document.createElement('button');
                    clear.type = 'button';
                    clear.className = 'ec-flatpickr-clear';
                    clear.textContent = 'Xóa';
                    clear.addEventListener('click', () => { picker.clear(); picker.close(); });
                    actions.append(clear);
                    if (!isTime) {
                        const today = document.createElement('button');
                        today.type = 'button';
                        today.className = 'ec-flatpickr-today';
                        today.textContent = isMonth ? 'Tháng này' : 'Hôm nay';
                        today.disabled = !picker.isEnabled(new Date());
                        today.addEventListener('click', () => { picker.setDate(new Date(), true); picker.close(); });
                        actions.append(today);
                    }
                    picker.calendarContainer.append(actions);
                },
                ...(isMonth ? {
                    altInput: true,
                    altInputClass: 'form-control date-picker-display month-picker-display',
                    plugins: [new window.monthSelectPlugin({shorthand:false,dateFormat:'Y-m',altFormat:'m/Y'})]
                } : isTime ? {
                    altInput: true,
                    altFormat: 'H:i',
                    altInputClass: 'form-control time-picker-display',
                    enableTime: true,
                    noCalendar: true,
                    time_24hr: true,
                    dateFormat: 'H:i',
                    minuteIncrement: 5
                } : {
                    altInput: true,
                    altFormat: 'd/m/Y',
                    altInputClass: 'form-control date-picker-display',
                    dateFormat: 'Y-m-d',
                    ariaDateFormat: 'l, j F Y'
                })
            });
            if (input.id && picker.altInput) {
                const displayId = `${input.id}-picker`;
                picker.altInput.id = displayId;
                if (input.getAttribute('aria-describedby')) picker.altInput.setAttribute('aria-describedby', input.getAttribute('aria-describedby'));
                if (input.getAttribute('aria-label')) picker.altInput.setAttribute('aria-label', input.getAttribute('aria-label'));
                document.querySelectorAll('label[for]').forEach(label => {
                    if (label.htmlFor === input.id) label.htmlFor = displayId;
                });
                input.dataset.datePickerDisplayId = displayId;
            }
        });
    };

    window.destroyDatePickers = (root = document) => {
        root.querySelectorAll('input').forEach(input => {
            const displayId = input.dataset.datePickerDisplayId;
            if (displayId) {
                document.querySelectorAll('label[for]').forEach(label => {
                    if (label.htmlFor === displayId) label.htmlFor = input.id;
                });
                delete input.dataset.datePickerDisplayId;
            }
            input._flatpickr?.destroy();
        });
    };

    window.initDatePickers();
})();
