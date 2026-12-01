<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    Award,
    Download,
    ExternalLink,
    Eye,
    FileText,
    Loader2,
    Lock,
    Palette,
    Search,
} from '@lucide/vue';
import { enrollmentPayload } from '@/actions/App/Http/Controllers/CourseCertificateConfigController';
import CertificateDiplomaDialog from '@/components/certificates/CertificateDiplomaDialog.vue';
import CourseCertificateConfigPanel from '@/components/courses/CourseCertificateConfigPanel.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    type CertificateRecord,
    printCertificate,
} from '@/lib/certificateTemplate';
import { firstErrorMessage, getJson } from '@/lib/http';
import { notify } from '@/lib/notify';
import { THEME_BUTTONS } from '@/lib/theme';
import type {
    CertificateTemplateConfig,
    CourseDetail,
    EnrollmentItem,
} from '@/types/courses';

const props = defineProps<{
    course: CourseDetail;
    approvedStudents: EnrollmentItem[];
    searchQuery: string;
    isActaClosed: boolean;
    canManageEnrollments: boolean;
    isIssuingCertificates: boolean;
    certificateConfig?: CertificateTemplateConfig | null;
    certificateConfigDefaults?: CertificateTemplateConfig | null;
}>();

const emit = defineEmits<{
    (e: 'update:searchQuery', value: string): void;
    (e: 'bulkIssue'): void;
    (e: 'goToNotas'): void;
}>();

const activeSubTab = ref<'emision' | 'diseno'>('emision');
const loadingEnrollmentId = ref<number | null>(null);
const activePreviewRecord = ref<CertificateRecord | null>(null);
const isPreviewDialogOpen = ref(false);

function buildFallbackConfig(course: CourseDetail): CertificateTemplateConfig {
    const partial = course.certificate_setting ?? {};
    const instructorName =
        course.instructor_display_name ||
        course.instructor_name ||
        (course.instructor
            ? `${course.instructor.name} ${course.instructor.paterno ?? ''} ${course.instructor.materno ?? ''}`
                  .replace(/\s+/g, ' ')
                  .trim()
            : 'Docente Responsable');

    return {
        document_label: partial.document_label || 'CERTIFICADO',
        subtitle_text:
            partial.subtitle_text ??
            'Por culminación académica satisfactoria y acreditación de competencias profesionales',
        institution_header:
            partial.institution_header ??
            course.institution ??
            'Municipalidad Distrital de San Jerónimo',
        institution_subheader:
            partial.institution_subheader ??
            'Gerencia de Desarrollo Social y Humano · Registro de Capacitaciones',
        body_text:
            partial.body_text ??
            'Por haber aprobado satisfactoriamente el programa de capacitación especializada:',
        honors_text:
            partial.honors_text ??
            'en cumplimiento de los estándares de acreditación y fe pública institucional.',
        issue_city: partial.issue_city || 'Cusco',
        issue_date_override: partial.issue_date_override ?? null,
        footer_note:
            partial.footer_note ??
            'REGISTRO OFICIAL DE FE PÚBLICA • VERIFICACIÓN PERMANENTE SHA-256',
        instructor_signer_name:
            partial.instructor_signer_name ?? instructorName,
        instructor_signer_title:
            partial.instructor_signer_title ?? 'Docente Responsable / Ponente',
        director_signer_name:
            partial.director_signer_name ?? 'DIRECCIÓN ACADÉMICA',
        director_signer_title:
            partial.director_signer_title ?? 'Coordinación General SIGC',
        primary_color: partial.primary_color || '#1a6b8a',
        accent_color: partial.accent_color || '#c99c2e',
        border_style:
            partial.border_style === 'moderno' ||
            partial.border_style === 'minimal'
                ? partial.border_style
                : 'clasico',
        theme_source_key: partial.theme_source_key ?? null,
        logo_url: partial.logo_url ?? '/images/mdsj/escudo.webp',
        background_url: partial.background_url ?? null,
        instructor_signature_url: partial.instructor_signature_url ?? null,
        director_signature_url: partial.director_signature_url ?? null,
        show_institution_logo: partial.show_institution_logo ?? true,
        show_watermark: partial.show_watermark ?? true,
        show_gold_seal: partial.show_gold_seal ?? true,
        show_student_dni: partial.show_student_dni ?? true,
        show_hours: partial.show_hours ?? true,
        show_dates: partial.show_dates ?? true,
        show_grade: partial.show_grade ?? true,
        show_attendance: partial.show_attendance ?? true,
        show_modules: partial.show_modules ?? true,
        show_qr: partial.show_qr ?? true,
        show_hash: partial.show_hash ?? true,
        show_instructor_signature: partial.show_instructor_signature ?? true,
        show_director_signature: partial.show_director_signature ?? true,
        show_stamps: partial.show_stamps ?? true,
        modules: partial.modules ?? [],
    };
}

