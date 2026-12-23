<script setup lang="ts">
import { computed, defineAsyncComponent, ref, watch } from 'vue';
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
import { datosInscripcion } from '@/actions/App/Http/Controllers/ControladorConfiguracionCertificado';
import PanelConfiguracionCertificado from '@/components/cursos/PanelConfiguracionCertificado.vue';

const DialogoDiplomaCertificado = defineAsyncComponent(
    () => import('@/components/certificados/DialogoDiplomaCertificado.vue'),
);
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
    type RegistroCertificado,
    imprimirCertificado,
} from '@/lib/plantillaCertificado';
import { firstErrorMessage, getJson } from '@/lib/http';
import { notify } from '@/lib/notify';
import { BOTONES_TEMA } from '@/lib/tema';
import type {
    ConfiguracionPlantillaCertificado,
    DetalleCurso,
    ElementoInscripcion,
} from '@/types/cursos';

const props = defineProps<{
    course: DetalleCurso;
    approvedStudents: ElementoInscripcion[];
    searchQuery: string;
    isActaClosed: boolean;
    canManageEnrollments: boolean;
    isIssuingCertificates: boolean;
    certificateConfig?: ConfiguracionPlantillaCertificado | null;
    certificateConfigDefaults?: ConfiguracionPlantillaCertificado | null;
    sampleQrSvg?: string | null;
}>();

const emit = defineEmits<{
    (e: 'update:searchQuery', value: string): void;
    (e: 'bulkIssue'): void;
    (e: 'goToNotas'): void;
}>();

const activeSubTab = ref<'emision' | 'diseno'>('emision');
const loadingEnrollmentId = ref<number | null>(null);
const activePreviewRecord = ref<RegistroCertificado | null>(null);
const isPreviewDialogOpen = ref(false);
const hasOpenedPreviewDialog = ref(false);

watch(isPreviewDialogOpen, (open) => {
    if (open) {
        hasOpenedPreviewDialog.value = true;
    }
});

function buildFallbackConfig(
    course: DetalleCurso,
): ConfiguracionPlantillaCertificado {
    const partial = course.configuracion_certificado ?? {};
    const instructorName =
        course.nombre_docente_mostrar ||
        course.nombre_docente ||
        (course.docente
            ? `${course.docente.name} ${course.docente.paterno ?? ''} ${course.docente.materno ?? ''}`
                  .replace(/\s+/g, ' ')
                  .trim()
            : 'Docente Responsable');

    return {
        etiqueta_documento: partial.etiqueta_documento || 'CERTIFICADO',
        texto_subtitulo:
            partial.texto_subtitulo ??
            'Por culminación académica satisfactoria y acreditación de competencias profesionales',
        encabezado_institucion:
            partial.encabezado_institucion ??
            course.institucion ??
            'Municipalidad Distrital de San Jerónimo',
        subencabezado_institucion:
            partial.subencabezado_institucion ??
            'Gerencia de Desarrollo Social y Humano · Registro de Capacitaciones',
        texto_cuerpo:
            partial.texto_cuerpo ??
            'Por haber aprobado satisfactoriamente el programa de capacitación especializada:',
        texto_mencion:
            partial.texto_mencion ??
            'en cumplimiento de los estándares de acreditación y fe pública institucional.',
        ciudad_emision: partial.ciudad_emision || 'Cusco',
        fecha_emision_manual: partial.fecha_emision_manual ?? null,
        nota_pie:
            partial.nota_pie ??
            'REGISTRO OFICIAL DE FE PÚBLICA • VERIFICACIÓN PERMANENTE SHA-256',
        nombre_firmante_docente:
            partial.nombre_firmante_docente ?? instructorName,
        cargo_firmante_docente:
            partial.cargo_firmante_docente ?? 'Docente Responsable / Ponente',
        nombre_firmante_director:
            partial.nombre_firmante_director ?? 'DIRECCIÓN ACADÉMICA',
        cargo_firmante_director:
            partial.cargo_firmante_director ?? 'Coordinación General SIGC',
        color_primario: partial.color_primario || '#1a6b8a',
        color_acento: partial.color_acento || '#c99c2e',
        estilo_borde:
            partial.estilo_borde === 'moderno' ||
            partial.estilo_borde === 'minimal' ||
            partial.estilo_borde === 'diplomado' ||
            partial.estilo_borde === 'corporativo' ||
            partial.estilo_borde === 'vanguardia'
                ? partial.estilo_borde
                : 'clasico',
        clave_tema_origen: partial.clave_tema_origen ?? null,
        url_logo: partial.url_logo ?? '/images/mdsj/escudo.webp',
        url_fondo: partial.url_fondo ?? null,
        url_firma_docente: partial.url_firma_docente ?? null,
        url_firma_director: partial.url_firma_director ?? null,
        mostrar_logo_institucion: partial.mostrar_logo_institucion ?? true,
        mostrar_marca_agua: partial.mostrar_marca_agua ?? true,
        mostrar_sello_oro: partial.mostrar_sello_oro ?? true,
        mostrar_dni_alumno: partial.mostrar_dni_alumno ?? true,
        mostrar_horas: partial.mostrar_horas ?? true,
        mostrar_fechas: partial.mostrar_fechas ?? true,
        mostrar_nota: partial.mostrar_nota ?? true,
        mostrar_asistencia: partial.mostrar_asistencia ?? true,
        mostrar_modulos: partial.mostrar_modulos ?? true,
        mostrar_qr: partial.mostrar_qr ?? true,
        mostrar_hash: partial.mostrar_hash ?? true,
        mostrar_firma_docente: partial.mostrar_firma_docente ?? true,
        mostrar_firma_director: partial.mostrar_firma_director ?? true,
        mostrar_sellos: partial.mostrar_sellos ?? true,
        modulos: partial.modulos ?? [],
    };
}

