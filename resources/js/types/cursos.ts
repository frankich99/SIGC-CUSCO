export type ValorEstadoCurso =
    | 'abierto'
    | 'en_curso'
    | 'concluido'
    | 'cancelado';

export type ValorModalidadCurso = 'presencial' | 'virtual' | 'hibrido';

export type ValorEstadoInscripcion =
    | 'inscrito'
    | 'en_curso'
    | 'aprobado'
    | 'reprobado'
    | 'desaprobado'
    | 'cancelado';

export type ValorEstadoAsistencia =
    | 'presente'
    | 'tardanza'
    | 'falta'
    | 'parcial'
    | 'sin_salida';

export interface ResumenDocente {
    id: number;
    name: string;
    paterno?: string | null;
    materno?: string | null;
    nombre_completo?: string;
    email?: string;
    rol?: string;
    dni?: string | null;
}

export interface ElementoMaterialCurso {
    id: number;
    curso_id?: number;
    titulo: string;
    tipo: 'documento' | 'video' | 'diapositiva' | 'enlace';
    enlace: string;
    descripcion?: string | null;
    created_at?: string;
}

export type TipoAvisoCurso =
    | 'recordatorio'
    | 'horario'
    | 'modificacion'
    | 'aviso';

export interface ElementoAvisoCurso {
    id: number;
    curso_id: number;
    enviado_por?: number | null;
    tipo: TipoAvisoCurso | (string & {});
    titulo: string;
    mensaje: string;
    cantidad_destinatarios: number;
    enviado_en: string;
    emisor?: {
        id: number;
        name: string;
        paterno?: string | null;
    } | null;
}

export interface ElementoNotificacionCompartida {
    id: string;
    categoria: string;
    titulo: string;
    mensaje: string;
    curso_id?: number | null;
    codigo_curso?: string;
    titulo_curso?: string;
    url_accion: string;
    leida_en?: string | null;
    hace_tiempo?: string;
}

export interface CargaNotificacionesCompartidas {
    no_leidas: number;
    elementos: ElementoNotificacionCompartida[];
}

export interface ElementoRegistroAsistencia {
    id: number;
    numero_sesion: number;
    estado: ValorEstadoAsistencia;
    registrado_en?: string | null;
    metodo?: string | null;
    minutos_presente?: number | null;
    hora_entrada?: string | null;
    hora_salida?: string | null;
    minutos_asistidos?: number | null;
    justificacion?: string | null;
}

export interface ModuloTemarioCertificado {
    numero: string;
    titulo: string;
    horas: string;
    temas: string;
}

export type EstiloBordeCertificado =
    | 'clasico'
    | 'moderno'
    | 'minimal'
    | 'diplomado'
    | 'corporativo'
    | 'vanguardia';

export interface ConfiguracionPlantillaCertificado {
    etiqueta_documento: string;
    texto_subtitulo: string | null;
    encabezado_institucion: string | null;
    subencabezado_institucion: string | null;
    texto_cuerpo: string | null;
    texto_mencion: string | null;
    ciudad_emision: string;
    fecha_emision_manual: string | null;
    nota_pie: string | null;
    nombre_firmante_docente: string | null;
    cargo_firmante_docente: string | null;
    nombre_firmante_director: string | null;
    cargo_firmante_director: string | null;
    color_primario: string;
    color_acento: string;
    estilo_borde: EstiloBordeCertificado;
    clave_tema_origen: string | null;
    url_logo: string | null;
    url_fondo: string | null;
    url_firma_docente: string | null;
    url_firma_director: string | null;
    mostrar_logo_institucion: boolean;
    mostrar_marca_agua: boolean;
    mostrar_sello_oro: boolean;
    mostrar_dni_alumno: boolean;
    mostrar_horas: boolean;
    mostrar_fechas: boolean;
    mostrar_nota: boolean;
    mostrar_asistencia: boolean;
    mostrar_modulos: boolean;
    mostrar_qr: boolean;
    mostrar_hash: boolean;
    mostrar_firma_docente: boolean;
    mostrar_firma_director: boolean;
    mostrar_sellos: boolean;
    modulos: ModuloTemarioCertificado[];
}

export interface ResumenCurso {
    id: number;
    codigo: string;
    titulo: string;
    institucion?: string | null;
    descripcion?: string | null;
    fecha_inicio: string;
    fecha_fin: string;
    horas: number;
    total_sesiones?: number;
    porcentaje_asistencia_minima?: number;
    capacidad: number;
    estado: ValorEstadoCurso;
    modalidad?: ValorModalidadCurso | (string & {}) | null;
    inscripciones_count?: number;
    vacantes_disponibles?: number;
    docente?: ResumenDocente | null;
    nombre_docente?: string | null;
    nombre_docente_mostrar?: string | null;
}

export interface DatosEditablesCurso extends ResumenCurso {
    codigo_pdp?: string | null;
    anio_pdp?: number | null;
    categoria_pdp?: string | null;
    modalidad?: ValorModalidadCurso | null;
    tipo_curso?: 'interno' | 'externo' | null;
    presupuesto_asignado?: number | string | null;
    presupuesto_ejecutado?: number | string | null;
    enlace_reunion_virtual?: string | null;
    docente_id?: number | null;
    porcentaje_asistencia_minima?: number;
}

