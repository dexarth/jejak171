import Dexie from 'dexie';
import type { EntityTable } from 'dexie';
import { clearCachedPages } from '@/lib/service-worker';

/**
 * The counter's offline queue: what staff typed while the device had no connection, kept until it has been
 * sent to the server.
 *
 * Only what staff type is stored (IC, name, Bangsa, the privacy tick). The roll is never copied to the
 * device. The IC, name and the rest are encrypted with a key that cannot be exported from the browser, and
 * only the masked IC (last 4 digits, as everywhere else) is kept readable so staff can recognise an entry.
 * Entries are removed as soon as the server has dealt with them, and everything is wiped at logout.
 *
 * This slows down someone who copies the browser's storage. It cannot stop a person who has the unlocked
 * device, so counter devices must be staff-controlled and use a screen lock.
 */

export type QueueState = 'pending' | 'needs_review';

type QueueRow = {
    /** Made on the device. The server hands it back with its answer. */
    id: string;
    userId: number;
    programId: number;
    counterId: number;
    maskedIc: string;
    createdAt: string;
    state: QueueState;
    message: string | null;
    iv: Uint8Array<ArrayBuffer>;
    data: ArrayBuffer;
};

type KeyRow = { id: 'device'; key: CryptoKey };

/** An entry as the screen sees it. Nothing here is personal data beyond the masked IC. */
export type QueueItem = Omit<QueueRow, 'iv' | 'data'>;

/** What staff typed. */
export type OfflineEntry = {
    ic: string;
    name: string;
    bangsa: string;
    privacy_notice_confirmed: boolean;
};

/** An entry ready to send, with the device's own id and time. */
export type OutgoingEntry = OfflineEntry & {
    client_id: string;
    counter_id: number;
    recorded_at: string;
};

/** Entries older than this are dropped: the server does not believe a device clock older than 14 days. */
const MAX_AGE_DAYS = 14;

class CounterDatabase extends Dexie {
    queue!: EntityTable<QueueRow, 'id'>;
    keys!: EntityTable<KeyRow, 'id'>;

    constructor() {
        super('jejak171-counter');
        this.version(1).stores({
            queue: 'id, userId, programId, state, createdAt',
            keys: 'id',
        });
    }
}

const db = new CounterDatabase();

/** Offline mode needs a secure page (HTTPS or localhost) to encrypt, and IndexedDB to store. */
export const offlineQueueAvailable = (): boolean =>
    typeof indexedDB !== 'undefined' &&
    typeof crypto !== 'undefined' &&
    crypto.subtle !== undefined &&
    typeof crypto.randomUUID === 'function';

const maskIc = (ic: string): string => {
    const digits = ic.replace(/\D/g, '');

    return `******-**-${digits.slice(-4)}`;
};

async function deviceKey(): Promise<CryptoKey> {
    const existing = await db.keys.get('device');

    if (existing) {
        return existing.key;
    }

    // Not extractable: the key can encrypt and decrypt on this device, but cannot be read out of it.
    const fresh = await crypto.subtle.generateKey(
        { name: 'AES-GCM', length: 256 },
        false,
        ['encrypt', 'decrypt'],
    );

    return db.transaction('rw', db.keys, async () => {
        const raced = await db.keys.get('device');

        if (raced) {
            return raced.key;
        }

        await db.keys.put({ id: 'device', key: fresh });

        return fresh;
    });
}

type Stored = OfflineEntry & { recorded_at: string };

export async function enqueue(
    owner: { userId: number; programId: number; counterId: number },
    entry: OfflineEntry,
): Promise<QueueItem> {
    const key = await deviceKey();
    const iv = crypto.getRandomValues(new Uint8Array(12));
    const createdAt = new Date().toISOString();
    const payload: Stored = { ...entry, recorded_at: createdAt };
    const data = await crypto.subtle.encrypt(
        { name: 'AES-GCM', iv },
        key,
        new TextEncoder().encode(JSON.stringify(payload)),
    );

    const row: QueueRow = {
        id: crypto.randomUUID(),
        userId: owner.userId,
        programId: owner.programId,
        counterId: owner.counterId,
        maskedIc: maskIc(entry.ic),
        createdAt,
        state: 'pending',
        message: null,
        iv,
        data,
    };

    await db.queue.add(row);

    return toItem(row);
}

const toItem = ({ iv: _iv, data: _data, ...item }: QueueRow): QueueItem => item;

export async function list(
    userId: number,
    programId: number,
): Promise<QueueItem[]> {
    const rows = await db.queue
        .where('userId')
        .equals(userId)
        .and((row) => row.programId === programId)
        .sortBy('createdAt');

    return rows.map(toItem);
}

/** Decrypts entries to send them. The result only ever lives in memory. */
export async function outgoing(ids: string[]): Promise<OutgoingEntry[]> {
    const key = await deviceKey();
    const rows = (await db.queue.bulkGet(ids)).filter(
        (row): row is QueueRow => row !== undefined,
    );
    const entries: OutgoingEntry[] = [];

    for (const row of rows) {
        try {
            const plain = await crypto.subtle.decrypt(
                { name: 'AES-GCM', iv: row.iv },
                key,
                row.data,
            );
            const stored = JSON.parse(
                new TextDecoder().decode(plain),
            ) as Stored;

            entries.push({
                ...stored,
                client_id: row.id,
                counter_id: row.counterId,
            });
        } catch {
            // The key is gone or the row is damaged: it can never be read again, so do not keep it.
            await db.queue.delete(row.id);
        }
    }

    return entries;
}

export const remove = (ids: string[]): Promise<void> =>
    db.queue.bulkDelete(ids);

export async function markReview(
    id: string,
    message: string | null,
): Promise<void> {
    await db.queue.update(id, { state: 'needs_review', message });
}

/** Entries left over from a different user stay untouched, but nothing older than the server accepts is kept. */
export async function purgeStale(): Promise<void> {
    const limit = new Date(
        Date.now() - MAX_AGE_DAYS * 86_400_000,
    ).toISOString();

    await db.queue.where('createdAt').below(limit).delete();
}

export const pendingCount = (): Promise<number> => db.queue.count();

/** Wipes the queue and the key. Done at logout. */
export async function wipeAll(): Promise<void> {
    await db.queue.clear();
    await db.keys.clear();
    await clearCachedPages();
}
