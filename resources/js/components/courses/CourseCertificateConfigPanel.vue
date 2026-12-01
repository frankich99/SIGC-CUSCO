<script setup lang="ts">
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    Award,
    CheckSquare,
    Eye,
    FileText,
    ImagePlus,
    Layers,
    Palette,
    PenTool,
    Plus,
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
import { type BrandingPreset, useBranding } from '@/composables/useBranding';
import {
    type CertificateRecord,
    formatSpanishDate,
    formatSpanishDateRange,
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

const FRONT_TOGGLES: Array<{ key: ToggleKey; label: string }> = [
    { key: 'show_institution_logo', label: 'Logo institucional' },
    { key: 'show_watermark', label: 'Marca de agua / Fondo' },
    { key: 'show_gold_seal', label: 'Medalla dorada oficial' },
    { key: 'show_student_dni', label: 'Mostrar DNI del alumno' },
    { key: 'show_hours', label: 'Horas lectivas totales' },
    { key: 'show_dates', label: 'Periodo del evento' },
    { key: 'show_grade', label: 'Calificación aprobatoria' },
    { key: 'show_attendance', label: 'Porcentaje de asistencia' },
    { key: 'show_instructor_signature', label: 'Firma del ponente' },
    { key: 'show_director_signature', label: 'Firma de dirección' },
];

const BACK_TOGGLES: Array<{ key: ToggleKey; label: string }> = [
    { key: 'show_modules', label: 'Tabla de módulos / temario' },
    { key: 'show_qr', label: 'Código QR permanente' },
    { key: 'show_hash', label: 'Hash SHA-256 de integridad' },
    { key: 'show_stamps', label: 'Sellos V°B° y Fe Pública' },
];

const BORDER_STYLE_OPTIONS: Array<{
    value: CertificateBorderStyle;
    label: string;
    hint: string;
}> = [
    {
        value: 'clasico',
        label: 'Clásico Institucional',
        hint: 'Doble marco áureo con esquinas ornamentales',
    },
    {
        value: 'moderno',
        label: 'Moderno Ejecutivo',
        hint: 'Bordes limpios con acento cromático contemporáneo',
    },
    {
        value: 'minimal',
        label: 'Minimal Sobrio',
        hint: 'Línea fina sutil centrada en la tipografía',
    },
];

const props = defineProps<{
    course: CourseDetail;
    initialConfig: CertificateTemplateConfig;
    courseDefaults: CertificateTemplateConfig;
    canManage: boolean;
    sampleStudent?: EnrollmentItem | null;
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

function buildFormState(source: CertificateTemplateConfig): {
    document_label: string;
    subtitle_text: string;
    institution_header: string;
    institution_subheader: string;
    body_text: string;
    honors_text: string;
    issue_city: string;
    issue_date_override: string;
    footer_note: string;
    instructor_signer_name: string;
    instructor_signer_title: string;
    director_signer_name: string;
    director_signer_title: string;
    primary_color: string;
    accent_color: string;
    border_style: CertificateBorderStyle;
    theme_source_key: string;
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
} {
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
        border_style:
            source.border_style === 'moderno' ||
            source.border_style === 'minimal'
                ? source.border_style
                : 'clasico',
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
const isPreviewOpen = ref(false);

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
        'Tema institucional aplicado',
        'Se jalaron colores y encabezados del tema activo hacia la vista de diseño.',
    );
}

function applyPreset(preset: BrandingPreset): void {
    form.primary_color = safeHexColor(preset.color, '#1a6b8a');
    form.institution_header = preset.institutionName;
    form.institution_subheader = preset.systemSubtitle;
    form.theme_source_key = preset.key;
    notify.info('Preajuste visual cargado', preset.label, 2000);
}

function syncCourseDataLocally(): void {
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
                    'Textos, ponente y temario restaurados desde este curso y guardados.',
                );
            },
            onError: () => {
                notify.error(
                    'No se pudieron guardar los datos restaurados',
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
    if (form.modules.length >= 8) {
        notify.warning(
            'Límite de módulos alcanzado',
            'El reverso del certificado admite hasta 8 módulos.',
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
    const student = props.sampleStudent;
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
    const sampleSig = student?.certificate_code ? 'VERIFICADO' : 'VISTA_PREVIA';
    const verificationUrl = `${origin}/certificates/verify/${encodeURIComponent(certCode)}?sig=${sampleSig}`;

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
        qr_svg: SAMPLE_PREVIEW_QR_SVG,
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
                `Configuración independiente actualizada para "${props.course.title}".`,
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
    <div class="space-y-6">
        <!-- BARRA SUPERIOR DE ACCIONES DEL EDITOR POR EVENTO -->
        <Card
            class="overflow-hidden border-slate-200 shadow-sm dark:border-slate-800"
        >
            <CardHeader
                class="flex flex-col gap-4 border-b bg-slate-50/80 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between dark:bg-slate-900/80"
            >
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <CardTitle
                            class="flex items-center gap-2 text-base font-black"
                        >
                            <Sparkles class="size-4 text-[#3484a5]" />
                            Personalización Independiente del Certificado
                        </CardTitle>
                        <Badge
                            variant="outline"
                            class="border-sky-300 bg-sky-50 font-mono text-[10px] font-bold text-sky-900 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-200"
                        >
                            {{ course.code }}
                        </Badge>
                    </div>
                    <CardDescription class="mt-1 text-xs">
                        Este diseño aplica únicamente a
                        <strong>{{ course.title }}</strong
                        >: textos, firmantes, temario, visibilidad de campos,
                        colores e imágenes institucionales. El hash SHA-256
                        legal y QR permanente permanecen intactos.
                    </CardDescription>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        class="min-h-9 cursor-pointer text-xs font-bold"
                        @click="isPreviewOpen = true"
                    >
                        <Eye class="mr-1.5 size-3.5 text-[#3484a5]" />
                        Vista Previa Completa (A4)
                    </Button>

                    <Button
                        v-if="canManage"
                        type="button"
                        size="sm"
                        variant="outline"
                        :disabled="isResetting || isSaving"
                        class="min-h-9 cursor-pointer text-xs font-bold"
                        @click="syncCourseDataLocally"
                    >
                        <RotateCcw class="mr-1.5 size-3.5" />
                        Recuperar datos del curso y temario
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
                            isSaving
                                ? 'Guardando...'
                                : 'Guardar Diseño del Evento'
                        }}
                    </Button>
                </div>
            </CardHeader>

            <CardContent class="p-4 sm:p-6">
                <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
                    <!-- COLUMNA IZQUIERDA (7 cols): TEXTOS, FIRMANTES Y TEMARIO -->
                    <div class="min-w-0 space-y-6 xl:col-span-7">
                        <!-- 1. ENCABEZADOS Y REDACCIÓN DEL ANVERSO -->
                        <section
                            class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950"
                        >
                            <div
                                class="flex items-center gap-2 border-b pb-2.5"
                            >
                                <FileText class="size-4 text-[#3484a5]" />
                                <h4
                                    class="text-xs font-black tracking-wide text-slate-900 uppercase dark:text-slate-100"
                                >
                                    Encabezado, Cuerpo y Fechas
                                </h4>
                            </div>

                            <div
                                class="grid grid-cols-1 gap-3.5 sm:grid-cols-2"
                            >
                                <div class="space-y-1.5">
                                    <Label
                                        for="cert-doc-label"
                                        class="text-xs font-bold"
                                    >
                                        Tipo de documento
                                    </Label>
                                    <Input
                                        id="cert-doc-label"
                                        v-model="form.document_label"
                                        :disabled="!canManage"
                                        placeholder="CERTIFICADO / DIPLOMA / CONSTANCIA"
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
                                        placeholder="Cusco"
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
                                        placeholder="Por culminación académica satisfactoria..."
                                        class="h-9 text-xs"
                                    />
                                </div>

                                <div class="space-y-1.5">
                                    <Label
                                        for="cert-inst-header"
                                        class="text-xs font-bold"
                                    >
                                        Institución emisora (Cabecera)
                                    </Label>
                                    <Input
                                        id="cert-inst-header"
                                        v-model="form.institution_header"
                                        :disabled="!canManage"
                                        placeholder="Municipalidad Distrital de San Jerónimo"
                                        class="h-9 text-xs"
                                    />
                                </div>

                                <div class="space-y-1.5">
                                    <Label
                                        for="cert-inst-subheader"
                                        class="text-xs font-bold"
                                    >
                                        Sub-área o unidad organizadora
                                    </Label>
                                    <Input
                                        id="cert-inst-subheader"
                                        v-model="form.institution_subheader"
                                        :disabled="!canManage"
                                        placeholder="Gerencia de Desarrollo Social y Humano"
                                        class="h-9 text-xs"
                                    />
                                </div>

                                <div class="space-y-1.5 sm:col-span-2">
                                    <Label
                                        for="cert-body-text"
                                        class="text-xs font-bold"
                                    >
                                        Texto principal (antes del nombre del
                                        curso)
                                    </Label>
                                    <textarea
                                        id="cert-body-text"
                                        v-model="form.body_text"
                                        :disabled="!canManage"
                                        rows="2"
                                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-xs shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-50"
                                        placeholder="Por haber aprobado satisfactoriamente el programa de capacitación..."
                                    />
                                </div>

                                <div class="space-y-1.5 sm:col-span-2">
                                    <Label
                                        for="cert-honors-text"
                                        class="text-xs font-bold"
                                    >
                                        Texto de mención / cierre del párrafo
                                    </Label>
                                    <Input
                                        id="cert-honors-text"
                                        v-model="form.honors_text"
                                        :disabled="!canManage"
                                        placeholder="en cumplimiento de los estándares de acreditación..."
                                        class="h-9 text-xs"
                                    />
                                </div>

                                <div class="space-y-1.5">
                                    <Label
                                        for="cert-issue-date"
                                        class="text-xs font-bold"
                                    >
                                        Fecha fija de emisión (opcional)
                                    </Label>
                                    <Input
                                        id="cert-issue-date"
                                        v-model="form.issue_date_override"
                                        :disabled="!canManage"
                                        type="date"
                                        class="h-9 text-xs"
                                    />
                                </div>

                                <div class="space-y-1.5">
                                    <Label
                                        for="cert-footer-note"
                                        class="text-xs font-bold"
                                    >
                                        Nota de pie del reverso
                                    </Label>
                                    <Input
                                        id="cert-footer-note"
                                        v-model="form.footer_note"
                                        :disabled="!canManage"
                                        placeholder="REGISTRO OFICIAL DE FE PÚBLICA..."
                                        class="h-9 text-xs"
                                    />
                                </div>
                            </div>
                        </section>

                        <!-- 2. FIRMANTES AUTORIZADOS -->
                        <section
                            class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950"
                        >
                            <div
                                class="flex items-center gap-2 border-b pb-2.5"
                            >
                                <PenTool class="size-4 text-[#3484a5]" />
                                <h4
                                    class="text-xs font-black tracking-wide text-slate-900 uppercase dark:text-slate-100"
                                >
                                    Autoridades y Firmantes del Evento
                                </h4>
                            </div>

                            <div
                                class="grid grid-cols-1 gap-3.5 sm:grid-cols-2"
                            >
                                <div class="space-y-1.5">
                                    <Label
                                        for="cert-inst-signer-name"
                                        class="text-xs font-bold"
                                    >
                                        Ponente / Docente (Firma Izquierda)
                                    </Label>
                                    <Input
                                        id="cert-inst-signer-name"
                                        v-model="form.instructor_signer_name"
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
                                        v-model="form.instructor_signer_title"
                                        :disabled="!canManage"
                                        class="h-9 text-xs"
                                    />
                                </div>

                                <div class="space-y-1.5">
                                    <Label
                                        for="cert-dir-signer-name"
                                        class="text-xs font-bold"
                                    >
                                        Autoridad / Dirección (Firma Derecha)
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
                                        Cargo de dirección / institución
                                    </Label>
                                    <Input
                                        id="cert-dir-signer-title"
                                        v-model="form.director_signer_title"
                                        :disabled="!canManage"
                                        class="h-9 text-xs"
                                    />
                                </div>
                            </div>
                        </section>

                        <!-- 3. EDITOR DE TEMARIO / MÓDULOS DEL REVERSO -->
                        <section
                            class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950"
                        >
                            <div
                                class="flex flex-wrap items-center justify-between gap-2 border-b pb-2.5"
                            >
                                <div class="flex items-center gap-2">
                                    <Layers class="size-4 text-[#3484a5]" />
                                    <h4
                                        class="text-xs font-black tracking-wide text-slate-900 uppercase dark:text-slate-100"
                                    >
                                        Contenido Temático del Reverso ({{
                                            form.modules.length
                                        }}/8)
                                    </h4>
                                </div>

                                <Button
                                    v-if="canManage"
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    :disabled="form.modules.length >= 8"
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
                                Sin módulos personalizados. Pulsa
                                <strong>Recuperar datos del curso</strong> o
                                <strong>Agregar Módulo</strong> para definir el
                                temario del reverso.
                            </div>

                            <div class="space-y-3">
                                <div
                                    v-for="(mod, idx) in form.modules"
                                    :key="idx"
                                    class="space-y-2.5 rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/50"
                                >
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-2"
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
                                            class="h-7 cursor-pointer px-2 text-xs font-bold text-rose-600 hover:bg-rose-50 hover:text-rose-700 dark:hover:bg-rose-950/50"
                                            @click="removeModule(idx)"
                                        >
                                            <Trash2 class="mr-1 size-3.5" />
                                            Quitar
                                        </Button>
                                    </div>

                                    <div
                                        class="grid grid-cols-1 gap-2.5 sm:grid-cols-12"
                                    >
                                        <div class="sm:col-span-3">
                                            <Input
                                                v-model="mod.number"
                                                :disabled="!canManage"
                                                placeholder="MÓDULO I"
                                                class="h-8 text-xs font-bold"
                                            />
                                        </div>
                                        <div class="sm:col-span-7">
                                            <Input
                                                v-model="mod.title"
                                                :disabled="!canManage"
                                                placeholder="Título del módulo"
                                                class="h-8 text-xs"
                                            />
                                        </div>
                                        <div class="sm:col-span-2">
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
                                                placeholder="Temas y competencias abordadas..."
                                                class="h-8 text-xs"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>

                    <!-- COLUMNA DERECHA (5 cols): ESTILO VISUAL, CHECKBOXES Y CARGA DE IMÁGENES -->
                    <div class="min-w-0 space-y-6 xl:col-span-5">
                        <!-- 4. PALETA, MARCO Y TEMAS -->
                        <section
                            class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950"
                        >
                            <div
                                class="flex items-center gap-2 border-b pb-2.5"
                            >
                                <Palette class="size-4 text-[#3484a5]" />
                                <h4
                                    class="text-xs font-black tracking-wide text-slate-900 uppercase dark:text-slate-100"
                                >
                                    Estilo Visual y Colores del Evento
                                </h4>
                            </div>

                            <!-- Preajustes institucionales rápidos -->
                            <div class="space-y-1.5">
                                <Label class="text-[11px] font-bold">
                                    Paletas rápidas (opcional)
                                </Label>
                                <div class="flex flex-wrap gap-1.5">
                                    <button
                                        v-for="preset in brandingPresets"
                                        :key="preset.key"
                                        type="button"
                                        :disabled="!canManage"
                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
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

                            <div
                                class="grid grid-cols-1 gap-3.5 sm:grid-cols-2"
                            >
                                <div class="space-y-1.5">
                                    <Label
                                        for="cert-primary-color"
                                        class="text-xs font-bold"
                                    >
                                        Color primario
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

                            <div class="space-y-2">
                                <Label class="text-xs font-bold">
                                    Estilo del marco A4
                                </Label>
                                <div class="grid grid-cols-1 gap-2">
                                    <button
                                        v-for="opt in BORDER_STYLE_OPTIONS"
                                        :key="opt.value"
                                        type="button"
                                        :disabled="!canManage"
                                        :class="[
                                            'flex cursor-pointer flex-col rounded-lg border px-3 py-2 text-left transition',
                                            form.border_style === opt.value
                                                ? 'border-[#3484a5] bg-sky-50/70 ring-1 ring-[#3484a5]/30 dark:bg-sky-950/40'
                                                : 'border-slate-200 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900',
                                        ]"
                                        @click="form.border_style = opt.value"
                                    >
                                        <span
                                            class="text-xs font-black text-slate-900 dark:text-white"
                                        >
                                            {{ opt.label }}
                                        </span>
                                        <span
                                            class="text-[11px] text-slate-500 dark:text-slate-400"
                                        >
                                            {{ opt.hint }}
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </section>

                        <!-- 5. CHECKBOXES DE VISIBILIDAD (14 TOGGLES) -->
                        <section
                            class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950"
                        >
                            <div
                                class="flex items-center gap-2 border-b pb-2.5"
                            >
                                <CheckSquare class="size-4 text-[#3484a5]" />
                                <h4
                                    class="text-xs font-black tracking-wide text-slate-900 uppercase dark:text-slate-100"
                                >
                                    Elementos Visibles (Checkboxes)
                                </h4>
                            </div>

                            <div class="space-y-3">
                                <div
                                    class="text-[11px] font-black text-slate-600 uppercase dark:text-slate-300"
                                >
                                    Anverso (Cara Frontal)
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
                                    Reverso (Temario y Fe Pública)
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
                        </section>

                        <!-- 6. CARGA DE IMÁGENES DEL CERTIFICADO -->
                        <section
                            class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950"
                        >
                            <div
                                class="flex items-center gap-2 border-b pb-2.5"
                            >
                                <ImagePlus class="size-4 text-[#3484a5]" />
                                <h4
                                    class="text-xs font-black tracking-wide text-slate-900 uppercase dark:text-slate-100"
                                >
                                    Imágenes, Fondo y Firmas (PNG/JPG/WEBP ≤ 2
                                    MB)
                                </h4>
                            </div>

                            <div
                                class="grid grid-cols-1 gap-3.5 sm:grid-cols-2"
                            >
                                <!-- Logo Institucional -->
                                <div
                                    class="space-y-2 rounded-lg border border-slate-200 p-3 dark:border-slate-800"
                                >
                                    <div
                                        class="flex items-center justify-between gap-2"
                                    >
                                        <span class="text-xs font-bold">
                                            Logo / Escudo
                                        </span>
                                        <button
                                            v-if="canManage && form.logo_url"
                                            type="button"
                                            class="cursor-pointer text-[11px] font-bold text-rose-600 hover:underline"
                                            @click="clearImageSlot('logo')"
                                        >
                                            Restablecer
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

                                <!-- Fondo / Marca de Agua -->
                                <div
                                    class="space-y-2 rounded-lg border border-slate-200 p-3 dark:border-slate-800"
                                >
                                    <div
                                        class="flex items-center justify-between gap-2"
                                    >
                                        <span class="text-xs font-bold">
                                            Fondo / Tapiz
                                        </span>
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
                                            Fondo predeterminado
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

                                <!-- Firma Ponente -->
                                <div
                                    class="space-y-2 rounded-lg border border-slate-200 p-3 dark:border-slate-800"
                                >
                                    <div
                                        class="flex items-center justify-between gap-2"
                                    >
                                        <span class="text-xs font-bold">
                                            Firma Ponente
                                        </span>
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
                                            Solo línea de firma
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

                                <!-- Firma Dirección -->
                                <div
                                    class="space-y-2 rounded-lg border border-slate-200 p-3 dark:border-slate-800"
                                >
                                    <div
                                        class="flex items-center justify-between gap-2"
                                    >
                                        <span class="text-xs font-bold">
                                            Firma Dirección
                                        </span>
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
                                            Solo línea de firma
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
                        </section>

                        <!-- MINI TARJETA RESUMEN DE ESTADO -->
                        <div
                            class="flex items-center justify-between gap-3 rounded-xl border border-sky-200 bg-sky-50/70 p-3.5 text-xs text-sky-950 dark:border-sky-900 dark:bg-sky-950/30 dark:text-sky-100"
                        >
                            <div class="flex min-w-0 items-center gap-2.5">
                                <Award class="size-4 shrink-0 text-[#3484a5]" />
                                <span class="truncate font-semibold">
                                    Vista previa sincronizada con el curso
                                    {{ course.code }}.
                                </span>
                            </div>
                            <Button
                                type="button"
                                size="sm"
                                variant="secondary"
                                class="h-8 shrink-0 cursor-pointer text-xs font-bold"
                                @click="isPreviewOpen = true"
                            >
                                Ver A4
                            </Button>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- MODAL DE VISTA PREVIA EN VIVO (ANVERSO / REVERSO) -->
        <CertificateDiplomaDialog
            :open="isPreviewOpen"
            :certificate="previewCertificateRecord"
            @update:open="isPreviewOpen = $event"
        />
    </div>
</template>
