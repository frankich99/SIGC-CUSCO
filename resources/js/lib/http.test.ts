import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import {
    firstErrorMessage,
    getJson,
    NetworkTimeoutError,
    postJson,
} from './http';

function stubMetaCsrf(token: string | null): void {
    vi.stubGlobal('document', {
        querySelector: vi.fn((selector: string) => {
            if (selector === 'meta[name="csrf-token"]' && token !== null) {
                return { content: token };
            }
            return null;
        }),
    });
}

afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
});

describe('firstErrorMessage para respuestas JSON en español', () => {
    it('prioriza errores de validación de Laravel y extrae la propiedad mensaje en español', () => {
        expect(
            firstErrorMessage(
                {
                    errors: {
                        dni: ['El DNI debe contener exactamente 8 dígitos.'],
                    },
                    mensaje: 'Datos inválidos.',
                },
                'Error genérico',
            ),
        ).toBe('El DNI debe contener exactamente 8 dígitos.');

        expect(
            firstErrorMessage(
                {
                    exito: false,
                    mensaje: 'El certificado no supera la verificación HMAC.',
                },
                'Error genérico',
            ),
        ).toBe('El certificado no supera la verificación HMAC.');

        expect(firstErrorMessage(null, 'Respaldo por defecto')).toBe(
            'Respaldo por defecto',
        );
    });

    it('omite arreglos de errores vacíos y cae a message antes del respaldo', () => {
        expect(
            firstErrorMessage(
                {
                    errors: {
                        campoA: [],
                        campoB: ['Primer error real.'],
                    },
                    mensaje: 'No debe ganar',
                },
                'Respaldo',
            ),
        ).toBe('Primer error real.');

        expect(
            firstErrorMessage(
                {
                    errors: { campoA: [] },
                    message: 'Session expired.',
                },
                'Respaldo',
            ),
        ).toBe('Session expired.');
    });

    it.each([
        ['undefined', undefined],
        ['número', 404],
        ['booleano', false],
        ['cadena', 'error crudo'],
    ])('devuelve el respaldo para primitivos (%s)', (_caso, entrada) => {
        expect(firstErrorMessage(entrada, 'Respaldo seguro')).toBe(
            'Respaldo seguro',
        );
    });
});

describe('getJson y postJson', () => {
    it('envía X-CSRF-TOKEN sin X-XSRF-TOKEN ni Content-Type en solicitudes GET', async () => {
        stubMetaCsrf('token-csrf-123');
        const fetchMock = vi.fn().mockResolvedValue(
            new Response(JSON.stringify({ ok: true, total: 3 }), {
                status: 200,
                headers: { 'Content-Type': 'application/json' },
            }),
        );
        vi.stubGlobal('fetch', fetchMock);

        const resultado = await getJson<{ ok: boolean; total: number }>(
            '/cursos/1/padron',
        );

        expect(resultado).toEqual({
            ok: true,
            status: 200,
            data: { ok: true, total: 3 },
        });
        expect(fetchMock).toHaveBeenCalledTimes(1);

        const [url, init] = fetchMock.mock.calls[0] as [string, RequestInit];
        const headers = init.headers as Record<string, string>;

        expect(url).toBe('/cursos/1/padron');
        expect(init.method).toBe('GET');
        expect(init.credentials).toBe('same-origin');
        expect(init.body).toBeUndefined();
        expect(headers.Accept).toBe('application/json');
        expect(headers['X-Requested-With']).toBe('XMLHttpRequest');
        expect(headers['X-CSRF-TOKEN']).toBe('token-csrf-123');
        expect(headers['X-XSRF-TOKEN']).toBeUndefined();
        expect(headers['Content-Type']).toBeUndefined();
    });

    it('envía Content-Type application/json y cuerpo serializado en POST', async () => {
        stubMetaCsrf('token-post-456');
        const fetchMock = vi.fn().mockResolvedValue(
            new Response(JSON.stringify({ guardado: true }), {
                status: 201,
            }),
        );
        vi.stubGlobal('fetch', fetchMock);

        const payload = { identificador: '70123456', tipo: 'entrada' };
        const resultado = await postJson<{ guardado: boolean }>(
            '/marcas',
            payload,
        );

        expect(resultado).toEqual({
            ok: true,
            status: 201,
            data: { guardado: true },
        });

        const [, init] = fetchMock.mock.calls[0] as [string, RequestInit];
        const headers = init.headers as Record<string, string>;

        expect(init.method).toBe('POST');
        expect(headers['X-CSRF-TOKEN']).toBe('token-post-456');
        expect(headers['X-XSRF-TOKEN']).toBeUndefined();
        expect(headers['Content-Type']).toBe('application/json');
        expect(init.body).toBe(JSON.stringify(payload));
    });

    it('omite X-CSRF-TOKEN cuando no existe meta csrf-token', async () => {
        stubMetaCsrf(null);
        const fetchMock = vi
            .fn()
            .mockResolvedValue(
                new Response(JSON.stringify({}), { status: 200 }),
            );
        vi.stubGlobal('fetch', fetchMock);

        await getJson('/estado');

        const [, init] = fetchMock.mock.calls[0] as [string, RequestInit];
        const headers = init.headers as Record<string, string>;

        expect(headers['X-CSRF-TOKEN']).toBeUndefined();
        expect(headers['X-XSRF-TOKEN']).toBeUndefined();
    });

    it('retorna data null cuando la respuesta no contiene JSON válido', async () => {
        stubMetaCsrf('csrf');
        const fetchMock = vi.fn().mockResolvedValue(
            new Response('<html>Error 500</html>', {
                status: 500,
                headers: { 'Content-Type': 'text/html' },
            }),
        );
        vi.stubGlobal('fetch', fetchMock);

        const resultado = await getJson<unknown>('/fallo-html');

        expect(resultado).toEqual({
            ok: false,
            status: 500,
            data: null,
        });
    });

    it('rechaza con NetworkTimeoutError cuando se excede timeoutMs', async () => {
        vi.useFakeTimers();
        stubMetaCsrf('csrf');

        const fetchMock = vi.fn((_url: string, init?: RequestInit) => {
            return new Promise<Response>((_resolve, reject) => {
                init?.signal?.addEventListener('abort', () => {
                    reject(new DOMException('Aborted', 'AbortError'));
                });
            });
        });
        vi.stubGlobal('fetch', fetchMock);

        const promesa = postJson('/lento', { a: 1 }, { timeoutMs: 2500 });
        const asercion =
            expect(promesa).rejects.toBeInstanceOf(NetworkTimeoutError);

        await vi.advanceTimersByTimeAsync(2500);
        await asercion;
    });

    it('propaga errores de red que no corresponden a timeout', async () => {
        stubMetaCsrf('csrf');
        const errorRed = new TypeError('Failed to fetch');
        vi.stubGlobal('fetch', vi.fn().mockRejectedValue(errorRed));

        await expect(getJson('/sin-red', { timeoutMs: 5000 })).rejects.toBe(
            errorRed,
        );
    });
});
