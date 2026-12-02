<script setup lang="ts">
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    CheckSquare,
    Eye,
    FileText,
    ImagePlus,
    Maximize2,
    Palette,
    PenTool,
    Plus,
    Printer,
    QrCode,
    RotateCcw,
    Save,
    Sparkles,
    Trash2,
    Upload,
} from '@lucide/vue';
import {
    resetFromCourse,
    update as updateCertificateConfig,
} from '@/actions/App/Http/Controllers/CourseCertificateConfigController';
import CertificateDiplomaDialog from '@/components/certificates/CertificateDiplomaDialog.vue';
import CertificateSheetView from '@/components/certificates/CertificateSheetView.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { type BrandingPreset, useBranding } from '@/composables/useBranding';
import {
    type CertificateRecord,
    formatSpanishDate,
    formatSpanishDateRange,
    printCertificate,
} from '@/lib/certificateTemplate';
import { notify } from '@/lib/notify';
import { safeHexColor } from '@/lib/sanitize';
import { THEME_BUTTONS } from '@/lib/theme';
import type {
    CertificateBorderStyle,
    CertificateModuleConfig,
    CertificateTemplateConfig,
    CourseDetail,
    EnrollmentItem,
} from '@/types/courses';

type StudioSection = 'modo' | 'textos' | 'temario' | 'imagenes';

type ToggleKey =
    | 'show_institution_logo'
    | 'show_watermark'
    | 'show_gold_seal'
    | 'show_student_dni'
    | 'show_hours'
    | 'show_dates'
    | 'show_grade'
    | 'show_attendance'
    | 'show_modules'
    | 'show_qr'
    | 'show_hash'
    | 'show_instructor_signature'
    | 'show_director_signature'
    | 'show_stamps';

type ImageSlotKey = 'logo' | 'background' | 'instructorSig' | 'directorSig';

const MAX_FILE_BYTES = 2 * 1024 * 1024;
const ALLOWED_MIME_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

const SAMPLE_PREVIEW_QR_SVG = `<svg viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" shape-rendering="crispEdges">
  <rect width="120" height="120" fill="#ffffff"/>
  <rect x="8" y="8" width="32" height="32" fill="#0f172a"/><rect x="14" y="14" width="20" height="20" fill="#ffffff"/><rect x="20" y="20" width="8" height="8" fill="#0f172a"/>
  <rect x="80" y="8" width="32" height="32" fill="#0f172a"/><rect x="86" y="14" width="20" height="20" fill="#ffffff"/><rect x="92" y="20" width="8" height="8" fill="#0f172a"/>
  <rect x="8" y="80" width="32" height="32" fill="#0f172a"/><rect x="14" y="86" width="20" height="20" fill="#ffffff"/><rect x="20" y="92" width="8" height="8" fill="#0f172a"/>
  <rect x="48" y="12" width="8" height="8" fill="#0f172a"/><rect x="64" y="12" width="8" height="8" fill="#0f172a"/>
  <rect x="48" y="28" width="16" height="8" fill="#0f172a"/><rect x="48" y="48" width="24" height="8" fill="#0f172a"/>
  <rect x="12" y="48" width="12" height="8" fill="#0f172a"/><rect x="32" y="56" width="8" height="16" fill="#0f172a"/>
  <rect x="84" y="48" width="12" height="8" fill="#0f172a"/><rect x="100" y="56" width="12" height="16" fill="#0f172a"/>
  <rect x="52" y="64" width="16" height="16" fill="#0f172a"/><rect x="76" y="76" width="16" height="8" fill="#0f172a"/>
  <rect x="52" y="88" width="8" height="20" fill="#0f172a"/><rect x="68" y="96" width="24" height="12" fill="#0f172a"/>
  <rect x="96" y="88" width="16" height="16" fill="#0f172a"/>
</svg>`;

const DOC_LABEL_PRESETS = [
    'CERTIFICADO',
    'DIPLOMA',
    'CONSTANCIA',
    'CERTIFICADO DE APROBACIÓN',
];

const FRONT_TOGGLES: Array<{ key: ToggleKey; label: string }> = [
    { key: 'show_institution_logo', label: 'Logo institucional' },
    { key: 'show_watermark', label: 'Marca de agua / Fondo' },
    { key: 'show_gold_seal', label: 'Medalla dorada oficial' },
    { key: 'show_student_dni', label: 'DNI del participante' },
    { key: 'show_hours', label: 'Carga horaria lectiva' },
    { key: 'show_dates', label: 'Periodo del evento' },
    { key: 'show_grade', label: 'Calificación aprobatoria' },
    { key: 'show_attendance', label: 'Porcentaje de asistencia' },
    { key: 'show_instructor_signature', label: 'Firma del ponente' },
    { key: 'show_director_signature', label: 'Firma de dirección' },
];

const BACK_TOGGLES: Array<{ key: ToggleKey; label: string }> = [
    { key: 'show_modules', label: 'Tabla de temario / módulos' },
    { key: 'show_qr', label: 'Código QR permanente' },
    { key: 'show_hash', label: 'Huella HMAC-SHA-256' },
    { key: 'show_stamps', label: 'Sellos circulares V°B°' },
];

const DESIGN_MODES: Array<{
    value: CertificateBorderStyle;
    label: string;
    subtitle: string;
}> = [
    {
        value: 'clasico',
        label: 'Clásico Diplomático',
        subtitle: 'Papel marfil, doble marco áureo y esquinas ornamentales',
    },
    {
        value: 'moderno',
        label: 'Moderno Ejecutivo',
        subtitle: 'Banda vertical arquitectónica y tipografía contemporánea',
    },
    {
        value: 'minimal',
        label: 'Minimalista Editorial',
        subtitle: 'Márgenes amplios, trazo fino y sobriedad institucional',
    },
    {
        value: 'diplomado',
        label: 'Diplomado Diagonal',
        subtitle:
            'Franjas diagonales, escuadras L y reverso curricular a 2 columnas',
    },
    {
        value: 'corporativo',
        label: 'Corporativo Asimétrico',
        subtitle:
            'Banda lateral con ficha de titular, escudo heráldico y QR frontal',
    },
    {
        value: 'vanguardia',
        label: 'Geométrico Vanguardia',
        subtitle:
            'Banda degradada, polígonos facetados, filetes áureos y QR integrado',
    },
];

const EXTRA_CERT_PALETTES = [
    {
        key: 'colegio_diplomado',
        label: 'Diplomado Colegio (Verde & Ámbar)',
        primary: '#067d3b',
        accent: '#f3a61e',
    },
    {
        key: 'corporativo_tech',
        label: 'Corporativo Azul (Tech)',
        primary: '#1e3a8a',
        accent: '#d97706',
    },
    {
        key: 'vanguardia_data',
        label: 'Vanguardia Data (Cian & Dorado)',
        primary: '#0284c7',
        accent: '#d97706',
    },
];

const props = defineProps<{
    course: CourseDetail;
    initialConfig: CertificateTemplateConfig;
    courseDefaults: CertificateTemplateConfig;
    canManage: boolean;
    sampleStudent?: EnrollmentItem | null;
    approvedStudents?: EnrollmentItem[];
    sampleQrSvg?: string | null;
}>();

const {
    institutionName: themeInstitutionName,
    systemSubtitle: themeSystemSubtitle,
    primaryColor: themePrimaryColor,
    presetKey: themePresetKey,
    presets: brandingPresets,
} = useBranding();

