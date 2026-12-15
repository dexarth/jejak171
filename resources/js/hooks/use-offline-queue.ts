import { useCallback, useEffect, useRef, useState } from 'react';
import {
    enqueue as saveEntry,
    list,
    markReview,
    offlineQueueAvailable,
    outgoing,
    purgeStale,
    remove,
} from '@/lib/offline-queue';
import type { OfflineEntry, QueueItem } from '@/lib/offline-queue';
import { sync as syncRoute } from '@/routes/checkin';

type Options = {
    programId: number;
    userId: number;
    /** Called after the server dealt with entries, with the program's new attendance count. */
    onSynced: (attendanceCount: number) => void;
};

type Result = {
    client_id: string;
    status: 'recorded' | 'already_recorded' | 'needs_review';
    message: string | null;
};

const BATCH = 50;
const RETRY_MS = 15_000;
const PING_MS = 8_000;

const xsrfToken = (): string =>
    decodeURIComponent(
        document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
    );

/** True when a request failed because there was no connection, not because the server said no. */
export const isNetworkError = (error: unknown): boolean =>
    typeof error === 'object' &&
    error !== null &&
    'code' in error &&
    (error as { code: unknown }).code === 'ERR_NETWORK';

async function reachable(): Promise<boolean> {
    try {
        const response = await fetch('/up', {
            cache: 'no-store',
            signal: AbortSignal.timeout(4000),
        });

        return response.ok;
    } catch {
        return false;
    }
}

/**
 * The counter's offline mode: whether the device can reach the server, what is waiting in the queue, and
 * sending the queue when the connection is back. Offline mode comes on by itself when the device reports no
 * connection or a request fails for lack of one, and staff can also switch it on for a weak connection.
 */
export function useOfflineQueue({ programId, userId, onSynced }: Options) {
    const available = offlineQueueAvailable();

    const [items, setItems] = useState<QueueItem[]>([]);
    const [browserOnline, setBrowserOnline] = useState(
        typeof navigator === 'undefined' ? true : navigator.onLine,
    );
    const [networkFailed, setNetworkFailed] = useState(false);
    const [manual, setManual] = useState(false);
    const [syncing, setSyncing] = useState(false);
    const [notice, setNotice] = useState<string | null>(null);

    const busy = useRef(false);
    const onSyncedRef = useRef(onSynced);

    useEffect(() => {
        onSyncedRef.current = onSynced;
    }, [onSynced]);

    const offlineMode =
        available && (manual || !browserOnline || networkFailed);

    const refresh = useCallback(async () => {
        if (available) {
            setItems(await list(userId, programId));
        }
    }, [available, userId, programId]);

    useEffect(() => {
        if (!available) {
            return;
        }

        void purgeStale().then(refresh);
    }, [available, refresh]);

    useEffect(() => {
        const up = () => setBrowserOnline(true);
        const down = () => setBrowserOnline(false);

        window.addEventListener('online', up);
        window.addEventListener('offline', down);

        return () => {
            window.removeEventListener('online', up);
            window.removeEventListener('offline', down);
        };
    }, []);

    /** Sends what is waiting. Safe to call at any time: the server treats a repeat as "already recorded". */
    const sync = useCallback(async (): Promise<void> => {
        if (!available || busy.current) {
            return;
        }

        const waiting = (await list(userId, programId)).filter(
            (item) => item.state === 'pending',
        );

        if (waiting.length === 0) {
            return;
        }

        busy.current = true;
        setSyncing(true);

        try {
            const batch = waiting.slice(0, BATCH);
            const entries = await outgoing(batch.map((item) => item.id));

            if (entries.length === 0) {
                return;
            }

            const response = await fetch(syncRoute.url(programId), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
                body: JSON.stringify({ entries }),
                signal: AbortSignal.timeout(20_000),
            });

            if (response.status === 401 || response.status === 419) {
                setNotice(
                    'Sesi anda telah tamat. Log masuk semula untuk menghantar entri yang menunggu.',
                );

                return;
            }

            if (response.status === 403 || response.status === 404) {
                for (const entry of entries) {
                    await markReview(
                        entry.client_id,
                        'Pendaftaran program ini telah ditutup atau anda tiada kebenaran.',
                    );
                }
            } else if (response.ok) {
                const body = (await response.json()) as {
                    results: Result[];
                    attendance_count: number;
                };

                await remove(
                    body.results
                        .filter((result) => result.status !== 'needs_review')
                        .map((result) => result.client_id),
                );

                for (const result of body.results.filter(
                    (r) => r.status === 'needs_review',
                )) {
                    await markReview(result.client_id, result.message);
                }

                onSyncedRef.current(body.attendance_count);
            } else {
                // 422, 429 or a server error: keep everything and try again later.
                return;
            }

            setNetworkFailed(false);
            setNotice(null);
        } catch {
            // No connection after all. Keep everything and try again later.
        } finally {
            busy.current = false;
            setSyncing(false);
            await refresh();
        }
    }, [available, userId, programId, refresh]);

    const pending = items.filter((item) => item.state === 'pending').length;

    // Send when the connection comes back, when the tab is shown again, and on a timer while entries wait.
    useEffect(() => {
        if (!available || pending === 0 || manual || !browserOnline) {
            return;
        }

        void sync();

        const timer = window.setInterval(() => void sync(), RETRY_MS);
        const visible = () =>
            document.visibilityState === 'visible' && void sync();

        document.addEventListener('visibilitychange', visible);

        return () => {
            window.clearInterval(timer);
            document.removeEventListener('visibilitychange', visible);
        };
    }, [available, pending, manual, browserOnline, sync]);

    // While a failed request is keeping us offline, find out when the server can be reached again.
    useEffect(() => {
        if (!networkFailed || manual) {
            return;
        }

        const timer = window.setInterval(() => {
            void reachable().then((ok) => ok && setNetworkFailed(false));
        }, PING_MS);

        return () => window.clearInterval(timer);
    }, [networkFailed, manual]);

    const enqueue = useCallback(
        async (counterId: number, entry: OfflineEntry): Promise<void> => {
            await saveEntry({ userId, programId, counterId }, entry);
            await refresh();
        },
        [userId, programId, refresh],
    );

    const discard = useCallback(
        async (id: string): Promise<void> => {
            await remove([id]);
            await refresh();
        },
        [refresh],
    );

    return {
        available,
        offlineMode,
        /** Whether the device reports a network at all. */
        deviceOnline: browserOnline,
        manual,
        setManual,
        /** Call when a normal request failed for lack of a connection. */
        reportNetworkFailure: () => setNetworkFailed(true),
        items,
        pending,
        syncing,
        notice,
        enqueue,
        discard,
        sync,
    };
}
