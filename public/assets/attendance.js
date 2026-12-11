(() => {
    const styles = {
        present: ['success', 'Có mặt'],
        late: ['info', 'Muộn'],
        excused: ['warning', 'Vắng phép'],
        unexcused: ['danger', 'Vắng KP'],
        unmarked: ['secondary', 'Chưa điểm danh']
    };

    function init(form) {
        if (form.dataset.attendanceReady) return;
        form.dataset.attendanceReady = '1';
        const rows = [...form.querySelectorAll('[data-attendance-row]')];
        const statusInput = row => row.querySelector('[data-attendance-status]');
        const setState = (row, state) => {
            const value = state === 'unmarked' ? '' : state;
            statusInput(row).value = value;
            row.querySelectorAll('[data-attendance-choice]').forEach(button => {
                const active = button.dataset.attendanceChoice === state;
                if (button.dataset.attendanceChoice === 'unmarked') {
                    button.setAttribute('aria-pressed', String(active));
                    return;
                }
                const color = styles[button.dataset.attendanceChoice][0];
                button.classList.toggle(`btn-${color}`, active);
                button.classList.toggle(`btn-outline-${color}`, !active);
                button.setAttribute('aria-pressed', String(active));
            });
            update();
        };
        const update = () => {
            const counts = {present: 0, excused: 0, unexcused: 0, unmarked: 0};
            rows.forEach(row => {
                const state = statusInput(row).value;
                if (state === 'present' || state === 'late') counts.present++;
                else if (state === 'excused') counts.excused++;
                else if (state === 'unexcused') counts.unexcused++;
                else counts.unmarked++;
            });
            for (const [key, value] of Object.entries(counts)) {
                form.querySelectorAll(`[data-attendance-count="${key}"]`).forEach(target => target.textContent = value);
            }
            const total = rows.length;
            const rate = form.querySelector('[data-attendance-count="rate"]');
            if (rate) rate.textContent = `${total ? Math.round(counts.present * 100 / total) : 0}%`;
            const progress = form.querySelector('[data-attendance-progress]');
            if (progress) progress.style.width = `${total ? Math.round(counts.present * 100 / total) : 0}%`;
            const reasonWrap = form.querySelector('[data-attendance-reason-wrap]');
            if (reasonWrap) {
                const needsReason = rows.some(row => {
                    if (row.dataset.saved !== '1') return false;
                    const changedStatus = statusInput(row).value !== row.dataset.originalStatus;
                    const packageInput = row.querySelector('[data-package-input]');
                    const changedPackage = packageInput && packageInput.value !== row.dataset.originalPackage;
                    return changedStatus || changedPackage;
                });
                reasonWrap.hidden = !needsReason;
                reasonWrap.querySelector('input').required = needsReason;
            }
        };

        rows.forEach(row => {
            const initial = statusInput(row).value || 'unmarked';
            row.querySelectorAll('[data-attendance-choice]').forEach(button => {
                button.addEventListener('click', () => setState(row, button.dataset.attendanceChoice));
            });
            const packageInput = row.querySelector('[data-package-input]');
            packageInput?.addEventListener('change', update);
            setState(row, initial);
        });
        form.querySelectorAll('[data-attendance-bulk]').forEach(button => {
            button.addEventListener('click', () => rows.forEach(row => setState(row, button.dataset.attendanceBulk)));
        });
        const search = form.querySelector('[data-attendance-search]');
        const noResults = form.querySelector('[data-attendance-no-results]');
        search?.addEventListener('input', () => {
            const query = search.value.trim().toLocaleLowerCase('vi');
            let visible = 0;
            rows.forEach(row => {
                const match = !query || row.dataset.studentName.includes(query);
                row.hidden = !match;
                if (match) visible++;
            });
            if (noResults) noResults.hidden = visible > 0;
        });
        update();
    }

    const dateFilter = document.querySelector('#session-day');
    if (dateFilter && !dateFilter.dataset.autoSubmitReady) {
        dateFilter.dataset.autoSubmitReady = '1';
        dateFilter.addEventListener('change', () => dateFilter.form.requestSubmit());
    }

    const classFilter = document.querySelector('.attendance-class-form select[name="class_id"]');
    if (classFilter && !classFilter.dataset.autoSubmitReady) {
        classFilter.dataset.autoSubmitReady = '1';
        classFilter.addEventListener('change', () => {
            if (!classFilter.value) return;
            classFilter.form.requestSubmit();
        });
    }

    document.querySelectorAll('form[data-attendance-form]').forEach(init);
})();
