import { firstErrorMessage, postJson, type RequestOptions } from '@/lib/http';
import type { ResultadoMarca } from '@/types/asistencia';
import {
    contarMarcasPendientes,
    eliminarMarcaDeCola,
    listarMarcasPendientes,
    moverARechazadas,
    type MarcaRechazada,
} from './colaMarcas';

export type ResultadoMarcaSincronizada = ResultadoMarca & {
    uuid_cliente: string;
};

export interface ResumenLoteSincronizacion {
    resultados: ResultadoMarcaSincronizada[];
    restantes: number;
    rechazadas: MarcaRechazada[];
    enviadas: number;
    faltantes: number;
}

export const RESULTADOS_RECHAZADOS: ReadonlySet<ResultadoMarca['resultado']> =
    new Set(['no_inscrito', 'sin_ingreso', 'dni_invalido', 'hora_invalida']);

export class ErrorSincronizacionRechazada extends Error {
    constructor(
        public readonly codigoHttp: number,
        mensaje: string,
    ) {
        super(mensaje);
        this.name = 'ErrorSincronizacionRechazada';
    }
}

export const TAMANO_LOTE_SINCRONIZACION = 50;

export async function sincronizarLotePendiente(
    cursoId: number,
    sesion: number,
    opciones: {
        tamanoLote?: number;
        tiempoEsperaMs?: number;
        opcionesHttp?: RequestOptions;
    } = {},
): Promise<ResumenLoteSincronizacion> {
    const tamanoLote = opciones.tamanoLote ?? TAMANO_LOTE_SINCRONIZACION;
    const tiempoEsperaMs = opciones.tiempoEsperaMs ?? 15000;

    const lote = (await listarMarcasPendientes(cursoId, sesion)).slice(
        0,
        tamanoLote,
    );

    if (lote.length === 0) {
        return {
            resultados: [],
            restantes: 0,
            rechazadas: [],
            enviadas: 0,
            faltantes: 0,
        };
    }

    const respuesta = await postJson<{
        resultados?: ResultadoMarcaSincronizada[];
    }>(
        `/cursos/${cursoId}/sesiones/${sesion}/marcas/sincronizar`,
        {
            marcas: lote.map((marca) => ({
                uuid_cliente: marca.uuid_cliente,
                identificador: marca.identificador,
                tipo: marca.tipo,
                origen: marca.origen,
                capturado_en: marca.capturado_en,
            })),
        },
        { timeoutMs: tiempoEsperaMs },
    );

    if (
        !respuesta.ok ||
        !respuesta.data ||
        !Array.isArray(respuesta.data.resultados)
    ) {
        throw new ErrorSincronizacionRechazada(
            respuesta.status,
            firstErrorMessage(
                respuesta.data,
                respuesta.status === 419
                    ? 'La sesión del kiosco expiró. Recargue la página para enviar las marcaciones guardadas.'
                    : 'El servidor no aceptó las marcaciones guardadas.',
            ),
        );
    }

    const enviadas = new Map(lote.map((marca) => [marca.uuid_cliente, marca]));
    const resultados = respuesta.data.resultados.filter((res) =>
        enviadas.has(res.uuid_cliente),
    );
    const rechazadas: MarcaRechazada[] = [];

    for (const resultado of resultados) {
        const marca = enviadas.get(resultado.uuid_cliente);

        if (marca && RESULTADOS_RECHAZADOS.has(resultado.resultado)) {
            rechazadas.push(
                await moverARechazadas(
                    marca,
                    resultado.resultado,
                    resultado.mensaje,
                ),
            );
        } else {
            await eliminarMarcaDeCola(resultado.uuid_cliente);
        }
    }

    const faltantes = Math.max(0, lote.length - resultados.length);

    return {
        resultados,
        restantes: await contarMarcasPendientes(cursoId, sesion),
        rechazadas,
        enviadas: lote.length,
        faltantes,
    };
}

export type PasoSincronizacion = 'terminado' | 'mas' | 'reintentar' | 'detener';

export const ESPERAS_REINTENTO_MS = [5000, 10000, 20000, 40000, 80000, 120000];

export interface BucleSincronizacion {
    activar: () => Promise<void>;
    impulsar: () => Promise<void>;
    detener: () => void;
    readonly intentos: number;
}

export function crearBucleSincronizacion(
    paso: () => Promise<PasoSincronizacion>,
    esperas: readonly number[] = ESPERAS_REINTENTO_MS,
): BucleSincronizacion {
    let enEjecucion: Promise<void> | null = null;
    let volverAEjecutar = false;
    let detenido = false;
    let intentos = 0;
    let temporizador: ReturnType<typeof setTimeout> | null = null;

    function limpiarTemporizador(): void {
        if (temporizador) clearTimeout(temporizador);
        temporizador = null;
    }

    async function bucle(): Promise<void> {
        let resultadoPaso: PasoSincronizacion;
        do {
            try {
                resultadoPaso = await paso();
            } catch {
                resultadoPaso = 'reintentar';
            }
        } while (resultadoPaso === 'mas' && !detenido);

        if (resultadoPaso === 'reintentar' && !detenido) {
            const demora = esperas[Math.min(intentos, esperas.length - 1)];
            intentos++;
            temporizador = setTimeout(() => {
                temporizador = null;
                void ejecutar();
            }, demora);
        } else {
            intentos = 0;
        }
    }

    function ejecutar(): Promise<void> {
        if (detenido) return Promise.resolve();
        if (enEjecucion) {
            volverAEjecutar = true;
            return enEjecucion;
        }

        limpiarTemporizador();
        enEjecucion = bucle().finally(() => {
            enEjecucion = null;
            if (volverAEjecutar && !detenido) {
                volverAEjecutar = false;
                void ejecutar();
            }
        });

        return enEjecucion;
    }

    return {
        activar: () => {
            intentos = 0;
            return ejecutar();
        },
        impulsar: () => {
            if (enEjecucion) return enEjecucion;
            if (temporizador) return Promise.resolve();
            return ejecutar();
        },
        detener: () => {
            detenido = true;
            limpiarTemporizador();
        },
        get intentos() {
            return intentos;
        },
    };
}
