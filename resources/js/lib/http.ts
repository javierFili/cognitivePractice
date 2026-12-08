/**
 * Small JSON client for the few non-Inertia endpoints (answers, hints, sync). Sends Laravel's XSRF token
 * from the cookie. Distinguishes network failures (offline → queue) from server answers.
 */
export class NetworkError extends Error {}

export class HttpError extends Error {
    constructor(
        public status: number,
        message: string,
        public body: any,
    ) {
        super(message);
    }
}

function xsrfToken(): string | null {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : null;
}

export function postJson<T = any>(url: string, body: unknown = {}): Promise<T> {
    return requestJson<T>('POST', url, body);
}

export function getJson<T = any>(url: string): Promise<T> {
    return requestJson<T>('GET', url);
}

async function requestJson<T>(
    method: 'GET' | 'POST',
    url: string,
    body?: unknown,
): Promise<T> {
    let response: Response;

    try {
        response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                ...(method === 'POST'
                    ? { 'Content-Type': 'application/json' }
                    : {}),
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(xsrfToken()
                    ? { 'X-XSRF-TOKEN': xsrfToken() as string }
                    : {}),
            },
            ...(method === 'POST' ? { body: JSON.stringify(body ?? {}) } : {}),
        });
    } catch {
        throw new NetworkError('Sin conexión');
    }

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const message =
            data?.message ??
            (response.status === 419
                ? 'La sesión ha caducado. Recarga la página.'
                : response.status === 429
                  ? 'Demasiadas peticiones. Espera un momento.'
                  : 'No se pudo completar la acción.');
        throw new HttpError(response.status, message, data);
    }

    return data as T;
}

export function uuid(): string {
    if (typeof crypto !== 'undefined' && 'randomUUID' in crypto) {
        return crypto.randomUUID();
    }

    // RFC4122 v4 fallback for older browsers.
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
        const r = (Math.random() * 16) | 0;

        return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16);
    });
}
