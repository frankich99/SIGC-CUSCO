/**
 * Cliente con caché en memoria + sessionStorage y tiempo límite estricto
 * para consultas ciudadanas RENIEC (`/api/dni/{dni}`).
 */

export interface DatosPersonaDni {
    dni: string;
    nombres: string;
    paterno: string;
    materno: string;
    nombre_completo: string;
}

export interface ResultadoConsultaDni {
    ok: boolean;
    status: number;
    exito: boolean;
    datos: DatosPersonaDni | null;
    mensaje: string;
    desdeCache: boolean;
}

interface EntradaCacheDni {
    expiraEn: number;
    resultado: Omit<ResultadoConsultaDni, 'desdeCache'>;
}

interface CuerpoRespuestaApiDni {
    exito?: boolean;
    success?: boolean;
    mensaje?: string;
    message?: string;
    datos?: {
        dni?: string;
        nombres?: string;
        paterno?: string;
        materno?: string;
        apellido_paterno?: string;
        apellido_materno?: string;
        nombre_completo?: string;
    } | null;
    data?: {
        dni?: string;
        nombres?: string;
        paterno?: string;
        materno?: string;
        apellido_paterno?: string;
        apellido_materno?: string;
        nombre_completo?: string;
    } | null;
}

const PREFIJO_STORAGE_DNI = 'sigc_dni_cache_v1:';
const TTL_EXITO_MS = 30 * 60 * 1000;
const TTL_NO_ENCONTRADO_MS = 2 * 60 * 1000;
const TIMEOUT_CONSULTA_DNI_MS = 4500;

const cacheMemoriaDni = new Map<string, EntradaCacheDni>();

function crearErrorAborto(): Error {
    if (typeof DOMException !== 'undefined') {
        return new DOMException('Consulta de DNI cancelada.', 'AbortError');
    }

    const error = new Error('Consulta de DNI cancelada.');
    error.name = 'AbortError';
    return error;
}

export function esAbortoConsultaDni(error: unknown): boolean {
    return error instanceof Error && error.name === 'AbortError';
}

function leerCacheDni(dni: string): EntradaCacheDni | null {
    const ahora = Date.now();
    const enMemoria = cacheMemoriaDni.get(dni);

    if (enMemoria) {
        if (ahora < enMemoria.expiraEn) {
            return enMemoria;
        }
        cacheMemoriaDni.delete(dni);
    }

    if (typeof window === 'undefined') {
        return null;
    }

    try {
        const crudo = window.sessionStorage.getItem(
            `${PREFIJO_STORAGE_DNI}${dni}`,
        );
        if (!crudo) {
            return null;
        }

        const parseado = JSON.parse(crudo) as Partial<EntradaCacheDni>;
        if (
            typeof parseado.expiraEn !== 'number' ||
            !parseado.resultado ||
            typeof parseado.resultado !== 'object'
        ) {
            window.sessionStorage.removeItem(`${PREFIJO_STORAGE_DNI}${dni}`);
            return null;
        }

        if (ahora >= parseado.expiraEn) {
            window.sessionStorage.removeItem(`${PREFIJO_STORAGE_DNI}${dni}`);
            return null;
        }

        const entradaValida: EntradaCacheDni = {
            expiraEn: parseado.expiraEn,
            resultado: parseado.resultado,
        };
        cacheMemoriaDni.set(dni, entradaValida);
        return entradaValida;
    } catch {
        return null;
    }
}

function guardarCacheDni(
    dni: string,
    resultado: Omit<ResultadoConsultaDni, 'desdeCache'>,
    ttlMs: number,
): void {
    const entrada: EntradaCacheDni = {
        expiraEn: Date.now() + ttlMs,
        resultado,
    };

    cacheMemoriaDni.set(dni, entrada);

    if (typeof window === 'undefined') {
        return;
    }

    try {
        window.sessionStorage.setItem(
            `${PREFIJO_STORAGE_DNI}${dni}`,
            JSON.stringify(entrada),
        );
    } catch {
        // Ignorar errores de cuota o modo privado
    }
}