const resolvedDefaults = computed<CertificateTemplateConfig>(
    () => props.certificateConfigDefaults ?? buildFallbackConfig(props.course),
);

const resolvedConfig = computed<CertificateTemplateConfig>(
    () => props.certificateConfig ?? resolvedDefaults.value,
);

const sampleStudent = computed<EnrollmentItem | null>(
    () =>
        props.approvedStudents.find((item) => Boolean(item.certificate_code)) ??
        props.approvedStudents[0] ??
        null,
);

async function fetchEnrollmentCertificate(
    enrollment: EnrollmentItem,
): Promise<CertificateRecord | null> {
    loadingEnrollmentId.value = enrollment.id;
    try {
        const result = await getJson<{
            success?: boolean;
            record?: CertificateRecord;
        }>(
            enrollmentPayload.url({
                course: props.course.id,
                enrollment: enrollment.id,
            }),
        );

        if (!result.ok || !result.data?.record) {
            notify.error(
                'No se pudo cargar el diploma',
                firstErrorMessage(
                    result.data,
                    'Intente nuevamente en unos segundos.',
                ),
            );
            return null;
        }

        return result.data.record;
    } catch {
        notify.error(
            'Error de conexión',
            'No se pudo consultar el certificado del participante.',
        );
        return null;
    } finally {
        loadingEnrollmentId.value = null;
    }
}

async function openDiplomaPreview(enrollment: EnrollmentItem): Promise<void> {
    const record = await fetchEnrollmentCertificate(enrollment);
    if (!record) {
        return;
    }
    activePreviewRecord.value = record;
    isPreviewDialogOpen.value = true;
}

async function handlePrintDiploma(enrollment: EnrollmentItem): Promise<void> {
    const record = await fetchEnrollmentCertificate(enrollment);
    if (!record) {
        return;
    }
    printCertificate(record);
}
</script>

