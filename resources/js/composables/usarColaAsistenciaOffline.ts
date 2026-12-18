import { computed, ref } from 'vue';

export interface ElementoAsistenciaOffline {
    identificador: string;
    numero_sesion: number;
    estado: 'presente' | 'tardanza';
    registrado_en: string;
    marca_tiempo: number;
}

export interface AdaptadorAlmacenamiento {
    getItem(clave: string): string | null;
    setItem(clave: string, valor: string): void;
}

export function usarColaAsistenciaOffline(
    obtenerCursoId: () => number,
    almacenamiento?: AdaptadorAlmacenamiento,
) {
    const claveCola = computed(
        () => `sigc_asistencia_offline_${obtenerCursoId()}`,
    );
    const cola = ref<ElementoAsistenciaOffline[]>([]);
    const sincronizando = ref(false);
    const mensajeExitoSincronizacion = ref<string | null>(null);

    function resolverAlmacenamiento(): AdaptadorAlmacenamiento | undefined {
        if (almacenamiento) {
            return almacenamiento;
        }

        return typeof localStorage !== 'undefined' ? localStorage : undefined;
    }

    function cargar(): void {
        const almacen = resolverAlmacenamiento();
        if (!almacen) {
            cola.value = [];
            return;
        }

        try {
            const crudo = almacen.getItem(claveCola.value);
            cola.value = crudo
                ? (JSON.parse(crudo) as ElementoAsistenciaOffline[])
                : [];
        } catch {
            cola.value = [];
        }
    }

    function guardar(): void {
        const almacen = resolverAlmacenamiento();
        if (!almacen) {
            return;
        }

        try {
            almacen.setItem(claveCola.value, JSON.stringify(cola.value));
        } catch (error) {
            console.error('Error guardando cola offline', error);
        }
    }

    function encolar(
        identificador: string,
        numeroSesion: number,
        estado: 'presente' | 'tardanza',
        ahora: Date = new Date(),
    ): ElementoAsistenciaOffline {
        const entrada: ElementoAsistenciaOffline = {
            identificador,
            numero_sesion: numeroSesion,
            estado,
            registrado_en: ahora.toISOString(),
            marca_tiempo: ahora.getTime(),
        };

        cola.value.push(entrada);
        guardar();

        return entrada;
    }

    function limpiarSincronizadas(): number {
        const cantidad = cola.value.length;
        cola.value = [];
        guardar();
        mensajeExitoSincronizacion.value = `¡Sincronización completada! Se registraron ${cantidad} asistencias guardadas en el equipo.`;

        return cantidad;
    }

    return {
        claveCola,
        cola,
        sincronizando,
        mensajeExitoSincronizacion,
        cargar,
        guardar,
        encolar,
        limpiarSincronizadas,
    };
}
