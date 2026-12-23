export type FiltroEstadoInscripcion =
    | 'todos'
    | 'inscrito'
    | 'en_curso'
    | 'aprobado'
    | 'reprobado'
    | 'cancelado';

export interface ParticipanteResumible {
    dni: string;
    nombres: string;
    paterno: string;
    materno?: string | null;
    correo: string;
    telefono?: string | null;
    codigo_credencial?: string | null;
    estado: Exclude<FiltroEstadoInscripcion, 'todos'>;
    porcentaje_asistencia?: number;
}

export interface EstadisticasResumenInscripciones {
    totalInscritos: number;
    cantidadRegistrados: number;
    cantidadEnCurso: number;
    cantidadAprobados: number;
    cantidadReprobados: number;
    cantidadCancelados: number;
    vacantesDisponibles: number;
    asistenciaPromedio: number;
}

export function filtrarInscripciones<T extends ParticipanteResumible>(
    inscripciones: readonly T[],
    textoBusqueda: string,
    filtroEstado: FiltroEstadoInscripcion = 'todos',
): T[] {
    const consulta = textoBusqueda.toLowerCase().trim();

    return inscripciones.filter((inscripcion) => {
        if (filtroEstado !== 'todos' && inscripcion.estado !== filtroEstado) {
            return false;
        }

        if (!consulta) {
            return true;
        }

        const nombreCompleto =
            `${inscripcion.nombres} ${inscripcion.paterno} ${inscripcion.materno || ''}`.toLowerCase();

        return (
            nombreCompleto.includes(consulta) ||
            (inscripcion.dni || '').includes(consulta) ||
            (inscripcion.correo || '').toLowerCase().includes(consulta) ||
            (inscripcion.telefono || '').includes(consulta) ||
            (inscripcion.codigo_credencial || '')
                .toLowerCase()
                .includes(consulta)
        );
    });
}

export function resumirInscripciones<T extends ParticipanteResumible>(
    inscripciones: readonly T[],
    capacidad: number,
): EstadisticasResumenInscripciones {
    const totalInscritos = inscripciones.length;
    let cantidadRegistrados = 0;
    let cantidadEnCurso = 0;
    let cantidadAprobados = 0;
    let cantidadReprobados = 0;
    let cantidadCancelados = 0;
    let sumaAsistencia = 0;

    for (const inscripcion of inscripciones) {
        if (inscripcion.estado !== 'cancelado') {
            sumaAsistencia += inscripcion.porcentaje_asistencia || 0;
        }

        switch (inscripcion.estado) {
            case 'inscrito':
                cantidadRegistrados++;
                break;
            case 'en_curso':
                cantidadEnCurso++;
                break;
            case 'aprobado':
                cantidadAprobados++;
                break;
            case 'reprobado':
                cantidadReprobados++;
                break;
            case 'cancelado':
                cantidadCancelados++;
                break;
        }
    }

    const inscritosActivos = totalInscritos - cantidadCancelados;

    return {
        totalInscritos,
        cantidadRegistrados,
        cantidadEnCurso,
        cantidadAprobados,
        cantidadReprobados,
        cantidadCancelados,
        vacantesDisponibles: Math.max(0, capacidad - inscritosActivos),
        asistenciaPromedio:
            inscritosActivos === 0
                ? 0
                : Math.round(sumaAsistencia / inscritosActivos),
    };
}