function cloneModules(
    modules?: CertificateModuleConfig[] | null,
): CertificateModuleConfig[] {
    if (!modules || modules.length === 0) {
        return [];
    }

    return modules.map((mod, idx) => ({
        number: String(mod.number ?? `MÓDULO ${idx + 1}`),
        title: String(mod.title ?? ''),
        hours: String(mod.hours ?? ''),
        topics: String(mod.topics ?? ''),
    }));
}

function buildFormState(source: CertificateTemplateConfig) {
    return {
        document_label: source.document_label || 'CERTIFICADO',
        subtitle_text: source.subtitle_text ?? '',
        institution_header: source.institution_header ?? '',
        institution_subheader: source.institution_subheader ?? '',
        body_text: source.body_text ?? '',
        honors_text: source.honors_text ?? '',
        issue_city: source.issue_city || 'Cusco',
        issue_date_override: source.issue_date_override ?? '',
        footer_note: source.footer_note ?? '',
        instructor_signer_name: source.instructor_signer_name ?? '',
        instructor_signer_title: source.instructor_signer_title ?? '',
        director_signer_name: source.director_signer_name ?? '',
        director_signer_title: source.director_signer_title ?? '',
        primary_color: safeHexColor(source.primary_color, '#1a6b8a'),
        accent_color: safeHexColor(source.accent_color, '#c99c2e'),
        border_style: (source.border_style === 'moderno' ||
        source.border_style === 'minimal' ||
        source.border_style === 'diplomado' ||
        source.border_style === 'corporativo' ||
        source.border_style === 'vanguardia'
            ? source.border_style
            : 'clasico') as CertificateBorderStyle,
        theme_source_key: source.theme_source_key ?? '',
        logo_url: source.logo_url ?? null,
        background_url: source.background_url ?? null,
        instructor_signature_url: source.instructor_signature_url ?? null,
        director_signature_url: source.director_signature_url ?? null,
        show_institution_logo: Boolean(source.show_institution_logo),
        show_watermark: Boolean(source.show_watermark),
        show_gold_seal: Boolean(source.show_gold_seal),
        show_student_dni: Boolean(source.show_student_dni),
        show_hours: Boolean(source.show_hours),
        show_dates: Boolean(source.show_dates),
        show_grade: Boolean(source.show_grade),
        show_attendance: Boolean(source.show_attendance),
        show_modules: Boolean(source.show_modules),
        show_qr: Boolean(source.show_qr),
        show_hash: Boolean(source.show_hash),
        show_instructor_signature: Boolean(source.show_instructor_signature),
        show_director_signature: Boolean(source.show_director_signature),
        show_stamps: Boolean(source.show_stamps),
        modules: cloneModules(source.modules),
    };
}

const form = reactive(buildFormState(props.initialConfig));
const activeSection = ref<StudioSection>('modo');
const liveFace = ref<'anverso' | 'reverso' | 'completa'>('anverso');
const selectedStudentId = ref<string>(
    props.sampleStudent?.id ? String(props.sampleStudent.id) : 'sample',
);

const uploadedFiles = reactive<Record<ImageSlotKey, File | null>>({
    logo: null,
    background: null,
    instructorSig: null,
    directorSig: null,
});

const clearFlags = reactive<Record<ImageSlotKey, boolean>>({
    logo: false,
    background: false,
    instructorSig: false,
    directorSig: false,
});

const objectUrls = reactive<Record<ImageSlotKey, string | null>>({
    logo: null,
    background: null,
    instructorSig: null,
    directorSig: null,
});

const isSaving = ref(false);
const isResetting = ref(false);
const isFullscreenPreviewOpen = ref(false);

function revokeSlotUrl(slot: ImageSlotKey): void {
    const existing = objectUrls[slot];
    if (existing) {
        URL.revokeObjectURL(existing);
        objectUrls[slot] = null;
    }
}

function revokeAllObjectUrls(): void {
    (Object.keys(objectUrls) as ImageSlotKey[]).forEach((slot) => {
        revokeSlotUrl(slot);
    });
}

function resetPendingUploads(): void {
    revokeAllObjectUrls();
    (Object.keys(uploadedFiles) as ImageSlotKey[]).forEach((slot) => {
        uploadedFiles[slot] = null;
        clearFlags[slot] = false;
    });
}

watch(
    [() => props.course.id, () => props.initialConfig],
    ([, nextConfig]) => {
        resetPendingUploads();
        Object.assign(form, buildFormState(nextConfig));
    },
    { deep: true },
);

onBeforeUnmount(() => {
    revokeAllObjectUrls();
});

const slotUrlMap: Record<
    ImageSlotKey,
    | 'logo_url'
    | 'background_url'
    | 'instructor_signature_url'
    | 'director_signature_url'
> = {
    logo: 'logo_url',
    background: 'background_url',
    instructorSig: 'instructor_signature_url',
    directorSig: 'director_signature_url',
};

function handleFileSelection(slot: ImageSlotKey, event: Event): void {
    const input = event.target as HTMLInputElement | null;
    const file = input?.files?.[0] ?? null;
    if (!file) {
        return;
    }

    if (!ALLOWED_MIME_TYPES.includes(file.type)) {
        notify.error(
            'Formato de imagen no válido',
            'Solo se admiten imágenes PNG, JPG/JPEG o WEBP.',
        );
        if (input) {
            input.value = '';
        }
        return;
    }

    if (file.size > MAX_FILE_BYTES) {
        notify.error(
            'Archivo demasiado pesado',
            'Cada imagen debe pesar como máximo 2 MB.',
        );
        if (input) {
            input.value = '';
        }
        return;
    }

    revokeSlotUrl(slot);
    const previewBlobUrl = URL.createObjectURL(file);
    objectUrls[slot] = previewBlobUrl;
    uploadedFiles[slot] = file;
    clearFlags[slot] = false;
    form[slotUrlMap[slot]] = previewBlobUrl;
}

function clearImageSlot(slot: ImageSlotKey): void {
    revokeSlotUrl(slot);
    uploadedFiles[slot] = null;
    clearFlags[slot] = true;
    form[slotUrlMap[slot]] = null;
}

function pullCurrentTheme(): void {
    form.primary_color = safeHexColor(themePrimaryColor.value, '#1a6b8a');
    if (themeInstitutionName.value.trim()) {
        form.institution_header = themeInstitutionName.value.trim();
    }
    if (themeSystemSubtitle.value.trim()) {
        form.institution_subheader = themeSystemSubtitle.value.trim();
    }
    form.theme_source_key = themePresetKey.value || 'custom';
    notify.success(
        'Tema del portal aplicado',
        'Los colores y encabezados del sistema se reflejaron en la vista previa.',
    );
}

function applyPreset(preset: BrandingPreset): void {
    form.primary_color = safeHexColor(preset.color, '#1a6b8a');
    form.institution_header = preset.institutionName;
    form.institution_subheader = preset.systemSubtitle;
    form.theme_source_key = preset.key;
}

