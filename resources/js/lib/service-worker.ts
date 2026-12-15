/**
 * The service worker (public/sw.js) lets the counter page reload with no connection. It is only used in a
 * production build: in development the page is served by Vite, which a cached copy would break.
 */

const PAGE_CACHE = 'jejak171-pages-v1';

export function registerServiceWorker(): void {
    if (!import.meta.env.PROD || !('serviceWorker' in navigator)) {
        return;
    }

    window.addEventListener('load', () => {
        void navigator.serviceWorker.register('/sw.js').catch(() => {
            // The counter still works online and the offline queue still works without it.
        });
    });
}

/** Asks the service worker to keep a copy of this counter page for a reload without connection. */
export async function cacheCounterPage(path: string): Promise<void> {
    if (!import.meta.env.PROD || !('serviceWorker' in navigator)) {
        return;
    }

    try {
        const registration = await navigator.serviceWorker.ready;

        registration.active?.postMessage({ type: 'cache-page', path });
    } catch {
        // Not available: nothing to do.
    }
}

/** Deletes the stored counter pages. Done at logout, as they hold names and masked ICs. */
export async function clearCachedPages(): Promise<void> {
    if (typeof caches === 'undefined') {
        return;
    }

    await caches.delete(PAGE_CACHE);
}