export async function consultarDniConCache(
    dni: string,
    externalSignal?: AbortSignal,
): Promise<ResultadoConsultaDni> {
    const dniLimpio = dni.trim();

    if (!/^\d{8}$/.test(dniLimpio)) {
        return {
            ok: false,
            status: 422,
            exito: false,
            datos: null,
            mensaje: 'El DNI debe contener exactamente 8 dígitos numéricos.',
            desdeCache: false,
        };
    }

    if (externalSignal?.aborted) {
        throw crearErrorAborto();
    }

    const entradaCache = leerCacheDni(dniLimpio);
    if (entradaCache) {
        return {
            ...entradaCache.resultado,
            desdeCache: true,
        };
    }

    const controlador = new AbortController();
    let abortadoPorTimeout = false;

    const temporizador = setTimeout(() => {
        abortadoPorTimeout = true;
        controlador.abort();
    }, TIMEOUT_CONSULTA_DNI_MS);

    const manejarAbortoExterno = (): void => {
        controlador.abort();
    };

    externalSignal?.addEventListener('abort', manejarAbortoExterno, {
        once: true,
    });

    try {
        const respuesta = await fetch(`/api/dni/${dniLimpio}`, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            signal: controlador.signal,
        });

        const cuerpo = (await respuesta
            .json()
            .catch(() => null)) as CuerpoRespuestaApiDni | null;
        const personaCruda = cuerpo?.datos ?? cuerpo?.data ?? null;

        const nombres = (personaCruda?.nombres ?? '').trim();
        const paterno = (
            personaCruda?.paterno ??
            personaCruda?.apellido_paterno ??
            ''
        ).trim();
        const materno = (
            personaCruda?.materno ??
            personaCruda?.apellido_materno ??
            ''
        ).trim();
        const nombreCompleto = (
            personaCruda?.nombre_completo ?? `${nombres} ${paterno} ${materno}`
        )
            .replace(/\s+/g, ' ')
            .trim();

        const exito = Boolean(
            respuesta.ok &&
            (cuerpo?.exito || cuerpo?.success) &&
            (nombres || nombreCompleto),
        );

        const mensaje =
            cuerpo?.mensaje ||
            cuerpo?.message ||
            (exito
                ? 'Datos obtenidos correctamente.'
                : respuesta.status === 429
                  ? 'Demasiadas consultas en poco tiempo. Espera unos segundos o ingresa tus datos manualmente.'
                  : 'No se encontraron datos en RENIEC. Puedes ingresar los nombres y apellidos manualmente.');

        const resultadoBase: Omit<ResultadoConsultaDni, 'desdeCache'> = {
            ok: respuesta.ok,
            status: respuesta.status,
            exito,
            datos: exito
                ? {
                      dni: (personaCruda?.dni ?? dniLimpio).trim(),
                      nombres,
                      paterno,
                      materno,
                      nombre_completo: nombreCompleto,
                  }
                : null,
            mensaje,
        };

        if (exito) {
            guardarCacheDni(dniLimpio, resultadoBase, TTL_EXITO_MS);
        } else if (respuesta.status === 404) {
            guardarCacheDni(dniLimpio, resultadoBase, TTL_NO_ENCONTRADO_MS);
        }

        return {
            ...resultadoBase,
            desdeCache: false,
        };
    } catch (error) {
        if (externalSignal?.aborted) {
            throw crearErrorAborto();
        }

        if (abortadoPorTimeout) {
            return {
                ok: false,
                status: 408,
                exito: false,
                datos: null,
                mensaje:
                    'La consulta a RENIEC tardó demasiado. Puedes ingresar los nombres y apellidos manualmente.',
                desdeCache: false,
            };
        }

        throw error;
    } finally {
        clearTimeout(temporizador);
        externalSignal?.removeEventListener('abort', manejarAbortoExterno);
    }
}
