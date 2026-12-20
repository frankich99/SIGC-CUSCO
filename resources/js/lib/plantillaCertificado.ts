/**
 * Plantilla oficial de Certificados y Diplomas SIGC
 * Modos: Clásico Diplomático, Moderno Ejecutivo, Minimalista Editorial,
 * Diplomado Diagonal, Corporativo Asimétrico y Geométrico Vanguardia
 * en formato A4 Landscape (297mm × 210mm) de doble cara (Anverso y Reverso).
 */

import { escaparHtml, urlRecursoSeguro, colorHexSeguro } from '@/lib/sanitizar';
import type {
    ConfiguracionPlantillaCertificado,
    ModuloTemarioCertificado,
} from '@/types/cursos';
export type { ModuloTemarioCertificado };

export interface RegistroCertificado {
    id: number;
    curso_id?: number;
    dni: string;
    dni_enmascarado?: string | null;
    nombre_estudiante: string;
    nombre_completo?: string;
    codigo_curso: string;
    titulo_curso: string;
    institucion: string;
    horas: number;
    porcentaje_asistencia?: number | null;
    fecha_inicio: string;
    fecha_fin: string;
    rango_fechas_formal?: string;
    fecha_emision_formal?: string;
    ciudad_fecha_formal?: string;
    nombre_docente: string;
    cargo_docente?: string;
    estado: string;
    nota_final?: string | null;
    nota_final_texto?: string | null;
    nota_numerica?: string | null;
    nota_texto?: string | null;
    codigo_certificado: string;
    hash_certificado?: string | null;
    firma_valida?: boolean;
    firma_qr?: string | null;
    qr_permanente?: boolean;
    certificado_emitido_en?: string | null;
    url_verificacion: string;
    qr_svg: string;
    modulos: ModuloTemarioCertificado[];
    configuracion_plantilla?: Partial<ConfiguracionPlantillaCertificado> | null;
}

export function resolverConfiguracionCertificado(
    record: RegistroCertificado,
    origin = '',
): ConfiguracionPlantillaCertificado {
    const raw = record.configuracion_plantilla ?? {};
    const institution =
        raw.encabezado_institucion ??
        record.institucion ??
        'Municipalidad Distrital de San Jerónimo';

    return {
        etiqueta_documento: raw.etiqueta_documento || 'CERTIFICADO',
        texto_subtitulo:
            raw.texto_subtitulo ??
            'Por culminación académica satisfactoria y acreditación de competencias profesionales',
        encabezado_institucion: institution,
        subencabezado_institucion:
            raw.subencabezado_institucion ??
            'Gerencia de Desarrollo Social y Humano · Registro de Capacitaciones',
        texto_cuerpo:
            raw.texto_cuerpo ??
            'Por haber aprobado satisfactoriamente el programa de capacitación especializada:',
        texto_mencion:
            raw.texto_mencion ??
            'en cumplimiento de los estándares de acreditación y fe pública institucional.',
        ciudad_emision: raw.ciudad_emision || 'Cusco',
        fecha_emision_manual: raw.fecha_emision_manual ?? null,
        nota_pie:
            raw.nota_pie ??
            'REGISTRO OFICIAL DE FE PÚBLICA • VERIFICACIÓN PERMANENTE SHA-256',
        nombre_firmante_docente:
            raw.nombre_firmante_docente ?? record.nombre_docente,
        cargo_firmante_docente:
            raw.cargo_firmante_docente ??
            record.cargo_docente ??
            'Docente Responsable / Ponente',
        nombre_firmante_director:
            raw.nombre_firmante_director ?? 'DIRECCIÓN ACADÉMICA',
        cargo_firmante_director:
            raw.cargo_firmante_director ?? 'Coordinación General SIGC',
        color_primario: colorHexSeguro(raw.color_primario, '#1a6b8a'),
        color_acento: colorHexSeguro(raw.color_acento, '#c99c2e'),
        estilo_borde:
            raw.estilo_borde === 'moderno' ||
            raw.estilo_borde === 'minimal' ||
            raw.estilo_borde === 'diplomado' ||
            raw.estilo_borde === 'corporativo' ||
            raw.estilo_borde === 'vanguardia'
                ? raw.estilo_borde
                : 'clasico',
        clave_tema_origen: raw.clave_tema_origen ?? null,
        url_logo:
            urlRecursoSeguro(
                raw.url_logo ?? '/images/mdsj/escudo.webp',
                origin,
            ) ?? `${origin}/images/mdsj/escudo.webp`,
        url_fondo: urlRecursoSeguro(raw.url_fondo, origin),
        url_firma_docente: urlRecursoSeguro(raw.url_firma_docente, origin),
        url_firma_director: urlRecursoSeguro(raw.url_firma_director, origin),
        mostrar_logo_institucion: raw.mostrar_logo_institucion ?? true,
        mostrar_marca_agua: raw.mostrar_marca_agua ?? true,
        mostrar_sello_oro: raw.mostrar_sello_oro ?? true,
        mostrar_dni_alumno: raw.mostrar_dni_alumno ?? true,
        mostrar_horas: raw.mostrar_horas ?? true,
        mostrar_fechas: raw.mostrar_fechas ?? true,
        mostrar_nota: raw.mostrar_nota ?? true,
        mostrar_asistencia: raw.mostrar_asistencia ?? true,
        mostrar_modulos: raw.mostrar_modulos ?? true,
        mostrar_qr: raw.mostrar_qr ?? true,
        mostrar_hash: raw.mostrar_hash ?? true,
        mostrar_firma_docente: raw.mostrar_firma_docente ?? true,
        mostrar_firma_director: raw.mostrar_firma_director ?? true,
        mostrar_sellos: raw.mostrar_sellos ?? true,
        modulos:
            raw.modulos && raw.modulos.length > 0
                ? raw.modulos
                : record.modulos || [],
    };
}

export const SPANISH_MONTHS: Record<number, string> = {
    1: 'enero',
    2: 'febrero',
    3: 'marzo',
    4: 'abril',
    5: 'mayo',
    6: 'junio',
    7: 'julio',
    8: 'agosto',
    9: 'setiembre',
    10: 'octubre',
    11: 'noviembre',
    12: 'diciembre',
};

export function parseDateSafe(val?: string | null): Date | null {
    if (!val) return null;
    if (/^\d{4}-\d{2}-\d{2}/.test(val)) {
        const parts = val.split(/[-T ]/);
        return new Date(
            parseInt(parts[0], 10),
            parseInt(parts[1], 10) - 1,
            parseInt(parts[2], 10),
        );
    }
    if (/^\d{2}\/\d{2}\/\d{4}/.test(val)) {
        const parts = val.split('/');
        return new Date(
            parseInt(parts[2], 10),
            parseInt(parts[1], 10) - 1,
            parseInt(parts[0], 10),
        );
    }
    const d = new Date(val);
    return isNaN(d.getTime()) ? null : d;
}

export function formatearFechaEspanol(val?: string | null): string {
    const d = parseDateSafe(val);
    if (!d) {
        const now = new Date();
        const dd = String(now.getDate()).padStart(2, '0');
        const mm = SPANISH_MONTHS[now.getMonth() + 1] || 'octubre';
        return `${dd} de ${mm} de ${now.getFullYear()}`;
    }
    const day = String(d.getDate()).padStart(2, '0');
    const month = SPANISH_MONTHS[d.getMonth() + 1] || 'enero';
    return `${day} de ${month} de ${d.getFullYear()}`;
}

export function formatearRangoFechasEspanol(
    startVal?: string | null,
    endVal?: string | null,
): string {
    const start = parseDateSafe(startVal);
    const end = parseDateSafe(endVal);

    if (!start && !end) {
        return 'del 19 de enero al 28 de febrero de 2026';
    }
    if (start && !end) {
        return `a partir del ${formatearFechaEspanol(startVal)}`;
    }
    if (!start && end) {
        return `al ${formatearFechaEspanol(endVal)}`;
    }

    const sDay = String(start!.getDate()).padStart(2, '0');
    const eDay = String(end!.getDate()).padStart(2, '0');
    const sMonth = SPANISH_MONTHS[start!.getMonth() + 1] || '';
    const eMonth = SPANISH_MONTHS[end!.getMonth() + 1] || '';
    const sYear = start!.getFullYear();
    const eYear = end!.getFullYear();

    if (sYear === eYear) {
        if (start!.getMonth() === end!.getMonth()) {
            return `del ${sDay} al ${eDay} de ${eMonth} de ${eYear}`;
        }
        return `del ${sDay} de ${sMonth} al ${eDay} de ${eMonth} de ${eYear}`;
    }
    return `del ${sDay} de ${sMonth} de ${sYear} al ${eDay} de ${eMonth} de ${eYear}`;
}

/** Generadores vectoriales SVG con IDs aislados y color dinámico del evento */
export function buildGoldMedalSvg(
    primaryColor = '#1a6b8a',
    accentColor = '#c99c2e',
    uid = 'default',
): string {
    const p = escaparHtml(colorHexSeguro(primaryColor, '#1a6b8a'));
    const a = escaparHtml(colorHexSeguro(accentColor, '#c99c2e'));
    const gradId = `goldGrad-${escaparHtml(uid)}`;

    return `
    <svg viewBox="0 0 110 110" width="84" height="84" aria-hidden="true">
        <defs>
            <linearGradient id="${gradId}" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#fef3c7"/>
                <stop offset="45%" stop-color="${a}"/>
                <stop offset="100%" stop-color="#78350f"/>
            </linearGradient>
        </defs>
        <circle cx="55" cy="55" r="50" fill="url(#${gradId})" stroke="#92400e" stroke-width="1.5"/>
        <circle cx="55" cy="55" r="44" fill="none" stroke="#fffbeb" stroke-width="1" stroke-dasharray="2.5 2"/>
        <circle cx="55" cy="55" r="36" fill="${p}" stroke="#fef3c7" stroke-width="1.2"/>
        <path d="M55 27 L58.2 36.2 L68 36.2 L60.1 42 L63.1 51.2 L55 45.6 L46.9 51.2 L49.9 42 L42 36.2 L51.8 36.2 Z" fill="#fef08a"/>
        <text x="55" y="62.5" font-family="'Georgia', serif" font-size="6.4" font-weight="bold" fill="#ffffff" text-anchor="middle" letter-spacing="1.2">CALIDAD</text>
        <text x="55" y="70.5" font-family="'Georgia', serif" font-size="5.6" font-weight="bold" fill="#fef3c7" text-anchor="middle" letter-spacing="0.9">ACREDITADA</text>
        <text x="55" y="78" font-family="sans-serif" font-size="4.6" font-weight="700" fill="#e2e8f0" text-anchor="middle" letter-spacing="1.4">SIGC OFICIAL</text>
    </svg>`;
}

export function buildEmblemSvg(
    primaryColor = '#1a6b8a',
    accentColor = '#c99c2e',
): string {
    const p = escaparHtml(colorHexSeguro(primaryColor, '#1a6b8a'));
    const a = escaparHtml(colorHexSeguro(accentColor, '#c99c2e'));

    return `
    <svg viewBox="0 0 100 100" width="64" height="64" aria-hidden="true">
        <circle cx="50" cy="50" r="44" fill="none" stroke="${p}" stroke-width="1.5" opacity="0.5"/>
        <circle cx="50" cy="50" r="39" fill="none" stroke="${a}" stroke-width="0.9" stroke-dasharray="2 2"/>
        <path d="M25 63 C23 43, 33 26, 50 20 C67 26, 77 43, 75 63" fill="none" stroke="${p}" stroke-width="1.8" stroke-linecap="round" opacity="0.75"/>
        <circle cx="50" cy="46" r="13" fill="none" stroke="${a}" stroke-width="1.6"/>
        <path d="M39 54 Q50 50 50 56 Q50 50 61 54 L61 44 Q50 40 50 46 Q50 40 39 44 Z" fill="#ffffff" stroke="${p}" stroke-width="1.4"/>
        <text x="50" y="79" font-family="'Georgia', serif" font-size="6.2" font-weight="bold" fill="${p}" text-anchor="middle" letter-spacing="1">FE PÚBLICA</text>
    </svg>`;
}

