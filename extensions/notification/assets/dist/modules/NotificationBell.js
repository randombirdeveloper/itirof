export default class NotificationBell {
    static init(root) {
        if (!root) {
            return;
        }
        const toggleBtn = root.querySelector('[data-notification-toggle]');
        const panel = root.querySelector('[data-notification-panel]');
        const feedUrl = root.dataset.feedUrl || '';
        let etag = '';

        if (toggleBtn && panel) {
            toggleBtn.addEventListener('click', () => {
                panel.hidden = !panel.hidden;
            });
        }

        const refresh = async () => {
            if (!feedUrl) {
                return;
            }
            const headers = { 'Accept': 'application/json' };
            if (etag) {
                headers['If-None-Match'] = etag;
            }
            const res = await fetch(feedUrl, { credentials: 'same-origin', headers });
            if (res.status === 304 || !res.ok) {
                return;
            }
            const nextTag = res.headers.get('ETag');
            if (nextTag) {
                etag = nextTag;
            }
            const body = await res.json();
            const countSpan = toggleBtn ? toggleBtn.querySelector('span') : null;
            if (countSpan && body && body.data && typeof body.data.unread_count === 'number') {
                countSpan.textContent = String(body.data.unread_count);
            }
        };

        const intervalSec = Math.max(10, parseInt(root.dataset.pollInterval || '30', 10));
        window.setInterval(refresh, intervalSec * 1000);
    }
}

