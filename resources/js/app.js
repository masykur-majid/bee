//

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';

document.addEventListener('DOMContentLoaded', () => {
    const autoCollapseFilamentGroups = () => {
        document.querySelectorAll('.fi-ta-group-header-row, .fi-ta-group-header').forEach((row) => {
            if (row.dataset.autoCollapsed === '1') return;
            row.dataset.autoCollapsed = '1';

            const btn = row.querySelector('button');
            if (btn) {
                btn.click();
            }
        });
    };

    autoCollapseFilamentGroups();

    new MutationObserver(() => {
        autoCollapseFilamentGroups();
    }).observe(document.body, { childList: true, subtree: true });
});
