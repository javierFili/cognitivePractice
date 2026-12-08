/**
 * Local copy of the evaluation in progress (IndexedDB), written after every answer so that a reload, a crash or
 * a lost connection never loses responses. The server copy is updated in the background; on resume the most
 * advanced copy (highest sequence number) wins.
 */
import type { EngineSession } from './types';

const DB_NAME = 'cognitive-x-evaluation';
const STORE = 'snapshots';

export type LocalSnapshot = {
    attempt: string;
    seq: number;
    session: EngineSession;
    saved_at: string;
    synced_seq: number;
};

function openDb(): Promise<IDBDatabase> {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(DB_NAME, 1);
        request.onupgradeneeded = () => {
            if (!request.result.objectStoreNames.contains(STORE)) {
                request.result.createObjectStore(STORE, { keyPath: 'attempt' });
            }
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function run<T>(
    mode: IDBTransactionMode,
    fn: (s: IDBObjectStore) => IDBRequest<T>,
): Promise<T> {
    const db = await openDb();

    return new Promise((resolve, reject) => {
        const request = fn(db.transaction(STORE, mode).objectStore(STORE));
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

export async function loadLocal(
    attempt: string,
): Promise<LocalSnapshot | null> {
    if (typeof indexedDB === 'undefined') {
        return null;
    }

    return (await run('readonly', (s) => s.get(attempt))) ?? null;
}

export async function saveLocal(snapshot: LocalSnapshot): Promise<void> {
    if (typeof indexedDB === 'undefined') {
        return;
    }
    // Structured clone of a plain copy (the engine freezes closed records).
    await run('readwrite', (s) =>
        s.put(JSON.parse(JSON.stringify(snapshot)) as LocalSnapshot),
    );
}

export async function clearLocal(attempt: string): Promise<void> {
    if (typeof indexedDB === 'undefined') {
        return;
    }
    await run('readwrite', (s) => s.delete(attempt));
}

/** Asks the browser not to evict our storage while an evaluation is running. */
export function requestPersistence(): void {
    void navigator.storage?.persist?.().catch(() => false);
}
