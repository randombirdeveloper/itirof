export default function initAnnouncementBar(root) {
    if (!root) {
        return;
    }

    const storagePrefix = 'an_dismissed_';
    const items = root.querySelectorAll('[data-announcement-item]');
    items.forEach((item) => {
        const slug = item.getAttribute('data-announcement-item') || '';
        if (!slug) {
            return;
        }
        try {
            if (window.sessionStorage.getItem(storagePrefix + slug) === '1') {
                item.hidden = true;
            }
        } catch (_err) {
            item.hidden = false;
        }
    });

    const buttons = root.querySelectorAll('[data-announcement-dismiss]');
    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const slug = button.getAttribute('data-announcement-dismiss') || '';
            const card = button.closest('[data-announcement-item]');
            if (card) {
                card.hidden = true;
            }
            if (slug) {
                try {
                    window.sessionStorage.setItem(storagePrefix + slug, '1');
                } catch (_err) {
                    return;
                }
            }
        });
    });
}

export function init(root) {
    initAnnouncementBar(root);
}
