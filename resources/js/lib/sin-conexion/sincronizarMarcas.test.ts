import 'fake-indexeddb/auto';
import { openDB } from 'idb';
import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';
import type { ResultadoMarca } from '@/types/asistencia';
import {
    contarMarcasPendientes,
    guardarMarcaEnCola,
    listarMarcasPendientes,
    listarMarcasRechazadas,
    NOMBRE_BD_OFFLINE,
} from './colaMarcas';
import {
    crearBucleSincronizacion,
    ErrorSincronizacionRechazada,
    sincronizarLotePendiente,
    type PasoSincronizacion,
    type ResultadoMarcaSincronizada,
} from './sincronizarMarcas';

function respuestaResultado(
    uuid: string,
    resultado: ResultadoMarca['resultado'],
    mensaje: string,
): ResultadoMarcaSincronizada {
    return {
        uuid_cliente: uuid,
        resultado,
        mensaje,
        primera_marca: true,
        participante: null,
        marcado_en: null,
        permanencia: null,
    };
}

async function limpiarBaseDatos(): Promise<void> {
    await contarMarcasPendientes(0, 0);
    const bd = await openDB(NOMBRE_BD_OFFLINE);
    try {
        const tx = bd.transaction(['marcas', 'rechazadas'], 'readwrite');
        await Promise.all([
            tx.objectStore('marcas').clear(),
            tx.objectStore('rechazadas').clear(),
            tx.done,
        ]);
    } finally {
        bd.close();
    }
}

beforeEach(async () => {
    await limpiarBaseDatos();
});

afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
});

describe('sincronizarLotePendiente', () => {
    it('no llama a fetch y retorna resumen vacío si no hay marcas pendientes', async () => {
        const fetchMock = vi.fn();
        vi.stubGlobal('fetch', fetchMock);

        const resumen = await sincronizarLotePendiente(1, 1);

        expect(fetchMock).not.toHaveBeenCalled();
        expect(resumen).toEqual({
            resultados: [],
            restantes: 0,
            rechazadas: [],
            enviadas: 0,
            faltantes: 0,
        });
    });

    it('respeta el límite de tamaño de lote y reporta las marcas restantes', async () => {
        for (let i = 0; i < 3; i++) {
            await guardarMarcaEnCola({
                uuid_cliente: `u-${i}`,
                curso_id: 2,
                sesion: 1,
                identificador: `7000000${i}`,
                tipo: 'entrada',
                origen: 'dni_lector',
                capturado_en: `2026-12-20T08:0${i}:00.000Z`,
            });
        }

        const fetchMock = vi.fn().mockResolvedValue(
            new Response(
                JSON.stringify({
                    resultados: [
                        respuestaResultado(
                            'u-0',
                            'ingreso_registrado',
                            'Ingreso OK',
                        ),
                        respuestaResultado('u-1', 'duplicada', 'Ya registrada'),
                    ],
                }),
                { status: 200 },
            ),
        );
        vi.stubGlobal('fetch', fetchMock);

        const resumen = await sincronizarLotePendiente(2, 1, { tamanoLote: 2 });

        const [, init] = fetchMock.mock.calls[0] as [string, RequestInit];
        expect(typeof init.body).toBe('string');
        const enviado = JSON.parse(init.body as string) as {
            marcas: Array<{ uuid_cliente: string }>;
        };
        expect(enviado.marcas.map((m) => m.uuid_cliente)).toEqual([
            'u-0',
            'u-1',
        ]);
        expect(resumen.enviadas).toBe(2);
        expect(resumen.faltantes).toBe(0);
        expect(resumen.restantes).toBe(1);
        expect(
            (await listarMarcasPendientes(2, 1)).map((m) => m.uuid_cliente),
        ).toEqual(['u-2']);
    });

    it('elimina aceptadas, mueve rechazadas al almacén correspondiente, filtra UUIDs desconocidos y reporta faltantes', async () => {
        await guardarMarcaEnCola({
            uuid_cliente: 'aceptada-1',
            curso_id: 4,
            sesion: 3,
            identificador: '70111111',
            tipo: 'entrada',
            origen: 'dni_lector',
            capturado_en: '2026-12-20T08:00:00.000Z',
        });
        await guardarMarcaEnCola({
            uuid_cliente: 'rechazada-1',
            curso_id: 4,
            sesion: 3,
            identificador: '70222222',
            tipo: 'entrada',
            origen: 'dni_lector',
            capturado_en: '2026-12-20T08:01:00.000Z',
        });
        await guardarMarcaEnCola({
            uuid_cliente: 'omitida-1',
            curso_id: 4,
            sesion: 3,
            identificador: '70333333',
            tipo: 'salida',
            origen: 'qr',
            capturado_en: '2026-12-20T08:02:00.000Z',
        });

        vi.stubGlobal(
            'fetch',
            vi.fn().mockResolvedValue(
                new Response(
                    JSON.stringify({
                        resultados: [
                            respuestaResultado(
                                'aceptada-1',
                                'asistida',
                                'Asistencia completa.',
                            ),
                            respuestaResultado(
                                'rechazada-1',
                                'no_inscrito',
                                'No inscrito en el curso.',
                            ),
                            respuestaResultado(
                                'uuid-ajeno-desconocido',
                                'asistida',
                                'No debe procesarse.',
                            ),
                        ],
                    }),
                    { status: 200 },
                ),
            ),
        );

        const resumen = await sincronizarLotePendiente(4, 3);

        expect(resumen.enviadas).toBe(3);
        expect(resumen.resultados.map((r) => r.uuid_cliente)).toEqual([
            'aceptada-1',
            'rechazada-1',
        ]);
        expect(resumen.faltantes).toBe(1);
        expect(resumen.restantes).toBe(1);
        expect(resumen.rechazadas).toHaveLength(1);
        expect(resumen.rechazadas[0].uuid_cliente).toBe('rechazada-1');
        expect(resumen.rechazadas[0].resultado).toBe('no_inscrito');

        expect(
            (await listarMarcasPendientes(4, 3)).map((m) => m.uuid_cliente),
        ).toEqual(['omitida-1']);
        expect(
            (await listarMarcasRechazadas(4, 3)).map((r) => r.uuid_cliente),
        ).toEqual(['rechazada-1']);
    });

    it('lanza ErrorSincronizacionRechazada con mensaje específico ante HTTP 419', async () => {
        await guardarMarcaEnCola({
            uuid_cliente: 'csrf-1',
            curso_id: 9,
            sesion: 1,
            identificador: '70999999',
            tipo: 'entrada',
            origen: 'dni_lector',
        });

        vi.stubGlobal(
            'fetch',
            vi.fn().mockResolvedValue(new Response('', { status: 419 })),
        );

        await expect(sincronizarLotePendiente(9, 1)).rejects.toMatchObject({
            name: 'ErrorSincronizacionRechazada',
            codigoHttp: 419,
            message:
                'La sesión del kiosco expiró. Recargue la página para enviar las marcaciones guardadas.',
        });
        expect(await contarMarcasPendientes(9, 1)).toBe(1);
    });

    it('lanza ErrorSincronizacionRechazada si la respuesta ok no contiene arreglo resultados', async () => {
        await guardarMarcaEnCola({
            uuid_cliente: 'bad-payload',
            curso_id: 9,
            sesion: 1,
            identificador: '70999999',
            tipo: 'entrada',
            origen: 'dni_lector',
        });

        vi.stubGlobal(
            'fetch',
            vi.fn().mockResolvedValue(
                new Response(JSON.stringify({ mensaje: 'Formato inválido' }), {
                    status: 200,
                }),
            ),
        );

        await expect(sincronizarLotePendiente(9, 1)).rejects.toBeInstanceOf(
            ErrorSincronizacionRechazada,
        );
    });
});

