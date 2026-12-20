import { describe, expect, it } from 'vite-plus/test';
import { ref } from 'vue';
import {
    usarColaAsistenciaOffline,
    type AdaptadorAlmacenamiento,
} from './usarColaAsistenciaOffline';

function crearAlmacenEnMemoria(): AdaptadorAlmacenamiento & {
    datos: Map<string, string>;
} {
    const datos = new Map<string, string>();
    return {
        datos,
        getItem(clave: string): string | null {
            return datos.get(clave) ?? null;
        },
        setItem(clave: string, valor: string): void {
            datos.set(clave, valor);
        },
    };
}

describe('usarColaAsistenciaOffline', () => {
    it('aísla las claves de almacenamiento por ID de curso', () => {
        const almacen = crearAlmacenEnMemoria();
        const cursoId = ref(10);
        const asistente = usarColaAsistenciaOffline(
            () => cursoId.value,
            almacen,
        );

        expect(asistente.claveCola.value).toBe('sigc_asistencia_offline_10');
        asistente.encolar(
            '70123456',
            1,
            'presente',
            new Date('2026-12-20T10:00:00.000Z'),
        );

        cursoId.value = 25;
        expect(asistente.claveCola.value).toBe('sigc_asistencia_offline_25');
        asistente.cargar();
        expect(asistente.cola.value).toEqual([]);

        asistente.encolar(
            '71234567',
            2,
            'tardanza',
            new Date('2026-12-20T10:15:00.000Z'),
        );
        expect(almacen.datos.has('sigc_asistencia_offline_10')).toBe(true);
        expect(almacen.datos.has('sigc_asistencia_offline_25')).toBe(true);

        cursoId.value = 10;
        asistente.cargar();
        expect(asistente.cola.value).toHaveLength(1);
        expect(asistente.cola.value[0].identificador).toBe('70123456');
    });

    it('se recupera limpiamente cuando el JSON almacenado está corrupto', () => {
        const almacen = crearAlmacenEnMemoria();
        almacen.setItem('sigc_asistencia_offline_42', '{json-invalido');

        const asistente = usarColaAsistenciaOffline(() => 42, almacen);
        asistente.cargar();

        expect(asistente.cola.value).toEqual([]);
    });

    it('encola registros con marca de tiempo exacta, persiste y limpia sincronizadas', () => {
        const almacen = crearAlmacenEnMemoria();
        const asistente = usarColaAsistenciaOffline(() => 7, almacen);
        const ahora = new Date('2026-12-20T14:30:00.000Z');

        const entrada = asistente.encolar('70123456', 3, 'presente', ahora);
        asistente.encolar('71234567', 3, 'tardanza', ahora);

        expect(entrada).toEqual({
            identificador: '70123456',
            numero_sesion: 3,
            estado: 'presente',
            registrado_en: '2026-12-20T14:30:00.000Z',
            marca_tiempo: ahora.getTime(),
        });
        expect(asistente.cola.value).toHaveLength(2);
        expect(
            JSON.parse(almacen.getItem('sigc_asistencia_offline_7') ?? '[]'),
        ).toHaveLength(2);

        const cantidad = asistente.limpiarSincronizadas();

        expect(cantidad).toBe(2);
        expect(asistente.cola.value).toEqual([]);
        expect(almacen.getItem('sigc_asistencia_offline_7')).toBe('[]');
        expect(asistente.mensajeExitoSincronizacion.value).toBe(
            '¡Sincronización completada! Se registraron 2 asistencias guardadas en el equipo.',
        );
    });
});
