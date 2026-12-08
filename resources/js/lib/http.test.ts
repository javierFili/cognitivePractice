import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { HttpError, NetworkError, postJson, uuid } from './http';

afterEach(() => vi.unstubAllGlobals());

describe('postJson', () => {
    it('sends the XSRF token from the cookie and parses JSON', async () => {
        document.cookie = 'XSRF-TOKEN=abc%3D';
        const fetchMock = vi
            .fn()
            .mockResolvedValue(
                new Response(JSON.stringify({ ok: 1 }), { status: 200 }),
            );
        vi.stubGlobal('fetch', fetchMock);

        await expect(postJson('/x', { a: 1 })).resolves.toEqual({ ok: 1 });
        expect(fetchMock.mock.calls[0][1].headers['X-XSRF-TOKEN']).toBe('abc=');
    });

    it('raises NetworkError when the request cannot be sent (offline)', async () => {
        vi.stubGlobal(
            'fetch',
            vi.fn().mockRejectedValue(new TypeError('Failed to fetch')),
        );
        await expect(postJson('/x')).rejects.toBeInstanceOf(NetworkError);
    });

    it('raises HttpError with the server message and status', async () => {
        vi.stubGlobal(
            'fetch',
            vi.fn().mockResolvedValue(
                new Response(JSON.stringify({ message: 'Conflicto' }), {
                    status: 409,
                }),
            ),
        );
        const error = await postJson('/x').catch((e) => e);
        expect(error).toBeInstanceOf(HttpError);
        expect(error.status).toBe(409);
        expect(error.message).toBe('Conflicto');
    });
});

describe('uuid', () => {
    it('returns RFC4122-looking identifiers', () => {
        expect(uuid()).toMatch(
            /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/,
        );
    });
});