describe('crearBucleSincronizacion', () => {
    it('itera mientras el paso devuelva mas hasta terminar', async () => {
        const respuestas: PasoSincronizacion[] = ['mas', 'mas', 'terminado'];
        const paso = vi.fn(async () => respuestas.shift() ?? 'terminado');
        const bucle = crearBucleSincronizacion(paso, [100, 200]);

        await bucle.activar();

        expect(paso).toHaveBeenCalledTimes(3);
        expect(bucle.intentos).toBe(0);
    });

    it('aplica backoff exponencial al reintentar o lanzar excepción y omite impulsar mientras espera temporizador', async () => {
        vi.useFakeTimers();
        let llamadas = 0;
        const paso = vi.fn(async (): Promise<PasoSincronizacion> => {
            llamadas++;
            if (llamadas === 1) {
                throw new Error('fallo de red');
            }
            if (llamadas === 2) {
                return 'reintentar';
            }
            return 'terminado';
        });

        const bucle = crearBucleSincronizacion(paso, [1000, 2000]);

        await bucle.activar();
        expect(llamadas).toBe(1);
        expect(bucle.intentos).toBe(1);

        // Con temporizador pendiente, impulsar no debe ejecutar otro paso.
        await bucle.impulsar();
        expect(llamadas).toBe(1);

        await vi.advanceTimersByTimeAsync(999);
        expect(llamadas).toBe(1);
        await vi.advanceTimersByTimeAsync(1);
        expect(llamadas).toBe(2);
        expect(bucle.intentos).toBe(2);

        await vi.advanceTimersByTimeAsync(2000);
        expect(llamadas).toBe(3);
        expect(bucle.intentos).toBe(0);
    });

    it('re-ejecuta una vez cuando activar se invoca de forma reentrante', async () => {
        const diferido: {
            resolver?: (valor: PasoSincronizacion) => void;
        } = {};
        let ejecuciones = 0;

        const paso = vi.fn(() => {
            ejecuciones++;
            if (ejecuciones === 1) {
                return new Promise<PasoSincronizacion>((resolve) => {
                    diferido.resolver = resolve;
                });
            }
            return Promise.resolve('terminado' as const);
        });

        const bucle = crearBucleSincronizacion(paso, [500]);

        const primera = bucle.activar();
        const segunda = bucle.activar();
        expect(segunda).toBe(primera);
        expect(ejecuciones).toBe(1);

        diferido.resolver?.('terminado');
        await primera;
        await Promise.resolve();
        await Promise.resolve();

        expect(ejecuciones).toBe(2);
    });

    it('detiene el temporizador pendiente y bloquea ejecuciones posteriores', async () => {
        vi.useFakeTimers();
        const paso = vi.fn(
            async (): Promise<PasoSincronizacion> => 'reintentar',
        );
        const bucle = crearBucleSincronizacion(paso, [1000]);

        await bucle.activar();
        expect(paso).toHaveBeenCalledTimes(1);

        bucle.detener();
        await vi.advanceTimersByTimeAsync(5000);
        await bucle.activar();

        expect(paso).toHaveBeenCalledTimes(1);
    });
});
