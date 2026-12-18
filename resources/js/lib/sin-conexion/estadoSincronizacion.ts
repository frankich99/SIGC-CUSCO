export type EstadoInsigniaSincronizacion =
    | 'sin_conexion'
    | 'sincronizando'
    | 'pendiente'
    | 'sincronizado'
    | 'oculto';

export interface EntradaInsigniaSincronizacion {
    sinConexion: boolean;
    sincronizando: boolean;
    pendientes: number;
    sincronizadas: number;
}

export interface InsigniaSincronizacion {
    estado: EstadoInsigniaSincronizacion;
    etiqueta: string;
}

function etiquetaPendientes(cantidad: number): string {
    return cantidad === 1 ? '1 pendiente' : `${cantidad} pendientes`;
}

export function insigniaSincronizacion(
    entrada: EntradaInsigniaSincronizacion,
): InsigniaSincronizacion {
    const pendientes = Math.max(0, entrada.pendientes);

    if (entrada.sinConexion) {
        return {
            estado: 'sin_conexion',
            etiqueta:
                pendientes > 0
                    ? `Sin conexión · ${etiquetaPendientes(pendientes)}`
                    : 'Sin conexión',
        };
    }

    if (entrada.sincronizando && pendientes > 0) {
        return {
            estado: 'sincronizando',
            etiqueta: `Enviando ${etiquetaPendientes(pendientes)}…`,
        };
    }

    if (pendientes > 0) {
        return {
            estado: 'pendiente',
            etiqueta: `${etiquetaPendientes(pendientes)} por enviar`,
        };
    }

    if (entrada.sincronizadas > 0) {
        return { estado: 'sincronizado', etiqueta: 'Todo sincronizado' };
    }

    return { estado: 'oculto', etiqueta: '' };
}
