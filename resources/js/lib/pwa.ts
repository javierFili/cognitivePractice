import { toast } from 'vue-sonner';

/**
 * Service worker registration (production builds only). The worker URL carries the build id
 * (`/sw.js?v=<build>`), so every deploy installs a new worker with fresh caches. A new worker waits until the
 * learner accepts the «Actualizar» prompt: it is never swapped in the middle of a session or an evaluation.
 */
declare const __CX_BUILD__: string;

let updateAccepted = false;

export function registerServiceWorker(): void {
    if (
        !import.meta.env.PROD ||
        typeof navigator === 'undefined' ||
        !('serviceWorker' in navigator)
    ) {
        return;
    }
    window.addEventListener('load', () => {
        navigator.serviceWorker
            .register(`/sw.js?v=${encodeURIComponent(__CX_BUILD__)}`, {
                scope: '/',
            })
            .then((registration) => {
                if (
                    registration.waiting &&
                    navigator.serviceWorker.controller
                ) {
                    promptUpdate(registration.waiting);
                }
                registration.addEventListener('updatefound', () => {
                    const worker = registration.installing;
                    worker?.addEventListener('statechange', () => {
                        if (
                            worker.state === 'installed' &&
                            navigator.serviceWorker.controller
                        ) {
                            promptUpdate(worker);
                        }
                    });
                });
            })
            .catch(() => undefined);

        // Reload only after the learner accepted an update: the first install also fires `controllerchange`
        // (clients.claim) and must not reload the page under their feet.
        navigator.serviceWorker.addEventListener('controllerchange', () => {
            if (updateAccepted) {
                updateAccepted = false;
                window.location.reload();
            }
        });
    });
}

/** Asks before activating a new version (never during an evaluation, which reloads on its own terms). */
function promptUpdate(worker: ServiceWorker): void {
    if (/^\/evaluation\/[^/]+\/run/.test(window.location.pathname)) {
        return;
    }
    toast('Hay una versión nueva de COGNITIVE X', {
        description:
            'Tu progreso está guardado. Actualiza cuando te venga bien.',
        duration: Infinity,
        action: {
            label: 'Actualizar',
            onClick: () => {
                updateAccepted = true;
                worker.postMessage('skip-waiting');
            },
        },
    });
}

/** Called on logout so cached session pages do not remain on a shared device. */
export function clearCachedPages(): void {
    navigator.serviceWorker?.controller?.postMessage('clear-pages');
}

/** Asks the browser not to evict local data (offline queue, evaluation snapshot). Best effort. */
export async function requestPersistentStorage(): Promise<boolean> {
    try {
        return (await navigator.storage?.persist?.()) ?? false;
    } catch {
        return false;
    }
}
