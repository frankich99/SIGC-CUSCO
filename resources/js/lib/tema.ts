export const PALETA_MDSJ = {
    azul: {
        primario: '#3484A5',
        profundo: '#0b1e27',
        imperial: '#153542',
        vibrante: '#296d88',
        oscuro: '#1b4556',
        borde: '#badbe9',
        claro: '#f0f7fa',
        fondoInsignia: 'bg-[#3484a5]',
        textoInsignia: 'text-white',
    },
    verde: {
        primario: '#2CA792',
        claro: '#effaf7',
        oscuro: '#1c6d5f',
        borde: '#b0e7db',
        fondoInsignia: 'bg-[#2ca792]',
        textoInsignia: 'text-white',
    },
    dorado: {
        primario: '#F0C84F',
        claro: '#fef9e7',
        oscuro: '#b45309',
        borde: '#fde68a',
    },
} as const;

export const BOTONES_TEMA = {
    primario:
        'bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-sm shadow-emerald-600/25 transition-all focus-visible:ring-2 focus-visible:ring-emerald-500/40 active:scale-[0.98]',
    secundario:
        'bg-slate-100 hover:bg-slate-200 text-slate-900 border border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700/80 font-bold shadow-2xs transition-all',
    institucional:
        'bg-[#3484a5] hover:bg-[#296d88] text-white font-bold shadow-sm transition-all focus-visible:ring-2 focus-visible:ring-[#3484a5]/40',
    dorado: 'bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold shadow-sm transition-all',
    verde: 'bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-sm transition-all',
    contorno:
        'border-2 border-slate-300 dark:border-slate-700 hover:border-emerald-600 text-slate-900 dark:text-slate-100 hover:text-emerald-700 dark:hover:text-emerald-400 font-bold transition-all',
    fantasma:
        'text-slate-800 dark:text-slate-200 hover:text-emerald-700 dark:hover:text-emerald-400 hover:bg-emerald-50/60 dark:hover:bg-slate-800/60 font-semibold transition-all',
    peligro:
        'bg-red-600 hover:bg-red-700 text-white font-bold shadow-sm transition-all',
} as const;

export const INSIGNIAS_TEMA = {
    abierto:
        'bg-emerald-100 text-emerald-950 border border-emerald-300 dark:bg-emerald-950/80 dark:text-emerald-300 dark:border-emerald-600 font-bold',
    en_curso:
        'bg-sky-100 text-[#0c2d3d] border border-sky-300 dark:bg-[#153542] dark:text-sky-200 dark:border-[#296d88] font-bold',
    concluido:
        'bg-slate-100 text-slate-900 border border-slate-300 dark:bg-slate-800/80 dark:text-slate-200 dark:border-slate-600 font-bold',
    cerrado:
        'bg-slate-100 text-slate-900 border border-slate-300 dark:bg-slate-800/80 dark:text-slate-200 dark:border-slate-600 font-bold',
    agotado:
        'bg-amber-100 text-amber-950 border border-amber-300 dark:bg-amber-950/80 dark:text-amber-200 dark:border-amber-600 font-bold',
    cancelado:
        'bg-red-100 text-red-950 border border-red-300 dark:bg-red-950/90 dark:text-red-300 dark:border-red-600 font-extrabold',
    inscrito:
        'bg-sky-100 text-[#0c2d3d] border border-sky-300 dark:bg-[#153542] dark:text-sky-200 dark:border-[#296d88] font-bold',
    aprobado:
        'bg-teal-100 text-teal-950 border border-teal-300 dark:bg-teal-950/80 dark:text-teal-200 dark:border-teal-600 font-bold',
    reprobado:
        'bg-red-100 text-red-950 border border-red-300 dark:bg-red-950/90 dark:text-red-300 dark:border-red-600 font-bold',
    urgente:
        'bg-red-100 text-red-950 border border-red-300 dark:bg-red-950/90 dark:text-red-200 dark:border-red-600 font-extrabold',
    oficial:
        'bg-slate-100 text-[#0c2d3d] border border-slate-300 dark:bg-sky-950/60 dark:text-sky-200 dark:border-sky-800 font-bold',
} as const;

export function obtenerInsigniaEstadoCurso(estado?: string | null): {
    etiqueta: string;
    clase: string;
} {
    switch (estado) {
        case 'abierto':
            return {
                etiqueta: 'Inscripción Abierta',
                clase: INSIGNIAS_TEMA.abierto,
            };
        case 'en_curso':
            return { etiqueta: 'En Curso', clase: INSIGNIAS_TEMA.en_curso };
        case 'cerrado':
            return { etiqueta: 'Cerrado', clase: INSIGNIAS_TEMA.cerrado };
        case 'concluido':
            return { etiqueta: 'Concluido', clase: INSIGNIAS_TEMA.concluido };
        case 'agotado':
            return { etiqueta: 'Agotado', clase: INSIGNIAS_TEMA.agotado };
        case 'cancelado':
            return { etiqueta: 'Cancelado', clase: INSIGNIAS_TEMA.cancelado };
        default:
            return {
                etiqueta: (estado || 'Desconocido')
                    .replace('_', ' ')
                    .toUpperCase(),
                clase: INSIGNIAS_TEMA.concluido,
            };
    }
}

