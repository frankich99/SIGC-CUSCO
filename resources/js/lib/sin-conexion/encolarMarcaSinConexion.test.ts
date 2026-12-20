import 'fake-indexeddb/auto';
import { openDB } from 'idb';
import { beforeEach, describe, expect, it } from 'vite-plus/test';
import {
    contarMarcasPendientes,
    listarMarcasPendientes,
    NOMBRE_BD_OFFLINE,
} from './colaMarcas';
import { encolarMarcaSinConexion } from './encolarMarcaSinConexion';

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

describe('encolarMarcaSinConexion', () => {
    it.each([
        ['vacío', ''],
        ['solo texto', 'NO-ES-DNI'],
        ['7 dígitos', '1234567'],
        ['timestamp de 12 dígitos', '202612201430'],
    ])(
        'devuelve dni_invalido sin persistir para entrada %s',
        async (_caso, identificador) => {
            const resultado = await encolarMarcaSinConexion({
                cursoId: 7,
                sesion: 1,
                identificador,
                tipo: 'entrada',
                origen: 'dni_lector',
            });

            expect(resultado).toEqual({ estado: 'dni_invalido' });
            expect(await contarMarcasPendientes(7, 1)).toBe(0);
        },
    );

    it('guarda una marca válida y deduplica por DNI y tipo', async () => {
        const primera = await encolarMarcaSinConexion({
            cursoId: 7,
            sesion: 1,
            identificador: '70123456',
            tipo: 'entrada',
            origen: 'dni_lector',
        });

        expect(primera.estado).toBe('guardada');
        if (primera.estado !== 'guardada') return;
        expect(primera.marca.dni).toBe('70123456');
        expect(primera.marca.curso_id).toBe(7);
        expect(primera.marca.sesion).toBe(1);

        const duplicada = await encolarMarcaSinConexion({
            cursoId: 7,
            sesion: 1,
            identificador: 'INS-7-70123456',
            tipo: 'entrada',
            origen: 'qr',
        });

        expect(duplicada.estado).toBe('ya_pendiente');
        if (duplicada.estado !== 'ya_pendiente') return;
        expect(duplicada.marca.uuid_cliente).toBe(primera.marca.uuid_cliente);
        expect(await contarMarcasPendientes(7, 1)).toBe(1);
    });

    it('permite guardar el mismo DNI si cambia el tipo o la sesión', async () => {
        const entrada = await encolarMarcaSinConexion({
            cursoId: 7,
            sesion: 1,
            identificador: '70123456',
            tipo: 'entrada',
            origen: 'dni_lector',
        });
        const salida = await encolarMarcaSinConexion({
            cursoId: 7,
            sesion: 1,
            identificador: '70123456',
            tipo: 'salida',
            origen: 'dni_lector',
        });
        const otraSesion = await encolarMarcaSinConexion({
            cursoId: 7,
            sesion: 2,
            identificador: '70123456',
            tipo: 'entrada',
            origen: 'dni_lector',
        });

        expect(entrada.estado).toBe('guardada');
        expect(salida.estado).toBe('guardada');
        expect(otraSesion.estado).toBe('guardada');
        expect(await listarMarcasPendientes(7, 1)).toHaveLength(2);
        expect(await listarMarcasPendientes(7, 2)).toHaveLength(1);
    });
});
