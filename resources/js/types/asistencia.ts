export type EstadoPadron =
    | 'presente'
    | 'tardanza'
    | 'parcial'
    | 'sin_salida'
    | 'falta'
    | 'en_sala'
    | 'ausente';

export type TipoMarca = 'entrada' | 'salida';

export type OrigenMarca = 'dni_lector' | 'qr' | 'manual';

export interface ParticipantePadron {
    id: number;
    dni: string;
    nombre_completo: string;
    situacion: EstadoPadron;
    registrado_en: string | null;
    metodo: string | null;
    minutos_presente: number | null;
    justificacion: string | null;
    justificado_en: string | null;
    entrada_en: string | null;
    origen_entrada: OrigenMarca | null;
    salida_en: string | null;
    origen_salida: OrigenMarca | null;
}

export interface EscaneoNoInscritoPadron {
    id: number;
    dni: string;
    tipo: TipoMarca;
    motivo: string;
    escaneado_en: string;
}

export interface PadronSesion {
    sesion: number;
    duracion_minutos: number;
    porcentaje_requerido: number;
    acta_cerrada: boolean;
    resumen: {
        total: number;
        presentes: number;
        en_sala: number;
        parciales: number;
        sin_salida: number;
        ausentes: number;
        no_inscritos: number;
    };
    participantes: ParticipantePadron[];
    no_inscritos: EscaneoNoInscritoPadron[];
}

export interface ResultadoMarca {
    resultado:
        | 'ingreso_registrado'
        | 'asistida'
        | 'parcial'
        | 'duplicada'
        | 'sin_ingreso'
        | 'no_inscrito'
        | 'dni_invalido'
        | 'hora_invalida';
    mensaje: string;
    primera_marca: boolean;
    participante: { id: number; dni: string; nombre_completo: string } | null;
    marcado_en: string | null;
    permanencia: {
        minutos: number;
        porcentaje: number;
        porcentaje_requerido: number;
        duracion_minutos: number;
    } | null;
}

export const ETIQUETAS_ESTADO_PADRON: Record<EstadoPadron, string> = {
    presente: 'Asistida',
    tardanza: 'Tardanza',
    parcial: 'Asistencia parcial',
    sin_salida: 'Sin salida',
    falta: 'Falta',
    en_sala: 'En sala',
    ausente: 'Ausente',
};

export const CLASES_ESTADO_PADRON: Record<EstadoPadron, string> = {
    presente:
        'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
    tardanza:
        'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
    parcial:
        'border-orange-200 bg-orange-50 text-orange-900 dark:border-orange-900 dark:bg-orange-950/40 dark:text-orange-300',
    sin_salida:
        'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300',
    falta: 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400',
    en_sala:
        'border-sky-200 bg-sky-50 text-sky-900 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300',
    ausente:
        'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400',
};

export const ETIQUETAS_ORIGEN: Record<string, string> = {
    dni_lector: 'Lector DNI',
    escaner_dni_auditorio: 'Lector DNI',
    qr: 'QR',
    qr_proyeccion: 'QR',
    manual: 'Manual',
    offline_sync: 'Offline',
    scan: 'Credencial',
};

export function formatearHoraLima(iso: string | null): string {
    if (!iso) return '—';

    return new Intl.DateTimeFormat('es-PE', {
        timeZone: 'America/Lima',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    }).format(new Date(iso));
}
