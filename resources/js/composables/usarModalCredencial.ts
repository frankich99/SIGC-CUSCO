import { ref } from 'vue';
import { qrCredencial } from '@/actions/App/Http/Controllers/ControladorInscripcion';
import { copyToClipboard } from '@/lib/clipboard';
import { notify } from '@/lib/notify';

export interface DestinoInscripcionCredencial {
    id: number;
    curso_id?: number;
    dni: string;
    nombres: string;
    paterno: string;
    materno?: string | null;
    correo?: string | null;
    codigo_credencial?: string | null;
}

export function usarModalCredencial() {
    const modalCredencialAbierto = ref(false);
    const inscripcionCredencial = ref<DestinoInscripcionCredencial | null>(
        null,
    );
    const qrCredencialSvg = ref('');
    const codigoQrCredencial = ref('');
    const cargandoQrCredencial = ref(false);

    let secuenciaCarga = 0;

    async function abrirModalCredencial(
        inscripcion: DestinoInscripcionCredencial,
    ): Promise<void> {
        const solicitudActual = ++secuenciaCarga;
        inscripcionCredencial.value = inscripcion;
        modalCredencialAbierto.value = true;
        qrCredencialSvg.value = '';
        codigoQrCredencial.value =
            inscripcion.codigo_credencial ||
            (inscripcion.curso_id
                ? `INS-${inscripcion.curso_id}-${inscripcion.dni}`
                : '');
        cargandoQrCredencial.value = true;

        try {
            const respuesta = await fetch(qrCredencial.url(inscripcion.id), {
                headers: { Accept: 'application/json' },
            });

            if (solicitudActual !== secuenciaCarga) {
                return;
            }

            if (!respuesta.ok) {
                throw new Error(
                    'No se pudo generar el código QR de la credencial.',
                );
            }

            const datos = await respuesta.json();
            if (solicitudActual !== secuenciaCarga) {
                return;
            }

            qrCredencialSvg.value = datos.svg || '';
            codigoQrCredencial.value = datos.codigo || codigoQrCredencial.value;
        } catch (error) {
            if (solicitudActual !== secuenciaCarga) {
                return;
            }

            qrCredencialSvg.value = '';
            notify.error(
                'Error al cargar QR',
                error instanceof Error
                    ? error.message
                    : 'Intenta nuevamente en unos segundos.',
                2500,
            );
        } finally {
            if (solicitudActual === secuenciaCarga) {
                cargandoQrCredencial.value = false;
            }
        }
    }

    function abrirModalCredencialPrecargado(
        inscripcion: DestinoInscripcionCredencial,
        qrSvg: string,
        codigoRespaldo?: string,
    ): void {
        inscripcionCredencial.value = inscripcion;
        qrCredencialSvg.value = qrSvg;
        codigoQrCredencial.value =
            inscripcion.codigo_credencial ||
            codigoRespaldo ||
            (inscripcion.curso_id
                ? `INS-${inscripcion.curso_id}-${inscripcion.dni}`
                : '');
        cargandoQrCredencial.value = false;
        modalCredencialAbierto.value = true;
    }

    async function copiarCodigoCredencial(codigo: string): Promise<void> {
        await copyToClipboard(codigo, {
            fallbackTitle: 'Código de acreditación',
        });
    }

    return {
        modalCredencialAbierto,
        inscripcionCredencial,
        qrCredencialSvg,
        codigoQrCredencial,
        cargandoQrCredencial,
        abrirModalCredencial,
        abrirModalCredencialPrecargado,
        copiarCodigoCredencial,
    };
}
