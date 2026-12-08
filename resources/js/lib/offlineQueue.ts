import { NetworkError, postJson, uuid } from '@/lib/http';
import { requestPersistentStorage } from '@/lib/pwa';
import { store as syncRoute } from '@/routes/sync';

/**
 * Offline queue in IndexedDB. Answers that cannot reach the server are stored with their own attempt uuid
 * and sent to POST /sync when the connection returns. The server applies each one exactly once.
 * Nothing secret is stored: only the learner's own responses and identifiers.
 */
export type QueuedAttempt = {
    client_uuid: string;
    type: 'attempt';
    payload: {
        session_uuid: string;
        item_id: number;
        attempt_uuid: string;
        response: Record<string, unknown>;
        client_ms: number | null;
        active_ms: number | null;
        submitted_at: string;
    };
    queued_at: string;
};

/** Cognitive Evaluation snapshot or finished session answered without connection (decision D28). */
export type QueuedEvaluation = {
    client_uuid: string;
    type: 'evaluation_state' | 'evaluation_finish';
    payload: {
        attempt_uuid: string;
        seq?: number;
        session: Record<string, unknown>;
        conditions?: Record<string, unknown>;
    };
    queued_at: string;
};

export type QueuedItem = QueuedAttempt | QueuedEvaluation;

export type SyncResult = {
    client_uuid: string;
    status: 'applied' | 'duplicate' | 'conflict' | 'rejected';
    result: Record<string, any>;
};

const DB_NAME = 'cognitive-x';
const STORE = 'outbox';
const DEVICE_KEY = 'cognitive-x.device-key';

function openDb(): Promise<IDBDatabase> {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(DB_NAME, 1);
        request.onupgradeneeded = () => {
            if (!request.result.objectStoreNames.contains(STORE)) {
                request.result.createObjectStore(STORE, {
                    keyPath: 'client_uuid',
                });
            }
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function tx<T>(
    mode: IDBTransactionMode,
    fn: (store: IDBObjectStore) => IDBRequest<T>,
): Promise<T> {
    const db = await openDb();

    return new Promise((resolve, reject) => {
        const request = fn(db.transaction(STORE, mode).objectStore(STORE));
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

export function deviceKey(): string {
    let key = localStorage.getItem(DEVICE_KEY);
    if (!key) {
        key = `${uuid()}${uuid()}`.replace(/-/g, '');
        localStorage.setItem(DEVICE_KEY, key);
    }

    return key;
}

export async function enqueueAttempt(
    payload: QueuedAttempt['payload'],
): Promise<void> {
    const entry: QueuedAttempt = {
        client_uuid: payload.attempt_uuid,
        type: 'attempt',
        // Plain copy: responses may be Vue reactive proxies, which IndexedDB cannot clone.
        payload: JSON.parse(JSON.stringify(payload)),
        queued_at: new Date().toISOString(),
    };
    await tx('readwrite', (s) => s.put(entry));
    window.dispatchEvent(new CustomEvent('cognitive-x:outbox-changed'));
    // Answers now live only on this device: ask the browser not to evict them.
    void requestPersistentStorage();
}

/**
 * Queues an evaluation snapshot (only the latest one per attempt is kept) or the finished session.
 */
export async function enqueueEvaluation(
    type: QueuedEvaluation['type'],
    payload: QueuedEvaluation['payload'],
): Promise<void> {
    for (const item of await pendingItems()) {
        if (
            item.type === 'evaluation_state' &&
            item.payload.attempt_uuid === payload.attempt_uuid
        ) {
            await tx('readwrite', (s) => s.delete(item.client_uuid));
        }
    }
    const entry: QueuedEvaluation = {
        client_uuid: uuid(),
        type,
        payload: JSON.parse(JSON.stringify(payload)),
        queued_at: new Date().toISOString(),
    };
    await tx('readwrite', (s) => s.put(entry));
    window.dispatchEvent(new CustomEvent('cognitive-x:outbox-changed'));
}

export async function pendingItems(): Promise<QueuedItem[]> {
    if (typeof indexedDB === 'undefined') {
        return [];
    }

    return tx<QueuedItem[]>(
        'readonly',
        (s) => s.getAll() as IDBRequest<QueuedItem[]>,
    );
}

/** Keeps each request under ~800 kB (Nginx's default body limit is 1 MB); evaluation snapshots are large. */
const MAX_BATCH_BYTES = 800_000;

function nextBatch(items: QueuedItem[]): QueuedItem[] {
    const batch: QueuedItem[] = [];
    let bytes = 0;
    // Answers first, then evaluation snapshots, then finished evaluations (they need the snapshots applied).
    const rank = (i: QueuedItem) =>
        i.type === 'attempt' ? 0 : i.type === 'evaluation_state' ? 1 : 2;
    for (const item of [...items].sort(
        (a, b) => rank(a) - rank(b) || a.queued_at.localeCompare(b.queued_at),
    )) {
        const size = JSON.stringify(item.payload).length;
        if (
            batch.length &&
            (bytes + size > MAX_BATCH_BYTES || batch.length >= 50)
        ) {
            break;
        }
        batch.push(item);
        bytes += size;
    }

    return batch;
}

let flushing: Promise<SyncResult[]> | null = null;

/** Sends queued items; removes those the server applied, recognised as duplicates, or definitively refused. */
export function flushQueue(): Promise<SyncResult[]> {
    flushing ??= (async () => {
        try {
            const all: SyncResult[] = [];
            for (let round = 0; round < 20; round++) {
                const items = await pendingItems();
                if (!items.length || !navigator.onLine) {
                    break;
                }
                const batch = nextBatch(items);
                const { results } = await postJson<{ results: SyncResult[] }>(
                    syncRoute().url,
                    {
                        device_key: deviceKey(),
                        items: batch.map(({ client_uuid, type, payload }) => ({
                            client_uuid,
                            type,
                            payload,
                        })),
                    },
                );
                for (const r of results) {
                    await tx('readwrite', (s) => s.delete(r.client_uuid));
                }
                all.push(...results);
                if (batch.length === items.length) {
                    break;
                }
            }
            if (all.length) {
                window.dispatchEvent(
                    new CustomEvent('cognitive-x:outbox-changed'),
                );
                window.dispatchEvent(
                    new CustomEvent('cognitive-x:synced', { detail: all }),
                );
            }

            return all;
        } catch (e) {
            if (e instanceof NetworkError) {
                return [];
            }
            throw e;
        } finally {
            flushing = null;
        }
    })();

    return flushing;
}

let listening = false;

export function startBackgroundSync(): void {
    if (listening || typeof window === 'undefined') {
        return;
    }
    listening = true;
    const flush = () => void flushQueue().catch(() => undefined);
    window.addEventListener('online', flush);
    // Mobile browsers often resume a frozen tab without an "online" event: retry when the app becomes visible.
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            flush();
        }
    });
    void flushQueue().catch(() => undefined);
}
