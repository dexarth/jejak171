/*
 * JEJAK171 service worker: lets the check-in counter page open and reload with no connection.
 *
 * It keeps two things on the device:
 *  - the built app files (JS, CSS, fonts) that the counter pages need, and
 *  - the last copy of the counter pages themselves (/check-in and /check-in/{program}).
 *
 * Nothing else is cached: no API answers, no other pages, no roll data. The counter page copy holds the
 * program, the counters and the signed-in user's last few check-ins (name and masked IC), so it is
 * deleted at logout (see lib/service-worker.ts). Entries typed while offline are in IndexedDB, not here.
 *
 * It is plain JavaScript on purpose: no build step, no PWA plugin.
 */

const ASSETS = 'jejak171-assets-v1';
const PAGES = 'jejak171-pages-v1';

// The built entry points whose files (and their static imports) are needed to show the counter pages.
const ENTRIES = [
    'resources/js/app.tsx',
    'resources/css/app.css',
    'resources/js/pages/checkin/index.tsx',
    'resources/js/pages/checkin/show.tsx',
];

const COUNTER_PAGE = /^\/check-in(\/\d+)?\/?$/;

/** The files of the entries above, with everything they import, as /build/... paths. */
async function wantedAssets() {
    const manifest = await (
        await fetch('/build/manifest.json', { cache: 'no-store' })
    ).json();
    const wanted = new Set();

    const add = (key) => {
        const chunk = manifest[key];

        if (!chunk || wanted.has(`/build/${chunk.file}`)) {
            return;
        }

        wanted.add(`/build/${chunk.file}`);
        (chunk.css ?? []).forEach((file) => wanted.add(`/build/${file}`));
        (chunk.assets ?? []).forEach((file) => wanted.add(`/build/${file}`));
        (chunk.imports ?? []).forEach(add);
    };

    ENTRIES.forEach(add);

    // The fonts the layout asks for.
    try {
        const text = await (
            await fetch('/build/fonts-manifest.json', { cache: 'no-store' })
        ).text();

        for (const match of text.matchAll(
            /\/build\/assets\/[^"\\)]+\.woff2/g,
        )) {
            wanted.add(match[0]);
        }

        const fonts = JSON.parse(text);

        if (fonts?.style?.file) {
            wanted.add(`/build/${fonts.style.file}`);
        }
    } catch {
        // Fonts are optional.
    }

    return wanted;
}

/** Stores what is missing and drops what the current build no longer uses. Safe to repeat. */
async function precache() {
    const wanted = await wantedAssets();
    const cache = await caches.open(ASSETS);
    const have = new Set(
        (await cache.keys()).map((request) => new URL(request.url).pathname),
    );

    for (const path of wanted) {
        if (!have.has(path)) {
            await cache.add(path);
        }
    }

    for (const path of have) {
        if (!wanted.has(path)) {
            await cache.delete(path);
        }
    }
}

self.addEventListener('install', (event) => {
    event.waitUntil(precache().then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        (async () => {
            for (const name of await caches.keys()) {
                if (name !== ASSETS && name !== PAGES) {
                    await caches.delete(name);
                }
            }

            await self.clients.claim();
        })(),
    );
});

/** Network first, so a connected counter always sees the current page. Falls back to the last copy. */
async function counterPage(request) {
    const cache = await caches.open(PAGES);
    const key = new URL(request.url).pathname.replace(/\/$/, '');

    try {
        // A weak connection can hang for a long time: give up after a few seconds and use the copy.
        const response = await fetch(request, {
            signal: AbortSignal.timeout(4000),
        });

        if (response.ok && !response.redirected) {
            await cache.put(key, response.clone());
        }

        return response;
    } catch (error) {
        const copy = await cache.match(key);

        if (copy) {
            return copy;
        }

        throw error;
    }
}

async function builtFile(request) {
    const cache = await caches.open(ASSETS);
    const hit = await cache.match(request);

    if (hit) {
        return hit;
    }

    const response = await fetch(request);

    if (response.ok) {
        await cache.put(request, response.clone());
    }

    return response;
}

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (url.pathname.startsWith('/build/assets/')) {
        event.respondWith(builtFile(request));

        return;
    }

    // Only a full page load of a counter page. Inertia's own page requests (X-Inertia) pass through.
    if (request.mode === 'navigate' && COUNTER_PAGE.test(url.pathname)) {
        event.respondWith(counterPage(request));
    }
});

self.addEventListener('message', (event) => {
    const data = event.data ?? {};

    // The page asks for its own copy to be stored, because a page opened by in-app navigation never went
    // through the fetch handler above.
    if (data.type === 'cache-page' && COUNTER_PAGE.test(data.path ?? '')) {
        event.waitUntil(
            (async () => {
                const response = await fetch(data.path, {
                    credentials: 'same-origin',
                    headers: { Accept: 'text/html' },
                });

                if (response.ok && !response.redirected) {
                    await (
                        await caches.open(PAGES)
                    ).put(data.path.replace(/\/$/, ''), response);
                }

                await precache();
            })().catch(() => {}),
        );
    }
});
