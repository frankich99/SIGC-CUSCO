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
    restablecer,
    actualizar as actualizarConfiguracionCertificado,
} from '@/actions/App/Http/Controllers/ControladorConfiguracionCertificado';
import DialogoDiplomaCertificado from '@/components/certificados/DialogoDiplomaCertificado.vue';
import VistaHojaCertificado from '@/components/certificados/VistaHojaCertificado.vue';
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
    type RegistroCertificado,
    formatearFechaEspanol,
    formatearRangoFechasEspanol,
    imprimirCertificado,
} from '@/lib/plantillaCertificado';
import { notify } from '@/lib/notify';
import { colorHexSeguro } from '@/lib/sanitizar';
import { BOTONES_TEMA } from '@/lib/tema';
import type {
    EstiloBordeCertificado,
    ModuloTemarioCertificado,
    ConfiguracionPlantillaCertificado,
    DetalleCurso,
    ElementoInscripcion,
} from '@/types/cursos';

type StudioSection = 'modo' | 'textos' | 'temario' | 'imagenes';

type ToggleKey =
    | 'mostrar_logo_institucion'
    | 'mostrar_marca_agua'
    | 'mostrar_sello_oro'
    | 'mostrar_dni_alumno'
    | 'mostrar_horas'
    | 'mostrar_fechas'
    | 'mostrar_nota'
    | 'mostrar_asistencia'
    | 'mostrar_modulos'
    | 'mostrar_qr'
    | 'mostrar_hash'
    | 'mostrar_firma_docente'
    | 'mostrar_firma_director'
    | 'mostrar_sellos';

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
    { key: 'mostrar_logo_institucion', label: 'Logo institucional' },
    { key: 'mostrar_marca_agua', label: 'Marca de agua / Fondo' },
    { key: 'mostrar_sello_oro', label: 'Medalla dorada oficial' },
    { key: 'mostrar_dni_alumno', label: 'DNI del participante' },
    { key: 'mostrar_horas', label: 'Carga horaria lectiva' },
    { key: 'mostrar_fechas', label: 'Periodo del evento' },
    { key: 'mostrar_nota', label: 'Calificación aprobatoria' },
    { key: 'mostrar_asistencia', label: 'Porcentaje de asistencia' },
    { key: 'mostrar_firma_docente', label: 'Firma del ponente' },
    { key: 'mostrar_firma_director', label: 'Firma de dirección' },
];

const BACK_TOGGLES: Array<{ key: ToggleKey; label: string }> = [
    { key: 'mostrar_modulos', label: 'Tabla de temario / módulos' },
    { key: 'mostrar_qr', label: 'Código QR permanente' },
    { key: 'mostrar_hash', label: 'Huella HMAC-SHA-256' },
    { key: 'mostrar_sellos', label: 'Sellos circulares V°B°' },
];

const DESIGN_MODES: Array<{
    value: EstiloBordeCertificado;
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
    course: DetalleCurso;
    initialConfig: ConfiguracionPlantillaCertificado;
    courseDefaults: ConfiguracionPlantillaCertificado;
    canManage: boolean;
    sampleStudent?: ElementoInscripcion | null;
    approvedStudents?: ElementoInscripcion[];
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
    modules?: ModuloTemarioCertificado[] | null,
): ModuloTemarioCertificado[] {
    if (!modules || modules.length === 0) {
        return [];
    }

    return modules.map((mod, idx) => ({
        numero: String(mod.numero ?? `MÓDULO ${idx + 1}`),
        titulo: String(mod.titulo ?? ''),
        horas: String(mod.horas ?? ''),
        temas: String(mod.temas ?? ''),
    }));
}