export function obtenerInsigniaEstadoInscripcion(estado?: string | null): {
    etiqueta: string;
    clase: string;
} {
    switch (estado) {
        case 'aprobado':
            return { etiqueta: 'Aprobado', clase: INSIGNIAS_TEMA.aprobado };
        case 'en_curso':
            return { etiqueta: 'En Curso', clase: INSIGNIAS_TEMA.en_curso };
        case 'inscrito':
            return { etiqueta: 'Inscrito', clase: INSIGNIAS_TEMA.inscrito };
        case 'reprobado':
            return { etiqueta: 'Reprobado', clase: INSIGNIAS_TEMA.reprobado };
        case 'cancelado':
            return { etiqueta: 'Cancelado', clase: INSIGNIAS_TEMA.cancelado };
        default:
            return {
                etiqueta: (estado || 'Registrado')
                    .replace('_', ' ')
                    .toUpperCase(),
                clase: INSIGNIAS_TEMA.concluido,
            };
    }
}

export function obtenerInsigniaRolUsuario(rol?: string | null): {
    clave: 'superadmin' | 'admin' | 'docente' | 'participante';
    etiquetaCorta: string;
    etiqueta: string;
    descripcion: string;
    claseInsignia: string;
    claseInsigniaSolida: string;
} {
    switch (rol) {
        case 'superadmin':
            return {
                clave: 'superadmin',
                etiquetaCorta: 'Super Admin',
                etiqueta: 'Super Administrador',
                descripcion:
                    'Propietario del sistema con control total y aprobación de solicitudes de rol.',
                claseInsignia:
                    'bg-gradient-to-r from-[#153542] to-indigo-700 text-amber-200 font-black shadow-xs',
                claseInsigniaSolida:
                    'bg-indigo-900 text-amber-200 font-extrabold border-amber-400/60 shadow-2xs',
            };
        case 'admin':
            return {
                clave: 'admin',
                etiquetaCorta: 'Administrador',
                etiqueta: 'Administrador General',
                descripcion:
                    'Control integral de programas, docentes, cupos y actas académicas.',
                claseInsignia: 'bg-[#3484a5] text-white font-black shadow-xs',
                claseInsigniaSolida:
                    'bg-[#153542] text-white font-extrabold border-[#296d88] shadow-2xs',
            };
        case 'docente':
            return {
                clave: 'docente',
                etiquetaCorta: 'Docente',
                etiqueta: 'Docente / Instructor',
                descripcion:
                    'Dictado de clases, proyección de QR de asistencia en aula y evaluación.',
                claseInsignia: 'bg-amber-700 text-white font-black shadow-xs',
                claseInsigniaSolida:
                    'bg-amber-700 text-white font-extrabold border-amber-600 shadow-2xs',
            };
        default:
            return {
                clave: 'participante',
                etiquetaCorta: 'Participante',
                etiqueta: 'Participante / Alumno',
                descripcion:
                    'Inscripción a programas, registro de asistencia con QR y descarga de certificados.',
                claseInsignia: 'bg-blue-800 text-white font-black shadow-xs',
                claseInsigniaSolida:
                    'bg-blue-800 text-white font-extrabold border-blue-700 shadow-2xs',
            };
    }
}

export const MODAL_TEMA = {
    dialogoAutenticacion:
        'w-[94vw] sm:max-w-md max-h-[92dvh] flex flex-col gap-0 p-0 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 overflow-hidden',
    dialogoMediano:
        'w-[94vw] sm:max-w-lg max-h-[90dvh] flex flex-col gap-0 p-0 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 overflow-hidden',
    dialogoInscripcion:
        'w-[96vw] sm:max-w-3xl md:max-w-4xl lg:max-w-5xl max-h-[90dvh] flex flex-col gap-0 p-0 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 overflow-hidden',
    dialogoFormulario:
        'w-[96vw] sm:max-w-3xl md:max-w-4xl lg:max-w-5xl max-h-[90dvh] flex flex-col gap-0 p-0 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 overflow-hidden',
} as const;

export const ENTRADA_TEMA = {
    anilloEnfoque:
        'focus:border-[#3484a5] focus:ring-[#3484a5]/20 focus:outline-hidden',
} as const;