<template>
    <div class="space-y-6">
        <!-- BARRA DE CONMUTACIÓN ENTRE EMISIÓN Y DISEÑO INDEPENDIENTE -->
        <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-2.5 shadow-xs dark:border-slate-800 dark:bg-slate-950"
        >
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    :class="[
                        'flex min-h-9 cursor-pointer items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-black transition-all',
                        activeSubTab === 'emision'
                            ? 'bg-[#3484a5] text-white shadow-xs'
                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800',
                    ]"
                    @click="activeSubTab = 'emision'"
                >
                    <Award class="size-3.5" />
                    Emisión y Verificación ({{ approvedStudents.length }})
                </button>

                <button
                    type="button"
                    :class="[
                        'flex min-h-9 cursor-pointer items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-black transition-all',
                        activeSubTab === 'diseno'
                            ? 'bg-[#3484a5] text-white shadow-xs'
                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800',
                    ]"
                    @click="activeSubTab = 'diseno'"
                >
                    <Palette class="size-3.5" />
                    Personalizar Plantilla del Evento
                </button>
            </div>

            <span
                class="hidden px-2 text-[11px] font-semibold text-slate-500 sm:inline dark:text-slate-400"
            >
                Plantilla aislada para el evento {{ course.code }}
            </span>
        </div>

        <!-- SUB-VISTA 1: EMISIÓN MASIVA Y NÓMINA -->
        <Card
            v-if="activeSubTab === 'emision'"
            class="overflow-hidden border-slate-200 shadow-sm dark:border-slate-800"
        >
            <CardHeader
                class="flex flex-col gap-4 border-b bg-slate-50/80 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between dark:bg-slate-900/80"
            >
                <div class="min-w-0">
                    <CardTitle
                        class="flex items-center gap-2 text-base font-black"
                    >
                        <Award class="size-4 text-[#3484a5]" />
                        Registro y Emisión de Certificados Digitales
                    </CardTitle>

                    <CardDescription class="mt-0.5 text-xs">
                        Diplomas oficiales con código QR permanente (sin
                        caducidad) y firma criptográfica SHA-256 única.
                    </CardDescription>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        size="sm"
                        variant="outline"
                        class="min-h-9 cursor-pointer text-xs font-bold"
                        @click="activeSubTab = 'diseno'"
                    >
                        <Palette class="mr-1.5 size-3.5 text-[#3484a5]" />
                        Configurar Plantilla
                    </Button>

                    <Button
                        v-if="isActaClosed && canManageEnrollments"
                        size="sm"
                        :disabled="
                            isIssuingCertificates ||
                            approvedStudents.length === 0
                        "
                        :class="[
                            THEME_BUTTONS.primary,
                            'min-h-9 cursor-pointer text-xs font-black shadow-xs',
                        ]"
                        @click="emit('bulkIssue')"
                    >
                        <Loader2
                            v-if="isIssuingCertificates"
                            class="mr-1.5 size-3.5 animate-spin"
                        />
                        <Award v-else class="mr-1.5 size-3.5" />
                        Emitir Certificados ({{ approvedStudents.length }}
                        Aprobados)
                    </Button>

                    <Badge
                        v-else-if="!isActaClosed"
                        variant="outline"
                        class="border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800"
                    >
                        <Lock class="mr-1 size-3" />
                        Requiere Cierre de Acta
                    </Badge>
                </div>
            </CardHeader>

            <div
                v-if="!isActaClosed"
                class="space-y-3 bg-white p-8 text-center sm:p-12 dark:bg-slate-950"
            >
                <div
                    class="mx-auto flex size-14 items-center justify-center rounded-full bg-amber-100 text-amber-900"
                >
                    <Lock class="size-7" />
                </div>

                <h4 class="text-base font-black text-slate-900 dark:text-white">
                    Emisión Bloqueada: El Acta Oficial aún no ha sido cerrada
                </h4>

                <p
                    class="mx-auto max-w-md text-xs leading-relaxed text-slate-600 dark:text-slate-400"
                >
                    Para garantizar la validez legal y académica de los
                    certificados oficiales MDSJ, primero debe cerrar el acta
                    oficial en la pestaña
                    <strong>"Notas y Acta"</strong>. Mientras tanto ya puedes
                    personalizar y previsualizar el diseño del diploma de este
                    curso.
                </p>

                <div class="flex flex-wrap justify-center gap-2 pt-2">
                    <Button
                        size="sm"
                        variant="outline"
                        class="min-h-9 cursor-pointer border-[#3484a5] text-xs font-bold text-[#3484a5] hover:bg-sky-50"
                        @click="emit('goToNotas')"
                    >
                        <FileText class="mr-1.5 size-3.5" />
                        Ir a Notas y Acta Oficial
                    </Button>

                    <Button
                        size="sm"
                        variant="secondary"
                        class="min-h-9 cursor-pointer text-xs font-bold"
                        @click="activeSubTab = 'diseno'"
                    >
                        <Palette class="mr-1.5 size-3.5" />
                        Diseñar Certificado Ahora
                    </Button>
                </div>
            </div>

            <div v-else>
                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950"
                >
                    <div class="relative w-full sm:w-80">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                        />

                        <Input
                            :model-value="searchQuery"
                            @update:model-value="
                                emit('update:searchQuery', String($event ?? ''))
                            "
                            type="text"
                            placeholder="Buscar participante aprobado..."
                            class="h-9 pl-9 text-xs font-medium"
                        />
                    </div>

                    <span
                        class="text-xs font-bold whitespace-nowrap text-emerald-700 dark:text-emerald-400"
                    >
                        {{ approvedStudents.length }} Participantes Certificados
                        / Aptos
                    </span>
                </div>

                <CardContent class="p-0">
                    <div
                        v-if="approvedStudents.length === 0"
                        class="p-8 text-center text-xs text-slate-500"
                    >
                        No hay participantes aprobados que coincidan con el
                        criterio de búsqueda.
                    </div>

                    <!-- MÓVIL: TARJETAS APILADAS -->
                    <div
                        v-else
                        class="divide-y divide-slate-200 md:hidden dark:divide-slate-800"
                    >
                        <div
                            v-for="enrollment in approvedStudents"
                            :key="`card-${enrollment.id}`"
                            class="space-y-2.5 bg-white p-4 dark:bg-slate-950"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div
                                        class="text-sm font-black text-slate-950 dark:text-white"
                                    >
                                        {{ enrollment.paterno }}
                                        {{ enrollment.materno || '' }},
                                        {{ enrollment.nombres }}
                                    </div>
                                    <div
                                        class="mt-0.5 font-mono text-[11px] font-semibold text-slate-500"
                                    >
                                        DNI {{ enrollment.dni }} •
                                        {{
                                            enrollment.certificate_code ||
                                            'En proceso'
                                        }}
                                    </div>
                                </div>

                                <Badge
                                    :variant="
                                        enrollment.certificate_code
                                            ? 'default'
                                            : 'secondary'
                                    "
                                    class="shrink-0 text-[10px]"
                                >
                                    {{
                                        enrollment.certificate_code
                                            ? 'Emitido'
                                            : 'Pendiente'
                                    }}
                                </Badge>
                            </div>

                            <div
                                v-if="enrollment.certificate_code"
                                class="flex flex-wrap items-center gap-2 pt-1"
                            >
                                <Button
                                    size="sm"
                                    variant="outline"
                                    :disabled="
                                        loadingEnrollmentId === enrollment.id
                                    "
                                    class="min-h-9 flex-1 cursor-pointer text-xs font-bold"
                                    @click="openDiplomaPreview(enrollment)"
                                >
                                    <Loader2
                                        v-if="
                                            loadingEnrollmentId ===
                                            enrollment.id
                                        "
                                        class="mr-1.5 size-3.5 animate-spin"
                                    />
                                    <Eye v-else class="mr-1.5 size-3.5" />
                                    Ver Diploma
                                </Button>

                                <Button
                                    size="sm"
                                    variant="outline"
                                    :disabled="
                                        loadingEnrollmentId === enrollment.id
                                    "
                                    class="min-h-9 cursor-pointer text-xs font-bold"
                                    @click="handlePrintDiploma(enrollment)"
                                >
                                    <Download class="mr-1.5 size-3.5" />
                                    PDF
                                </Button>

                                <Button
                                    as-child
                                    size="sm"
                                    variant="ghost"
                                    class="min-h-9 text-xs font-bold text-[#3484a5]"
                                >
                                    <Link
                                        :href="`/certificates?code=${encodeURIComponent(enrollment.certificate_code)}`"
                                        target="_blank"
                                    >
                                        <ExternalLink class="mr-1 size-3.5" />
                                        Portal
                                    </Link>
                                </Button>
                            </div>
                        </div>
                    </div>

                    <!-- ESCRITORIO: TABLA COMPLETA -->
                    <div
                        v-if="approvedStudents.length > 0"
                        class="hidden w-full overflow-x-auto md:block"
                    >
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr
                                    class="border-b bg-slate-100/90 text-[11px] font-black tracking-wider text-slate-700 uppercase dark:bg-slate-900 dark:text-slate-300"
                                >
                                    <th class="w-28 px-3 py-2.5 text-left">
                                        DNI
                                    </th>
                                    <th class="px-3 py-2.5 text-left">
                                        Participante
                                    </th>
                                    <th class="w-40 px-2 py-2.5 text-center">
                                        Código Oficial
                                    </th>
                                    <th
                                        class="hidden px-2 py-2.5 text-left lg:table-cell"
                                    >
                                        Firma SHA-256
                                    </th>
                                    <th class="px-3 py-2.5 text-right">
                                        Acciones del Diploma
                                    </th>
                                </tr>
                            </thead>

                            <tbody
                                class="divide-y divide-slate-200 bg-white dark:divide-slate-800 dark:bg-slate-950"
                            >
                                <tr
                                    v-for="enrollment in approvedStudents"
                                    :key="enrollment.id"
                                    class="transition-colors hover:bg-sky-50/40 dark:hover:bg-[#153542]/20"
                                >
                                    <td
                                        class="px-3 py-2.5 font-mono text-xs font-bold whitespace-nowrap"
                                    >
                                        {{ enrollment.dni }}
                                    </td>
                                    <td
                                        class="px-3 py-2.5 font-black text-slate-950 dark:text-white"
                                    >
                                        {{ enrollment.paterno }}
                                        {{ enrollment.materno || '' }},
                                        {{ enrollment.nombres }}
                                    </td>
                                    <td
                                        class="px-2 py-2.5 text-center font-mono font-black whitespace-nowrap text-sky-950 dark:text-sky-200"
                                    >
                                        {{
                                            enrollment.certificate_code ||
                                            'En proceso'
                                        }}
                                    </td>
                                    <td
                                        class="hidden max-w-[200px] truncate px-2 py-2.5 font-mono text-[10px] text-slate-500 lg:table-cell"
                                    >
                                        {{
                                            enrollment.certificate_hash ||
                                            'Pendiente'
                                        }}
                                    </td>
                                    <td
                                        class="px-3 py-2.5 text-right whitespace-nowrap"
                                    >
                                        <div
                                            v-if="enrollment.certificate_code"
                                            class="inline-flex items-center gap-1"
                                        >
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                :disabled="
                                                    loadingEnrollmentId ===
                                                    enrollment.id
                                                "
                                                class="h-8 cursor-pointer text-xs font-bold"
                                                @click="
                                                    openDiplomaPreview(
                                                        enrollment,
                                                    )
                                                "
                                            >
                                                <Loader2
                                                    v-if="
                                                        loadingEnrollmentId ===
                                                        enrollment.id
                                                    "
                                                    class="mr-1 size-3.5 animate-spin"
                                                />
                                                <Eye
                                                    v-else
                                                    class="mr-1 size-3.5"
                                                />
                                                Ver Diploma
                                            </Button>

                                            <Button
                                                size="sm"
                                                variant="outline"
                                                :disabled="
                                                    loadingEnrollmentId ===
                                                    enrollment.id
                                                "
                                                class="h-8 cursor-pointer text-xs font-bold"
                                                @click="
                                                    handlePrintDiploma(
                                                        enrollment,
                                                    )
                                                "
                                            >
                                                <Download
                                                    class="mr-1 size-3.5"
                                                />
                                                PDF
                                            </Button>

                                            <Button
                                                as-child
                                                size="sm"
                                                variant="ghost"
                                                class="h-8 text-xs font-bold text-[#3484a5]"
                                            >
                                                <Link
                                                    :href="`/certificates?code=${encodeURIComponent(enrollment.certificate_code)}`"
                                                    target="_blank"
                                                >
                                                    <ExternalLink
                                                        class="mr-1 size-3.5"
                                                    />
                                                    Verificar
                                                </Link>
                                            </Button>
                                        </div>
                                        <span
                                            v-else
                                            class="px-2 text-[11px] font-medium text-slate-400"
                                        >
                                            Sin emitir
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </div>
        </Card>

        <!-- SUB-VISTA 2: CONFIGURADOR INDEPENDIENTE POR CURSO -->
        <CourseCertificateConfigPanel
            v-else
            :course="course"
            :initial-config="resolvedConfig"
            :course-defaults="resolvedDefaults"
            :can-manage="canManageEnrollments"
            :sample-student="sampleStudent"
        />

        <!-- MODAL DE VISOR OFICIAL PARA DIPLOMA INDIVIDUAL -->
        <CertificateDiplomaDialog
            :open="isPreviewDialogOpen"
            :certificate="activePreviewRecord"
            @update:open="isPreviewDialogOpen = $event"
        />
    </div>
</template>
