import { openDB, type DBSchema, type IDBPDatabase } from 'idb';
import type { OrigenMarca, TipoMarca } from '@/types/asistencia';

export interface MarcaEnCola {
    uuid_cliente: string;
    curso_id: number;
    sesion: number;
    identificador: string;
    dni: string | null;
    tipo: TipoMarca;
    origen: OrigenMarca;
    capturado_en: string;
    intentos: number;
}

export type NuevaMarcaEnCola = Pick<
    MarcaEnCola,
    'curso_id' | 'sesion' | 'identificador' | 'tipo' | 'origen'
> &
    Partial<Pick<MarcaEnCola, 'uuid_cliente' | 'capturado_en'>>;

export interface MarcaRechazada {
    uuid_cliente: string;
    curso_id: number;
    sesion: number;
    identificador: string;
    dni: string | null;
    tipo: TipoMarca;
    capturado_en: string;
    resultado: string;
    mensaje: string;
    rechazado_en: string;
}

interface BaseDatosKioscoOffline extends DBSchema {
    marcas: {
        key: string;
        value: MarcaEnCola;
        indexes: { por_sesion: [number, number] };
    };
    rechazadas: {
        key: string;
        value: MarcaRechazada;
        indexes: { por_sesion: [number, number] };
    };
}

export const NOMBRE_BD_OFFLINE = 'sigc-kiosco-espanol-offline';
const VERSION_BD_OFFLINE = 1;

let promesaBaseDatos: Promise<IDBPDatabase<BaseDatosKioscoOffline>> | null =
    null;

function baseDatos(): Promise<IDBPDatabase<BaseDatosKioscoOffline>> {
    if (!promesaBaseDatos) {
        promesaBaseDatos = openDB<BaseDatosKioscoOffline>(
            NOMBRE_BD_OFFLINE,
            VERSION_BD_OFFLINE,
            {
                upgrade(bd) {
                    const almacenMarcas = bd.createObjectStore('marcas', {
                        keyPath: 'uuid_cliente',
                    });
                    almacenMarcas.createIndex('por_sesion', [
                        'curso_id',
                        'sesion',
                    ]);

                    const almacenRechazadas = bd.createObjectStore(
                        'rechazadas',
                        {
                            keyPath: 'uuid_cliente',
                        },
                    );
                    almacenRechazadas.createIndex('por_sesion', [
                        'curso_id',
                        'sesion',
                    ]);
                },
            },
        ).catch((error) => {
            promesaBaseDatos = null;
            throw error;
        });
    }

    return promesaBaseDatos;
}

export function extraerDni(lecturaCruda: string): string | null {
    const limpia = lecturaCruda.trim();
    if (!limpia) return null;
    if (/^\d{8}$/.test(limpia)) return limpia;

    const credencial = /^INS-\d+-(\d{8})$/i.exec(limpia);
    if (credencial) return credencial[1];

    return /(?<!\d)(\d{8})(?!\d)/.exec(limpia)?.[1] ?? null;
}

export async function encolarMarcaAtomica(
    entrada: NuevaMarcaEnCola,
): Promise<{ estado: 'guardada' | 'ya_pendiente'; marca: MarcaEnCola }> {
    const dni = extraerDni(entrada.identificador);
    const bd = await baseDatos();
    const transaccion = bd.transaction('marcas', 'readwrite');
    const existentes = await transaccion.store
        .index('por_sesion')
        .getAll([entrada.curso_id, entrada.sesion]);

    const duplicada =
        dni !== null
            ? existentes.find(
                  (marca) =>
                      marca.tipo === entrada.tipo &&
                      (marca.dni ?? extraerDni(marca.identificador)) === dni,
              )
            : undefined;

    if (duplicada) {
        await transaccion.done;
        return { estado: 'ya_pendiente', marca: duplicada };
    }

    const marca: MarcaEnCola = {
        uuid_cliente: entrada.uuid_cliente ?? generarUuidCliente(),
        curso_id: entrada.curso_id,
        sesion: entrada.sesion,
        identificador: entrada.identificador.trim(),
        dni,
        tipo: entrada.tipo,
        origen: entrada.origen,
        capturado_en: entrada.capturado_en ?? new Date().toISOString(),
        intentos: 0,
    };

    await transaccion.store.put(marca);
    await transaccion.done;

    return { estado: 'guardada', marca };
}

