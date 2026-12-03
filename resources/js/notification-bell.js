// Inbox polling is read-only. Opening the bell never changes read state or sends a message.
export function initNotificationBells() {
    document.querySelectorAll('[data-notification-menu]').forEach((menu) => {
        const label = menu.querySelector('[data-notification-label]');
        const count = menu.querySelector('[data-notification-count]');
        const preview = menu.querySelector('[data-notification-preview]');
        const target = menu.querySelector('a[href]')?.href;
        if (!label || !count || !preview || !target) return;
        let busy = false;
        let expired = false;
        async function update() {
            if (busy || expired || document.hidden) return;
            busy = true;
            try {
                const response = await fetch(menu.dataset.summaryUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
                if (response.status === 401 || response.status === 403) { expired = true; return; }
                if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return;
                const data = await response.json();
                if (!Number.isSafeInteger(data.unread) || data.unread < 0 || !Array.isArray(data.messages)) return;
                label.setAttribute('aria-label', `Notifications, ${data.unread} unread`);
                count.hidden = data.unread === 0;
                count.textContent = data.unread > 99 ? '99+' : String(data.unread);
                const fragment = document.createDocumentFragment();
                data.messages.slice(0, 5).forEach((message) => {
                    const link = document.createElement('a');
                    link.className = 'rc-notification-preview'; link.href = target;
                    const heading = document.createElement('strong'); heading.textContent = message.title;
                    const time = document.createElement('small'); time.textContent = message.time;
                    link.append(heading, time); fragment.append(link);
                });
                if (!data.messages.length) {
                    const empty = document.createElement('p'); empty.className = 'rc-empty'; empty.textContent = 'No unread notifications.'; fragment.append(empty);
                }
                preview.replaceChildren(fragment);
            } catch { /* Keep the server-rendered inbox when the connection is unavailable. */ }
            finally { busy = false; }
        }
        menu.addEventListener('toggle', () => { if (menu.open) update(); });
        document.addEventListener('click', (event) => { if (!menu.contains(event.target)) menu.open = false; });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && menu.open) { menu.open = false; label.focus(); } });
        document.addEventListener('visibilitychange', () => { if (!document.hidden) update(); });
        window.setInterval(update, 30000);
    });
}