export function buildDocenteStampSvg(
    primaryColor = '#1a6b8a',
    uid = 'default',
): string {
    const p = escaparHtml(colorHexSeguro(primaryColor, '#1a6b8a'));
    const topId = `docTop-${escaparHtml(uid)}`;
    const botId = `docBot-${escaparHtml(uid)}`;

    return `
    <svg viewBox="0 0 120 120" width="84" height="84" style="transform: rotate(-8deg); opacity: 0.72;" aria-hidden="true">
        <circle cx="60" cy="60" r="52" fill="none" stroke="${p}" stroke-width="2" stroke-dasharray="4 2"/>
        <circle cx="60" cy="60" r="45" fill="none" stroke="${p}" stroke-width="1"/>
        <path id="${topId}" d="M 19,60 A 41,41 0 0,1 101,60" fill="none"/>
        <text font-family="sans-serif" font-size="6.4" font-weight="700" fill="${p}" letter-spacing="1.4">
            <textPath href="#${topId}" startOffset="50%" text-anchor="middle">PONENTE RESPONSABLE</textPath>
        </text>
        <path id="${botId}" d="M 101,60 A 41,41 0 0,1 19,60" fill="none"/>
        <text font-family="sans-serif" font-size="5.6" font-weight="700" fill="${p}" letter-spacing="1">
            <textPath href="#${botId}" startOffset="50%" text-anchor="middle">ACREDITACIÓN ACADÉMICA</textPath>
        </text>
        <line x1="32" y1="60" x2="88" y2="60" stroke="${p}" stroke-width="0.9" opacity="0.5"/>
        <text x="60" y="64" font-family="sans-serif" font-size="6.5" font-weight="800" fill="${p}" text-anchor="middle" letter-spacing="1.4">VERIFICADO</text>
    </svg>`;
}

export function buildDireccionStampSvg(
    primaryColor = '#1a6b8a',
    uid = 'default',
): string {
    const p = escaparHtml(colorHexSeguro(primaryColor, '#1a6b8a'));
    const topId = `dirTop-${escaparHtml(uid)}`;
    const botId = `dirBot-${escaparHtml(uid)}`;

    return `
    <svg viewBox="0 0 120 120" width="84" height="84" style="transform: rotate(6deg); opacity: 0.72;" aria-hidden="true">
        <circle cx="60" cy="60" r="52" fill="none" stroke="${p}" stroke-width="2"/>
        <circle cx="60" cy="60" r="45" fill="none" stroke="${p}" stroke-width="1" stroke-dasharray="3 2"/>
        <path id="${topId}" d="M 19,60 A 41,41 0 0,1 101,60" fill="none"/>
        <text font-family="sans-serif" font-size="6.5" font-weight="700" fill="${p}" letter-spacing="1.3">
            <textPath href="#${topId}" startOffset="50%" text-anchor="middle">DIRECCIÓN ACADÉMICA</textPath>
        </text>
        <path id="${botId}" d="M 101,60 A 41,41 0 0,1 19,60" fill="none"/>
        <text font-family="sans-serif" font-size="5.6" font-weight="700" fill="${p}" letter-spacing="1">
            <textPath href="#${botId}" startOffset="50%" text-anchor="middle">V° B° REGISTRO OFICIAL</textPath>
        </text>
        <polygon points="60,44 63,51 70,51 64.5,55 66.5,62 60,57.8 53.5,62 55.5,55 50,51 57,51" fill="${p}" opacity="0.85"/>
        <text x="60" y="73" font-family="sans-serif" font-size="6.2" font-weight="800" fill="${p}" text-anchor="middle" letter-spacing="1">REGISTRADO</text>
    </svg>`;
}

export function buildCornerFlourishSvg(
    primaryColor = '#1a6b8a',
    accentColor = '#c99c2e',
): string {
    const p = escaparHtml(colorHexSeguro(primaryColor, '#1a6b8a'));
    const a = escaparHtml(colorHexSeguro(accentColor, '#c99c2e'));

    return `
    <svg viewBox="0 0 64 64" width="44" height="44" fill="none" aria-hidden="true">
        <path d="M4 4 H44 M4 4 V44" stroke="${p}" stroke-width="2.2" stroke-linecap="square"/>
        <path d="M10 10 H34 M10 10 V34" stroke="${a}" stroke-width="1.2" stroke-linecap="square"/>
        <rect x="4" y="4" width="7" height="7" fill="${a}"/>
        <circle cx="18" cy="18" r="2.2" fill="${p}"/>
    </svg>`;
}

function buildWavePathsSvg(color: string, count = 14): string {
    return Array.from({ length: count }, (_, idx) => {
        const offset = idx * 42;
        return `<path d="M 30 ${780 - offset} Q 390 ${640 - offset * 0.72}, 730 ${710 - offset * 0.85} T 1105 ${520 - offset * 0.65}" fill="none" stroke="${color}" stroke-width="0.9" opacity="0.042"/>`;
    }).join('');
}

function wrapShieldLines(text: string, maxChars = 20, maxLines = 2): string[] {
    const clean = text.trim().toUpperCase();
    if (!clean) return ['ESPECIALIZACIÓN'];
    const words = clean.split(/\s+/);
    const lines: string[] = [];
    let current = '';

    for (const word of words) {
        const candidate = current ? `${current} ${word}` : word;
        if (candidate.length <= maxChars) {
            current = candidate;
        } else {
            if (current) lines.push(current);
            current =
                word.length > maxChars
                    ? word.slice(0, maxChars - 1) + '…'
                    : word;
            if (lines.length === maxLines) break;
        }
    }
    if (current && lines.length < maxLines) {
        lines.push(current);
    }
    return lines.slice(0, maxLines);
}

/**
 * Marco arquitectónico diagonal con escuadras L opuestas y guilloché sutil (Estilo Diplomado Diagonal).
 */
export function buildDiplomadoFrameSvg(
    primaryColor = '#067d3b',
    accentColor = '#f3a61e',
    uid = 'default',
    showTexture = true,
): string {
    const p = escaparHtml(colorHexSeguro(primaryColor, '#067d3b'));
    const a = escaparHtml(colorHexSeguro(accentColor, '#f3a61e'));
    const clipId = `dipClip-${escaparHtml(uid)}`;
    const wavePaths = showTexture ? buildWavePathsSvg(p) : '';

    return `
    <svg viewBox="0 0 1123 794" width="100%" height="100%" preserveAspectRatio="none" aria-hidden="true" style="display:block;">
        <defs>
            <clipPath id="${clipId}">
                <rect x="44" y="44" width="1035" height="706"/>
            </clipPath>
        </defs>
        <rect width="1123" height="794" fill="#ffffff"/>
        <!-- Franja diagonal superior izquierda -->
        <polygon points="0,0 540,0 0,290" fill="${p}"/>
        <polygon points="564,0 600,0 0,322 0,303" fill="${a}"/>
        <!-- Franja diagonal inferior derecha -->
        <polygon points="1123,794 583,794 1123,504" fill="${p}"/>
        <polygon points="559,794 523,794 1123,472 1123,491" fill="${a}"/>
        <!-- Lienzo interior limpio + ondas de seguridad -->
        <rect x="44" y="44" width="1035" height="706" fill="#ffffff" stroke="rgba(15,23,42,0.06)" stroke-width="1"/>
        <g clip-path="url(#${clipId})">${wavePaths}</g>
        <!-- Escuadras L opuestas -->
        <path d="M 885 30 H 1093 V 192" fill="none" stroke="${a}" stroke-width="6" stroke-linecap="square"/>
        <path d="M 30 602 V 764 H 238" fill="none" stroke="${a}" stroke-width="6" stroke-linecap="square"/>
    </svg>`;
}

/**
 * Marco asimétrico de dos columnas con franja lateral tintada y ondas (Estilo Corporativo Asimétrico).
 */
export function buildCorporativoFrameSvg(
    primaryColor = '#1e3a8a',
    accentColor = '#d97706',
    uid = 'default',
    showTexture = true,
    showBottomRule = true,
): string {
    const p = escaparHtml(colorHexSeguro(primaryColor, '#1e3a8a'));
    const a = escaparHtml(colorHexSeguro(accentColor, '#d97706'));
    const clipId = `corpClip-${escaparHtml(uid)}`;
    const gradId = `corpGrad-${escaparHtml(uid)}`;
    const wavePaths = showTexture ? buildWavePathsSvg(p) : '';
    const bottomRule = showBottomRule
        ? `<path d="M 38 738 H 260" fill="none" stroke="${a}" stroke-width="2" stroke-opacity="0.45"/>`
        : '';

    return `
    <svg viewBox="0 0 1123 794" width="100%" height="100%" preserveAspectRatio="none" aria-hidden="true" style="display:block;">
        <defs>
            <linearGradient id="${gradId}" x1="0%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stop-color="${p}" stop-opacity="0.06"/>
                <stop offset="55%" stop-color="${p}" stop-opacity="0.13"/>
                <stop offset="100%" stop-color="${p}" stop-opacity="0.18"/>
            </linearGradient>
            <clipPath id="${clipId}">
                <rect x="24" y="24" width="814" height="746" rx="14"/>
            </clipPath>
        </defs>
        <rect width="1123" height="794" fill="#ffffff"/>
        <rect x="838" y="0" width="285" height="794" fill="url(#${gradId})"/>
        <g clip-path="url(#${clipId})">${wavePaths}</g>
        <line x1="838" y1="24" x2="838" y2="770" stroke="${p}" stroke-opacity="0.16" stroke-width="1"/>
        <rect x="24" y="24" width="1075" height="746" rx="14" fill="none" stroke="${p}" stroke-opacity="0.35" stroke-width="1.2"/>
        ${bottomRule}
    </svg>`;
}

/**
 * Escudo heráldico institucional para la franja derecha (Estilo Corporativo Asimétrico).
 */