const resolvedDefaults = computed<ConfiguracionPlantillaCertificado>(
    () => props.certificateConfigDefaults ?? buildFallbackConfig(props.course),
);

const resolvedConfig = computed<ConfiguracionPlantillaCertificado>(
    () => props.certificateConfig ?? resolvedDefaults.value,
);

const sampleStudent = computed<ElementoInscripcion | null>(
    () =>
        props.approvedStudents.find((item) =>
            Boolean(item.codigo_certificado),
        ) ??
        props.approvedStudents[0] ??
        null,
);

async function fetchEnrollmentCertificate(
    enrollment: ElementoInscripcion,
): Promise<RegistroCertificado | null> {
    loadingEnrollmentId.value = enrollment.id;
    try {
        const result = await getJson<{
            exito?: boolean;
            registro?: RegistroCertificado;
        }>(
            datosInscripcion.url({
                curso: props.course.id,
                inscripcion: enrollment.id,
            }),
        );

        if (!result.ok || !result.data?.registro) {
            notify.error(
                'No se pudo cargar el diploma',
                firstErrorMessage(
                    result.data,
                    'Intente nuevamente en unos segundos.',
                ),
            );
            return null;
        }

        return result.data.registro;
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

async function openDiplomaPreview(
    enrollment: ElementoInscripcion,
): Promise<void> {
    const record = await fetchEnrollmentCertificate(enrollment);
    if (!record) {
        return;
    }
    activePreviewRecord.value = record;
    hasOpenedPreviewDialog.value = true;
    isPreviewDialogOpen.value = true;
}

async function handlePrintDiploma(
    enrollment: ElementoInscripcion,
): Promise<void> {
    const record = await fetchEnrollmentCertificate(enrollment);
    if (!record) {
        return;
    }
    imprimirCertificado(record);
}
</script>

<template>
    <div class="space-y-5">
        <!-- ÚNICO SELECTOR DE MODO DENTRO DE CERTIFICADOS -->
        <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-2.5 shadow-xs dark:border-slate-800 dark:bg-slate-950"
        >
            <div
                class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap sm:items-center"
            >
                <button
                    type="button"
                    :class="[
                        'flex min-h-9 w-full cursor-pointer items-center justify-center gap-2 rounded-lg px-3.5 py-2 text-center text-xs font-black transition-all sm:w-auto',
                        activeSubTab === 'emision'
                            ? 'bg-[#3484a5] text-white shadow-xs'
                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800',
                    ]"
                    @click="activeSubTab = 'emision'"
                >
                    <Award class="size-3.5 shrink-0" />
                    Emisión y Nómina ({{ approvedStudents.length }})
                </button>

                <button
                    type="button"
                    :class="[
                        'flex min-h-9 w-full cursor-pointer items-center justify-center gap-2 rounded-lg px-3.5 py-2 text-center text-xs font-black transition-all sm:w-auto',
                        activeSubTab === 'diseno'
                            ? 'bg-[#3484a5] text-white shadow-xs'
                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800',
                    ]"
                    @click="activeSubTab = 'diseno'"
                >
                    <Palette class="size-3.5 shrink-0" />
                    Configuración y Diseño del Certificado
                </button>
            </div>

            <span
                class="hidden px-2 text-[11px] font-semibold text-slate-500 sm:inline dark:text-slate-400"
            >
                Plantilla exclusiva del evento {{ course.codigo }}
            </span>
        </div>

        <!-- MODO 1: EMISIÓN MASIVA Y NÓMINA -->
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
                        <Award class="size-4 shrink-0 text-[#3484a5]" />
                        Registro y Emisión de Certificados Digitales
                    </CardTitle>

                    <CardDescription class="mt-0.5 text-xs">
                        Diplomas oficiales con código QR permanente (sin
                        caducidad) y firma criptográfica SHA-256 única.
                    </CardDescription>
                </div>

                <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                    <Button
                        v-if="isActaClosed && canManageEnrollments"
                        size="sm"
                        :disabled="
                            isIssuingCertificates ||
                            approvedStudents.length === 0
                        "
                        :class="[
                            BOTONES_TEMA.primario,
                            'h-auto min-h-9 w-full cursor-pointer justify-center py-2 text-center text-xs font-black whitespace-normal shadow-xs sm:w-auto',
                        ]"
                        @click="emit('bulkIssue')"
                    >
                        <Loader2
                            v-if="isIssuingCertificates"
                            class="mr-1.5 size-3.5 shrink-0 animate-spin"
                        />
                        <Award v-else class="mr-1.5 size-3.5 shrink-0" />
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
                    Para emitir diplomas con validez legal, primero cierra el
                    acta oficial en <strong>"Notas y Acta"</strong>. Puedes
                    adelantar la personalización visual desde la pestaña
                    superior
                    <strong>Configuración y Diseño del Certificado</strong>.
                </p>

                <div class="pt-2">
                    <Button
                        size="sm"
                        variant="outline"
                        class="min-h-9 cursor-pointer border-[#3484a5] text-xs font-bold text-[#3484a5] hover:bg-sky-50"
                        @click="emit('goToNotas')"
                    >
                        <FileText class="mr-1.5 size-3.5" />
                        Ir a Notas y Acta Oficial
                    </Button>
                </div>
            </div>

            <div v-else>
                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950"
                >
                    <div class="relative w-full min-w-0 sm:max-w-xs sm:flex-1">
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
                        class="text-xs font-bold text-emerald-700 sm:whitespace-nowrap dark:text-emerald-400"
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
                                        class="text-sm font-black break-words text-slate-950 dark:text-white"
                                    >
                                        {{ enrollment.paterno }}
                                        {{ enrollment.materno || '' }},
                                        {{ enrollment.nombres }}
                                    </div>
                                    <div
                                        class="mt-0.5 font-mono text-[11px] font-semibold break-all text-slate-500"
                                    >
                                        DNI {{ enrollment.dni }} •
                                        {{
                                            enrollment.codigo_certificado ||
                                            'En proceso'
                                        }}
                                    </div>
                                </div>

                                <Badge
                                    :variant="
                                        enrollment.codigo_certificado
                                            ? 'default'
                                            : 'secondary'
                                    "
                                    class="shrink-0 text-[10px]"
                                >
                                    {{
                                        enrollment.codigo_certificado
                                            ? 'Emitido'
                                            : 'Pendiente'
                                    }}
                                </Badge>
                            </div>

                            <div
                                v-if="enrollment.codigo_certificado"
                                class="flex flex-wrap items-center gap-2 pt-1"
                            >
                                <Button
                                    size="sm"
                                    variant="outline"
                                    :disabled="
                                        loadingEnrollmentId === enrollment.id
                                    "
                                    class="min-h-9 flex-1 cursor-pointer text-xs font-bold sm:flex-initial"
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
                                    class="min-h-9 flex-1 cursor-pointer text-xs font-bold sm:flex-initial"
                                    @click="handlePrintDiploma(enrollment)"
                                >
                                    <Download class="mr-1.5 size-3.5" />
                                    PDF
                                </Button>

                                <Button
                                    as-child
                                    size="sm"
                                    variant="ghost"
                                    class="min-h-9 flex-1 text-xs font-bold text-[#3484a5] sm:flex-initial"
                                >
                                    <a
                                        :href="`/certificados?codigo=${encodeURIComponent(enrollment.codigo_certificado)}`"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <ExternalLink class="mr-1 size-3.5" />
                                        Portal
                                    </a>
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
                                            enrollment.codigo_certificado ||
                                            'En proceso'
                                        }}
                                    </td>
                                    <td
                                        class="hidden max-w-[200px] truncate px-2 py-2.5 font-mono text-[10px] text-slate-500 lg:table-cell"
                                    >
                                        {{
                                            enrollment.hash_certificado ||
                                            'Pendiente'
                                        }}
                                    </td>
                                    <td
                                        class="px-3 py-2.5 text-right whitespace-nowrap"
                                    >
                                        <div
                                            v-if="enrollment.codigo_certificado"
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
                                                <a
                                                    :href="`/certificados?codigo=${encodeURIComponent(enrollment.codigo_certificado)}`"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    <ExternalLink
                                                        class="mr-1 size-3.5"
                                                    />
                                                    Verificar
                                                </a>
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

        <!-- MODO 2: ESTUDIO ÚNICO DE CONFIGURACIÓN Y DISEÑO -->
        <PanelConfiguracionCertificado
            v-else
            :course="course"
            :initial-config="resolvedConfig"
            :course-defaults="resolvedDefaults"
            :can-manage="canManageEnrollments"
            :sample-student="sampleStudent"
            :approved-students="approvedStudents"
            :sample-qr-svg="sampleQrSvg"
        />

        <!-- MODAL VISOR INDIVIDUAL PARA PARTICIPANTE -->
        <DialogoDiplomaCertificado
            v-if="isPreviewDialogOpen || hasOpenedPreviewDialog"
            :open="isPreviewDialogOpen"
            :certificate="activePreviewRecord"
            @update:open="isPreviewDialogOpen = $event"
        />
    </div>
</template>
