(() => {
    'use strict';

    const kioskPathPattern = /^\/kiosk\/[a-z0-9-]+$/i;
    if (!kioskPathPattern.test(window.location.pathname)) {
        return;
    }

    window.addEventListener('tqms-kiosk-exit', () => {
        try {
            chrome.runtime.sendMessage({ type: 'TQMS_CLOSE_KIOSK_WINDOW' });
        } catch {
            // Extension context unavailable
        }
    });
})();
