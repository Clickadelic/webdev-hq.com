import { act, createElement } from 'react';
import { createRoot } from 'react-dom/client';
import CookieNotice from '../resources/js/layouts/public-layout/cookie-notice';

// Run in a Vite-served page: import('/tests/cookie-notice.browser.js').then(m => m.testCookieNotice()).
export async function testCookieNotice() {
    const previousConsent = localStorage.getItem('cookie_consent');
    const previousActEnvironment = globalThis.IS_REACT_ACT_ENVIRONMENT;
    const container = document.createElement('div');
    document.body.appendChild(container);
    globalThis.IS_REACT_ACT_ENVIRONMENT = true;
    let root = createRoot(container);

    try {
        localStorage.removeItem('cookie_consent');
        await act(() => root.render(createElement(CookieNotice)));
        const acceptButton = container.querySelector('button');
        if (!acceptButton) throw new Error('Notice should appear without consent');

        await act(() => acceptButton.click());
        if (localStorage.getItem('cookie_consent') !== 'true' || container.querySelector('button')) {
            throw new Error('Accepting should save consent and hide the notice');
        }

        await act(() => root.unmount());
        root = createRoot(container);
        await act(() => root.render(createElement(CookieNotice)));
        if (container.querySelector('button')) throw new Error('Saved consent should keep the notice hidden');

        await act(() => {
            localStorage.removeItem('cookie_consent');
            window.dispatchEvent(new StorageEvent('storage', { key: 'cookie_consent' }));
        });
        if (!container.querySelector('button')) throw new Error('Removing consent should show the notice');
    } finally {
        await act(() => root.unmount());
        container.remove();
        if (previousConsent === null) localStorage.removeItem('cookie_consent');
        else localStorage.setItem('cookie_consent', previousConsent);
        globalThis.IS_REACT_ACT_ENVIRONMENT = previousActEnvironment;
    }
}
