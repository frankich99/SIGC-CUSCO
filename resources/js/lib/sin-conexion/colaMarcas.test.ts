import 'fake-indexeddb/auto';
import { openDB } from 'idb';
import { beforeEach, describe, expect, it } from 'vite-plus/test';
import {
    almacenamientoOfflineDisponible,
    buscarMarcaPendiente,
    contarMarcasPendientes,
    descartarMarcaRechazada,
    descartarTodasLasRechazadas,
    eliminarMarcaDeCola,
    encolarMarcaAtomica,
    extraerDni,
    generarUuidCliente,
    guardarMarcaEnCola,
    listarMarcasPendientes,
    listarMarcasRechazadas,
    moverARechazadas,
    NOMBRE_BD_OFFLINE,
} from './colaMarcas';

async function limpiarBaseDatos(): Promise<void> {
    // Asegura que el esquema v1 haya sido creado por colaMarcas antes de abrir.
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

describe('extraerDni', () => {
    it.each([
        ['8 dígitos exactos', '70123456', '70123456'],
        ['8 dígitos con espacios', '  70123456  ', '70123456'],
        ['credencial INS en mayúsculas', 'INS-12-70123456', '70123456'],
        ['credencial ins en minúsculas', 'ins-99-41234567', '41234567'],
        ['delimitado en cadena', 'DNI:70123456|OK', '70123456'],
        ['con prefijo y sufijo no numéricos', 'USER-72345678-X', '72345678'],
    ])('extrae correctamente desde %s', (_caso, entrada, esperado) => {
        expect(extraerDni(entrada)).toBe(esperado);
    });

    it.each([
        ['marca de tiempo de 12 dígitos', '202612201430'],
        ['9 dígitos seguidos', '123456789'],
        ['7 dígitos', '1234567'],
        ['sin números', 'ABC-DEF'],
        ['solo espacios', '   '],
        ['cadena vacía', ''],
    ])('rechaza %s devolviendo null', (_caso, entrada) => {
        expect(extraerDni(entrada)).toBeNull();
    });
});

describe('colaMarcas en IndexedDB', () => {
    it('detecta disponibilidad de IndexedDB y genera UUIDs v4', () => {
        expect(almacenamientoOfflineDisponible()).toBe(true);
        const uuid = generarUuidCliente();
        expect(uuid).toMatch(
            /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i,
        );
    });

    it('realiza CRUD básico y ordena las marcas cronológicamente por capturado_en', async () => {
        const tardia = await guardarMarcaEnCola({
            uuid_cliente: 'uuid-tardia',
            curso_id: 1,
            sesion: 2,
            identificador: 'INS-10-70123456',
            tipo: 'entrada',
            origen: 'qr',
            capturado_en: '2026-12-20T10:05:00.000Z',
        });
        const temprana = await guardarMarcaEnCola({
            uuid_cliente: 'uuid-temprana',
            curso_id: 1,
            sesion: 2,
            identificador: '71234567',
            tipo: 'entrada',
            origen: 'dni_lector',
            capturado_en: '2026-12-20T10:00:00.000Z',
        });

        expect(tardia.dni).toBe('70123456');
        expect(temprana.intentos).toBe(0);
        expect(await contarMarcasPendientes(1, 2)).toBe(2);

        const listadas = await listarMarcasPendientes(1, 2);
        expect(listadas.map((m) => m.uuid_cliente)).toEqual([
            'uuid-temprana',
            'uuid-tardia',
        ]);

        const encontrada = await buscarMarcaPendiente(
            1,
            2,
            '70123456',
            'entrada',
        );
        expect(encontrada?.uuid_cliente).toBe('uuid-tardia');
        expect(
            await buscarMarcaPendiente(1, 2, '70123456', 'salida'),
        ).toBeUndefined();

        await eliminarMarcaDeCola('uuid-temprana');
        expect(await contarMarcasPendientes(1, 2)).toBe(1);
        expect(
            (await listarMarcasPendientes(1, 2)).map((m) => m.uuid_cliente),
        ).toEqual(['uuid-tardia']);
    });

    it('aísla marcas pendientes y rechazadas por índice por_sesion [curso_id, sesion]', async () => {
        await guardarMarcaEnCola({
            uuid_cliente: 'c1-s1',
            curso_id: 1,
            sesion: 1,
            identificador: '70123456',
            tipo: 'entrada',
            origen: 'dni_lector',
        });
        await guardarMarcaEnCola({
            uuid_cliente: 'c1-s2',
            curso_id: 1,
            sesion: 2,
            identificador: '70123456',
            tipo: 'entrada',
            origen: 'dni_lector',
        });
        await guardarMarcaEnCola({
            uuid_cliente: 'c2-s1',
            curso_id: 2,
            sesion: 1,
            identificador: '70123456',
            tipo: 'entrada',
            origen: 'dni_lector',
        });

        expect(
            (await listarMarcasPendientes(1, 1)).map((m) => m.uuid_cliente),
        ).toEqual(['c1-s1']);
        expect(
            (await listarMarcasPendientes(1, 2)).map((m) => m.uuid_cliente),
        ).toEqual(['c1-s2']);
        expect(
            (await listarMarcasPendientes(2, 1)).map((m) => m.uuid_cliente),
        ).toEqual(['c2-s1']);
        expect(await contarMarcasPendientes(1, 1)).toBe(1);
        expect(
            await buscarMarcaPendiente(1, 3, '70123456', 'entrada'),
        ).toBeUndefined();
    });

    it('evita duplicados concurrentes en encolarMarcaAtomica para mismo DNI y tipo', async () => {
        const resultados = await Promise.all([
            encolarMarcaAtomica({
                curso_id: 5,
                sesion: 1,
                identificador: '70123456',
                tipo: 'entrada',
                origen: 'dni_lector',
            }),
            encolarMarcaAtomica({
                curso_id: 5,
                sesion: 1,
                identificador: 'INS-5-70123456',
                tipo: 'entrada',
                origen: 'qr',
            }),
            encolarMarcaAtomica({
                curso_id: 5,
                sesion: 1,
                identificador: 'DNI:70123456',
                tipo: 'entrada',
                origen: 'manual',
            }),
        ]);

        const guardadas = resultados.filter((r) => r.estado === 'guardada');
        const duplicadas = resultados.filter(
            (r) => r.estado === 'ya_pendiente',
        );

        expect(guardadas).toHaveLength(1);
        expect(duplicadas).toHaveLength(2);
        expect(await contarMarcasPendientes(5, 1)).toBe(1);

        const salida = await encolarMarcaAtomica({
            curso_id: 5,
            sesion: 1,
            identificador: '70123456',
            tipo: 'salida',
            origen: 'dni_lector',
        });
        expect(salida.estado).toBe('guardada');
        expect(await contarMarcasPendientes(5, 1)).toBe(2);
    });

    it('mueve atómicamente a rechazadas, ordena cronológicamente y permite descartar individual o por sesión', async () => {
        const marca2 = await guardarMarcaEnCola({
            uuid_cliente: 'rej-2',
            curso_id: 3,
            sesion: 1,
            identificador: 'INS-3-71111111',
            tipo: 'entrada',
            origen: 'qr',
            capturado_en: '2026-12-20T09:10:00.000Z',
        });
        const marca1 = await guardarMarcaEnCola({
            uuid_cliente: 'rej-1',
            curso_id: 3,
            sesion: 1,
            identificador: '72222222',
            tipo: 'salida',
            origen: 'dni_lector',
            capturado_en: '2026-12-20T09:05:00.000Z',
        });
        const marcaOtraSesion = await guardarMarcaEnCola({
            uuid_cliente: 'rej-otro',
            curso_id: 3,
            sesion: 2,
            identificador: '73333333',
            tipo: 'entrada',
            origen: 'dni_lector',
            capturado_en: '2026-12-20T09:00:00.000Z',
        });

        const rechazada2 = await moverARechazadas(
            marca2,
            'no_inscrito',
            'No figura en el padrón.',
        );
        await moverARechazadas(marca1, 'sin_ingreso', 'No tiene entrada.');
        await moverARechazadas(
            marcaOtraSesion,
            'dni_invalido',
            'DNI incorrecto.',
        );

        expect(rechazada2.dni).toBe('71111111');
        expect(rechazada2.resultado).toBe('no_inscrito');
        expect(rechazada2.mensaje).toBe('No figura en el padrón.');
        expect(rechazada2.rechazado_en).toBeTruthy();

        expect(await contarMarcasPendientes(3, 1)).toBe(0);
        expect(await contarMarcasPendientes(3, 2)).toBe(0);

        const rechazadasS1 = await listarMarcasRechazadas(3, 1);
        expect(rechazadasS1.map((r) => r.uuid_cliente)).toEqual([
            'rej-1',
            'rej-2',
        ]);

        await descartarMarcaRechazada('rej-1');
        expect(
            (await listarMarcasRechazadas(3, 1)).map((r) => r.uuid_cliente),
        ).toEqual(['rej-2']);

        await descartarTodasLasRechazadas(3, 1);
        expect(await listarMarcasRechazadas(3, 1)).toEqual([]);
        expect(
            (await listarMarcasRechazadas(3, 2)).map((r) => r.uuid_cliente),
        ).toEqual(['rej-otro']);
    });
});