export function buildCorporativoShieldSvg(
    primaryColor = '#1e3a8a',
    accentColor = '#d97706',
    courseTitle = 'Especialización Profesional',
    docLabel = 'PROGRAMA DE ESPECIALIZACIÓN',
    uid = 'default',
): string {
    const p = escaparHtml(colorHexSeguro(primaryColor, '#1e3a8a'));
    const a = escaparHtml(colorHexSeguro(accentColor, '#d97706'));
    const gradId = `shieldGrad-${escaparHtml(uid)}`;
    const titleLines = wrapShieldLines(courseTitle, 16, 2);
    const topCaption = escaparHtml(
        (docLabel || 'ESPECIALIZACIÓN').slice(0, 24).toUpperCase(),
    );

    const titleTextHtml = titleLines
        .map(
            (line, i) =>
                `<text x="105" y="${156 + i * 14}" font-family="'Instrument Sans', sans-serif" font-size="9.2" font-weight="800" fill="#ffffff" text-anchor="middle" letter-spacing="0.3">${escaparHtml(line)}</text>`,
        )
        .join('');

    return `
    <svg viewBox="0 0 210 245" width="176" height="206" aria-hidden="true">
        <defs>
            <linearGradient id="${gradId}" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="${p}"/>
                <stop offset="100%" stop-color="#0f172a"/>
            </linearGradient>
        </defs>
        <!-- Sombra y doble contorno del escudo -->
        <path d="M 18 22 Q 105 8, 192 22 L 192 128 Q 192 198, 105 232 Q 18 198, 18 128 Z" fill="#e2e8f0"/>
        <path d="M 22 25 Q 105 12, 188 25 L 188 127 Q 188 194, 105 227 Q 22 194, 22 127 Z" fill="url(#${gradId})" stroke="#ffffff" stroke-width="2.5"/>
        <path d="M 30 33 Q 105 21, 180 33 L 180 125 Q 180 185, 105 216 Q 30 185, 30 125 Z" fill="none" stroke="#ffffff" stroke-opacity="0.45" stroke-width="1"/>
        <!-- Etiqueta superior -->
        <text x="105" y="54" font-family="'Instrument Sans', sans-serif" font-size="8.2" font-weight="800" fill="#e0f2fe" text-anchor="middle" letter-spacing="1.2">${topCaption}</text>
        <line x1="56" y1="62" x2="154" y2="62" stroke="${a}" stroke-width="1.6" stroke-linecap="round"/>
        <!-- Emblema central académico estilizado -->
        <rect x="76" y="74" width="58" height="44" rx="10" fill="#ffffff" fill-opacity="0.14" stroke="${a}" stroke-width="1.5"/>
        <path d="M 88 92 L 105 84 L 122 92 L 105 100 Z" fill="${a}"/>
        <path d="M 94 96 V 106 Q 105 112, 116 106 V 96" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round"/>
        <circle cx="122" cy="100" r="2.2" fill="#fef08a"/>
        <!-- Nombre del curso -->
        ${titleTextHtml}
        <!-- 3 Estrellas de acreditación -->
        <polygon points="75,187 77.5,193 84,193 78.8,196.8 80.7,203 75,199.2 69.3,203 71.2,196.8 66,193 72.5,193" fill="${a}"/>
        <polygon points="105,183 108,190 115.5,190 109.5,194.2 111.7,201.2 105,197 98.3,201.2 100.5,194.2 94.5,190 102,190" fill="#ffffff"/>
        <polygon points="135,187 137.5,193 144,193 138.8,196.8 140.7,203 135,199.2 129.3,203 131.2,196.8 126,193 132.5,193" fill="${a}"/>
    </svg>`;
}

/**
 * Marco geométrico facetado con franja superior degradada y filetes dorados (Estilo Vanguardia).
 */
export function buildVanguardiaFrameSvg(
    primaryColor = '#0284c7',
    accentColor = '#c99c2e',
    uid = 'default',
    showTexture = true,
): string {
    const p = escaparHtml(colorHexSeguro(primaryColor, '#0284c7'));
    const a = escaparHtml(colorHexSeguro(accentColor, '#c99c2e'));
    const gradId = `vangGrad-${escaparHtml(uid)}`;
    const clipId = `vangClip-${escaparHtml(uid)}`;
    const wavePaths = showTexture ? buildWavePathsSvg(p, 12) : '';

    return `
    <svg viewBox="0 0 1123 794" width="100%" height="100%" preserveAspectRatio="none" aria-hidden="true" style="display:block;">
        <defs>
            <linearGradient id="${gradId}" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="${p}"/>
                <stop offset="68%" stop-color="${p}"/>
                <stop offset="100%" stop-color="#0b1c36"/>
            </linearGradient>
            <clipPath id="${clipId}">
                <rect x="46" y="32" width="1031" height="736"/>
            </clipPath>
        </defs>
        <rect width="1123" height="794" fill="#ffffff"/>
        <g clip-path="url(#${clipId})">${wavePaths}</g>
        <!-- Banda superior horizontal -->
        <rect x="0" y="0" width="1123" height="27" fill="url(#${gradId})"/>
        <rect x="0" y="27" width="1123" height="4" fill="#0f172a"/>
        <!-- Filetes dorados verticales izquierdo y derecho -->
        <line x1="46" y1="31" x2="46" y2="578" stroke="${a}" stroke-width="1.6"/>
        <line x1="1077" y1="215" x2="1077" y2="768" stroke="${a}" stroke-width="1.6"/>
        <!-- Polígonos facetados esquina superior derecha -->
        <polygon points="884,0 1123,0 1123,268" fill="#0b1c36"/>
        <polygon points="920,0 1123,0 1123,216 984,60" fill="${p}" fill-opacity="0.92"/>
        <polygon points="944,0 957,0 1123,184 1123,197" fill="${a}" opacity="0.9"/>
        <line x1="874" y1="0" x2="1123" y2="276" stroke="${a}" stroke-width="2"/>
        <!-- Polígonos facetados esquina inferior izquierda -->
        <polygon points="0,526 239,794 0,794" fill="#0b1c36"/>
        <polygon points="0,578 203,794 0,794" fill="${p}" fill-opacity="0.92"/>
        <polygon points="0,597 182,794 169,794 0,610" fill="${a}" opacity="0.9"/>
        <line x1="0" y1="516" x2="251" y2="794" stroke="${a}" stroke-width="2"/>
    </svg>`;
}

/**
 * Medalla festoneada de 24 puntas con banda institucional central (Calidad Educativa).
 */
export function buildScallopedGoldSealSvg(
    primaryColor = '#067d3b',
    accentColor = '#f3a61e',
    uid = 'default',
): string {
    const p = escaparHtml(colorHexSeguro(primaryColor, '#067d3b'));
    const a = escaparHtml(colorHexSeguro(accentColor, '#f3a61e'));
    const gradId = `scallopGrad-${escaparHtml(uid)}`;

    const pts: string[] = [];
    const totalPoints = 48;
    for (let i = 0; i < totalPoints; i++) {
        const angle = (Math.PI * 2 * i) / totalPoints;
        const r = i % 2 === 0 ? 55 : 49.5;
        const x = (60 + r * Math.cos(angle)).toFixed(2);
        const y = (60 + r * Math.sin(angle)).toFixed(2);
        pts.push(`${x},${y}`);
    }

    return `
    <svg viewBox="0 0 120 120" width="96" height="96" aria-hidden="true">
        <defs>
            <radialGradient id="${gradId}" cx="38%" cy="32%" r="68%">
                <stop offset="0%" stop-color="#fef9c3"/>
                <stop offset="48%" stop-color="${a}"/>
                <stop offset="100%" stop-color="#854d0e"/>
            </radialGradient>
        </defs>
        <polygon points="${pts.join(' ')}" fill="url(#${gradId})" stroke="#78350f" stroke-width="1.2" stroke-linejoin="round"/>
        <circle cx="60" cy="60" r="42" fill="none" stroke="#fef3c7" stroke-width="1.1"/>
        <circle cx="60" cy="60" r="36" fill="none" stroke="#78350f" stroke-width="0.8" opacity="0.65"/>
        <text x="60" y="37.5" font-family="'Georgia', serif" font-size="5.6" font-weight="800" fill="#451a03" text-anchor="middle" letter-spacing="1.1">CERTIFICADO</text>
        <rect x="20" y="45" width="80" height="28" rx="4" fill="${p}" stroke="#fef3c7" stroke-width="1.2"/>
        <text x="60" y="57.5" font-family="'Instrument Sans', sans-serif" font-size="8.4" font-weight="900" fill="#fef08a" text-anchor="middle" letter-spacing="0.8">CALIDAD</text>
        <text x="60" y="67.5" font-family="'Instrument Sans', sans-serif" font-size="7.4" font-weight="800" fill="#ffffff" text-anchor="middle" letter-spacing="0.7">EDUCATIVA</text>
        <path d="M47 84 L51 87 L56 84 L60 88 L64 84 L69 87 L73 84" fill="none" stroke="#451a03" stroke-width="1.5" stroke-linecap="round"/>
    </svg>`;
}

export const CORNER_RIBBON_SVG = (_corner?: 'tl' | 'tr' | 'bl' | 'br') => '';
export const GOLD_MEDAL_SVG = buildGoldMedalSvg('#1a6b8a', '#c99c2e', 'static');
export const EMBLEM_SVG = buildEmblemSvg('#1a6b8a', '#c99c2e');
export const DOCENTE_STAMP_SVG = buildDocenteStampSvg('#1a6b8a', 'static');
export const DIRECCION_STAMP_SVG = buildDireccionStampSvg('#1a6b8a', 'static');

/**
 * Genera el documento HTML completo de 2 páginas (Anverso y Reverso) para impresión o guardado como PDF
 */
