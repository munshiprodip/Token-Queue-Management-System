'use strict';

const KIOSK_URL_PATTERN = /^https?:\/\/[^/]+\/kiosk\/[a-z0-9-]+(?:[?#].*)?$/i;

chrome.runtime.onMessage.addListener((message, sender, sendResponse) => {
    if (!message || message.type !== 'TQMS_CLOSE_KIOSK_WINDOW') {
        return;
    }

    const windowId = sender?.tab?.windowId;
    const senderUrl = sender?.url || sender?.tab?.url || '';

    if (typeof windowId !== 'number' || !KIOSK_URL_PATTERN.test(senderUrl)) {
        sendResponse({ closed: false });
        return;
    }

    chrome.windows.remove(windowId, () => {
        sendResponse({ closed: !chrome.runtime.lastError });
    });

    return true;
});
