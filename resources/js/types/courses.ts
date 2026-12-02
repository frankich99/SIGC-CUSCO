export type CourseStatusValue =
    | 'abierto'
    | 'en_curso'
    | 'concluido'
    | 'cancelado';

export type CourseModalityValue = 'presencial' | 'virtual' | 'hibrido';

export type EnrollmentStatusValue =
    | 'inscrito'
    | 'en_curso'
    | 'aprobado'
    | 'reprobado'
    | 'desaprobado'
    | 'cancelado';

export type AttendanceStatusValue =
    | 'presente'
    | 'tardanza'
    | 'falta'
    | 'parcial'
    | 'sin_salida';

export interface InstructorSummary {
    id: number;
    name: string;
    paterno?: string;
    materno?: string;
    email?: string;
    role?: string;
    dni?: string;
}

export interface CourseMaterialItem {
    id: number;
    course_id?: number;
    title: string;
    type: 'documento' | 'video' | 'diapositiva' | 'enlace';
    url: string;
    description?: string | null;
    created_at?: string;
}

export interface AttendanceRecordItem {
    id: number;
    session_number: number;
    status: AttendanceStatusValue;
    recorded_at?: string;
    method?: string;
    minutes_present?: number | null;
    justification?: string | null;
}

export interface CourseSummary {
    id: number;
    code: string;
    title: string;
    institution?: string | null;
    description?: string | null;
    start_date: string;
    end_date: string;
    hours: number;
    total_sessions?: number;
    capacity: number;
    status: CourseStatusValue;
    enrollments_count?: number;
    available_spots?: number;
    instructor?: InstructorSummary;
    instructor_name?: string | null;
}

export interface CourseEditableData extends CourseSummary {
    pdp_code?: string | null;
    pdp_year?: number | null;
    pdp_category?: string | null;
    modality?: CourseModalityValue | null;
    course_type?: 'interno' | 'externo' | null;
    budget_allocated?: number | string | null;
    budget_executed?: number | string | null;
    virtual_meeting_url?: string | null;
    instructor_id?: number | null;
    min_attendance_percentage?: number;
}

export interface EnrollmentItem {
    id: number;
    course_id: number;
    user_id?: number | null;
    credential_code?: string | null;
    dni: string;
    nombres: string;
    paterno: string;
    materno?: string | null;
    email: string;
    phone?: string | null;
    organizational_unit?: string | null;
    position?: string | null;
    employment_regime?: string | null;
    status: 'inscrito' | 'en_curso' | 'aprobado' | 'reprobado' | 'cancelado';
    attended_sessions: number;
    final_grade?: number | string | null;
    certificate_code?: string | null;
    certificate_hash?: string | null;
    certificate_issued_at?: string | null;
    certificate_qr_svg?: string | null;
    certificate_verification_url?: string | null;
    certificate_qr_signature?: string | null;
    attendance_records?: AttendanceRecordItem[];
    attendance_percentage?: number;
    created_at?: string;
    course?: CourseSummary;
}

export interface CourseDetail extends CourseEditableData {
    total_sessions: number;
    min_attendance_percentage: number;
    acta_closed_at?: string | null;
    acta_closed_by?: number | null;
    acta_closer?: { name: string; paterno?: string } | null;
    instructor_display_name?: string;
    materials?: CourseMaterialItem[];
    enrollments?: EnrollmentItem[];
    certificate_setting?: Partial<CertificateTemplateConfig> | null;
}

export interface DashboardEnrollmentItem {
    id: number;
    course_id: number;
    credential_code?: string | null;
    attendance_percentage?: number;
    dni: string;
    nombres: string;
    paterno: string;
    materno?: string;
    email: string;
    phone?: string;
    status: EnrollmentStatusValue;
    attended_sessions: number;
    final_grade?: number | string | null;
    certificate_code?: string | null;
    created_at: string;
    course: CourseSummary;
}

export interface CourseTarget {
    id: number;
    code: string;
    title: string;
    institution?: string | null;
    hours: number;
    capacity: number;
    start_date: string;
    end_date: string;
    enrollments_count?: number;
    available_spots?: number;
    instructor?: {
        name: string;
        paterno?: string;
    };
}

export interface ActaCourseData {
    id: number;
    code: string;
    pdp_code?: string | null;
    pdp_category?: string | null;
    modality?: string | null;
    title: string;
    institution: string;
    hours: number;
    total_sessions: number;
    min_attendance_percentage: number;
    status: string;
    is_acta_closed: boolean;
    acta_closed_at?: string | null;
    date_range_formal: string;
    acta_date_formal: string;
    instructor_name: string;
}

export interface ActaStatsData {
    total_enrolled: number;
    approved_count: number;
    failed_count: number;
    in_progress_count: number;
    approval_rate: number;
    avg_grade: number | string;
    avg_attendance: number | string;
}

export interface ActaParticipantData {
    id: number;
    dni: string;
    full_name: string;
    organizational_unit?: string | null;
    position?: string | null;
    attended_sessions: number;
    attendance_percentage: number;
    final_grade: string;
    final_grade_text: string;
    status: string;
    certificate_code: string;
    certificate_hash: string;
}

export interface ScheduleSessionItem {
    session_number: number;
    date: string;
    date_formatted: string;
    start_time: string;
    end_time: string;
    time_range: string;
    location: string;
    modality: string;
}

export interface CourseScheduleItem {
    course_id: number | null;
    code: string;
    title: string;
    modality: string;
    status: string;
    instructor: string;
    start_date: string;
    end_date: string;
    hours: number;
    total_sessions: number;
    session_minutes: number;
    time_range: string;
    location: string;
    enrollments_count: number;
    capacity: number;
    sessions: ScheduleSessionItem[];
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface DirectoryUserItem {
    id: number;
    dni: string | null;
    name: string;
    paterno: string | null;
    materno: string | null;
    email: string;
    role: 'admin' | 'docente' | 'participante';
    phone: string | null;
    created_at: string;
    enrollments_count?: number;
    taught_courses_count?: number;
}

export interface CertificateModuleConfig {
    number: string;
    title: string;
    hours: string;
    topics: string;
}

export type CertificateBorderStyle =
    | 'clasico'
    | 'moderno'
    | 'minimal'
    | 'diplomado'
    | 'corporativo'
    | 'vanguardia';

export interface CertificateTemplateConfig {
    document_label: string;
    subtitle_text: string | null;
    institution_header: string | null;
    institution_subheader: string | null;
    body_text: string | null;
    honors_text: string | null;
    issue_city: string;
    issue_date_override: string | null;
    footer_note: string | null;
    instructor_signer_name: string | null;
    instructor_signer_title: string | null;
    director_signer_name: string | null;
    director_signer_title: string | null;
    primary_color: string;
    accent_color: string;
    border_style: CertificateBorderStyle;
    theme_source_key: string | null;
    logo_url: string | null;
    background_url: string | null;
    instructor_signature_url: string | null;
    director_signature_url: string | null;
    show_institution_logo: boolean;
    show_watermark: boolean;
    show_gold_seal: boolean;
    show_student_dni: boolean;
    show_hours: boolean;
    show_dates: boolean;
    show_grade: boolean;
    show_attendance: boolean;
    show_modules: boolean;
    show_qr: boolean;
    show_hash: boolean;
    show_instructor_signature: boolean;
    show_director_signature: boolean;
    show_stamps: boolean;
    modules: CertificateModuleConfig[];
}