export function generarHtmlCertificadoOficial(
    record: RegistroCertificado,
): string {
    const origin = typeof window !== 'undefined' ? window.location.origin : '';
    const cfg = resolverConfiguracionCertificado(record, origin);
    const primaryColor = escaparHtml(cfg.color_primario);
    const accentColor = escaparHtml(cfg.color_acento);
    const mode = cfg.estilo_borde;

    const verificationUrl = escaparHtml(
        record.url_verificacion ||
            `${origin}/certificados/verificar/${encodeURIComponent(record.codigo_certificado)}${record.firma_qr ? `?sig=${encodeURIComponent(record.firma_qr)}` : ''}`,
    );

    const parsedGrade =
        record.nota_final !== null && record.nota_final !== undefined
            ? parseFloat(record.nota_final)
            : Number.NaN;
    const hasPublicGrade = cfg.mostrar_nota && Number.isFinite(parsedGrade);
    const gradeHonor =
        hasPublicGrade && parsedGrade >= 18
            ? 'Excelencia Académica'
            : 'Aprobado';

    const hasAttendance =
        cfg.mostrar_asistencia &&
        record.porcentaje_asistencia !== null &&
        record.porcentaje_asistencia !== undefined;

    const safeDocLabel = escaparHtml(cfg.etiqueta_documento);
    const safeSubtitle = escaparHtml(cfg.texto_subtitulo);
    const safeInstitution = escaparHtml(cfg.encabezado_institucion);
    const safeSubheader = escaparHtml(cfg.subencabezado_institucion);
    const safeBodyText = escaparHtml(cfg.texto_cuerpo);
    const safeHonorsText = escaparHtml(cfg.texto_mencion);
    const safeFooterNote = escaparHtml(cfg.nota_pie);

    const safeStudentName = escaparHtml(record.nombre_estudiante);
    const safeDni = escaparHtml(record.dni);
    const safeCourseTitle = escaparHtml(record.titulo_curso);
    const safeCourseCode = escaparHtml(record.codigo_curso);
    const safeHours = escaparHtml(record.horas);
    const safeCertCode = escaparHtml(record.codigo_certificado);
    const safeCertHash = escaparHtml(
        record.hash_certificado || 'SHA-256 INMUTABLE',
    );
    const safeInstructorName = escaparHtml(cfg.nombre_firmante_docente);
    const safeInstructorTitle = escaparHtml(cfg.cargo_firmante_docente);
    const safeDirectorName = escaparHtml(cfg.nombre_firmante_director);
    const safeDirectorTitle = escaparHtml(cfg.cargo_firmante_director);

    const safeGradeDisplay = hasPublicGrade
        ? `${escaparHtml(record.nota_final)} / 20.00`
        : 'Reservada';
    const safeGradeNumberOnly = hasPublicGrade
        ? escaparHtml(record.nota_final)
        : '—';
    const safeGradeText = escaparHtml(
        cfg.mostrar_nota ? record.nota_final_texto || gradeHonor : gradeHonor,
    );
    const safeStatusLabel = escaparHtml(
        record.estado === 'aprobado' ? 'APROBADO' : record.estado.toUpperCase(),
    );

    const dateRangeProse = escaparHtml(
        record.rango_fechas_formal ||
            formatearRangoFechasEspanol(record.fecha_inicio, record.fecha_fin),
    );
    const rawIssuedDate = cfg.fecha_emision_manual
        ? formatearFechaEspanol(cfg.fecha_emision_manual)
        : record.fecha_emision_formal ||
          formatearFechaEspanol(
              record.certificado_emitido_en || record.fecha_fin,
          );
    const issuedDateProse = escaparHtml(rawIssuedDate);
    const cityIssuedProse = escaparHtml(
        record.ciudad_fecha_formal ||
            `${cfg.ciudad_emision || 'Cusco'}, ${rawIssuedDate}`,
    );

    const safeLogoUrl = escaparHtml(
        cfg.url_logo || `${origin}/images/mdsj/escudo.webp`,
    );
    const safeCustomBgUrl = cfg.url_fondo ? escaparHtml(cfg.url_fondo) : null;
    const safeInstrSignUrl = cfg.url_firma_docente
        ? escaparHtml(cfg.url_firma_docente)
        : null;
    const safeDirSignUrl = cfg.url_firma_director
        ? escaparHtml(cfg.url_firma_director)
        : null;

    const cornerSvg = buildCornerFlourishSvg(
        cfg.color_primario,
        cfg.color_acento,
    );
    const diplomadoFrameFront = buildDiplomadoFrameSvg(
        cfg.color_primario,
        cfg.color_acento,
        'print-front',
        cfg.mostrar_marca_agua,
    );
    const diplomadoFrameBack = buildDiplomadoFrameSvg(
        cfg.color_primario,
        cfg.color_acento,
        'print-back',
        cfg.mostrar_marca_agua,
    );
    const corporativoFrameFront = buildCorporativoFrameSvg(
        cfg.color_primario,
        cfg.color_acento,
        'print-corp-f',
        cfg.mostrar_marca_agua,
    );
    const corporativoFrameBack = buildCorporativoFrameSvg(
        cfg.color_primario,
        cfg.color_acento,
        'print-corp-b',
        cfg.mostrar_marca_agua,
        false,
    );
    const vanguardiaFrameFront = buildVanguardiaFrameSvg(
        cfg.color_primario,
        cfg.color_acento,
        'print-vang-f',
        cfg.mostrar_marca_agua,
    );
    const vanguardiaFrameBack = buildVanguardiaFrameSvg(
        cfg.color_primario,
        cfg.color_acento,
        'print-vang-b',
        cfg.mostrar_marca_agua,
    );
    const corporativoShieldSvg = buildCorporativoShieldSvg(
        cfg.color_primario,
        cfg.color_acento,
        record.titulo_curso,
        cfg.etiqueta_documento,
        'print-shield',
    );
    const goldMedal =
        mode === 'diplomado'
            ? buildScallopedGoldSealSvg(
                  cfg.color_primario,
                  cfg.color_acento,
                  'print',
              )
            : buildGoldMedalSvg(cfg.color_primario, cfg.color_acento, 'print');
    const centerEmblem = buildEmblemSvg(cfg.color_primario, cfg.color_acento);
    const docenteStamp = buildDocenteStampSvg(cfg.color_primario, 'print');
    const direccionStamp = buildDireccionStampSvg(cfg.color_primario, 'print');

    const getFrameHtml = (isBack = false): string => {
        if (mode === 'diplomado') {
            return `<div class="svg-full-frame">${isBack ? diplomadoFrameBack : diplomadoFrameFront}</div>`;
        }
        if (mode === 'corporativo') {
            return `<div class="svg-full-frame">${isBack ? corporativoFrameBack : corporativoFrameFront}</div>`;
        }
        if (mode === 'vanguardia') {
            return `<div class="svg-full-frame">${isBack ? vanguardiaFrameBack : vanguardiaFrameFront}</div>`;
        }
        if (mode === 'moderno') {
            return `<div class="modern-spine"></div><div class="modern-spine-accent"></div><div class="frame-modern-perimeter"></div>`;
        }
        if (mode === 'minimal') {
            return `<div class="frame-minimal"></div>`;
        }
        return `<div class="frame-classic-outer"></div>
                 <div class="frame-classic-inner"></div>
                 <div class="corner corner-tl">${cornerSvg}</div>
                 <div class="corner corner-tr">${cornerSvg}</div>
                 <div class="corner corner-bl">${cornerSvg}</div>
                 <div class="corner corner-br">${cornerSvg}</div>`;
    };

    const usesSvgFrame =
        mode === 'diplomado' || mode === 'corporativo' || mode === 'vanguardia';

    const watermarkHtml = cfg.mostrar_marca_agua
        ? safeCustomBgUrl
            ? `<img class="watermark-cover" src="${safeCustomBgUrl}" alt="Fondo del Certificado" />`
            : usesSvgFrame
              ? ''
              : `<img class="watermark" src="${safeLogoUrl}" alt="Marca de Agua" />`
        : '';

    const dniHtml = cfg.mostrar_dni_alumno
        ? `<div class="student-dni-line">DOCUMENTO NACIONAL DE IDENTIDAD N° ${safeDni}</div>`
        : '';

    const detailsParts: string[] = [];
    if (cfg.mostrar_fechas) {
        detailsParts.push(`Desarrollado <strong>${dateRangeProse}</strong>`);
    }
    if (cfg.mostrar_horas) {
        detailsParts.push(
            `con una duración lectiva de <strong>${safeHours} HORAS ACADÉMICAS</strong>`,
        );
    }
    if (safeHonorsText) {
        detailsParts.push(safeHonorsText);
    }

    const metricSegments: string[] = [];
    if (hasPublicGrade) {
        metricSegments.push(
            `<span>Calificación: <strong>${safeGradeDisplay}</strong> (${safeGradeText})</span>`,
        );
    }
    if (hasAttendance) {
        metricSegments.push(
            `<span>Asistencia Acreditada: <strong>${escaparHtml(record.porcentaje_asistencia)}%</strong></span>`,
        );
    }
    const metricBarHtml =
        metricSegments.length > 0
            ? `<div class="metrics-strip">${metricSegments.join('<span class="sep">|</span>')}</div>`
            : '';

    const buildSignColumnHtml = (
        name: string,
        title: string,
        sigUrl: string | null,
        stampHtml: string,
        altLabel: string,
    ): string => {
        if (mode === 'diplomado' || mode === 'corporativo') {
            return `
        <div class="sign-col-diplomado">
            ${cfg.mostrar_sellos ? `<div class="sign-stamp-left">${stampHtml}</div>` : ''}
            <div class="sign-col-inner">
                <div class="sign-visual-clean">
                    ${sigUrl ? `<img class="sign-img" src="${sigUrl}" alt="${altLabel}" />` : ''}
                </div>
                <div class="sign-line">
                    <div class="sign-name">${name}</div>
                    <div class="sign-role">${title}</div>
                </div>
            </div>
        </div>`;
        }
        if (mode === 'vanguardia') {
            return `
        <div class="sign-col-clean">
            <div class="sign-visual-clean">
                ${cfg.mostrar_sellos ? `<div class="sign-stamp-right">${stampHtml}</div>` : ''}
                ${sigUrl ? `<img class="sign-img" src="${sigUrl}" alt="${altLabel}" />` : ''}
            </div>
            <div class="sign-line">
                <div class="sign-name">${name}</div>
                <div class="sign-role">${title}</div>
            </div>
        </div>`;
        }
        return `
        <div class="sign-col">
            <div class="sign-visual">
                ${cfg.mostrar_sellos ? `<div class="sign-stamp">${stampHtml}</div>` : ''}
                ${sigUrl ? `<img class="sign-img" src="${sigUrl}" alt="${altLabel}" />` : ''}
            </div>
            <div class="sign-line">
                <div class="sign-name">${name}</div>
                <div class="sign-role">${title}</div>
            </div>
        </div>`;
    };

    const instructorColHtml = cfg.mostrar_firma_docente
        ? buildSignColumnHtml(
              safeInstructorName,
              safeInstructorTitle,
              safeInstrSignUrl,
              docenteStamp,
              'Firma Ponente',
          )
        : '';

    const emblemColHtml =
        cfg.mostrar_sello_oro &&
        cfg.mostrar_firma_docente &&
        cfg.mostrar_firma_director &&
        !usesSvgFrame
            ? `<div class="sign-emblem">${centerEmblem}</div>`
            : '';

    const directorColHtml = cfg.mostrar_firma_director
        ? buildSignColumnHtml(
              safeDirectorName,
              safeDirectorTitle,
              safeDirSignUrl,
              direccionStamp,
              'Firma Dirección',
          )
        : '';

    const frontHeaderHtml =
        mode === 'moderno'
            ? `
        <div class="header-modern">
            <div class="header-modern-brand">
                ${cfg.mostrar_logo_institucion ? `<img src="${safeLogoUrl}" class="header-logo-img" alt="Logo" />` : ''}
                <div>
                    <div class="inst-title-modern">${safeInstitution}</div>
                    ${safeSubheader ? `<div class="inst-sub-modern">${safeSubheader}</div>` : ''}
                </div>
            </div>
            ${cfg.mostrar_sello_oro ? `<div class="header-seal-box">${goldMedal}</div>` : ''}
        </div>`
            : mode === 'diplomado'
              ? `
        <div class="header-diplomado">
            <div class="header-dip-brand">
                ${cfg.mostrar_logo_institucion ? `<img src="${safeLogoUrl}" class="header-logo-dip" alt="Logo" />` : ''}
                <div class="header-dip-inst">
                    <div class="inst-title-dip">${safeInstitution}</div>
                    ${safeSubheader ? `<div class="inst-sub-dip">${safeSubheader}</div>` : ''}
                </div>
            </div>
            <div class="header-dip-code">
                <span class="dip-code-label">REGISTRO OFICIAL</span>
                <span class="dip-code-value">${safeCertCode}</span>
            </div>
        </div>`
              : `
        <div class="header-classic">
            <div class="header-slot">${cfg.mostrar_logo_institucion ? `<img src="${safeLogoUrl}" class="header-logo-img" alt="Logo" />` : ''}</div>
            <div class="header-center">
                <div class="inst-title">${safeInstitution}</div>
                ${safeSubheader ? `<div class="inst-sub">${safeSubheader}</div>` : ''}
            </div>
            <div class="header-slot">${cfg.mostrar_sello_oro ? goldMedal : ''}</div>
        </div>`;

    const modulesList = cfg.modulos || [];
    const denseModules = modulesList.length > 5;
    const ultraDenseModules = modulesList.length > 10;
    const midModIdx = Math.ceil(modulesList.length / 2);
    const leftModCol = modulesList.slice(0, midModIdx);
    const rightModCol = modulesList.slice(midModIdx);

    const renderDiplomadoModList = (
        mods: ModuloTemarioCertificado[],
        startIndex: number,
    ): string =>
        mods
            .map(
                (m, i) => `
            <div class="dip-mod-item ${ultraDenseModules ? 'dip-mod-compact' : ''}">
                <div class="dip-mod-num-row">
                    <span class="dip-bullet">■</span>
                    <span class="dip-mod-num">${escaparHtml(m.numero || `MÓDULO ${startIndex + i + 1}`)}</span>
                    ${cfg.mostrar_horas && m.horas ? `<span class="dip-mod-hrs">(${escaparHtml(m.horas)})</span>` : ''}
                </div>
                <div class="dip-mod-title">${escaparHtml(m.titulo)}</div>
                ${m.temas ? `<div class="dip-mod-topics">${escaparHtml(m.temas)}</div>` : ''}
            </div>`,
            )
            .join('');

    const diplomadoModulesHtml = cfg.mostrar_modulos
        ? modulesList.length > 0
            ? `<div class="dip-modules-wrap">
                    <div class="dip-modules-heading">CONTENIDO TEMÁTICO DESARROLLADO</div>
                    <div class="dip-modules-grid">
                        <div class="dip-mod-col">${renderDiplomadoModList(leftModCol, 0)}</div>
                        <div class="dip-mod-col">${renderDiplomadoModList(rightModCol, midModIdx)}</div>
                    </div>
               </div>`
            : `<div class="dip-mod-empty">Programa académico desarrollado y evaluado conforme al plan institucional vigente.</div>`
        : '';

    const modulesRowsHtml =
        modulesList.length > 0
            ? modulesList
                  .map(
                      (m, idx) => `
                    <tr>
                        <td class="col-num">${escaparHtml(m.numero || `M${idx + 1}`)}</td>
                        <td class="col-title">
                            <div class="mod-name">${escaparHtml(m.titulo)}</div>
                            <div class="mod-topics">${escaparHtml(m.temas)}</div>
                        </td>
                        <td class="col-hours">${escaparHtml(m.horas || '8 hrs.')}</td>
                    </tr>`,
                  )
                  .join('')
            : `<tr><td colspan="3" class="mod-empty">Programa académico desarrollado y evaluado conforme al plan institucional vigente.</td></tr>`;

    const modulesBlockHtml = cfg.mostrar_modulos
        ? `
        <div class="syllabus-panel">
            <div class="section-heading">
                <span>ESTRUCTURA CURRICULAR Y TEMARIO</span>
                ${cfg.mostrar_horas ? `<span class="heading-meta">${safeHours} Horas Lectivas</span>` : ''}
            </div>
            <table class="syllabus-table ${denseModules ? 'syllabus-dense' : ''}">
                <thead>
                    <tr>
                        <th style="width: 78px;">Unidad</th>
                        <th>Competencias y Contenido</th>
                        <th style="width: 68px; text-align: right;">Carga</th>
                    </tr>
                </thead>
                <tbody>
                    ${modulesRowsHtml}
                </tbody>
            </table>
        </div>`
        : '';

    const backGradeBoxHtml =
        hasPublicGrade || hasAttendance
            ? `
        <div class="record-box">
            <div class="record-box-top">
                <span class="record-label">ACREDITACIÓN ACADÉMICA</span>
                <span class="record-status">${safeStatusLabel}</span>
            </div>
            <div class="record-metrics">
                ${
                    hasPublicGrade
                        ? `<div><div class="record-value">${safeGradeNumberOnly} <span class="record-scale">/ 20.00</span></div><div class="record-sub">${safeGradeText}</div></div>`
                        : `<div><div class="record-value">${escaparHtml(record.porcentaje_asistencia)}%</div><div class="record-sub">Asistencia Acreditada</div></div>`
                }
                ${
                    hasPublicGrade && hasAttendance
                        ? `<div class="record-att"><span>Asistencia</span><strong>${escaparHtml(record.porcentaje_asistencia)}%</strong></div>`
                        : ''
                }
            </div>
        </div>`
            : '';

    const qrBlockHtml = cfg.mostrar_qr
        ? `
        <div class="qr-card">
            <div class="qr-box">
                ${record.qr_svg || '<svg viewBox="0 0 100 100"><rect width="100" height="100" fill="#e2e8f0"/></svg>'}
            </div>
            <div class="qr-meta">
                <div class="qr-heading">ESCANEE PARA VERIFICAR AUTENTICIDAD</div>
                <p class="qr-copy">Código QR permanente (sin caducidad) vinculado al registro oficial.</p>
                <div class="qr-url">${verificationUrl}</div>
                <div class="qr-code-line">Registro: <strong>${safeCertCode}</strong>${cfg.mostrar_dni_alumno ? ` · DNI: <strong>${safeDni}</strong>` : ''}</div>
            </div>
        </div>`
        : '';

    const hashFooterHtml = cfg.mostrar_hash
        ? `
        <div class="crypto-footer">
            <div>
                <span class="crypto-label">HUELLA CRIPTOGRÁFICA HMAC-SHA-256:</span>
                <span class="crypto-hash">${safeCertHash}</span>
            </div>
            <div class="crypto-date">ACTA: <strong>${issuedDateProse}</strong></div>
        </div>`
        : `
        <div class="crypto-footer">
            <div><strong>${safeFooterNote}</strong></div>
            <div class="crypto-date">REGISTRO: <strong>${issuedDateProse}</strong></div>
        </div>`;

    const cspNonce =
        typeof document !== 'undefined'
            ? (document.querySelector<HTMLMetaElement>('meta[name="csp-nonce"]')
                  ?.content ?? '')
            : '';
    const nonceAttr = cspNonce ? ` nonce="${escaparHtml(cspNonce)}"` : '';

    return `<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>${safeDocLabel} - ${safeCourseTitle} - ${safeStudentName}</title>
    <style${nonceAttr}>
        :root {
            --cert-primary: ${primaryColor};
            --cert-accent: ${accentColor};
            --cert-ink: #0f172a;
            --cert-muted: #475569;
        }
        @page { size: A4 landscape; margin: 0; }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: 'Instrument Sans', 'Inter', 'Segoe UI', system-ui, sans-serif;
            background: #e2e8f0;
            color: var(--cert-ink);
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px 0;
        }
        .page-sheet {
            width: 297mm;
            height: 210mm;
            position: relative;
            overflow: hidden;
            box-shadow: 0 14px 36px rgba(15, 23, 42, 0.16);
            page-break-after: always;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: ${mode === 'clasico' ? '#fffdf7' : mode === 'minimal' ? '#fcfcfd' : '#ffffff'};
            padding: ${mode === 'moderno' ? '12mm 15mm 10mm 22mm' : mode === 'diplomado' ? '15.5mm 19mm 14mm 19mm' : mode === 'corporativo' ? '11mm 11mm 10mm 14mm' : mode === 'vanguardia' ? '13mm 19mm 9mm 19mm' : '12mm 16mm 10mm 16mm'};
        }
        .page-sheet:last-child { page-break-after: auto; margin-top: 24px; }
        @media print {
            body { background: none !important; padding: 0 !important; }
            .page-sheet { box-shadow: none !important; margin: 0 !important; }
            .page-sheet:last-child { margin-top: 0 !important; }
        }
        /* Marcos según modo */
        .frame-classic-outer {
            position: absolute; inset: 5.5mm;
            border: 2px solid var(--cert-primary);
            pointer-events: none; z-index: 4;
        }
        .frame-classic-inner {
            position: absolute; inset: 7.5mm;
            border: 0.75px solid var(--cert-accent);
            pointer-events: none; z-index: 4;
        }
        .corner {
            position: absolute; width: 44px; height: 44px;
            pointer-events: none; z-index: 5;
        }
        .corner-tl { top: 4.8mm; left: 4.8mm; }
        .corner-tr { top: 4.8mm; right: 4.8mm; transform: scaleX(-1); }
        .corner-bl { bottom: 4.8mm; left: 4.8mm; transform: scaleY(-1); }
        .corner-br { bottom: 4.8mm; right: 4.8mm; transform: scale(-1); }
        .modern-spine {
            position: absolute; top: 0; bottom: 0; left: 0; width: 12mm;
            background: var(--cert-primary); z-index: 4; pointer-events: none;
        }
        .modern-spine-accent {
            position: absolute; top: 0; bottom: 0; left: 12mm; width: 1.8mm;
            background: var(--cert-accent); z-index: 4; pointer-events: none;
        }
        .frame-modern-perimeter {
            position: absolute; top: 5mm; right: 5mm; bottom: 5mm; left: 16mm;
            border: 1px solid rgba(15, 23, 42, 0.12);
            pointer-events: none; z-index: 4;
        }
        .frame-minimal {
            position: absolute; inset: 6.5mm;
            border: 1px solid #cbd5e1;
            pointer-events: none; z-index: 4;
        }
        .svg-full-frame {
            position: absolute; inset: 0;
            pointer-events: none; z-index: 1;
        }
        .sign-col-clean { width: 226px; text-align: center; position: relative; }
        .sign-stamp-right {
            position: absolute; right: 2px; bottom: 2px;
            pointer-events: none; z-index: 1; opacity: 0.78;
        }
        /* Corporativo Asimétrico (QR Frontal + Escudo) */
        .corp-layout {
            position: relative; z-index: 6; height: 100%;
            display: grid; grid-template-columns: 1fr 224px; gap: 28px;
        }
        .corp-left {
            display: flex; flex-direction: column; justify-content: space-between;
            text-align: center; padding-right: 4px;
        }
        .corp-header {
            display: flex; align-items: center; gap: 14px; text-align: left;
            padding-bottom: 4px; border-bottom: 1px solid #e2e8f0;
        }
        .corp-logo { max-height: 48px; max-width: 68px; object-fit: contain; }
        .corp-inst {
            font-size: 13.5px; font-weight: 800; color: var(--cert-ink);
            letter-spacing: 0.04em; text-transform: uppercase;
        }
        .corp-sub {
            font-size: 9.5px; font-weight: 600; color: var(--cert-muted);
            text-transform: uppercase; letter-spacing: 0.05em; margin-top: 1px;
        }
        .corp-title {
            font-size: 40px; font-weight: 900; color: var(--cert-primary);
            letter-spacing: 0.08em; text-transform: uppercase; line-height: 1.04;
        }
        .corp-certifies { font-size: 12px; color: #334155; font-weight: 600; margin-top: 4px; }
        .corp-student {
            font-size: 25px; font-weight: 900; color: #020617;
            text-transform: uppercase; letter-spacing: 0.03em; margin: 4px 0 2px 0;
        }
        .corp-course-title {
            font-size: 19px; font-weight: 900; color: #020617;
            text-transform: uppercase; margin: 5px 0; display: block;
        }
        .corp-body-desc { font-size: 12px; line-height: 1.48; color: #334155; max-width: 192mm; margin: 0 auto; }
        .corp-meta-lines {
            font-size: 11px; color: #334155; line-height: 1.5; margin-top: 4px;
        }
        .corp-meta-lines strong { color: #020617; }
        .corp-rail {
            display: flex; flex-direction: column; justify-content: space-between; align-items: center;
            text-align: center; padding: 6px 4px;
        }
        .corp-id-card {
            width: 100%; background: rgba(255, 255, 255, 0.94);
            border: 1.2px solid #334155; border-radius: 9px;
            padding: 9px 11px; text-align: left;
        }
        .corp-id-head {
            font-size: 9.5px; font-weight: 900; color: #020617; text-align: center;
            letter-spacing: 0.04em; text-transform: uppercase;
            border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; margin-bottom: 5px;
        }
        .corp-id-row { font-size: 9px; line-height: 1.38; color: #1e293b; }
        .corp-id-row strong { color: #020617; }
        .corp-shield-wrap { display: flex; align-items: center; justify-content: center; }
        .corp-qr-block { display: flex; flex-direction: column; align-items: center; gap: 4px; }
        .corp-qr-label { font-size: 9.5px; font-weight: 800; color: #0f172a; }
        .corp-qr-box {
            width: 108px; height: 108px; background: #ffffff;
            border: 1.5px solid #cbd5e1; border-radius: 6px; padding: 4px;
        }
        .corp-qr-box svg { width: 100%; height: 100%; display: block; }
        .corp-qr-url {
            font-family: 'Courier New', monospace; font-size: 6.8px; color: var(--cert-muted);
            max-width: 210px; word-break: break-all; line-height: 1.2;
        }
        /* Geométrico Vanguardia (Polígonos + QR Integrado) */
        .vang-header {
            display: grid; grid-template-columns: 110px 1fr 110px; align-items: center;
        }
        .vang-header-center { text-align: center; }
        .vang-logo-img { max-height: 48px; max-width: 110px; object-fit: contain; margin: 0 auto 3px auto; display: block; }
        .vang-inst-name { font-size: 13px; font-weight: 800; color: var(--cert-ink); text-transform: uppercase; letter-spacing: 0.04em; }
        .vang-doc-title {
            font-size: 33px; font-weight: 800; color: var(--cert-primary);
            letter-spacing: 0.01em; line-height: 1.08;
        }
        .vang-concedes { font-size: 12px; font-weight: 600; color: #334155; margin-top: 4px; }
        .vang-student {
            display: inline-block; font-size: 25px; font-weight: 800; color: #020617;
            text-transform: uppercase; letter-spacing: 0.03em;
            border-bottom: 1.8px solid var(--cert-primary); padding: 3px 34px;
        }
        .vang-course-title {
            font-size: 21px; font-weight: 800; color: var(--cert-primary);
            line-height: 1.22; max-width: 205mm; margin: 4px auto; display: block;
        }
        .vang-body { font-size: 12px; line-height: 1.5; color: #1e293b; max-width: 208mm; margin: 0 auto; }
        .vang-bottom-dock {
            display: flex; align-items: flex-end; justify-content: space-between;
            gap: 16px; padding-left: 162px; padding-right: 4px;
        }
        .vang-meta-left { text-align: left; font-size: 11px; color: #0f172a; line-height: 1.45; }
        .vang-qr-pill {
            display: flex; align-items: center; gap: 9px;
            background: #ffffff; border: 1.5px solid var(--cert-primary);
            border-radius: 7px; padding: 5px 9px; flex-shrink: 0;
        }
        .vang-qr-box { width: 68px; height: 68px; flex-shrink: 0; }
        .vang-qr-box svg { width: 100%; height: 100%; display: block; }
        .vang-qr-info { text-align: left; font-size: 8px; line-height: 1.3; color: #334155; }
        .vang-qr-title { font-size: 8.8px; font-weight: 900; color: var(--cert-primary); text-transform: uppercase; }
        .vang-qr-url {
            font-family: 'Courier New', monospace; font-size: 6.5px; color: #64748b;
            max-width: 145px; word-break: break-all; margin-top: 2px;
        }
        .header-diplomado {
            display: flex; align-items: center; justify-content: space-between;
            gap: 16px; border-bottom: 1.5px solid #e2e8f0; padding-bottom: 8px;
        }
        .header-dip-brand { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .header-logo-dip { max-height: 54px; max-width: 72px; object-fit: contain; }
        .header-dip-inst { text-align: left; }
        .inst-title-dip {
            font-size: 14.5px; font-weight: 800; color: var(--cert-ink);
            letter-spacing: 0.04em; text-transform: uppercase; line-height: 1.2;
        }
        .inst-sub-dip {
            font-size: 9.5px; font-weight: 700; color: var(--cert-primary);
            letter-spacing: 0.06em; text-transform: uppercase; margin-top: 2px;
        }
        .header-dip-code {
            text-align: right; flex-shrink: 0; border: 1px solid #cbd5e1;
            padding: 4px 10px; background: #f8fafc;
        }
        .dip-code-label {
            display: block; font-size: 7.5px; font-weight: 800;
            letter-spacing: 0.08em; color: var(--cert-muted);
        }
        .dip-code-value {
            display: block; font-family: 'Courier New', monospace;
            font-size: 10.5px; font-weight: 800; color: var(--cert-primary);
        }
        .dip-grantor {
            font-size: 11px; font-weight: 600; color: #334155;
            letter-spacing: 0.08em; text-transform: uppercase;
            margin-top: 4px;
        }
        .dip-hero-row {
            position: relative; display: flex; align-items: center; justify-content: center;
            min-height: 82px; margin: 2px 0;
        }
        .dip-hero-center { text-align: center; padding: 0 92px; }
        .dip-doc-title {
            font-family: 'Georgia', 'Times New Roman', serif;
            font-size: 46px; font-weight: 800; color: var(--cert-primary);
            letter-spacing: 0.10em; text-transform: uppercase; line-height: 1;
        }
        .dip-doc-sub {
            font-size: 10.5px; color: var(--cert-muted); margin-top: 4px; letter-spacing: 0.03em;
        }
        .dip-seal-right {
            position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
            width: 92px; height: 92px; display: flex; align-items: center; justify-content: center;
        }
        .dip-recipient-name {
            display: inline-block; font-family: 'Instrument Sans', 'Inter', sans-serif;
            font-size: 24px; font-weight: 900; color: #020617;
            letter-spacing: 0.03em; text-transform: uppercase;
            border-bottom: 2px solid #0f172a; padding: 2px 26px 4px 26px;
        }
        .dip-body {
            font-size: 12.8px; line-height: 1.5; color: #1e293b;
            max-width: 218mm; margin: 2px auto;
        }
        .dip-body strong.dip-course-highlight {
            color: #020617; font-weight: 900; text-transform: uppercase;
        }
        .dip-issue-right {
            text-align: right; font-size: 12px; font-weight: 800;
            color: #0f172a; padding-right: 16mm;
        }
        .sign-col-diplomado {
            display: flex; align-items: flex-end; gap: 10px; position: relative;
        }
        .sign-stamp-left {
            width: 78px; height: 78px; flex-shrink: 0; margin-bottom: 4px;
            pointer-events: none;
        }
        .sign-col-inner { width: 216px; text-align: center; }
        .sign-visual-clean {
            height: 46px; display: flex; align-items: flex-end; justify-content: center;
            margin-bottom: 2px;
        }
        .dip-back-layout {
            display: grid; grid-template-columns: ${cfg.mostrar_modulos ? '2.05fr 0.95fr' : '1fr'};
            gap: 22px; flex: 1; min-height: 0; align-items: stretch; margin-bottom: 6px;
        }
        .dip-modules-wrap { min-width: 0; }
        .dip-modules-heading {
            font-size: 10.5px; font-weight: 900; color: var(--cert-primary);
            letter-spacing: 0.06em; text-transform: uppercase;
            margin-bottom: ${ultraDenseModules ? '6px' : '10px'};
        }
        .dip-modules-grid {
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
            column-gap: 20px; align-items: start;
        }
        .dip-mod-col { display: flex; flex-direction: column; gap: ${ultraDenseModules ? '5px' : '10px'}; }
        .dip-mod-item { font-size: 9.8px; line-height: 1.28; color: #1e293b; }
        .dip-mod-compact { font-size: 9px; line-height: 1.22; }
        .dip-mod-num-row {
            display: flex; align-items: center; gap: 5px;
            font-weight: 800; color: var(--cert-primary);
            font-size: 10px; letter-spacing: 0.03em; text-transform: uppercase;
        }
        .dip-bullet {
            color: var(--cert-accent); font-size: 8px; line-height: 1;
        }
        .dip-mod-hrs { font-size: 8.5px; color: var(--cert-muted); font-weight: 700; }
        .dip-mod-title { padding-left: 13px; color: #0f172a; font-weight: 600; margin-top: 1px; }
        .dip-mod-topics { padding-left: 13px; color: #475569; font-size: 8.5px; margin-top: 1px; }
        .dip-mod-empty {
            border: 1px dashed #cbd5e1; padding: 18px; text-align: center;
            font-size: 10.5px; color: var(--cert-muted);
        }
        .dip-back-sidebar {
            display: flex; flex-direction: column; justify-content: space-between; gap: 10px;
            border-left: 1px solid #e2e8f0; padding-left: 18px;
        }
        .dip-docentes-title {
            font-size: 11px; font-weight: 900; color: #0f172a;
            letter-spacing: 0.06em; text-transform: uppercase; margin-bottom: 5px;
        }
        .dip-docente-row {
            display: flex; align-items: flex-start; gap: 6px;
            font-size: 10px; font-weight: 800; color: #0f172a; text-transform: uppercase;
        }
        .dip-docente-sub {
            padding-left: 14px; font-size: 8.8px; color: var(--cert-muted); margin-top: 2px;
        }
        .dip-ledger-table {
            border: 1.5px solid #0f172a; background: #ffffff; width: 100%;
        }
        .dip-ledger-status {
            text-align: center; font-size: 11px; font-weight: 900;
            letter-spacing: 0.08em; color: #020617; padding: 4px 8px;
            border-bottom: 1.5px solid #0f172a; background: #f8fafc;
        }
        .dip-ledger-row {
            display: grid; grid-template-columns: 1fr 1fr; text-align: center;
            font-size: 11.5px; font-weight: 900; color: #020617;
        }
        .dip-ledger-row > div { padding: 4px 6px; }
        .dip-ledger-row > div:first-child { border-right: 1.5px solid #0f172a; }
        .dip-ledger-att {
            border-top: 1px solid #cbd5e1; text-align: center; padding: 2.5px 6px;
            font-size: 9px; font-weight: 700; color: var(--cert-muted);
        }
        .dip-qr-wrap {
            display: flex; flex-direction: column; align-items: center; text-align: center; gap: 4px;
        }
        .dip-qr-frame {
            width: 118px; height: 118px; padding: 3px; border: 1px solid #cbd5e1; background: #ffffff;
        }
        .dip-qr-frame svg { width: 100%; height: 100%; display: block; }
        .dip-qr-code-text {
            font-size: 10.5px; font-weight: 900; color: #0f172a; letter-spacing: 0.02em;
        }
        .dip-qr-date-text { font-size: 10px; font-weight: 600; color: #334155; }
        .dip-qr-url-mini {
            font-family: 'Courier New', monospace; font-size: 7px; color: var(--cert-muted);
            max-width: 240px; word-break: break-all; line-height: 1.2;
        }
        /* Marcas de agua */
        .watermark {
            position: absolute; top: 52%; left: ${mode === 'moderno' ? '55%' : '50%'};
            transform: translate(-50%, -50%);
            width: 130mm; opacity: 0.045;
            pointer-events: none; z-index: 2;
        }
        .watermark-cover {
            position: absolute; inset: 0; width: 100%; height: 100%;
            object-fit: cover; opacity: 0.10; pointer-events: none; z-index: 2;
        }
        .cert-content {
            position: relative; z-index: 6; height: 100%;
            display: flex; flex-direction: column; justify-content: space-between;
            text-align: ${mode === 'moderno' ? 'left' : 'center'};
        }
        /* Cabecera Anverso */
        .header-classic {
            display: flex; align-items: center; justify-content: space-between;
            gap: 12px; padding-bottom: 6px;
        }
        .header-slot {
            width: 84px; height: 68px;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .header-center { flex: 1; text-align: center; padding: 0 12px; }
        .inst-title {
            font-size: 16px; font-weight: 800; color: var(--cert-ink);
            letter-spacing: 0.06em; text-transform: uppercase; line-height: 1.2;
        }
        .inst-sub {
            font-size: 10px; font-weight: 600; color: var(--cert-muted);
            letter-spacing: 0.08em; text-transform: uppercase; margin-top: 3px;
        }
        .header-modern {
            display: flex; align-items: center; justify-content: space-between;
            border-bottom: 1.5px solid #e2e8f0; padding-bottom: 8px;
        }
        .header-modern-brand { display: flex; align-items: center; gap: 14px; }
        .inst-title-modern {
            font-size: 15px; font-weight: 800; color: var(--cert-ink);
            letter-spacing: 0.03em; text-transform: uppercase;
        }
        .inst-sub-modern {
            font-size: 10.5px; font-weight: 600; color: var(--cert-primary); margin-top: 2px;
        }
        .header-logo-img { max-height: 62px; max-width: 78px; object-fit: contain; }
        .header-seal-box { width: 74px; height: 74px; display: flex; align-items: center; justify-content: center; }
        /* Título */
        .title-block { margin: ${mode === 'minimal' ? '4px 0' : '2px 0'}; }
        .doc-title {
            font-family: ${mode === 'moderno' ? "'Instrument Sans', 'Inter', sans-serif" : "'Georgia', 'Times New Roman', serif"};
            font-size: ${mode === 'moderno' ? '36px' : mode === 'minimal' ? '34px' : '38px'};
            font-weight: 900;
            color: ${mode === 'minimal' ? 'var(--cert-ink)' : 'var(--cert-primary)'};
            letter-spacing: ${mode === 'moderno' ? '-0.02em' : '0.16em'};
            text-transform: uppercase;
            line-height: 1.05;
        }
        .title-rule {
            height: 2.5px; width: ${mode === 'moderno' ? '64px' : '90px'};
            background: var(--cert-accent);
            margin: ${mode === 'moderno' ? '6px 0' : '6px auto'};
        }
        .doc-subtitle {
            font-size: 11px; color: var(--cert-muted);
            font-style: ${mode === 'moderno' ? 'normal' : 'italic'};
            letter-spacing: 0.02em;
        }
        /* Participante */
        .recipient-block { margin: 4px 0; }
        .confer-label {
            font-size: 11px; color: var(--cert-muted);
            font-style: ${mode === 'moderno' ? 'normal' : 'italic'};
            letter-spacing: 0.04em;
        }
        .student-name {
            font-family: 'Georgia', 'Times New Roman', serif;
            font-size: 26px; font-weight: 700; color: var(--cert-ink);
            text-transform: uppercase; letter-spacing: 0.04em;
            display: inline-block;
            padding: ${mode === 'moderno' ? '4px 0' : '4px 28px'};
            border-bottom: 1.8px solid ${mode === 'minimal' ? 'var(--cert-accent)' : 'var(--cert-primary)'};
            margin-top: 2px;
        }
        .student-dni-line {
            font-size: 10.5px; font-weight: 700; color: var(--cert-primary);
            letter-spacing: 0.14em; text-transform: uppercase; margin-top: 5px;
        }
        /* Cuerpo del Curso */
        .body-block {
            font-size: 12.5px; line-height: 1.5; color: #334155;
            max-width: ${mode === 'moderno' ? '100%' : '236mm'};
            margin: ${mode === 'moderno' ? '2px 0' : '2px auto'};
        }
        .course-title {
            font-family: ${mode === 'moderno' ? "'Instrument Sans', sans-serif" : "'Georgia', serif"};
            font-size: 18px; font-weight: 800; color: var(--cert-primary);
            display: block; margin: 5px 0; letter-spacing: 0.01em;
        }
        .details-line { font-size: 11.5px; color: var(--cert-muted); margin-top: 2px; }
        .metrics-strip {
            display: inline-flex; align-items: center; gap: 10px;
            margin-top: 8px; padding: 4px 14px;
            border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1;
            font-size: 11px; color: var(--cert-ink);
        }
        .metrics-strip strong { color: var(--cert-primary); font-weight: 800; }
        .metrics-strip .sep { color: var(--cert-accent); font-weight: 700; }
        /* Fecha y Lugar */
        .issue-line {
            font-size: 11px; font-weight: 600; color: var(--cert-muted);
            font-style: italic;
            text-align: ${mode === 'moderno' ? 'left' : 'right'};
            padding-right: ${mode === 'moderno' ? '0' : '12mm'};
        }
        /* Firmas */
        .signatures-row {
            display: flex; align-items: flex-end;
            justify-content: ${mode === 'moderno' ? 'flex-start' : 'space-around'};
            gap: 28px; padding: ${mode === 'moderno' ? '0' : '0 24px'};
            min-height: 76px;
        }
        .sign-col {
            width: 230px; text-align: center; position: relative;
        }
        .sign-visual {
            height: 46px; position: relative;
            display: flex; align-items: flex-end; justify-content: center;
        }
        .sign-stamp {
            position: absolute; bottom: -8px; right: 8px;
            pointer-events: none; z-index: 1;
        }
        .sign-img {
            max-height: 44px; max-width: 150px; object-fit: contain;
            position: relative; z-index: 2;
        }
        .sign-line {
            border-top: 1.2px solid #475569; padding-top: 5px;
            position: relative; z-index: 3;
        }
        .sign-name {
            font-size: 11px; font-weight: 800; color: var(--cert-ink);
            text-transform: uppercase; letter-spacing: 0.04em;
        }
        .sign-role {
            font-size: 9px; font-weight: 600; color: var(--cert-muted);
            text-transform: uppercase; letter-spacing: 0.04em; margin-top: 1px;
        }
        .sign-emblem { display: flex; align-items: center; justify-content: center; padding-bottom: 4px; }
        .front-footer {
            display: flex; justify-content: space-between; align-items: center;
            border-top: 1px solid #e2e8f0; padding-top: 6px;
            font-size: 8.8px; color: var(--cert-muted);
        }
        .mono-code { font-family: 'Courier New', monospace; font-weight: 700; color: var(--cert-primary); }
        /* Reverso */
        .back-header {
            display: flex; justify-content: space-between; align-items: flex-end;
            border-bottom: 1.8px solid var(--cert-primary);
            padding-bottom: 7px; margin-bottom: 10px; text-align: left;
            padding-right: ${mode === 'vanguardia' ? '168px' : '0'};
        }
        .back-inst {
            font-size: 9.5px; font-weight: 700; color: var(--cert-primary);
            letter-spacing: 0.08em; text-transform: uppercase;
        }
        .back-title {
            font-family: ${mode === 'moderno' ? "'Instrument Sans', sans-serif" : "'Georgia', serif"};
            font-size: 16px; font-weight: 800; color: var(--cert-ink); margin-top: 1px;
        }
        .back-course { font-size: 10.5px; color: var(--cert-muted); margin-top: 1px; }
        .back-meta-right { text-align: right; font-size: 9.5px; color: var(--cert-muted); }
        .back-grid {
            display: grid;
            grid-template-columns: ${cfg.mostrar_modulos ? (mode === 'corporativo' ? '1fr 224px' : '1.45fr 1fr') : '1fr'};
            gap: ${mode === 'corporativo' ? '28px' : '16px'}; flex: 1; text-align: left; min-height: 0; margin-bottom: 8px;
        }
        .section-heading {
            display: flex; justify-content: space-between; align-items: center;
            font-size: 10px; font-weight: 800; color: var(--cert-primary);
            letter-spacing: 0.08em; text-transform: uppercase;
            margin-bottom: 6px;
        }
        .heading-meta { color: var(--cert-muted); font-weight: 700; }
        .syllabus-table {
            width: 100%; border-collapse: collapse; border: 1px solid #cbd5e1;
            background: #ffffff;
        }
        .syllabus-table th {
            background: #f8fafc; border-bottom: 1.5px solid var(--cert-primary);
            padding: 5px 8px; font-size: 9px; font-weight: 800;
            text-transform: uppercase; color: var(--cert-ink); text-align: left;
        }
        .syllabus-table td {
            padding: 6px 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top;
        }
        .syllabus-dense td { padding: 4px 7px; }
        .col-num { font-size: 9.5px; font-weight: 800; color: var(--cert-primary); white-space: nowrap; }
        .mod-name { font-size: 10.5px; font-weight: 700; color: var(--cert-ink); line-height: 1.25; }
        .mod-topics { font-size: 8.8px; color: var(--cert-muted); line-height: 1.3; margin-top: 1px; }
        .syllabus-dense .mod-name { font-size: 9.5px; }
        .syllabus-dense .mod-topics { font-size: 8px; }
        .col-hours { font-size: 9.5px; font-weight: 700; color: var(--cert-ink); text-align: right; white-space: nowrap; }
        .mod-empty { font-size: 10px; color: var(--cert-muted); text-align: center; padding: 14px !important; }
        .back-sidebar { display: flex; flex-direction: column; justify-content: space-between; gap: 8px; }
        .record-box {
            border: 1px solid #cbd5e1; border-top: 3px solid var(--cert-primary);
            background: #f8fafc; padding: 10px 12px;
        }
        .record-box-top {
            display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;
        }
        .record-label { font-size: 9px; font-weight: 800; letter-spacing: 0.06em; color: var(--cert-muted); }
        .record-status {
            background: var(--cert-primary); color: #ffffff;
            font-size: 9px; font-weight: 800; padding: 2px 8px; letter-spacing: 0.08em;
        }
        .record-metrics { display: flex; justify-content: space-between; align-items: flex-end; gap: 10px; }
        .record-value { font-size: 22px; font-weight: 900; color: var(--cert-ink); line-height: 1; }
        .record-scale { font-size: 11px; font-weight: 600; color: var(--cert-muted); }
        .record-sub { font-size: 9.5px; font-weight: 700; color: var(--cert-primary); margin-top: 2px; }
        .record-att { text-align: right; font-size: 9.5px; color: var(--cert-muted); }
        .record-att strong { display: block; font-size: 14px; color: var(--cert-ink); }
        .signer-card {
            border: 1px solid #e2e8f0; background: #ffffff; padding: 8px 12px;
        }
        .signer-card-label { font-size: 8.5px; font-weight: 700; color: var(--cert-muted); text-transform: uppercase; letter-spacing: 0.06em; }
        .signer-card-name { font-size: 11px; font-weight: 800; color: var(--cert-ink); text-transform: uppercase; margin-top: 2px; }
        .signer-card-role { font-size: 9px; color: var(--cert-muted); }
        .qr-card {
            border: 1.5px solid var(--cert-primary); background: #ffffff;
            padding: ${mode === 'corporativo' ? '7px' : '9px'}; display: flex; align-items: center; gap: ${mode === 'corporativo' ? '8px' : '11px'};
        }
        .qr-box {
            width: ${mode === 'corporativo' ? '68px' : '86px'}; height: ${mode === 'corporativo' ? '68px' : '86px'}; flex-shrink: 0;
            border: 1px solid #e2e8f0; padding: 2px; background: #ffffff;
        }
        .qr-box svg { width: 100%; height: 100%; display: block; }
        .qr-meta { flex: 1; min-width: 0; }
        .qr-heading { font-size: 9.5px; font-weight: 800; color: var(--cert-primary); letter-spacing: 0.04em; }
        .qr-copy { font-size: 8px; color: var(--cert-muted); margin-top: 2px; line-height: 1.3; }
        .qr-url {
            font-family: 'Courier New', monospace; font-size: 7.2px; color: var(--cert-ink);
            background: #f1f5f9; padding: 3px 5px; margin: 4px 0; word-break: break-all;
        }
        .qr-code-line { font-size: 8px; color: var(--cert-muted); }
        .crypto-footer {
            border-top: 1px solid #cbd5e1; padding-top: 6px;
            padding-left: ${mode === 'vanguardia' ? '162px' : '0'};
            padding-right: ${mode === 'corporativo' ? '252px' : '0'};
            display: flex; justify-content: space-between; align-items: center; gap: 12px;
            font-size: 8px; color: var(--cert-muted); text-align: left;
        }
        .crypto-label { font-weight: 700; color: var(--cert-ink); display: block; }
        .crypto-hash { font-family: 'Courier New', monospace; font-size: 7.5px; word-break: break-all; color: var(--cert-muted); }
        .crypto-date { flex-shrink: 0; font-size: 8.5px; }
    </style>
</head>
<body>
    <div class="page-sheet">
        ${getFrameHtml(false)}
        ${watermarkHtml}

        ${
            mode === 'diplomado'
                ? `<div class="cert-content">
            ${frontHeaderHtml}

            <div class="dip-grantor">
                ${safeInstitution}, OTORGA EL PRESENTE:
            </div>

            <div class="dip-hero-row">
                <div class="dip-hero-center">
                    <div class="dip-doc-title">${safeDocLabel}</div>
                    ${safeSubtitle ? `<div class="dip-doc-sub">${safeSubtitle}</div>` : ''}
                </div>
                ${cfg.mostrar_sello_oro ? `<div class="dip-seal-right">${goldMedal}</div>` : ''}
            </div>

            <div class="recipient-block">
                <div class="dip-recipient-name">A: ${safeStudentName}</div>
                ${dniHtml}
            </div>

            <div class="dip-body">
                ${safeBodyText}
                <strong class="dip-course-highlight">“${safeCourseTitle}”</strong>${detailsParts.length > 0 ? `, ${detailsParts.join(', ')}.` : '.'}
                ${metricBarHtml}
            </div>

            <div class="dip-issue-right">${cityIssuedProse}</div>

            <div class="signatures-row">
                ${instructorColHtml}
                ${directorColHtml}
            </div>

            <div class="front-footer">
                <span>Registro: <span class="mono-code">${safeCertCode}</span></span>
                <span>Emisión: <strong>${issuedDateProse}</strong></span>
                <span>${safeFooterNote}</span>
            </div>
        </div>`
                : mode === 'corporativo'
                  ? `<div class="corp-layout">
            <div class="corp-left">
                <div class="corp-header">
                    ${cfg.mostrar_logo_institucion ? `<img src="${safeLogoUrl}" class="corp-logo" alt="Logo" />` : ''}
                    <div>
                        <div class="corp-inst">${safeInstitution}</div>
                        ${safeSubheader ? `<div class="corp-sub">${safeSubheader}</div>` : ''}
                    </div>
                </div>

                <div>
                    <div class="corp-title">${safeDocLabel}</div>
                    <div class="corp-certifies">${safeInstitution} certifica que:</div>
                </div>

                <div>
                    <div class="corp-student">${safeStudentName}</div>
                    ${safeSubtitle ? `<div class="doc-subtitle">${safeSubtitle}</div>` : ''}
                </div>

                <div class="corp-body-desc">
                    <div>${safeBodyText}</div>
                    <span class="corp-course-title">${safeCourseTitle}</span>
                    ${detailsParts.length > 0 ? `<div>${detailsParts.join(', ')}.</div>` : ''}
                    ${metricBarHtml}
                    <div class="corp-meta-lines">
                        <div>Código del certificado: <strong>${safeCertCode}</strong></div>
                        <div>Fecha de emisión: <strong>${issuedDateProse}</strong></div>
                    </div>
                </div>

                <div class="signatures-row">
                    ${instructorColHtml}
                    ${directorColHtml}
                </div>

                <div class="front-footer">
                    <span>${safeFooterNote}</span>
                </div>
            </div>

            <div class="corp-rail">
                <div class="corp-id-card">
                    <div class="corp-id-head">IDENTIFICACIÓN DEL TITULAR</div>
                    <div class="corp-id-row"><strong>NOMBRE:</strong> ${safeStudentName}</div>
                    ${cfg.mostrar_dni_alumno ? `<div class="corp-id-row"><strong>DNI:</strong> ${safeDni}</div>` : ''}
                    ${hasPublicGrade ? `<div class="corp-id-row"><strong>NOTA:</strong> ${safeGradeDisplay}</div>` : ''}
                </div>

                ${cfg.mostrar_sello_oro ? `<div class="corp-shield-wrap">${corporativoShieldSvg}</div>` : '<div></div>'}

                ${
                    cfg.mostrar_qr
                        ? `<div class="corp-qr-block">
                        <div class="corp-qr-label">Verificable en:</div>
                        <div class="corp-qr-box">
                            ${record.qr_svg || '<svg viewBox="0 0 100 100"><rect width="100" height="100" fill="#e2e8f0"/></svg>'}
                        </div>
                        <div class="corp-qr-url">${verificationUrl}</div>
                    </div>`
                        : `<div class="corp-qr-label">Registro: <strong>${safeCertCode}</strong></div>`
                }
            </div>
        </div>`
                  : mode === 'vanguardia'
                    ? `<div class="cert-content">
            <div class="vang-header">
                <div style="display:flex;justify-content:flex-start;">${cfg.mostrar_sello_oro ? goldMedal : ''}</div>
                <div class="vang-header-center">
                    ${cfg.mostrar_logo_institucion ? `<img src="${safeLogoUrl}" class="vang-logo-img" alt="Logo" />` : ''}
                    <div class="vang-inst-name">${safeInstitution}</div>
                    ${safeSubheader ? `<div class="inst-sub">${safeSubheader}</div>` : ''}
                </div>
                <div></div>
            </div>

            <div>
                <div class="vang-doc-title">${safeDocLabel}</div>
                <div class="vang-concedes">${safeInstitution} concede el presente a:</div>
            </div>

            <div>
                <div class="vang-student">${safeStudentName}</div>
                ${dniHtml}
            </div>

            <div class="vang-body">
                ${safeSubtitle ? `<div style="font-size:11.5px;color:#334155;">${safeSubtitle}</div>` : ''}
                <span class="vang-course-title">${safeCourseTitle}</span>
                <div>${safeBodyText}${detailsParts.length > 0 ? ` ${detailsParts.join(', ')}.` : ''}</div>
                ${metricBarHtml}
            </div>

            <div class="signatures-row" style="min-height:66px;">
                ${instructorColHtml}
                ${directorColHtml}
            </div>

            <div class="vang-bottom-dock">
                <div class="vang-meta-left">
                    <div><strong>${cityIssuedProse}</strong></div>
                    <div>Código: <span class="mono-code">${safeCertCode}</span></div>
                    <div style="font-size:8px;color:#64748b;">${safeFooterNote}</div>
                </div>
                ${
                    cfg.mostrar_qr
                        ? `<div class="vang-qr-pill">
                        <div class="vang-qr-box">
                            ${record.qr_svg || '<svg viewBox="0 0 100 100"><rect width="100" height="100" fill="#e2e8f0"/></svg>'}
                        </div>
                        <div class="vang-qr-info">
                            <div class="vang-qr-title">VERIFICACIÓN QR</div>
                            <div>Escanea para validar autenticidad</div>
                            <div><strong>${safeCertCode}</strong></div>
                            <div class="vang-qr-url">${verificationUrl}</div>
                        </div>
                    </div>`
                        : ''
                }
            </div>
        </div>`
                    : `<div class="cert-content">
            ${frontHeaderHtml}

            <div class="title-block">
                <div class="doc-title">${safeDocLabel}</div>
                <div class="title-rule"></div>
                ${safeSubtitle ? `<div class="doc-subtitle">${safeSubtitle}</div>` : ''}
            </div>

            <div class="recipient-block">
                <div class="confer-label">Otorgado en reconocimiento académico a:</div>
                <div class="student-name">${safeStudentName}</div>
                ${dniHtml}
            </div>

            <div class="body-block">
                ${safeBodyText}
                <span class="course-title">"${safeCourseTitle}"</span>
                ${detailsParts.length > 0 ? `<div class="details-line">${detailsParts.join(', ')}.</div>` : ''}
                ${metricBarHtml}
            </div>

            <div class="issue-line">${cityIssuedProse}</div>

            <div class="signatures-row">
                ${instructorColHtml}
                ${emblemColHtml}
                ${directorColHtml}
            </div>

            <div class="front-footer">
                <span>Registro: <span class="mono-code">${safeCertCode}</span></span>
                <span>Emisión: <strong>${issuedDateProse}</strong></span>
                <span>${safeFooterNote}</span>
            </div>
        </div>`
        }
    </div>

    <div class="page-sheet">
        ${getFrameHtml(true)}

        ${
            mode === 'diplomado'
                ? `<div class="cert-content" style="text-align: left;">
            <div class="header-diplomado">
                <div class="header-dip-brand">
                    ${cfg.mostrar_logo_institucion ? `<img src="${safeLogoUrl}" class="header-logo-dip" alt="Logo" />` : ''}
                    <div class="header-dip-inst">
                        <div class="inst-title-dip">${safeInstitution}</div>
                        <div class="inst-sub-dip">${safeCourseTitle} (${safeCourseCode})</div>
                    </div>
                </div>
                <div class="header-dip-code">
                    <span class="dip-code-label">PLAN CURRICULAR</span>
                    <span class="dip-code-value">${cfg.mostrar_horas ? `${safeHours} HRS.` : safeCertCode}</span>
                </div>
            </div>

            <div class="dip-back-layout">
                ${diplomadoModulesHtml}

                <div class="dip-back-sidebar">
                    <div>
                        <div class="dip-docentes-title">DOCENTES:</div>
                        <div class="dip-docente-row">
                            <span class="dip-bullet">■</span>
                            <span>${safeInstructorName}</span>
                        </div>
                        <div class="dip-docente-sub">${safeInstructorTitle}</div>
                    </div>

                    ${
                        hasPublicGrade || hasAttendance
                            ? `<div class="dip-ledger-table">
                                <div class="dip-ledger-status">${safeStatusLabel}</div>
                                <div class="dip-ledger-row">
                                    <div>${hasPublicGrade ? 'NOTA' : 'ASISTENCIA'}</div>
                                    <div>${hasPublicGrade ? safeGradeNumberOnly : `${escaparHtml(record.porcentaje_asistencia)}%`}</div>
                                </div>
                                ${
                                    hasPublicGrade && hasAttendance
                                        ? `<div class="dip-ledger-att">ASISTENCIA ACREDITADA: <strong>${escaparHtml(record.porcentaje_asistencia)}%</strong></div>`
                                        : ''
                                }
                              </div>`
                            : ''
                    }

                    ${
                        cfg.mostrar_qr
                            ? `<div class="dip-qr-wrap">
                                <div class="dip-qr-frame">
                                    ${record.qr_svg || '<svg viewBox="0 0 100 100"><rect width="100" height="100" fill="#e2e8f0"/></svg>'}
                                </div>
                                <div class="dip-qr-code-text">CÓDIGO: ${safeCertCode}</div>
                                <div class="dip-qr-date-text">${cityIssuedProse}</div>
                                <div class="dip-qr-url-mini">${verificationUrl}</div>
                              </div>`
                            : `<div class="dip-qr-wrap">
                                <div class="dip-qr-code-text">CÓDIGO: ${safeCertCode}</div>
                                <div class="dip-qr-date-text">${cityIssuedProse}</div>
                              </div>`
                    }
                </div>
            </div>

            ${hashFooterHtml}
        </div>`
                : `<div class="cert-content" style="text-align: left;">
            <div class="back-header">
                <div>
                    <div class="back-inst">${safeInstitution}</div>
                    <div class="back-title">Plan Curricular y Verificación Oficial</div>
                    <div class="back-course">Programa: <strong>${safeCourseTitle}</strong> (${safeCourseCode})</div>
                </div>
                <div class="back-meta-right">
                    <div>Registro N° <span class="mono-code">${safeCertCode}</span></div>
                    ${cfg.mostrar_horas ? `<div>Carga Lectiva: <strong>${safeHours} hrs.</strong></div>` : ''}
                </div>
            </div>

            <div class="back-grid">
                ${modulesBlockHtml}

                <div class="back-sidebar">
                    ${backGradeBoxHtml}

                    <div class="signer-card">
                        <div class="signer-card-label">Ponente / Docente Responsable</div>
                        <div class="signer-card-name">${safeInstructorName}</div>
                        <div class="signer-card-role">${safeInstructorTitle} · ${safeInstitution}</div>
                    </div>

                    ${qrBlockHtml}
                </div>
            </div>

            ${hashFooterHtml}
        </div>`
        }
    </div>
</body>
</html>`;
}

/**
 * Dispara la impresión / guardado directo en PDF del certificado oficial de dos páginas
 */
export function imprimirCertificado(record: RegistroCertificado): void {
    const html = generarHtmlCertificadoOficial(record);

    const iframe = document.createElement('iframe');
    iframe.style.position = 'fixed';
    iframe.style.right = '0';
    iframe.style.bottom = '0';
    iframe.style.width = '0';
    iframe.style.height = '0';
    iframe.style.border = '0';
    document.body.appendChild(iframe);

    const doc = iframe.contentWindow?.document;
    if (!doc) {
        if (document.body.contains(iframe)) {
            document.body.removeChild(iframe);
        }
        return;
    }

    doc.open();
    doc.write(html);
    doc.close();

    setTimeout(() => {
        iframe.contentWindow?.focus();
        iframe.contentWindow?.print();
        setTimeout(() => {
            if (document.body.contains(iframe)) {
                document.body.removeChild(iframe);
            }
        }, 3500);
    }, 400);
}
