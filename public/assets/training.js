window.initTrainingSelects = (root = document) => {
    root.querySelectorAll('select[data-searchable]').forEach(select => {
        if (! select.tomselect) { new TomSelect(select, {create: false, allowEmptyOption: true, maxOptions: 300, dropdownParent: 'body'}); }
    });
    const packageSelect = root.querySelector('select[name="course_package_id"]');
    const activation = root.querySelector('[data-package-activation]');
    if (packageSelect && activation && !packageSelect.dataset.activationLinked) {
        packageSelect.dataset.activationLinked = '1';
        const updateActivation = () => {
            activation.hidden = !packageSelect.value;
            activation.disabled = !packageSelect.value;
        };
        packageSelect.addEventListener('change', updateActivation);
        updateActivation();
    }
    const classStart = root.querySelector('input[name="starts_on"]');
    const scheduleFrom = root.querySelector('input[name="schedule_from"]');
    if (classStart && scheduleFrom && !root.querySelector('input[name="version"]') && !classStart.dataset.scheduleLinked) {
        classStart.dataset.scheduleLinked = '1';
        scheduleFrom.addEventListener('input', () => { scheduleFrom.dataset.edited = '1'; });
        classStart.addEventListener('input', () => { if (!scheduleFrom.dataset.edited) scheduleFrom.value = classStart.value; });
    }
    window.initScheduling?.(root);
};
window.initTrainingSelects();