export function almacenamientoOfflineDisponible(): boolean {
    return typeof indexedDB !== 'undefined';
}

export function generarUuidCliente(): string {
    if (typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }

    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0'));

    return [
        hex.slice(0, 4).join(''),
        hex.slice(4, 6).join(''),
        hex.slice(6, 8).join(''),
        hex.slice(8, 10).join(''),
        hex.slice(10, 16).join(''),
    ].join('-');
}

export async function guardarMarcaEnCola(
    entrada: NuevaMarcaEnCola,
): Promise<MarcaEnCola> {
    const marca: MarcaEnCola = {
        uuid_cliente: entrada.uuid_cliente ?? generarUuidCliente(),
        curso_id: entrada.curso_id,
        sesion: entrada.sesion,
        identificador: entrada.identificador.trim(),
        dni: extraerDni(entrada.identificador),
        tipo: entrada.tipo,
        origen: entrada.origen,
        capturado_en: entrada.capturado_en ?? new Date().toISOString(),
        intentos: 0,
    };

    const bd = await baseDatos();
    await bd.put('marcas', marca);

    return marca;
}

export async function listarMarcasPendientes(
    cursoId: number,
    sesion: number,
): Promise<MarcaEnCola[]> {
    const bd = await baseDatos();
    const marcas = await bd.getAllFromIndex('marcas', 'por_sesion', [
        cursoId,
        sesion,
    ]);

    return marcas.sort((a, b) => a.capturado_en.localeCompare(b.capturado_en));
}

export async function buscarMarcaPendiente(
    cursoId: number,
    sesion: number,
    dni: string,
    tipo: TipoMarca,
): Promise<MarcaEnCola | undefined> {
    const pendientes = await listarMarcasPendientes(cursoId, sesion);

    return pendientes.find(
        (marca) =>
            marca.tipo === tipo &&
            (marca.dni ?? extraerDni(marca.identificador)) === dni,
    );
}

export async function contarMarcasPendientes(
    cursoId: number,
    sesion: number,
): Promise<number> {
    const bd = await baseDatos();

    return bd.countFromIndex('marcas', 'por_sesion', [cursoId, sesion]);
}

export async function eliminarMarcaDeCola(uuidCliente: string): Promise<void> {
    const bd = await baseDatos();
    await bd.delete('marcas', uuidCliente);
}

export async function moverARechazadas(
    marca: MarcaEnCola,
    resultado: string,
    mensaje: string,
): Promise<MarcaRechazada> {
    const rechazada: MarcaRechazada = {
        uuid_cliente: marca.uuid_cliente,
        curso_id: marca.curso_id,
        sesion: marca.sesion,
        identificador: marca.identificador,
        dni: marca.dni ?? extraerDni(marca.identificador),
        tipo: marca.tipo,
        capturado_en: marca.capturado_en,
        resultado,
        mensaje,
        rechazado_en: new Date().toISOString(),
    };

    const bd = await baseDatos();
    const transaccion = bd.transaction(['marcas', 'rechazadas'], 'readwrite');
    await Promise.all([
        transaccion.objectStore('rechazadas').put(rechazada),
        transaccion.objectStore('marcas').delete(marca.uuid_cliente),
        transaccion.done,
    ]);

    return rechazada;
}

export async function listarMarcasRechazadas(
    cursoId: number,
    sesion: number,
): Promise<MarcaRechazada[]> {
    const bd = await baseDatos();
    const rechazadas = await bd.getAllFromIndex('rechazadas', 'por_sesion', [
        cursoId,
        sesion,
    ]);

    return rechazadas.sort((a, b) =>
        a.capturado_en.localeCompare(b.capturado_en),
    );
}

export async function descartarMarcaRechazada(
    uuidCliente: string,
): Promise<void> {
    const bd = await baseDatos();
    await bd.delete('rechazadas', uuidCliente);
}

export async function descartarTodasLasRechazadas(
    cursoId: number,
    sesion: number,
): Promise<void> {
    const bd = await baseDatos();
    const transaccion = bd.transaction('rechazadas', 'readwrite');
    const claves = await transaccion.store
        .index('por_sesion')
        .getAllKeys([cursoId, sesion]);
    await Promise.all([
        ...claves.map((clave) => transaccion.store.delete(clave)),
        transaccion.done,
    ]);
}
