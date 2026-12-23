const MESES_CORTOS = [
    'ene.',
    'feb.',
    'mar.',
    'abr.',
    'may.',
    'jun.',
    'jul.',
    'ago.',
    'set.',
    'oct.',
    'nov.',
    'dic.',
];

const MESES_COMPLETOS = [
    'enero',
    'febrero',
    'marzo',
    'abril',
    'mayo',
    'junio',
    'julio',
    'agosto',
    'setiembre',
    'octubre',
    'noviembre',
    'diciembre',
];

const FORMATEADOR_LIMA = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'America/Lima',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
});

const FORMATEADOR_MONEDA_PEN = new Intl.NumberFormat('es-PE', {
    style: 'currency',
    currency: 'PEN',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

function extraerPartesFecha(entrada: string | Date | null | undefined): {
    anio: number;
    mes: number;
    dia: number;
    horas: number;
    minutos: number;
} | null {
    if (!entrada) return null;

    if (entrada instanceof Date) {
        if (isNaN(entrada.getTime())) return null;
        return {
            anio: entrada.getFullYear(),
            mes: entrada.getMonth() + 1,
            dia: entrada.getDate(),
            horas: entrada.getHours(),
            minutos: entrada.getMinutes(),
        };
    }

    const texto = String(entrada).trim();
    if (!texto) return null;

    // Solo usar extracción literal para fechas YYYY-MM-DD o fecha-hora local sin zona horaria
    const coincidencia = texto.match(
        /^(\d{4})-(\d{2})-(\d{2})(?:[T\s](\d{2}):(\d{2})(?::\d{2}(?:\.\d+)?)?)?$/,
    );
    if (coincidencia) {
        return {
            anio: parseInt(coincidencia[1], 10),
            mes: parseInt(coincidencia[2], 10),
            dia: parseInt(coincidencia[3], 10),
            horas: coincidencia[4] ? parseInt(coincidencia[4], 10) : 0,
            minutos: coincidencia[5] ? parseInt(coincidencia[5], 10) : 0,
        };
    }

    const analizada = new Date(texto);
    if (isNaN(analizada.getTime())) return null;

    const partes = FORMATEADOR_LIMA.formatToParts(analizada);
    const obtenerParte = (tipo: Intl.DateTimeFormatPartTypes): number =>
        parseInt(partes.find((parte) => parte.type === tipo)?.value ?? '0', 10);

    return {
        anio: obtenerParte('year'),
        mes: obtenerParte('month'),
        dia: obtenerParte('day'),
        horas: obtenerParte('hour'),
        minutos: obtenerParte('minute'),
    };
}

export function formatearFecha(
    entrada: string | Date | null | undefined,
    estilo: 'compacto' | 'medio' | 'completo' = 'compacto',
): string {
    const partes = extraerPartesFecha(entrada);
    if (!partes) return 'Por definir';

    const dd = String(partes.dia).padStart(2, '0');
    const mm = String(partes.mes).padStart(2, '0');
    const aaaa = partes.anio;

    if (estilo === 'compacto') {
        return `${dd}/${mm}/${aaaa}`;
    }

    if (estilo === 'medio') {
        const mesCorto = MESES_CORTOS[partes.mes - 1] || mm;
        return `${partes.dia} ${mesCorto} ${aaaa}`;
    }

    const mesCompleto = MESES_COMPLETOS[partes.mes - 1] || mm;
    return `${partes.dia} de ${mesCompleto} de ${aaaa}`;
}

export function formatearFechaHora(
    entrada: string | Date | null | undefined,
): string {
    const partes = extraerPartesFecha(entrada);
    if (!partes) return 'Por definir';

    const dd = String(partes.dia).padStart(2, '0');
    const mm = String(partes.mes).padStart(2, '0');
    const hh = String(partes.horas).padStart(2, '0');
    const min = String(partes.minutos).padStart(2, '0');

    return `${dd}/${mm}/${partes.anio} • ${hh}:${min} hrs`;
}

export function formatearRangoFechas(
    fechaInicio?: string | null,
    fechaFin?: string | null,
    estilo: 'compacto' | 'medio' = 'compacto',
): string {
    if (!fechaInicio && !fechaFin) return 'Fechas por definir';
    if (fechaInicio && !fechaFin) {
        return `Desde ${formatearFecha(fechaInicio, estilo)}`;
    }
    if (!fechaInicio && fechaFin) {
        return `Hasta ${formatearFecha(fechaFin, estilo)}`;
    }

    if (estilo === 'compacto') {
        return `${formatearFecha(fechaInicio, 'compacto')} al ${formatearFecha(fechaFin, 'compacto')}`;
    }

    return `${formatearFecha(fechaInicio, 'medio')} — ${formatearFecha(fechaFin, 'medio')}`;
}

export function formatearHoras(horas?: number | null): string {
    if (!horas || horas <= 0) return '0 hrs';
    return `${horas} hrs académicas`;
}

export function formatearMonedaSoles(monto?: number | string | null): string {
    if (
        monto === null ||
        monto === undefined ||
        (typeof monto === 'string' && monto.trim() === '')
    ) {
        return 'S/ 0.00';
    }

    const numerico = typeof monto === 'number' ? monto : Number(monto);
    if (!Number.isFinite(numerico)) {
        return 'S/ 0.00';
    }

    return FORMATEADOR_MONEDA_PEN.format(numerico).replace(/\u00a0/g, ' ');
}

export interface PersonaConNombre {
    name?: string | null;
    nombres?: string | null;
    paterno?: string | null;
    materno?: string | null;
    nombre_completo?: string | null;
}

export function formatearNombrePersona(
    persona?: PersonaConNombre | null,
    respaldo = 'Por asignar',
): string {
    if (!persona) return respaldo;
    if (persona.nombre_completo && persona.nombre_completo.trim()) {
        return persona.nombre_completo.trim();
    }
    const nombre = persona.name || persona.nombres || '';
    const partes = [nombre, persona.paterno, persona.materno]
        .map((parte) => (parte ? parte.trim() : ''))
        .filter(Boolean);
    return partes.length > 0 ? partes.join(' ') : respaldo;
}

export function soloDigitos(valor: string, longitudMaxima?: number): string {
    const limpio = valor.replace(/\D/g, '');
    return longitudMaxima !== undefined
        ? limpio.slice(0, longitudMaxima)
        : limpio;
}

export function permitirTeclasNumericas(evento: KeyboardEvent): void {
    if (
        [
            'Backspace',
            'Delete',
            'Tab',
            'ArrowLeft',
            'ArrowRight',
            'Home',
            'End',
            'Enter',
        ].includes(evento.key)
    ) {
        return;
    }
    if (evento.ctrlKey || evento.metaKey) return;
    if (!/^[0-9]$/.test(evento.key)) {
        evento.preventDefault();
    }
}
