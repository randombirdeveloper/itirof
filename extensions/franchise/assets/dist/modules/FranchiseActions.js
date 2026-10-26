export function init(root = document) {
    const form = root.querySelector('[data-franchise-apply-form="1"]');
    if (!form || form.dataset.bound === '1') {
        return;
    }
    form.dataset.bound = '1';

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(form);
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: formData,
        });
        const payload = await response.json();
        let notice = form.querySelector('[data-franchise-feedback]');
        if (!notice) {
            notice = document.createElement('div');
            notice.dataset.franchiseFeedback = '1';
            form.prepend(notice);
        }
        const ok = Boolean(payload && payload.ok);
        notice.className = ok ? 'alert alert-success' : 'alert alert-danger';
        notice.textContent = (payload && payload.message) ? String(payload.message) : '';
        if (ok) {
            form.reset();
        }
    });
}

export default init;