function buildFormState(source: ConfiguracionPlantillaCertificado) {
    return {
        etiqueta_documento: source.etiqueta_documento || 'CERTIFICADO',
        texto_subtitulo: source.texto_subtitulo ?? '',
        encabezado_institucion: source.encabezado_institucion ?? '',
        subencabezado_institucion: source.subencabezado_institucion ?? '',
        texto_cuerpo: source.texto_cuerpo ?? '',
        texto_mencion: source.texto_mencion ?? '',
        ciudad_emision: source.ciudad_emision || 'Cusco',
        fecha_emision_manual: source.fecha_emision_manual ?? '',
        nota_pie: source.nota_pie ?? '',
        nombre_firmante_docente: source.nombre_firmante_docente ?? '',
        cargo_firmante_docente: source.cargo_firmante_docente ?? '',
        nombre_firmante_director: source.nombre_firmante_director ?? '',
        cargo_firmante_director: source.cargo_firmante_director ?? '',
        color_primario: colorHexSeguro(source.color_primario, '#1a6b8a'),
        color_acento: colorHexSeguro(source.color_acento, '#c99c2e'),
        estilo_borde: (source.estilo_borde === 'moderno' ||
        source.estilo_borde === 'minimal' ||
        source.estilo_borde === 'diplomado' ||
        source.estilo_borde === 'corporativo' ||
        source.estilo_borde === 'vanguardia'
            ? source.estilo_borde
            : 'clasico') as EstiloBordeCertificado,
        clave_tema_origen: source.clave_tema_origen ?? '',
        url_logo: source.url_logo ?? null,
        url_fondo: source.url_fondo ?? null,
        url_firma_docente: source.url_firma_docente ?? null,
        url_firma_director: source.url_firma_director ?? null,
        mostrar_logo_institucion: Boolean(source.mostrar_logo_institucion),
        mostrar_marca_agua: Boolean(source.mostrar_marca_agua),
        mostrar_sello_oro: Boolean(source.mostrar_sello_oro),
        mostrar_dni_alumno: Boolean(source.mostrar_dni_alumno),
        mostrar_horas: Boolean(source.mostrar_horas),
        mostrar_fechas: Boolean(source.mostrar_fechas),
        mostrar_nota: Boolean(source.mostrar_nota),
        mostrar_asistencia: Boolean(source.mostrar_asistencia),
        mostrar_modulos: Boolean(source.mostrar_modulos),
        mostrar_qr: Boolean(source.mostrar_qr),
        mostrar_hash: Boolean(source.mostrar_hash),
        mostrar_firma_docente: Boolean(source.mostrar_firma_docente),
        mostrar_firma_director: Boolean(source.mostrar_firma_director),
        mostrar_sellos: Boolean(source.mostrar_sellos),
        modulos: cloneModules(source.modulos),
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
    'url_logo' | 'url_fondo' | 'url_firma_docente' | 'url_firma_director'
> = {
    logo: 'url_logo',
    background: 'url_fondo',
    instructorSig: 'url_firma_docente',
    directorSig: 'url_firma_director',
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
    form.color_primario = colorHexSeguro(themePrimaryColor.value, '#1a6b8a');
    if (themeInstitutionName.value.trim()) {
        form.encabezado_institucion = themeInstitutionName.value.trim();
    }
    if (themeSystemSubtitle.value.trim()) {
        form.subencabezado_institucion = themeSystemSubtitle.value.trim();
    }
    form.clave_tema_origen = themePresetKey.value || 'custom';
    notify.success(
        'Tema del portal aplicado',
        'Los colores y encabezados del sistema se reflejaron en la vista previa.',
    );
}

function applyPreset(preset: BrandingPreset): void {
    form.color_primario = colorHexSeguro(preset.color, '#1a6b8a');
    form.encabezado_institucion = preset.institutionName;
    form.subencabezado_institucion = preset.systemSubtitle;
    form.clave_tema_origen = preset.key;
}

function syncCourseData(): void {
    const defs = props.courseDefaults;
    form.etiqueta_documento = defs.etiqueta_documento || 'CERTIFICADO';
    form.texto_subtitulo = defs.texto_subtitulo ?? '';
    form.encabezado_institucion = defs.encabezado_institucion ?? '';
    form.subencabezado_institucion = defs.subencabezado_institucion ?? '';
    form.texto_cuerpo = defs.texto_cuerpo ?? '';
    form.texto_mencion = defs.texto_mencion ?? '';
    form.ciudad_emision = defs.ciudad_emision || 'Cusco';
    form.fecha_emision_manual = defs.fecha_emision_manual ?? '';
    form.nota_pie = defs.nota_pie ?? '';
    form.nombre_firmante_docente = defs.nombre_firmante_docente ?? '';
    form.cargo_firmante_docente = defs.cargo_firmante_docente ?? '';
    form.nombre_firmante_director = defs.nombre_firmante_director ?? '';
    form.cargo_firmante_director = defs.cargo_firmante_director ?? '';
    form.modulos = cloneModules(defs.modulos);

    if (!props.canManage) {
        return;
    }

    isResetting.value = true;
    router.post(
        restablecer.url(props.course.id),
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
    if (form.modulos.length >= 20) {
        notify.warning(
            'Límite de módulos alcanzado',
            'El reverso del certificado admite hasta 20 módulos.',
        );
        return;
    }
    const nextIdx = form.modulos.length + 1;
    form.modulos.push({
        numero: `MÓDULO ${nextIdx}`,
        titulo: `Unidad Temática ${nextIdx}`,
        horas: '4 hrs.',
        temas: 'Contenido desarrollado en el programa académico.',
    });
}

function removeModule(index: number): void {
    form.modulos.splice(index, 1);
}

function setToggle(key: ToggleKey, checked: boolean | 'indeterminate'): void {
    form[key] = checked === true;
}

const previewStudentsPool = computed<ElementoInscripcion[]>(() => {
    if (props.approvedStudents && props.approvedStudents.length > 0) {
        return props.approvedStudents;
    }
    return props.sampleStudent ? [props.sampleStudent] : [];
});

const activePreviewStudent = computed<ElementoInscripcion | null>(() => {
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
        DOC_LABEL_PRESETS.includes(form.etiqueta_documento.trim())
            ? form.etiqueta_documento.trim()
            : '__custom__',
    set: (val: string) => {
        if (val !== '__custom__') {
            form.etiqueta_documento = val;
        }
    },
});

const liveTemplateConfig = computed<ConfiguracionPlantillaCertificado>(() => ({
    etiqueta_documento: form.etiqueta_documento.trim() || 'CERTIFICADO',
    texto_subtitulo: form.texto_subtitulo.trim() || null,
    encabezado_institucion: form.encabezado_institucion.trim() || null,
    subencabezado_institucion: form.subencabezado_institucion.trim() || null,
    texto_cuerpo: form.texto_cuerpo.trim() || null,
    texto_mencion: form.texto_mencion.trim() || null,
    ciudad_emision: form.ciudad_emision.trim() || 'Cusco',
    fecha_emision_manual: form.fecha_emision_manual.trim() || null,
    nota_pie: form.nota_pie.trim() || null,
    nombre_firmante_docente: form.nombre_firmante_docente.trim() || null,
    cargo_firmante_docente: form.cargo_firmante_docente.trim() || null,
    nombre_firmante_director: form.nombre_firmante_director.trim() || null,
    cargo_firmante_director: form.cargo_firmante_director.trim() || null,
    color_primario: colorHexSeguro(form.color_primario, '#1a6b8a'),
    color_acento: colorHexSeguro(form.color_acento, '#c99c2e'),
    estilo_borde: form.estilo_borde,
    clave_tema_origen: form.clave_tema_origen.trim() || null,
    url_logo: form.url_logo,
    url_fondo: form.url_fondo,
    url_firma_docente: form.url_firma_docente,
    url_firma_director: form.url_firma_director,
    mostrar_logo_institucion: form.mostrar_logo_institucion,
    mostrar_marca_agua: form.mostrar_marca_agua,
    mostrar_sello_oro: form.mostrar_sello_oro,
    mostrar_dni_alumno: form.mostrar_dni_alumno,
    mostrar_horas: form.mostrar_horas,
    mostrar_fechas: form.mostrar_fechas,
    mostrar_nota: form.mostrar_nota,
    mostrar_asistencia: form.mostrar_asistencia,
    mostrar_modulos: form.mostrar_modulos,
    mostrar_qr: form.mostrar_qr,
    mostrar_hash: form.mostrar_hash,
    mostrar_firma_docente: form.mostrar_firma_docente,
    mostrar_firma_director: form.mostrar_firma_director,
    mostrar_sellos: form.mostrar_sellos,
    modulos: cloneModules(form.modulos),
}));

const previewRegistroCertificado = computed<RegistroCertificado>(() => {
    const student = activePreviewStudent.value;
    const studentName = student
        ? `${student.paterno} ${student.materno ?? ''}, ${student.nombres}`
              .replace(/\s+/g, ' ')
              .trim()
        : 'APELLIDOS Y NOMBRES DEL PARTICIPANTE';
    const studentDni = student?.dni || '70123456';
    const certCode =
        student?.codigo_certificado ||
        `CERT-${props.course.codigo || props.course.id}-0001`;
    const issuedDateStr =
        form.fecha_emision_manual ||
        student?.certificado_emitido_en ||
        props.course.fecha_fin;
    const formalIssued = formatearFechaEspanol(issuedDateStr);
    const cityLabel = form.ciudad_emision.trim() || 'Cusco';
    const origin = typeof window !== 'undefined' ? window.location.origin : '';
    const sampleSig =
        student?.firma_qr_certificado ||
        (student?.codigo_certificado ? 'VERIFICADO' : 'VISTA_PREVIA');
    const verificationUrl =
        student?.url_verificacion_certificado ||
        `${origin}/certificados/verificar/${encodeURIComponent(certCode)}?sig=${sampleSig}`;

    return {
        id: student?.id ?? 0,
        curso_id: props.course.id,
        dni: studentDni,
        dni_enmascarado: studentDni,
        nombre_estudiante: studentName,
        nombre_completo: studentName,
        codigo_curso: props.course.codigo,
        titulo_curso: props.course.titulo,
        institucion:
            form.encabezado_institucion.trim() ||
            props.course.institucion ||
            'Municipalidad Distrital de San Jerónimo',
        horas: Number(props.course.horas ?? 0),
        porcentaje_asistencia: student?.porcentaje_asistencia ?? 96,
        fecha_inicio: props.course.fecha_inicio,
        fecha_fin: props.course.fecha_fin,
        rango_fechas_formal: formatearRangoFechasEspanol(
            props.course.fecha_inicio,
            props.course.fecha_fin,
        ),
        fecha_emision_formal: formalIssued,
        ciudad_fecha_formal: `${cityLabel}, ${formalIssued}`,
        nombre_docente:
            form.nombre_firmante_docente.trim() ||
            props.course.nombre_docente_mostrar ||
            props.course.nombre_docente ||
            'Docente Responsable',
        cargo_docente:
            form.cargo_firmante_docente.trim() ||
            'Docente Responsable / Ponente',
        estado: 'aprobado',
        nota_final: student?.nota_final ? String(student.nota_final) : '18.50',
        nota_final_texto: 'APROBADO',
        nota_numerica: student?.nota_final
            ? String(student.nota_final)
            : '18.50',
        nota_texto: 'APROBADO',
        codigo_certificado: certCode,
        hash_certificado:
            student?.hash_certificado ||
            'A1B2C3D4E5F67890A1B2C3D4E5F67890A1B2C3D4E5F67890A1B2C3D4E5F67890',
        firma_valida: true,
        firma_qr: sampleSig,
        qr_permanente: true,
        certificado_emitido_en: issuedDateStr,
        url_verificacion: verificationUrl,
        qr_svg:
            student?.qr_certificado_svg ||
            props.sampleQrSvg ||
            SAMPLE_PREVIEW_QR_SVG,
        modulos: cloneModules(form.modulos),
        configuracion_plantilla: liveTemplateConfig.value,
    };
});

function submitConfig(): void {
    if (!props.canManage) {
        return;
    }

    const fd = new FormData();
    fd.append(
        'etiqueta_documento',
        form.etiqueta_documento.trim() || 'CERTIFICADO',
    );
    fd.append('texto_subtitulo', form.texto_subtitulo.trim());
    fd.append('encabezado_institucion', form.encabezado_institucion.trim());
    fd.append(
        'subencabezado_institucion',
        form.subencabezado_institucion.trim(),
    );
    fd.append('texto_cuerpo', form.texto_cuerpo.trim());
    fd.append('texto_mencion', form.texto_mencion.trim());
    fd.append('ciudad_emision', form.ciudad_emision.trim() || 'Cusco');
    fd.append('fecha_emision_manual', form.fecha_emision_manual.trim());
    fd.append('nota_pie', form.nota_pie.trim());
    fd.append('nombre_firmante_docente', form.nombre_firmante_docente.trim());
    fd.append('cargo_firmante_docente', form.cargo_firmante_docente.trim());
    fd.append('nombre_firmante_director', form.nombre_firmante_director.trim());
    fd.append('cargo_firmante_director', form.cargo_firmante_director.trim());
    fd.append('color_primario', colorHexSeguro(form.color_primario, '#1a6b8a'));
    fd.append('color_acento', colorHexSeguro(form.color_acento, '#c99c2e'));
    fd.append('estilo_borde', form.estilo_borde);
    fd.append('clave_tema_origen', form.clave_tema_origen.trim());

    ([...FRONT_TOGGLES, ...BACK_TOGGLES] as Array<{ key: ToggleKey }>).forEach(
        (item) => {
            fd.append(item.key, form[item.key] ? '1' : '0');
        },
    );

    const sanitizedModules = form.modulos
        .slice(0, 20)
        .filter((mod) => mod.titulo.trim() !== '' || mod.temas.trim() !== '')
        .map((mod, idx) => ({
            numero: mod.numero.trim() || `MÓDULO ${idx + 1}`,
            titulo: mod.titulo.trim() || `Módulo ${idx + 1}`,
            horas: mod.horas.trim() || '4 hrs.',
            temas: mod.temas.trim() || mod.titulo.trim(),
        }));
    fd.append('modulos_personalizados', JSON.stringify(sanitizedModules));

    if (uploadedFiles.logo) {
        fd.append('imagen_logo', uploadedFiles.logo);
    }
    if (uploadedFiles.background) {
        fd.append('imagen_fondo', uploadedFiles.background);
    }
    if (uploadedFiles.instructorSig) {
        fd.append('imagen_firma_docente', uploadedFiles.instructorSig);
    }
    if (uploadedFiles.directorSig) {
        fd.append('imagen_firma_director', uploadedFiles.directorSig);
    }

    fd.append('limpiar_imagen_logo', clearFlags.logo ? '1' : '0');
    fd.append('limpiar_imagen_fondo', clearFlags.background ? '1' : '0');
    fd.append(
        'limpiar_imagen_firma_docente',
        clearFlags.instructorSig ? '1' : '0',
    );
    fd.append(
        'limpiar_imagen_firma_director',
        clearFlags.directorSig ? '1' : '0',
    );

    isSaving.value = true;
    router.post(actualizarConfiguracionCertificado.url(props.course.id), fd, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            resetPendingUploads();
            notify.success(
                'Diseño del certificado guardado',
                `Plantilla independiente actualizada para "${props.course.titulo}".`,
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
                            <Sparkles class="size-4 shrink-0 text-[#3484a5]" />
                            Estudio de Diseño del Certificado
                        </CardTitle>
                        <Badge
                            variant="outline"
                            class="border-sky-300 bg-sky-50 font-mono text-[10px] font-bold text-sky-900 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-200"
                        >
                            {{ course.codigo }}
                        </Badge>
                    </div>
                    <CardDescription class="mt-1 text-xs">
                        Configuración exclusiva para
                        <strong>{{ course.titulo }}</strong> con vista previa A4
                        exacta en tiempo real. El hash SHA-256 y QR permanente
                        permanecen inalterados.
                    </CardDescription>
                </div>

                <div
                    class="grid w-full grid-cols-1 gap-2 min-[380px]:grid-cols-2 sm:flex sm:w-auto sm:flex-wrap sm:items-center"
                >
                    <Button
                        v-if="canManage"
                        type="button"
                        size="sm"
                        variant="outline"
                        :disabled="isResetting || isSaving"
                        class="min-h-9 w-full cursor-pointer justify-center text-xs font-bold sm:w-auto"
                        @click="syncCourseData"
                    >
                        <RotateCcw class="mr-1.5 size-3.5 shrink-0" />
                        Recuperar del curso
                    </Button>

                    <Button
                        v-if="canManage"
                        type="button"
                        size="sm"
                        variant="outline"
                        class="min-h-9 w-full cursor-pointer justify-center text-xs font-bold sm:w-auto"
                        @click="pullCurrentTheme"
                    >
                        <Palette class="mr-1.5 size-3.5 shrink-0" />
                        Jalar tema actual
                    </Button>

                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        class="min-h-9 w-full cursor-pointer justify-center text-xs font-bold sm:w-auto"
                        @click="imprimirCertificado(previewRegistroCertificado)"
                    >
                        <Printer class="mr-1.5 size-3.5 shrink-0" />
                        Probar PDF
                    </Button>

                    <Button
                        v-if="canManage"
                        type="button"
                        size="sm"
                        :disabled="isSaving"
                        :class="[
                            BOTONES_TEMA.primario,
                            'min-h-9 w-full cursor-pointer justify-center text-xs font-black shadow-xs min-[380px]:col-span-2 sm:col-span-1 sm:w-auto',
                        ]"
                        @click="submitConfig"
                    >
                        <Save class="mr-1.5 size-3.5 shrink-0" />
                        {{
                            isSaving ? 'Guardando...' : 'Guardar Configuración'
                        }}
                    </Button>
                </div>
            </CardHeader>

            <!-- CUERPO SPLIT-SCREEN RESPONSIVO: CONTROLES + VISTA PREVIA EN VIVO -->
            <CardContent class="space-y-4 p-4 sm:p-6">
                <div class="lg:hidden">
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        class="min-h-9 w-full cursor-pointer justify-center border-[#3484a5]/40 bg-sky-50/60 text-xs font-black text-[#153542] hover:bg-sky-100/70 dark:border-[#3484a5]/50 dark:bg-[#153542]/40 dark:text-sky-200"
                        @click="isFullscreenPreviewOpen = true"
                    >
                        <Eye
                            class="mr-1.5 size-3.5 shrink-0 text-[#3484a5] dark:text-sky-300"
                        />
                        Ver Vista Previa A4
                    </Button>
                </div>

                <div
                    class="grid grid-cols-1 items-start gap-5 lg:grid-cols-12 lg:gap-6"
                >
                    <!-- PANEL IZQUIERDO DE CONTROLES (6 COLS EN DESKTOP) -->
                    <div class="min-w-0 space-y-5 lg:col-span-6">
                        <!-- NAVEGACIÓN DE SECCIONES DEL ESTUDIO -->
                        <div
                            class="grid grid-cols-2 gap-1.5 rounded-xl border border-slate-200 bg-slate-100/80 p-1.5 md:grid-cols-4 lg:grid-cols-2 xl:grid-cols-4 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <button
                                type="button"
                                @click="activeSection = 'modo'"
                                :class="[
                                    'flex min-h-9 min-w-0 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-2 text-xs font-bold transition-all',
                                    activeSection === 'modo'
                                        ? 'bg-white text-slate-950 shadow-xs dark:bg-slate-800 dark:text-white'
                                        : 'text-slate-600 hover:text-slate-900 dark:text-slate-400',
                                ]"
                            >
                                <Palette class="size-3.5 shrink-0" />
                                <span class="truncate">Modo y Estilo</span>
                            </button>

                            <button
                                type="button"
                                @click="activeSection = 'textos'"
                                :class="[
                                    'flex min-h-9 min-w-0 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-2 text-xs font-bold transition-all',
                                    activeSection === 'textos'
                                        ? 'bg-white text-slate-950 shadow-xs dark:bg-slate-800 dark:text-white'
                                        : 'text-slate-600 hover:text-slate-900 dark:text-slate-400',
                                ]"
                            >
                                <FileText class="size-3.5 shrink-0" />
                                <span class="truncate">Textos y Firmas</span>
                            </button>

                            <button
                                type="button"
                                @click="activeSection = 'temario'"
                                :class="[
                                    'flex min-h-9 min-w-0 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-2 text-xs font-bold transition-all',
                                    activeSection === 'temario'
                                        ? 'bg-white text-slate-950 shadow-xs dark:bg-slate-800 dark:text-white'
                                        : 'text-slate-600 hover:text-slate-900 dark:text-slate-400',
                                ]"
                            >
                                <CheckSquare class="size-3.5 shrink-0" />
                                <span class="truncate">Datos y Temario</span>
                            </button>

                            <button
                                type="button"
                                @click="activeSection = 'imagenes'"
                                :class="[
                                    'flex min-h-9 min-w-0 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-2 text-xs font-bold transition-all',
                                    activeSection === 'imagenes'
                                        ? 'bg-white text-slate-950 shadow-xs dark:bg-slate-800 dark:text-white'
                                        : 'text-slate-600 hover:text-slate-900 dark:text-slate-400',
                                ]"
                            >
                                <ImagePlus class="size-3.5 shrink-0" />
                                <span class="truncate">Imágenes</span>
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
                                            form.estilo_borde === opt.value
                                                ? 'border-[#3484a5] bg-sky-50/70 ring-2 ring-[#3484a5]/25 dark:bg-sky-950/40'
                                                : 'border-slate-200 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900',
                                        ]"
                                        @click="form.estilo_borde = opt.value"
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
                                                        : form.color_primario,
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
                                                        form.color_primario,
                                                }"
                                            />
                                            <span
                                                v-if="opt.value === 'diplomado'"
                                                class="pointer-events-none absolute -right-2 -bottom-2 size-5 rotate-45"
                                                :style="{
                                                    backgroundColor:
                                                        form.color_primario,
                                                }"
                                            />
                                            <span
                                                v-if="
                                                    opt.value === 'corporativo'
                                                "
                                                class="pointer-events-none absolute inset-y-0 right-0 w-3.5 opacity-25"
                                                :style="{
                                                    backgroundColor:
                                                        form.color_primario,
                                                }"
                                            />
                                            <span
                                                v-if="
                                                    opt.value === 'vanguardia'
                                                "
                                                class="pointer-events-none absolute inset-x-0 top-0 h-1.5"
                                                :style="{
                                                    backgroundColor:
                                                        form.color_primario,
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
                                        v-model="form.etiqueta_documento"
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
                                            v-model="form.color_primario"
                                            :disabled="!canManage"
                                            type="color"
                                            class="h-9 w-11 shrink-0 cursor-pointer rounded border border-input bg-background p-0.5"
                                        />
                                        <Input
                                            v-model="form.color_primario"
                                            :disabled="!canManage"
                                            class="h-9 min-w-0 flex-1 font-mono text-xs uppercase"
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
                                            v-model="form.color_acento"
                                            :disabled="!canManage"
                                            type="color"
                                            class="h-9 w-11 shrink-0 cursor-pointer rounded border border-input bg-background p-0.5"
                                        />
                                        <Input
                                            v-model="form.color_acento"
                                            :disabled="!canManage"
                                            class="h-9 min-w-0 flex-1 font-mono text-xs uppercase"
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
                                        class="inline-flex max-w-full cursor-pointer items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-700 transition hover:bg-slate-100 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                                        @click="
                                            form.color_primario = pal.primary;
                                            form.color_acento = pal.accent;
                                            form.clave_tema_origen = pal.key;
                                        "
                                    >
                                        <span
                                            class="size-2.5 shrink-0 rounded-full"
                                            :style="{
                                                backgroundColor: pal.primary,
                                            }"
                                        />
                                        <span class="truncate">{{
                                            pal.label
                                        }}</span>
                                    </button>
                                    <button
                                        v-for="preset in brandingPresets"
                                        :key="preset.key"
                                        type="button"
                                        :disabled="!canManage"
                                        class="inline-flex max-w-full cursor-pointer items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-700 transition hover:bg-slate-100 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                                        @click="applyPreset(preset)"
                                    >
                                        <span
                                            class="size-2.5 shrink-0 rounded-full"
                                            :style="{
                                                backgroundColor: preset.color,
                                            }"
                                        />
                                        <span class="truncate">{{
                                            preset.label
                                        }}</span>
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
                                        v-model="form.encabezado_institucion"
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
                                        v-model="form.subencabezado_institucion"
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
                                        v-model="form.texto_subtitulo"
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
                                        v-model="form.texto_cuerpo"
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
                                        v-model="form.texto_mencion"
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
                                        v-model="form.ciudad_emision"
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
                                        v-model="form.fecha_emision_manual"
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
                                        v-model="form.nota_pie"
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
                                                form.nombre_firmante_docente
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
                                                form.cargo_firmante_docente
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
                                            v-model="
                                                form.nombre_firmante_director
                                            "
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
                                            v-model="
                                                form.cargo_firmante_director
                                            "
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
                                            form.modulos.length
                                        }}/20)
                                    </span>
                                    <Button
                                        v-if="canManage"
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        :disabled="form.modulos.length >= 20"
                                        class="h-8 cursor-pointer text-xs font-bold"
                                        @click="addModule"
                                    >
                                        <Plus class="mr-1 size-3.5" />
                                        Agregar Módulo
                                    </Button>
                                </div>

                                <div
                                    v-if="form.modulos.length === 0"
                                    class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-xs text-slate-500 dark:border-slate-700 dark:bg-slate-900/40"
                                >
                                    Sin módulos definidos. Pulsa
                                    <strong>Recuperar del curso</strong> o
                                    <strong>Agregar Módulo</strong>.
                                </div>

                                <div class="space-y-2.5">
                                    <div
                                        v-for="(mod, idx) in form.modulos"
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
                                                    v-model="mod.numero"
                                                    :disabled="!canManage"
                                                    placeholder="MÓDULO I"
                                                    class="h-8 text-xs font-bold"
                                                />
                                            </div>
                                            <div class="sm:col-span-6">
                                                <Input
                                                    v-model="mod.titulo"
                                                    :disabled="!canManage"
                                                    placeholder="Título del módulo"
                                                    class="h-8 text-xs"
                                                />
                                            </div>
                                            <div class="sm:col-span-3">
                                                <Input
                                                    v-model="mod.horas"
                                                    :disabled="!canManage"
                                                    placeholder="4 hrs."
                                                    class="h-8 text-xs"
                                                />
                                            </div>
                                            <div class="sm:col-span-12">
                                                <Input
                                                    v-model="mod.temas"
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
                                            v-if="canManage && form.url_logo"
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
                                            v-if="form.url_logo"
                                            :src="form.url_logo"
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
                                            v-if="canManage && form.url_fondo"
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
                                            v-if="form.url_fondo"
                                            :src="form.url_fondo"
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
                                                form.url_firma_docente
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
                                            v-if="form.url_firma_docente"
                                            :src="form.url_firma_docente"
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
                                                form.url_firma_director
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
                                            v-if="form.url_firma_director"
                                            :src="form.url_firma_director"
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
                    <div class="min-w-0 lg:sticky lg:top-20 lg:col-span-6">
                        <div
                            class="space-y-3 rounded-2xl border border-slate-200 bg-slate-100/90 p-2.5 shadow-inner sm:p-4 dark:border-slate-800 dark:bg-slate-900/80"
                        >
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <div class="flex items-center gap-2">
                                    <Eye
                                        class="size-4 shrink-0 text-[#3484a5]"
                                    />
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
                                                'inline-flex min-h-8 cursor-pointer items-center rounded-md px-2.5 py-1 text-[11px] font-bold transition',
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
                                                'inline-flex min-h-8 cursor-pointer items-center rounded-md px-2.5 py-1 text-[11px] font-bold transition',
                                                liveFace === 'reverso'
                                                    ? 'bg-[#3484a5] text-white'
                                                    : 'text-slate-600 dark:text-slate-300',
                                            ]"
                                        >
                                            <QrCode
                                                class="mr-1 inline size-3 shrink-0"
                                            />
                                            Reverso
                                        </button>
                                    </div>

                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        class="min-h-8 cursor-pointer px-2.5 text-[11px] font-bold"
                                        title="Ampliar vista previa completa"
                                        @click="isFullscreenPreviewOpen = true"
                                    >
                                        <Maximize2
                                            class="mr-1 size-3 shrink-0"
                                        />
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
                            <div
                                class="w-full cursor-zoom-in py-1"
                                @click="isFullscreenPreviewOpen = true"
                            >
                                <VistaHojaCertificado
                                    :certificate="previewRegistroCertificado"
                                    :face="liveFace"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- MODAL FULLSCREEN OPCIONAL PARA INSPECCIÓN DETALLADA -->
        <DialogoDiplomaCertificado
            :open="isFullscreenPreviewOpen"
            :certificate="previewRegistroCertificado"
            @update:open="isFullscreenPreviewOpen = $event"
        />
    </div>
</template>
