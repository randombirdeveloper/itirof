export default function initFranchiseActions(root = document) {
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
        if (payload && payload.ok) {
            form.reset();
        }
    });
}