function syncCourseData(): void {
    const defs = props.courseDefaults;
    form.document_label = defs.document_label || 'CERTIFICADO';
    form.subtitle_text = defs.subtitle_text ?? '';
    form.institution_header = defs.institution_header ?? '';
    form.institution_subheader = defs.institution_subheader ?? '';
    form.body_text = defs.body_text ?? '';
    form.honors_text = defs.honors_text ?? '';
    form.issue_city = defs.issue_city || 'Cusco';
    form.issue_date_override = defs.issue_date_override ?? '';
    form.footer_note = defs.footer_note ?? '';
    form.instructor_signer_name = defs.instructor_signer_name ?? '';
    form.instructor_signer_title = defs.instructor_signer_title ?? '';
    form.director_signer_name = defs.director_signer_name ?? '';
    form.director_signer_title = defs.director_signer_title ?? '';
    form.modules = cloneModules(defs.modules);

    if (!props.canManage) {
        return;
    }

    isResetting.value = true;
    router.post(
        resetFromCourse.url(props.course.id),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                notify.success(
                    'Datos del evento recuperados',
                    'Se sincronizaron textos, ponente y temario desde el curso.',
                );
            },
            onError: () => {
                notify.error(
                    'Error al restaurar desde el curso',
                    'Los campos locales se actualizaron; intente guardar nuevamente.',
                );
            },
            onFinish: () => {
                isResetting.value = false;
            },
        },
    );
}

function addModule(): void {
    if (form.modules.length >= 20) {
        notify.warning(
            'Límite de módulos alcanzado',
            'El reverso del certificado admite hasta 20 módulos.',
        );
        return;
    }
    const nextIdx = form.modules.length + 1;
    form.modules.push({
        number: `MÓDULO ${nextIdx}`,
        title: `Unidad Temática ${nextIdx}`,
        hours: '4 hrs.',
        topics: 'Contenido desarrollado en el programa académico.',
    });
}

function removeModule(index: number): void {
    form.modules.splice(index, 1);
}

function setToggle(key: ToggleKey, checked: boolean | 'indeterminate'): void {
    form[key] = checked === true;
}

const previewStudentsPool = computed<EnrollmentItem[]>(() => {
    if (props.approvedStudents && props.approvedStudents.length > 0) {
        return props.approvedStudents;
    }
    return props.sampleStudent ? [props.sampleStudent] : [];
});

const activePreviewStudent = computed<EnrollmentItem | null>(() => {
    if (selectedStudentId.value === 'sample') {
        return props.sampleStudent ?? null;
    }
    return (
        previewStudentsPool.value.find(
            (item) => String(item.id) === selectedStudentId.value,
        ) ??
        props.sampleStudent ??
        null
    );
});

const docLabelSelectValue = computed({
    get: () =>
        DOC_LABEL_PRESETS.includes(form.document_label.trim())
            ? form.document_label.trim()
            : '__custom__',
    set: (val: string) => {
        if (val !== '__custom__') {
            form.document_label = val;
        }
    },
});

const liveTemplateConfig = computed<CertificateTemplateConfig>(() => ({
    document_label: form.document_label.trim() || 'CERTIFICADO',
    subtitle_text: form.subtitle_text.trim() || null,
    institution_header: form.institution_header.trim() || null,
    institution_subheader: form.institution_subheader.trim() || null,
    body_text: form.body_text.trim() || null,
    honors_text: form.honors_text.trim() || null,
    issue_city: form.issue_city.trim() || 'Cusco',
    issue_date_override: form.issue_date_override.trim() || null,
    footer_note: form.footer_note.trim() || null,
    instructor_signer_name: form.instructor_signer_name.trim() || null,
    instructor_signer_title: form.instructor_signer_title.trim() || null,
    director_signer_name: form.director_signer_name.trim() || null,
    director_signer_title: form.director_signer_title.trim() || null,
    primary_color: safeHexColor(form.primary_color, '#1a6b8a'),
    accent_color: safeHexColor(form.accent_color, '#c99c2e'),
    border_style: form.border_style,
    theme_source_key: form.theme_source_key.trim() || null,
    logo_url: form.logo_url,
    background_url: form.background_url,
    instructor_signature_url: form.instructor_signature_url,
    director_signature_url: form.director_signature_url,
    show_institution_logo: form.show_institution_logo,
    show_watermark: form.show_watermark,
    show_gold_seal: form.show_gold_seal,
    show_student_dni: form.show_student_dni,
    show_hours: form.show_hours,
    show_dates: form.show_dates,
    show_grade: form.show_grade,
    show_attendance: form.show_attendance,
    show_modules: form.show_modules,
    show_qr: form.show_qr,
    show_hash: form.show_hash,
    show_instructor_signature: form.show_instructor_signature,
    show_director_signature: form.show_director_signature,
    show_stamps: form.show_stamps,
    modules: cloneModules(form.modules),
}));

const previewCertificateRecord = computed<CertificateRecord>(() => {
    const student = activePreviewStudent.value;
    const studentName = student
        ? `${student.paterno} ${student.materno ?? ''}, ${student.nombres}`
              .replace(/\s+/g, ' ')
              .trim()
        : 'APELLIDOS Y NOMBRES DEL PARTICIPANTE';
    const studentDni = student?.dni || '70123456';
    const certCode =
        student?.certificate_code ||
        `CERT-${props.course.code || props.course.id}-0001`;
    const issuedDateStr =
        form.issue_date_override ||
        student?.certificate_issued_at ||
        props.course.end_date;
    const formalIssued = formatSpanishDate(issuedDateStr);
    const cityLabel = form.issue_city.trim() || 'Cusco';
    const origin = typeof window !== 'undefined' ? window.location.origin : '';
    const sampleSig =
        student?.certificate_qr_signature ||
        (student?.certificate_code ? 'VERIFICADO' : 'VISTA_PREVIA');
    const verificationUrl =
        student?.certificate_verification_url ||
        `${origin}/certificates/verify/${encodeURIComponent(certCode)}?sig=${sampleSig}`;

    return {
        id: student?.id ?? 0,
        course_id: props.course.id,
        dni: studentDni,
        dni_masked: studentDni,
        student_name: studentName,
        full_name: studentName,
        course_code: props.course.code,
        course_title: props.course.title,
        institution:
            form.institution_header.trim() ||
            props.course.institution ||
            'Municipalidad Distrital de San Jerónimo',
        hours: Number(props.course.hours ?? 0),
        attendance_percentage: student?.attendance_percentage ?? 96,
        start_date: props.course.start_date,
        end_date: props.course.end_date,
        date_range_formal: formatSpanishDateRange(
            props.course.start_date,
            props.course.end_date,
        ),
        issued_date_formal: formalIssued,
        city_issued_formal: `${cityLabel}, ${formalIssued}`,
        instructor_name:
            form.instructor_signer_name.trim() ||
            props.course.instructor_display_name ||
            props.course.instructor_name ||
            'Docente Responsable',
        instructor_title:
            form.instructor_signer_title.trim() ||
            'Docente Responsable / Ponente',
        status: 'aprobado',
        final_grade: student?.final_grade
            ? String(student.final_grade)
            : '18.50',
        final_grade_text: 'APROBADO',
        grade_numeric: student?.final_grade
            ? String(student.final_grade)
            : '18.50',
        grade_text: 'APROBADO',
        certificate_code: certCode,
        certificate_hash:
            student?.certificate_hash ||
            'A1B2C3D4E5F67890A1B2C3D4E5F67890A1B2C3D4E5F67890A1B2C3D4E5F67890',
        signature_valid: true,
        qr_signature: sampleSig,
        qr_permanent: true,
        certificate_issued_at: issuedDateStr,
        verification_url: verificationUrl,
        qr_svg:
            student?.certificate_qr_svg ||
            props.sampleQrSvg ||
            SAMPLE_PREVIEW_QR_SVG,
        modules: cloneModules(form.modules),
        template_config: liveTemplateConfig.value,
    };
});