export interface ElementoInscripcion {
    id: number;
    curso_id: number;
    usuario_id?: number | null;
    codigo_credencial?: string | null;
    dni: string;
    nombres: string;
    paterno: string;
    materno?: string | null;
    nombre_completo?: string;
    correo: string;
    telefono?: string | null;
    unidad_organica?: string | null;
    cargo?: string | null;
    regimen_laboral?: string | null;
    estado: 'inscrito' | 'en_curso' | 'aprobado' | 'reprobado' | 'cancelado';
    sesiones_asistidas: number;
    nota_final?: number | string | null;
    codigo_certificado?: string | null;
    hash_certificado?: string | null;
    certificado_emitido_en?: string | null;
    qr_certificado_svg?: string | null;
    url_verificacion_certificado?: string | null;
    firma_qr_certificado?: string | null;
    registros_asistencia?: ElementoRegistroAsistencia[];
    porcentaje_asistencia?: number;
    created_at?: string;
    curso?: ResumenCurso;
}

export interface DetalleCurso extends DatosEditablesCurso {
    total_sesiones: number;
    porcentaje_asistencia_minima: number;
    acta_cerrada_en?: string | null;
    acta_cerrada_por?: number | null;
    cerrador_acta?: { name: string; paterno?: string | null } | null;
    nombre_docente_mostrar?: string;
    materiales?: ElementoMaterialCurso[];
    avisos?: ElementoAvisoCurso[];
    inscripciones?: ElementoInscripcion[];
    configuracion_certificado?: Partial<ConfiguracionPlantillaCertificado> | null;
}

export interface ElementoInscripcionPanel {
    id: number;
    curso_id: number;
    codigo_credencial?: string | null;
    porcentaje_asistencia?: number;
    dni: string;
    nombres: string;
    paterno: string;
    materno?: string | null;
    nombre_completo?: string;
    correo: string;
    telefono?: string | null;
    estado: ValorEstadoInscripcion;
    sesiones_asistidas: number;
    nota_final?: number | string | null;
    codigo_certificado?: string | null;
    created_at: string;
    curso: ResumenCurso;
}

export interface DestinoCursoInscripcion {
    id: number;
    codigo: string;
    titulo: string;
    institucion?: string | null;
    horas: number;
    capacidad: number;
    fecha_inicio: string;
    fecha_fin: string;
    inscripciones_count?: number;
    vacantes_disponibles?: number;
    docente?: {
        name: string;
        paterno?: string | null;
    } | null;
    nombre_docente_mostrar?: string | null;
}

export interface DatosCursoActa {
    id: number;
    codigo: string;
    codigo_pdp?: string | null;
    categoria_pdp?: string | null;
    modalidad?: string | null;
    titulo: string;
    institucion: string | null;
    horas: number;
    total_sesiones: number;
    porcentaje_asistencia_minima: number;
    estado: string;
    acta_cerrada: boolean;
    acta_cerrada_en?: string | null;
    rango_fechas_formal: string;
    fecha_acta_formal: string;
    nombre_docente: string;
}

export interface DatosEstadisticasActa {
    total_inscritos: number;
    cantidad_aprobados: number;
    cantidad_reprobados: number;
    cantidad_en_progreso: number;
    tasa_aprobacion: number;
    promedio_notas: number | string;
    promedio_asistencia: number | string;
}

export interface DatosParticipanteActa {
    id: number;
    dni: string;
    nombre_completo: string;
    unidad_organica?: string | null;
    cargo?: string | null;
    sesiones_asistidas: number;
    porcentaje_asistencia: number;
    nota_final: string;
    nota_final_texto: string;
    estado: string;
    codigo_certificado: string;
    hash_certificado: string;
}

export interface ElementoSesionHorario {
    numero_sesion: number;
    fecha: string;
    fecha_formateada: string;
    hora_inicio: string;
    hora_fin: string;
    rango_horario: string;
    ubicacion: string;
    modalidad: string;
}

export interface ElementoHorarioCurso {
    curso_id: number | null;
    codigo: string;
    titulo: string;
    modalidad: string;
    estado: string;
    docente: string;
    fecha_inicio: string;
    fecha_fin: string;
    horas: number;
    total_sesiones: number;
    minutos_sesion: number;
    rango_horario: string;
    ubicacion: string;
    inscripciones_count: number;
    capacidad: number;
    sesiones: ElementoSesionHorario[];
}

export interface EnlacePaginacion {
    url: string | null;
    label: string;
    active: boolean;
}

export interface ElementoUsuarioDirectorio {
    id: number;
    dni: string | null;
    name: string;
    paterno: string | null;
    materno: string | null;
    nombre_completo?: string;
    email: string;
    rol: 'admin' | 'docente' | 'participante';
    telefono: string | null;
    created_at: string;
    inscripciones_count?: number;
    cursos_dictados_count?: number;
}