function submitConfig(): void {
    if (!props.canManage) {
        return;
    }

    const fd = new FormData();
    fd.append('document_label', form.document_label.trim() || 'CERTIFICADO');
    fd.append('subtitle_text', form.subtitle_text.trim());
    fd.append('institution_header', form.institution_header.trim());
    fd.append('institution_subheader', form.institution_subheader.trim());
    fd.append('body_text', form.body_text.trim());
    fd.append('honors_text', form.honors_text.trim());
    fd.append('issue_city', form.issue_city.trim() || 'Cusco');
    if (form.issue_date_override.trim()) {
        fd.append('issue_date_override', form.issue_date_override.trim());
    }
    fd.append('footer_note', form.footer_note.trim());
    fd.append('instructor_signer_name', form.instructor_signer_name.trim());
    fd.append('instructor_signer_title', form.instructor_signer_title.trim());
    fd.append('director_signer_name', form.director_signer_name.trim());
    fd.append('director_signer_title', form.director_signer_title.trim());
    fd.append('primary_color', safeHexColor(form.primary_color, '#1a6b8a'));
    fd.append('accent_color', safeHexColor(form.accent_color, '#c99c2e'));
    fd.append('border_style', form.border_style);
    fd.append('theme_source_key', form.theme_source_key.trim());

    ([...FRONT_TOGGLES, ...BACK_TOGGLES] as Array<{ key: ToggleKey }>).forEach(
        (item) => {
            fd.append(item.key, form[item.key] ? '1' : '0');
        },
    );

    const sanitizedModules = form.modules
        .slice(0, 8)
        .filter((mod) => mod.title.trim() !== '' || mod.topics.trim() !== '')
        .map((mod, idx) => ({
            number: mod.number.trim() || `MÓDULO ${idx + 1}`,
            title: mod.title.trim() || `Módulo ${idx + 1}`,
            hours: mod.hours.trim() || '4 hrs.',
            topics: mod.topics.trim() || mod.title.trim(),
        }));
    fd.append('custom_modules', JSON.stringify(sanitizedModules));

    if (uploadedFiles.logo) {
        fd.append('logo_image', uploadedFiles.logo);
    }
    if (uploadedFiles.background) {
        fd.append('background_image', uploadedFiles.background);
    }
    if (uploadedFiles.instructorSig) {
        fd.append('instructor_signature_image', uploadedFiles.instructorSig);
    }
    if (uploadedFiles.directorSig) {
        fd.append('director_signature_image', uploadedFiles.directorSig);
    }

    fd.append('clear_logo_image', clearFlags.logo ? '1' : '0');
    fd.append('clear_background_image', clearFlags.background ? '1' : '0');
    fd.append(
        'clear_instructor_signature_image',
        clearFlags.instructorSig ? '1' : '0',
    );
    fd.append(
        'clear_director_signature_image',
        clearFlags.directorSig ? '1' : '0',
    );

    isSaving.value = true;
    router.post(updateCertificateConfig.url(props.course.id), fd, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            resetPendingUploads();
            notify.success(
                'Diseño del certificado guardado',
                `Plantilla independiente actualizada para "${props.course.title}".`,
            );
        },
        onError: (errors) => {
            const firstErr = Object.values(errors)[0];
            notify.error(
                'Error al guardar plantilla',
                typeof firstErr === 'string'
                    ? firstErr
                    : 'Verifique los campos e imágenes seleccionadas (máx. 2 MB).',
            );
        },
        onFinish: () => {
            isSaving.value = false;
        },
    });
}
</script>

<template>
    <div class="space-y-5">
        <Card
            class="overflow-hidden border-slate-200 shadow-sm dark:border-slate-800"
        >
            <!-- CABECERA DEL ESTUDIO ÚNICO DE CERTIFICADOS -->
            <CardHeader
                class="flex flex-col gap-4 border-b bg-slate-50/80 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between dark:bg-slate-900/80"
            >
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <CardTitle
                            class="flex items-center gap-2 text-base font-black"
                        >
                            <Sparkles class="size-4 text-[#3484a5]" />
                            Estudio de Diseño del Certificado
                        </CardTitle>
                        <Badge
                            variant="outline"
                            class="border-sky-300 bg-sky-50 font-mono text-[10px] font-bold text-sky-900 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-200"
                        >
                            {{ course.code }}
                        </Badge>
                    </div>
                    <CardDescription class="mt-1 text-xs">
                        Configuración exclusiva para
                        <strong>{{ course.title }}</strong> con vista previa A4
                        exacta en tiempo real. El hash SHA-256 y QR permanente
                        permanecen inalterados.
                    </CardDescription>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        v-if="canManage"
                        type="button"
                        size="sm"
                        variant="outline"
                        :disabled="isResetting || isSaving"
                        class="min-h-9 cursor-pointer text-xs font-bold"
                        @click="syncCourseData"
                    >
                        <RotateCcw class="mr-1.5 size-3.5" />
                        Recuperar del curso
                    </Button>

                    <Button
                        v-if="canManage"
                        type="button"
                        size="sm"
                        variant="outline"
                        class="min-h-9 cursor-pointer text-xs font-bold"
                        @click="pullCurrentTheme"
                    >
                        <Palette class="mr-1.5 size-3.5" />
                        Jalar tema actual
                    </Button>

                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        class="min-h-9 cursor-pointer text-xs font-bold"
                        @click="printCertificate(previewCertificateRecord)"
                    >
                        <Printer class="mr-1.5 size-3.5" />
                        Probar PDF
                    </Button>

                    <Button
                        v-if="canManage"
                        type="button"
                        size="sm"
                        :disabled="isSaving"
                        :class="[
                            THEME_BUTTONS.primary,
                            'min-h-9 cursor-pointer text-xs font-black shadow-xs',
                        ]"
                        @click="submitConfig"
                    >
                        <Save class="mr-1.5 size-3.5" />
                        {{
                            isSaving ? 'Guardando...' : 'Guardar Configuración'
                        }}
                    </Button>
                </div>
            </CardHeader>

            <!-- CUERPO SPLIT-SCREEN RESPONSIVO: CONTROLES + VISTA PREVIA EN VIVO -->
            <CardContent class="p-4 sm:p-6">
                <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-12">
                    <!-- PANEL IZQUIERDO DE CONTROLES (6 COLS EN DESKTOP) -->
                    <div class="min-w-0 space-y-5 xl:col-span-6">
                        <!-- NAVEGACIÓN DE SECCIONES DEL ESTUDIO -->
                        <div
                            class="grid grid-cols-2 gap-1.5 rounded-xl border border-slate-200 bg-slate-100/80 p-1.5 sm:grid-cols-4 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <button
                                type="button"
                                @click="activeSection = 'modo'"
                                :class="[
                                    'flex min-h-9 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-2.5 text-xs font-bold transition-all',
                                    activeSection === 'modo'
                                        ? 'bg-white text-slate-950 shadow-xs dark:bg-slate-800 dark:text-white'
                                        : 'text-slate-600 hover:text-slate-900 dark:text-slate-400',
                                ]"
                            >
                                <Palette class="size-3.5 shrink-0" />
                                <span>Modo y Estilo</span>
                            </button>

                            <button
                                type="button"
                                @click="activeSection = 'textos'"
                                :class="[
                                    'flex min-h-9 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-2.5 text-xs font-bold transition-all',
                                    activeSection === 'textos'
                                        ? 'bg-white text-slate-950 shadow-xs dark:bg-slate-800 dark:text-white'
                                        : 'text-slate-600 hover:text-slate-900 dark:text-slate-400',
                                ]"
                            >
                                <FileText class="size-3.5 shrink-0" />
                                <span>Textos y Firmas</span>
                            </button>

                            <button
                                type="button"
                                @click="activeSection = 'temario'"
                                :class="[
                                    'flex min-h-9 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-2.5 text-xs font-bold transition-all',
                                    activeSection === 'temario'
                                        ? 'bg-white text-slate-950 shadow-xs dark:bg-slate-800 dark:text-white'
                                        : 'text-slate-600 hover:text-slate-900 dark:text-slate-400',
                                ]"
                            >
                                <CheckSquare class="size-3.5 shrink-0" />
                                <span>Datos y Temario</span>
                            </button>

                            <button
                                type="button"
                                @click="activeSection = 'imagenes'"
                                :class="[
                                    'flex min-h-9 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-2.5 text-xs font-bold transition-all',
                                    activeSection === 'imagenes'
                                        ? 'bg-white text-slate-950 shadow-xs dark:bg-slate-800 dark:text-white'
                                        : 'text-slate-600 hover:text-slate-900 dark:text-slate-400',
                                ]"
                            >
                                <ImagePlus class="size-3.5 shrink-0" />
                                <span>Imágenes</span>
                            </button>
                        </div>

                        <!-- SECCIÓN 1: MODO DE CERTIFICADO Y PALETA -->
                        <div
                            v-show="activeSection === 'modo'"
                            class="space-y-5 rounded-xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-slate-800 dark:bg-slate-950"
                        >
                            <div class="space-y-2.5">
                                <Label class="text-xs font-black">
                                    Modo de Diseño del Certificado
                                </Label>
                                <div class="grid grid-cols-1 gap-2.5">
                                    <button
                                        v-for="opt in DESIGN_MODES"
                                        :key="opt.value"
                                        type="button"
                                        :disabled="!canManage"
                                        :class="[
                                            'flex cursor-pointer items-center justify-between gap-3 rounded-xl border p-3 text-left transition-all',
                                            form.border_style === opt.value
                                                ? 'border-[#3484a5] bg-sky-50/70 ring-2 ring-[#3484a5]/25 dark:bg-sky-950/40'
                                                : 'border-slate-200 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900',
                                        ]"
                                        @click="form.border_style = opt.value"
                                    >
                                        <div class="min-w-0">
                                            <div
                                                class="text-xs font-black text-slate-950 dark:text-white"
                                            >
                                                {{ opt.label }}
                                            </div>
                                            <div
                                                class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400"
                                            >
                                                {{ opt.subtitle }}
                                            </div>
                                        </div>
                                        <span
                                            class="relative flex h-9 w-14 shrink-0 items-center justify-center overflow-hidden rounded border bg-white text-[9px] font-black text-slate-700"
                                            :style="{
                                                borderColor:
                                                    opt.value === 'minimal'
                                                        ? '#cbd5e1'
                                                        : form.primary_color,
                                                borderLeftWidth:
                                                    opt.value === 'moderno'
                                                        ? '6px'
                                                        : '2px',
                                            }"
                                        >
                                            <span
                                                v-if="opt.value === 'diplomado'"
                                                class="pointer-events-none absolute -top-2 -left-2 size-5 rotate-45"
                                                :style="{
                                                    backgroundColor:
                                                        form.primary_color,
                                                }"
                                            />
                                            <span
                                                v-if="opt.value === 'diplomado'"
                                                class="pointer-events-none absolute -right-2 -bottom-2 size-5 rotate-45"
                                                :style="{
                                                    backgroundColor:
                                                        form.primary_color,
                                                }"
                                            />
                                            <span
                                                v-if="
                                                    opt.value === 'corporativo'
                                                "
                                                class="pointer-events-none absolute inset-y-0 right-0 w-3.5 opacity-25"
                                                :style="{
                                                    backgroundColor:
                                                        form.primary_color,
                                                }"
                                            />
                                            <span
                                                v-if="
                                                    opt.value === 'vanguardia'
                                                "
                                                class="pointer-events-none absolute inset-x-0 top-0 h-1.5"
                                                :style="{
                                                    backgroundColor:
                                                        form.primary_color,
                                                }"
                                            />
                                            <span
                                                v-if="
                                                    opt.value === 'vanguardia'
                                                "
                                                class="pointer-events-none absolute -top-2 -right-2 size-4 rotate-45 bg-slate-900"
                                            />
                                            <span class="relative z-[1]"
                                                >A4</span
                                            >
                                        </span>
                                    </button>
                                </div>
                            </div>

                            <div
                                class="grid grid-cols-1 gap-3.5 sm:grid-cols-2"
                            >
                                <div class="space-y-1.5">
                                    <Label class="text-xs font-bold">
                                        Denominación del documento
                                    </Label>
                                    <Select
                                        v-model="docLabelSelectValue"
                                        :disabled="!canManage"
                                    >
                                        <SelectTrigger
                                            class="w-full cursor-pointer rounded-xl border-slate-300 bg-white text-xs font-bold dark:border-slate-700 dark:bg-slate-900"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="lbl in DOC_LABEL_PRESETS"
                                                :key="lbl"
                                                :value="lbl"
                                                class="text-xs font-bold"
                                            >
                                                {{ lbl }}
                                            </SelectItem>
                                            <SelectItem
                                                value="__custom__"
                                                class="text-xs font-bold"
                                            >
                                                Personalizado...
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div class="space-y-1.5">
                                    <Label
                                        for="cert-doc-label"
                                        class="text-xs font-bold"
                                    >
                                        Título impreso
                                    </Label>
                                    <Input
                                        id="cert-doc-label"
                                        v-model="form.document_label"
                                        :disabled="!canManage"
                                        placeholder="CERTIFICADO / DIPLOMA"
                                        class="h-9 text-xs font-bold uppercase"
                                    />
                                </div>

                                <div class="space-y-1.5">
                                    <Label
                                        for="cert-primary-color"
                                        class="text-xs font-bold"
                                    >
                                        Color institucional principal
                                    </Label>
                                    <div class="flex items-center gap-2">
                                        <input
                                            id="cert-primary-color"
                                            v-model="form.primary_color"
                                            :disabled="!canManage"
                                            type="color"
                                            class="h-9 w-11 cursor-pointer rounded border border-input bg-background p-0.5"
                                        />
                                        <Input
                                            v-model="form.primary_color"
                                            :disabled="!canManage"
                                            class="h-9 font-mono text-xs uppercase"
                                        />
                                    </div>
                                </div>

                                <div class="space-y-1.5">
                                    <Label
                                        for="cert-accent-color"
                                        class="text-xs font-bold"
                                    >
                                        Color dorado / acento
                                    </Label>
                                    <div class="flex items-center gap-2">
                                        <input
                                            id="cert-accent-color"
                                            v-model="form.accent_color"
                                            :disabled="!canManage"
                                            type="color"
                                            class="h-9 w-11 cursor-pointer rounded border border-input bg-background p-0.5"
                                        />
                                        <Input
                                            v-model="form.accent_color"
                                            :disabled="!canManage"
                                            class="h-9 font-mono text-xs uppercase"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-2 border-t pt-3">
                                <Label class="text-[11px] font-bold">
                                    Paletas rápidas por entidad
                                </Label>
                                <div class="flex flex-wrap gap-1.5">
                                    <button
                                        v-for="pal in EXTRA_CERT_PALETTES"
                                        :key="pal.key"
                                        type="button"
                                        :disabled="!canManage"
                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-700 transition hover:bg-slate-100 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                                        @click="
                                            form.primary_color = pal.primary;
                                            form.accent_color = pal.accent;
                                            form.theme_source_key = pal.key;
                                        "
                                    >
                                        <span
                                            class="size-2.5 rounded-full"
                                            :style="{
                                                backgroundColor: pal.primary,
                                            }"
                                        />
                                        {{ pal.label }}
                                    </button>
                                    <button
                                        v-for="preset in brandingPresets"
                                        :key="preset.key"
                                        type="button"
                                        :disabled="!canManage"
                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-700 transition hover:bg-slate-100 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                                        @click="applyPreset(preset)"
                                    >
                                        <span
                                            class="size-2.5 rounded-full"
                                            :style="{
                                                backgroundColor: preset.color,
                                            }"
                                        />
                                        {{ preset.label }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- SECCIÓN 2: TEXTOS Y FIRMANTES -->
                        <div
                            v-show="activeSection === 'textos'"
                            class="space-y-5 rounded-xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-slate-800 dark:bg-slate-950"
                        >
                            <div
                                class="grid grid-cols-1 gap-3.5 sm:grid-cols-2"
                            >
                                <div class="space-y-1.5 sm:col-span-2">
                                    <Label
                                        for="cert-inst-header"
                                        class="text-xs font-bold"
                                    >
                                        Entidad emisora (Cabecera)
                                    </Label>
                                    <Input
                                        id="cert-inst-header"
                                        v-model="form.institution_header"
                                        :disabled="!canManage"
                                        class="h-9 text-xs"
                                    />
                                </div>

                                <div class="space-y-1.5 sm:col-span-2">
                                    <Label
                                        for="cert-inst-subheader"
                                        class="text-xs font-bold"
                                    >
                                        Unidad / Gerencia organizadora
                                    </Label>
                                    <Input
                                        id="cert-inst-subheader"
                                        v-model="form.institution_subheader"
                                        :disabled="!canManage"
                                        class="h-9 text-xs"
                                    />
                                </div>

                                <div class="space-y-1.5 sm:col-span-2">
                                    <Label
                                        for="cert-subtitle"
                                        class="text-xs font-bold"
                                    >
                                        Subtítulo bajo el título oficial
                                    </Label>
                                    <Input
                                        id="cert-subtitle"
                                        v-model="form.subtitle_text"
                                        :disabled="!canManage"
                                        class="h-9 text-xs"
                                    />
                                </div>

                                <div class="space-y-1.5 sm:col-span-2">
                                    <Label
                                        for="cert-body-text"
                                        class="text-xs font-bold"
                                    >
                                        Texto introductorio del programa
                                    </Label>
                                    <textarea
                                        id="cert-body-text"
                                        v-model="form.body_text"
                                        :disabled="!canManage"
                                        rows="2"
                                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-xs shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-50"
                                    />
                                </div>

                                <div class="space-y-1.5 sm:col-span-2">
                                    <Label
                                        for="cert-honors-text"
                                        class="text-xs font-bold"
                                    >
                                        Cláusula de cierre
                                    </Label>
                                    <Input
                                        id="cert-honors-text"
                                        v-model="form.honors_text"
                                        :disabled="!canManage"
                                        class="h-9 text-xs"
                                    />
                                </div>

                                <div class="space-y-1.5">
                                    <Label
                                        for="cert-issue-city"
                                        class="text-xs font-bold"
                                    >
                                        Ciudad de emisión
                                    </Label>
                                    <Input
                                        id="cert-issue-city"
                                        v-model="form.issue_city"
                                        :disabled="!canManage"
                                        class="h-9 text-xs"
                                    />
                                </div>

                                <div class="space-y-1.5">
                                    <Label
                                        for="cert-issue-date"
                                        class="text-xs font-bold"
                                    >
                                        Fecha fija (opcional)
                                    </Label>
                                    <Input
                                        id="cert-issue-date"
                                        v-model="form.issue_date_override"
                                        :disabled="!canManage"
                                        type="date"
                                        class="h-9 text-xs"
                                    />
                                </div>

                                <div class="space-y-1.5 sm:col-span-2">
                                    <Label
                                        for="cert-footer-note"
                                        class="text-xs font-bold"
                                    >
                                        Nota de pie institucional
                                    </Label>
                                    <Input
                                        id="cert-footer-note"
                                        v-model="form.footer_note"
                                        :disabled="!canManage"
                                        class="h-9 text-xs"
                                    />
                                </div>
                            </div>

                            <div class="space-y-3 border-t pt-4">
                                <div
                                    class="flex items-center gap-2 text-xs font-black text-slate-900 uppercase dark:text-slate-100"
                                >
                                    <PenTool class="size-3.5 text-[#3484a5]" />
                                    Autoridades Firmantes
                                </div>

                                <div
                                    class="grid grid-cols-1 gap-3.5 sm:grid-cols-2"
                                >
                                    <div class="space-y-1.5">
                                        <Label
                                            for="cert-inst-signer-name"
                                            class="text-xs font-bold"
                                        >
                                            Ponente / Docente
                                        </Label>
                                        <Input
                                            id="cert-inst-signer-name"
                                            v-model="
                                                form.instructor_signer_name
                                            "
                                            :disabled="!canManage"
                                            class="h-9 text-xs"
                                        />
                                    </div>
                                    <div class="space-y-1.5">
                                        <Label
                                            for="cert-inst-signer-title"
                                            class="text-xs font-bold"
                                        >
                                            Cargo del ponente
                                        </Label>
                                        <Input
                                            id="cert-inst-signer-title"
                                            v-model="
                                                form.instructor_signer_title
                                            "
                                            :disabled="!canManage"
                                            class="h-9 text-xs"
                                        />
                                    </div>
                                    <div class="space-y-1.5">
                                        <Label
                                            for="cert-dir-signer-name"
                                            class="text-xs font-bold"
                                        >
                                            Dirección / Autoridad
                                        </Label>
                                        <Input
                                            id="cert-dir-signer-name"
                                            v-model="form.director_signer_name"
                                            :disabled="!canManage"
                                            class="h-9 text-xs"
                                        />
                                    </div>
                                    <div class="space-y-1.5">
                                        <Label
                                            for="cert-dir-signer-title"
                                            class="text-xs font-bold"
                                        >
                                            Cargo de dirección
                                        </Label>
                                        <Input
                                            id="cert-dir-signer-title"
                                            v-model="form.director_signer_title"
                                            :disabled="!canManage"
                                            class="h-9 text-xs"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SECCIÓN 3: CHECKBOXES DE VISIBILIDAD Y TEMARIO -->
                        <div
                            v-show="activeSection === 'temario'"
                            class="space-y-5 rounded-xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-slate-800 dark:bg-slate-950"
                        >
                            <div class="space-y-3">
                                <div
                                    class="text-[11px] font-black text-slate-600 uppercase dark:text-slate-300"
                                >
                                    Anverso (Elementos Visibles)
                                </div>
                                <div
                                    class="grid grid-cols-1 gap-2 sm:grid-cols-2"
                                >
                                    <label
                                        v-for="item in FRONT_TOGGLES"
                                        :key="item.key"
                                        class="flex min-h-9 cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200/80 px-2.5 py-1.5 text-xs font-medium hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900"
                                    >
                                        <Checkbox
                                            :model-value="form[item.key]"
                                            :disabled="!canManage"
                                            @update:model-value="
                                                setToggle(item.key, $event)
                                            "
                                        />
                                        <span class="leading-tight">{{
                                            item.label
                                        }}</span>
                                    </label>
                                </div>
                            </div>

                            <div class="space-y-3 border-t pt-3">
                                <div
                                    class="text-[11px] font-black text-slate-600 uppercase dark:text-slate-300"
                                >
                                    Reverso y Control
                                </div>
                                <div
                                    class="grid grid-cols-1 gap-2 sm:grid-cols-2"
                                >
                                    <label
                                        v-for="item in BACK_TOGGLES"
                                        :key="item.key"
                                        class="flex min-h-9 cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200/80 px-2.5 py-1.5 text-xs font-medium hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900"
                                    >
                                        <Checkbox
                                            :model-value="form[item.key]"
                                            :disabled="!canManage"
                                            @update:model-value="
                                                setToggle(item.key, $event)
                                            "
                                        />
                                        <span class="leading-tight">{{
                                            item.label
                                        }}</span>
                                    </label>
                                </div>
                            </div>

                            <div class="space-y-3 border-t pt-4">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <span
                                        class="text-xs font-black text-slate-800 uppercase dark:text-slate-200"
                                    >
                                        Módulos del Reverso ({{
                                            form.modules.length
                                        }}/20)
                                    </span>
                                    <Button
                                        v-if="canManage"
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        :disabled="form.modules.length >= 20"
                                        class="h-8 cursor-pointer text-xs font-bold"
                                        @click="addModule"
                                    >
                                        <Plus class="mr-1 size-3.5" />
                                        Agregar Módulo
                                    </Button>
                                </div>

                                <div
                                    v-if="form.modules.length === 0"
                                    class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-xs text-slate-500 dark:border-slate-700 dark:bg-slate-900/40"
                                >
                                    Sin módulos definidos. Pulsa
                                    <strong>Recuperar del curso</strong> o
                                    <strong>Agregar Módulo</strong>.
                                </div>

                                <div class="space-y-2.5">
                                    <div
                                        v-for="(mod, idx) in form.modules"
                                        :key="idx"
                                        class="space-y-2 rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/50"
                                    >
                                        <div
                                            class="flex items-center justify-between"
                                        >
                                            <span
                                                class="text-[11px] font-black text-slate-600 uppercase dark:text-slate-300"
                                            >
                                                Unidad {{ idx + 1 }}
                                            </span>
                                            <Button
                                                v-if="canManage"
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                class="h-7 cursor-pointer px-2 text-xs font-bold text-rose-600 hover:bg-rose-50"
                                                @click="removeModule(idx)"
                                            >
                                                <Trash2 class="mr-1 size-3.5" />
                                                Quitar
                                            </Button>
                                        </div>

                                        <div
                                            class="grid grid-cols-1 gap-2 sm:grid-cols-12"
                                        >
                                            <div class="sm:col-span-3">
                                                <Input
                                                    v-model="mod.number"
                                                    :disabled="!canManage"
                                                    placeholder="MÓDULO I"
                                                    class="h-8 text-xs font-bold"
                                                />
                                            </div>
                                            <div class="sm:col-span-6">
                                                <Input
                                                    v-model="mod.title"
                                                    :disabled="!canManage"
                                                    placeholder="Título del módulo"
                                                    class="h-8 text-xs"
                                                />
                                            </div>
                                            <div class="sm:col-span-3">
                                                <Input
                                                    v-model="mod.hours"
                                                    :disabled="!canManage"
                                                    placeholder="4 hrs."
                                                    class="h-8 text-xs"
                                                />
                                            </div>
                                            <div class="sm:col-span-12">
                                                <Input
                                                    v-model="mod.topics"
                                                    :disabled="!canManage"
                                                    placeholder="Temario detallado..."
                                                    class="h-8 text-xs"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SECCIÓN 4: IMÁGENES Y FIRMAS -->
                        <div
                            v-show="activeSection === 'imagenes'"
                            class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-slate-800 dark:bg-slate-950"
                        >
                            <p class="text-xs text-slate-500">
                                Formatos admitidos: PNG transparente, JPG o WEBP
                                (máx. 2 MB por imagen). Los cambios se reflejan
                                al instante en la vista previa A4.
                            </p>

                            <div
                                class="grid grid-cols-1 gap-3.5 sm:grid-cols-2"
                            >
                                <div
                                    class="space-y-2 rounded-lg border border-slate-200 p-3 dark:border-slate-800"
                                >
                                    <div
                                        class="flex items-center justify-between"
                                    >
                                        <span class="text-xs font-bold"
                                            >Logo / Escudo</span
                                        >
                                        <button
                                            v-if="canManage && form.logo_url"
                                            type="button"
                                            class="cursor-pointer text-[11px] font-bold text-rose-600 hover:underline"
                                            @click="clearImageSlot('logo')"
                                        >
                                            Quitar
                                        </button>
                                    </div>
                                    <div
                                        class="flex h-16 items-center justify-center overflow-hidden rounded-md border bg-slate-50 p-1 dark:bg-slate-900"
                                    >
                                        <img
                                            v-if="form.logo_url"
                                            :src="form.logo_url"
                                            alt="Logo institucional"
                                            class="max-h-14 w-auto object-contain"
                                        />
                                        <span
                                            v-else
                                            class="text-[11px] text-slate-400"
                                        >
                                            Sin logo
                                        </span>
                                    </div>
                                    <label
                                        v-if="canManage"
                                        class="inline-flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                                    >
                                        <Upload class="size-3.5" />
                                        Subir logo
                                        <input
                                            type="file"
                                            accept="image/png,image/jpeg,image/webp"
                                            class="sr-only"
                                            @change="
                                                handleFileSelection(
                                                    'logo',
                                                    $event,
                                                )
                                            "
                                        />
                                    </label>
                                </div>

                                <div
                                    class="space-y-2 rounded-lg border border-slate-200 p-3 dark:border-slate-800"
                                >
                                    <div
                                        class="flex items-center justify-between"
                                    >
                                        <span class="text-xs font-bold"
                                            >Fondo / Tapiz</span
                                        >
                                        <button
                                            v-if="
                                                canManage && form.background_url
                                            "
                                            type="button"
                                            class="cursor-pointer text-[11px] font-bold text-rose-600 hover:underline"
                                            @click="
                                                clearImageSlot('background')
                                            "
                                        >
                                            Quitar
                                        </button>
                                    </div>
                                    <div
                                        class="flex h-16 items-center justify-center overflow-hidden rounded-md border bg-slate-50 p-1 dark:bg-slate-900"
                                    >
                                        <img
                                            v-if="form.background_url"
                                            :src="form.background_url"
                                            alt="Fondo de certificado"
                                            class="h-full w-full rounded object-cover"
                                        />
                                        <span
                                            v-else
                                            class="text-[11px] text-slate-400"
                                        >
                                            Marca sutil predeterminada
                                        </span>
                                    </div>
                                    <label
                                        v-if="canManage"
                                        class="inline-flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                                    >
                                        <Upload class="size-3.5" />
                                        Subir fondo
                                        <input
                                            type="file"
                                            accept="image/png,image/jpeg,image/webp"
                                            class="sr-only"
                                            @change="
                                                handleFileSelection(
                                                    'background',
                                                    $event,
                                                )
                                            "
                                        />
                                    </label>
                                </div>

                                <div
                                    class="space-y-2 rounded-lg border border-slate-200 p-3 dark:border-slate-800"
                                >
                                    <div
                                        class="flex items-center justify-between"
                                    >
                                        <span class="text-xs font-bold"
                                            >Firma Ponente</span
                                        >
                                        <button
                                            v-if="
                                                canManage &&
                                                form.instructor_signature_url
                                            "
                                            type="button"
                                            class="cursor-pointer text-[11px] font-bold text-rose-600 hover:underline"
                                            @click="
                                                clearImageSlot('instructorSig')
                                            "
                                        >
                                            Quitar
                                        </button>
                                    </div>
                                    <div
                                        class="flex h-16 items-center justify-center overflow-hidden rounded-md border bg-white p-1"
                                    >
                                        <img
                                            v-if="form.instructor_signature_url"
                                            :src="form.instructor_signature_url"
                                            alt="Firma del ponente"
                                            class="max-h-14 w-auto object-contain"
                                        />
                                        <span
                                            v-else
                                            class="text-[11px] text-slate-400"
                                        >
                                            Sin rúbrica cargada
                                        </span>
                                    </div>
                                    <label
                                        v-if="canManage"
                                        class="inline-flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                                    >
                                        <Upload class="size-3.5" />
                                        Subir firma
                                        <input
                                            type="file"
                                            accept="image/png,image/jpeg,image/webp"
                                            class="sr-only"
                                            @change="
                                                handleFileSelection(
                                                    'instructorSig',
                                                    $event,
                                                )
                                            "
                                        />
                                    </label>
                                </div>

                                <div
                                    class="space-y-2 rounded-lg border border-slate-200 p-3 dark:border-slate-800"
                                >
                                    <div
                                        class="flex items-center justify-between"
                                    >
                                        <span class="text-xs font-bold"
                                            >Firma Dirección</span
                                        >
                                        <button
                                            v-if="
                                                canManage &&
                                                form.director_signature_url
                                            "
                                            type="button"
                                            class="cursor-pointer text-[11px] font-bold text-rose-600 hover:underline"
                                            @click="
                                                clearImageSlot('directorSig')
                                            "
                                        >
                                            Quitar
                                        </button>
                                    </div>
                                    <div
                                        class="flex h-16 items-center justify-center overflow-hidden rounded-md border bg-white p-1"
                                    >
                                        <img
                                            v-if="form.director_signature_url"
                                            :src="form.director_signature_url"
                                            alt="Firma de dirección"
                                            class="max-h-14 w-auto object-contain"
                                        />
                                        <span
                                            v-else
                                            class="text-[11px] text-slate-400"
                                        >
                                            Sin rúbrica cargada
                                        </span>
                                    </div>
                                    <label
                                        v-if="canManage"
                                        class="inline-flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                                    >
                                        <Upload class="size-3.5" />
                                        Subir firma
                                        <input
                                            type="file"
                                            accept="image/png,image/jpeg,image/webp"
                                            class="sr-only"
                                            @change="
                                                handleFileSelection(
                                                    'directorSig',
                                                    $event,
                                                )
                                            "
                                        />
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- PANEL DERECHO: VISTA PREVIA A4 PRECISA EN TIEMPO REAL (6 COLS STICKY) -->
                    <div class="min-w-0 xl:sticky xl:top-20 xl:col-span-6">
                        <div
                            class="space-y-3 rounded-2xl border border-slate-200 bg-slate-100/90 p-3.5 shadow-inner sm:p-4 dark:border-slate-800 dark:bg-slate-900/80"
                        >
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <div class="flex items-center gap-2">
                                    <Eye class="size-4 text-[#3484a5]" />
                                    <span
                                        class="text-xs font-black tracking-wide text-slate-800 uppercase dark:text-slate-200"
                                    >
                                        Vista Previa Exacta (1:1 A4)
                                    </span>
                                </div>

                                <div
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <div
                                        class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 dark:border-slate-700 dark:bg-slate-950"
                                    >
                                        <button
                                            type="button"
                                            @click="liveFace = 'anverso'"
                                            :class="[
                                                'cursor-pointer rounded-md px-2.5 py-1 text-[11px] font-bold transition',
                                                liveFace === 'anverso'
                                                    ? 'bg-[#3484a5] text-white'
                                                    : 'text-slate-600 dark:text-slate-300',
                                            ]"
                                        >
                                            Anverso
                                        </button>
                                        <button
                                            type="button"
                                            @click="liveFace = 'reverso'"
                                            :class="[
                                                'cursor-pointer rounded-md px-2.5 py-1 text-[11px] font-bold transition',
                                                liveFace === 'reverso'
                                                    ? 'bg-[#3484a5] text-white'
                                                    : 'text-slate-600 dark:text-slate-300',
                                            ]"
                                        >
                                            <QrCode
                                                class="mr-1 inline size-3"
                                            />
                                            Reverso
                                        </button>
                                    </div>

                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        class="h-7 cursor-pointer px-2 text-[11px] font-bold"
                                        title="Ampliar vista previa completa"
                                        @click="isFullscreenPreviewOpen = true"
                                    >
                                        <Maximize2 class="mr-1 size-3" />
                                        Ampliar
                                    </Button>
                                </div>
                            </div>

                            <!-- SELECTOR DE ALUMNO DE MUESTRA -->
                            <div
                                v-if="previewStudentsPool.length > 0"
                                class="flex flex-col gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-2 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-950"
                            >
                                <span
                                    class="text-[11px] font-bold text-slate-600 dark:text-slate-300"
                                >
                                    Previsualizar con:
                                </span>
                                <Select v-model="selectedStudentId">
                                    <SelectTrigger
                                        size="sm"
                                        class="w-full min-w-0 cursor-pointer rounded-lg border-slate-200 text-[11px] font-bold sm:w-56 dark:border-slate-700"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            value="sample"
                                            class="text-xs font-semibold"
                                        >
                                            Participante de muestra
                                        </SelectItem>
                                        <SelectItem
                                            v-for="st in previewStudentsPool"
                                            :key="st.id"
                                            :value="String(st.id)"
                                            class="text-xs font-semibold"
                                        >
                                            {{ st.paterno }}
                                            {{ st.materno || '' }},
                                            {{ st.nombres }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <!-- LIENZO A4 EN VIVO -->
                            <div class="w-full py-1">
                                <CertificateSheetView
                                    :certificate="previewCertificateRecord"
                                    :face="liveFace"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- MODAL FULLSCREEN OPCIONAL PARA INSPECCIÓN DETALLADA -->
        <CertificateDiplomaDialog
            :open="isFullscreenPreviewOpen"
            :certificate="previewCertificateRecord"
            @update:open="isFullscreenPreviewOpen = $event"
        />
    </div>
</template>
