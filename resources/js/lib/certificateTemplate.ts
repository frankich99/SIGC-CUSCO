/**
 * Plantilla oficial de Certificados y Diplomas SIGC-MDSJ / Municipalidad Distrital de San Jerónimo
 * Genera el documento de doble cara (Anverso y Reverso) en formato A4 Landscape de alta resolución.
 */

import { escapeHtml, safeAssetUrl, safeHexColor } from '@/lib/sanitize';
import type { CertificateTemplateConfig } from '@/types/courses';

export interface CertificateModule {
    number: string;
    title: string;
    hours: string;
    topics: string;
}

export interface CertificateRecord {
    id: number;
    course_id?: number;
    dni: string;
    dni_masked?: string | null;
    student_name: string;
    full_name?: string;
    course_code: string;
    course_title: string;
    institution: string;
    hours: number;
    attendance_percentage?: number | null;
    start_date: string;
    end_date: string;
    date_range_formal?: string;
    issued_date_formal?: string;
    city_issued_formal?: string;
    instructor_name: string;
    instructor_title?: string;
    status: string;
    final_grade?: string | null;
    final_grade_text?: string | null;
    grade_numeric?: string | null;
    grade_text?: string | null;
    certificate_code: string;
    certificate_hash?: string | null;
    signature_valid?: boolean;
    qr_signature?: string | null;
    qr_permanent?: boolean;
    certificate_issued_at?: string | null;
    verification_url: string;
    qr_svg: string;
    modules: CertificateModule[];
    template_config?: Partial<CertificateTemplateConfig> | null;
}

export function resolveCertificateConfig(
    record: CertificateRecord,
    origin = '',
): CertificateTemplateConfig {
    const raw = record.template_config ?? {};
    const institution =
        raw.institution_header ??
        record.institution ??
        'Municipalidad Distrital de San Jerónimo';

    return {
        document_label: raw.document_label || 'CERTIFICADO',
        subtitle_text:
            raw.subtitle_text ??
            'Por culminación académica satisfactoria y acreditación de competencias profesionales',
        institution_header: institution,
        institution_subheader:
            raw.institution_subheader ??
            'Gerencia de Desarrollo Social y Humano · Registro de Capacitaciones',
        body_text:
            raw.body_text ??
            'Por haber aprobado satisfactoriamente el programa de capacitación especializada:',
        honors_text:
            raw.honors_text ??
            'en cumplimiento de los estándares de acreditación y fe pública institucional.',
        issue_city: raw.issue_city || 'Cusco',
        issue_date_override: raw.issue_date_override ?? null,
        footer_note:
            raw.footer_note ??
            'REGISTRO OFICIAL DE FE PÚBLICA • VERIFICACIÓN PERMANENTE SHA-256',
        instructor_signer_name:
            raw.instructor_signer_name ?? record.instructor_name,
        instructor_signer_title:
            raw.instructor_signer_title ??
            record.instructor_title ??
            'Docente Responsable / Ponente',
        director_signer_name: raw.director_signer_name ?? 'DIRECCIÓN ACADÉMICA',
        director_signer_title:
            raw.director_signer_title ?? 'Coordinación General SIGC',
        primary_color: safeHexColor(raw.primary_color, '#1a6b8a'),
        accent_color: safeHexColor(raw.accent_color, '#c99c2e'),
        border_style:
            raw.border_style === 'moderno' || raw.border_style === 'minimal'
                ? raw.border_style
                : 'clasico',
        theme_source_key: raw.theme_source_key ?? null,
        logo_url:
            safeAssetUrl(raw.logo_url ?? '/images/mdsj/escudo.webp', origin) ??
            `${origin}/images/mdsj/escudo.webp`,
        background_url: safeAssetUrl(raw.background_url, origin),
        instructor_signature_url: safeAssetUrl(
            raw.instructor_signature_url,
            origin,
        ),
        director_signature_url: safeAssetUrl(
            raw.director_signature_url,
            origin,
        ),
        show_institution_logo: raw.show_institution_logo ?? true,
        show_watermark: raw.show_watermark ?? true,
        show_gold_seal: raw.show_gold_seal ?? true,
        show_student_dni: raw.show_student_dni ?? true,
        show_hours: raw.show_hours ?? true,
        show_dates: raw.show_dates ?? true,
        show_grade: raw.show_grade ?? true,
        show_attendance: raw.show_attendance ?? true,
        show_modules: raw.show_modules ?? true,
        show_qr: raw.show_qr ?? true,
        show_hash: raw.show_hash ?? true,
        show_instructor_signature: raw.show_instructor_signature ?? true,
        show_director_signature: raw.show_director_signature ?? true,
        show_stamps: raw.show_stamps ?? true,
        modules:
            raw.modules && raw.modules.length > 0
                ? raw.modules
                : record.modules || [],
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

export function formatSpanishDate(val?: string | null): string {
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

export function formatSpanishDateRange(
    startVal?: string | null,
    endVal?: string | null,
): string {
    const start = parseDateSafe(startVal);
    const end = parseDateSafe(endVal);

    if (!start && !end) {
        return 'del 19 de enero al 28 de febrero de 2026';
    }
    if (start && !end) {
        return `a partir del ${formatSpanishDate(startVal)}`;
    }
    if (!start && end) {
        return `al ${formatSpanishDate(endVal)}`;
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

// SVG Cinta Esquinera Oficial (deprecada por diseño limpio institucional sin esquinas toscas)
export const CORNER_RIBBON_SVG = (_corner?: 'tl' | 'tr' | 'bl' | 'br') => '';

// SVG Medalla Dorada de Calidad Académica
export const GOLD_MEDAL_SVG = `
    <svg class="gold-badge" viewBox="0 0 100 100" width="84" height="84">
        <circle cx="50" cy="50" r="46" fill="url(#goldGrad)" stroke="#854d0e" stroke-width="2.5"/>
        <circle cx="50" cy="50" r="38" fill="none" stroke="#78350f" stroke-width="1.5" stroke-dasharray="3 2"/>
        <circle cx="50" cy="50" r="32" fill="#1a6b8a" stroke="#fbbf24" stroke-width="1"/>
        <path d="M50 24 L53 33 L62 33 L55 38 L58 47 L50 42 L42 47 L45 38 L38 33 L47 33 Z" fill="#fbbf24" stroke="#d97706" stroke-width="0.5"/>
        <text x="50" y="58" font-family="'Times New Roman', serif" font-size="6.5" font-weight="bold" fill="#fef08a" text-anchor="middle" letter-spacing="0.5">CALIDAD</text>
        <text x="50" y="65" font-family="'Times New Roman', serif" font-size="5.5" font-weight="bold" fill="#ffffff" text-anchor="middle" letter-spacing="0.5">ACADÉMICA</text>
        <text x="50" y="72" font-family="'Times New Roman', serif" font-size="4.5" fill="#fef08a" text-anchor="middle" letter-spacing="1">MDSJ</text>
        <defs>
            <linearGradient id="goldGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#fef08a"/>
                <stop offset="40%" stop-color="#f59e0b"/>
                <stop offset="70%" stop-color="#b45309"/>
                <stop offset="100%" stop-color="#78350f"/>
            </linearGradient>
        </defs>
    </svg>
`;

// SVG Escudo Patrio / Emblema SIGC
export const EMBLEM_SVG = `
    <svg viewBox="0 0 100 100" width="75" height="75">
        <circle cx="50" cy="50" r="46" fill="#f8fafc" stroke="#1a6b8a" stroke-width="2"/>
        <circle cx="50" cy="50" r="42" fill="none" stroke="#b45309" stroke-width="1"/>
        <!-- Laureles -->
        <path d="M22 65 C20 45, 30 25, 50 18 C70 25, 80 45, 78 65" fill="none" stroke="#15803d" stroke-width="2.5" stroke-linecap="round"/>
        <!-- Sol Radiante del Cusco -->
        <circle cx="50" cy="46" r="16" fill="#f59e0b" stroke="#b45309" stroke-width="1.2"/>
        <polygon points="50,22 53,28 50,30 47,28" fill="#d97706"/>
        <polygon points="50,70 53,64 50,62 47,64" fill="#d97706"/>
        <polygon points="26,46 32,49 34,46 32,43" fill="#d97706"/>
        <polygon points="74,46 68,49 66,46 68,43" fill="#d97706"/>
        <!-- Libro abierto -->
        <path d="M38 56 Q50 52 50 58 Q50 52 62 56 L62 46 Q50 42 50 48 Q50 42 38 46 Z" fill="#ffffff" stroke="#1a6b8a" stroke-width="1"/>
        <text x="50" y="82" font-family="'Times New Roman', serif" font-size="6" font-weight="bold" fill="#1a6b8a" text-anchor="middle">SIGC • PERÚ</text>
    </svg>
`;

// SVG Sello Redondo del Docente
export const DOCENTE_STAMP_SVG = `
    <svg viewBox="0 0 120 120" width="95" height="95" style="transform: rotate(-7deg); opacity: 0.88;">
        <circle cx="60" cy="60" r="54" fill="none" stroke="#1e3a8a" stroke-width="2.5" stroke-dasharray="4 2"/>
        <circle cx="60" cy="60" r="47" fill="none" stroke="#1e3a8a" stroke-width="1.2"/>
        <path id="docenteCurve" d="M 18,60 A 42,42 0 0,1 102,60" fill="none"/>
        <text font-family="'Times New Roman', serif" font-size="7" font-weight="bold" fill="#1e3a8a" letter-spacing="1.5">
            <textPath href="#docenteCurve" startOffset="50%" text-anchor="middle">
                DOCENTE RESPONSABLE
            </textPath>
        </text>
        <path id="docenteBottom" d="M 102,60 A 42,42 0 0,1 18,60" fill="none"/>
        <text font-family="'Times New Roman', serif" font-size="6" font-weight="bold" fill="#1e3a8a" letter-spacing="1">
            <textPath href="#docenteBottom" startOffset="50%" text-anchor="middle">
                ★ MDSJ • SAN JERÓNIMO • CUSCO ★
            </textPath>
        </text>
        <!-- Centro con rúbrica -->
        <path d="M40 68 Q50 46 62 60 T78 52 T88 64" fill="none" stroke="#1e3a8a" stroke-width="1.8" stroke-linecap="round"/>
        <text x="60" y="74" font-family="'Courier New', monospace" font-size="6" font-weight="bold" fill="#1e3a8a" text-anchor="middle">ACREDITADO</text>
    </svg>
`;

// SVG Sello Redondo de Dirección Académica
export const DIRECCION_STAMP_SVG = `
    <svg viewBox="0 0 120 120" width="95" height="95" style="transform: rotate(5deg); opacity: 0.88;">
        <circle cx="60" cy="60" r="54" fill="none" stroke="#1a6b8a" stroke-width="2.5"/>
        <circle cx="60" cy="60" r="47" fill="none" stroke="#1a6b8a" stroke-width="1.2" stroke-dasharray="3 2"/>
        <path id="dirCurve" d="M 18,60 A 42,42 0 0,1 102,60" fill="none"/>
        <text font-family="'Times New Roman', serif" font-size="6.8" font-weight="bold" fill="#1a6b8a" letter-spacing="1.2">
            <textPath href="#dirCurve" startOffset="50%" text-anchor="middle">
                DIRECCIÓN ACADÉMICA
            </textPath>
        </text>
        <path id="dirBottom" d="M 102,60 A 42,42 0 0,1 18,60" fill="none"/>
        <text font-family="'Times New Roman', serif" font-size="5.8" font-weight="bold" fill="#1a6b8a" letter-spacing="1">
            <textPath href="#dirBottom" startOffset="50%" text-anchor="middle">
                ★ SIGC-MDSJ • FE PÚBLICA ★
            </textPath>
        </text>
        <polygon points="60,45 63,52 70,52 65,56 67,63 60,59 53,63 55,56 50,52 57,52" fill="#1a6b8a"/>
        <text x="60" y="73" font-family="'Times New Roman', serif" font-size="6.5" font-weight="bold" fill="#1a6b8a" text-anchor="middle">REGISTRADO</text>
    </svg>
`;

/**
 * Genera el documento HTML completo de 2 páginas (Anverso y Reverso) para impresión o guardado como PDF
 */
export function generateOfficialCertificateHtml(
    record: CertificateRecord,
): string {
    const origin = typeof window !== 'undefined' ? window.location.origin : '';
    const cfg = resolveCertificateConfig(record, origin);
    const primaryColor = escapeHtml(cfg.primary_color);
    const accentColor = escapeHtml(cfg.accent_color);

    const verificationUrl = escapeHtml(
        record.verification_url ||
            `${origin}/certificates/verify/${encodeURIComponent(record.certificate_code)}${record.qr_signature ? `?sig=${encodeURIComponent(record.qr_signature)}` : ''}`,
    );

    const parsedGrade =
        record.final_grade !== null && record.final_grade !== undefined
            ? parseFloat(record.final_grade)
            : Number.NaN;
    const hasPublicGrade = cfg.show_grade && Number.isFinite(parsedGrade);
    const gradeHonor =
        hasPublicGrade && parsedGrade >= 18
            ? 'Con Mención de Excelencia Académica'
            : 'Acreditado Oficialmente';

    const hasAttendance =
        cfg.show_attendance &&
        record.attendance_percentage !== null &&
        record.attendance_percentage !== undefined;

    const safeDocLabel = escapeHtml(cfg.document_label);
    const safeSubtitle = escapeHtml(cfg.subtitle_text);
    const safeInstitution = escapeHtml(cfg.institution_header);
    const safeSubheader = escapeHtml(cfg.institution_subheader);
    const safeBodyText = escapeHtml(cfg.body_text);
    const safeHonorsText = escapeHtml(cfg.honors_text);
    const safeFooterNote = escapeHtml(cfg.footer_note);

    const safeStudentName = escapeHtml(record.student_name);
    const safeDni = escapeHtml(record.dni);
    const safeCourseTitle = escapeHtml(record.course_title);
    const safeCourseCode = escapeHtml(record.course_code);
    const safeHours = escapeHtml(record.hours);
    const safeCertCode = escapeHtml(record.certificate_code);
    const safeCertHash = escapeHtml(
        record.certificate_hash || 'SHA-256 INMUTABLE',
    );
    const safeInstructorName = escapeHtml(cfg.instructor_signer_name);
    const safeInstructorTitle = escapeHtml(cfg.instructor_signer_title);
    const safeDirectorName = escapeHtml(cfg.director_signer_name);
    const safeDirectorTitle = escapeHtml(cfg.director_signer_title);

    const safeGradeDisplay = hasPublicGrade
        ? `${escapeHtml(record.final_grade)} / 20.00`
        : 'Reservada';
    const safeGradeNumberOnly = hasPublicGrade
        ? escapeHtml(record.final_grade)
        : '—';
    const safeGradeText = escapeHtml(
        cfg.show_grade ? record.final_grade_text || gradeHonor : gradeHonor,
    );
    const safeStatusLabel = escapeHtml(
        record.status === 'aprobado'
            ? '✓ APROBADO'
            : record.status.toUpperCase(),
    );

    const dateRangeProse = escapeHtml(
        record.date_range_formal ||
            formatSpanishDateRange(record.start_date, record.end_date),
    );
    const issuedDateProse = escapeHtml(
        cfg.issue_date_override
            ? formatSpanishDate(cfg.issue_date_override)
            : record.issued_date_formal ||
                  formatSpanishDate(
                      record.certificate_issued_at || record.end_date,
                  ),
    );
    const cityIssuedProse = escapeHtml(
        record.city_issued_formal ||
            `${cfg.issue_city || 'Cusco'}, ${issuedDateProse}`,
    );

    const safeLogoUrl = escapeHtml(
        cfg.logo_url || `${origin}/images/mdsj/escudo.webp`,
    );
    const safeCustomBgUrl = cfg.background_url
        ? escapeHtml(cfg.background_url)
        : null;
    const safeInstrSignUrl = cfg.instructor_signature_url
        ? escapeHtml(cfg.instructor_signature_url)
        : null;
    const safeDirSignUrl = cfg.director_signature_url
        ? escapeHtml(cfg.director_signature_url)
        : null;

    const borderHtml =
        cfg.border_style === 'moderno'
            ? `
        <div class="page-border-modern"></div>
        <div class="modern-top-band"></div>`
            : cfg.border_style === 'minimal'
              ? '<div class="page-border-minimal"></div>'
              : `
        <div class="page-border"></div>
        <div class="page-border-inner"></div>`;

    const watermarkHtml = cfg.show_watermark
        ? safeCustomBgUrl
            ? `<img class="watermark-cover" src="${safeCustomBgUrl}" alt="Fondo del Certificado" />`
            : `<img class="watermark" src="${safeLogoUrl}" alt="Marca Institucional" />`
        : '';

    const logoLeftHtml = cfg.show_institution_logo
        ? `<div class="header-logo-box"><img src="${safeLogoUrl}" class="header-logo-img" alt="Logo Institucional" /></div>`
        : '<div class="header-logo-box"></div>';

    const medalRightHtml = cfg.show_gold_seal
        ? `<div class="header-logo-box">${GOLD_MEDAL_SVG}</div>`
        : '<div class="header-logo-box"></div>';

    const dniPillHtml = cfg.show_student_dni
        ? `<br><div class="student-dni-tag">DOCUMENTO NACIONAL DE IDENTIDAD: D.N.I. N° ${safeDni}</div>`
        : '';

    const detailsParts: string[] = [];
    if (cfg.show_dates) {
        detailsParts.push(`Desarrollado <strong>${dateRangeProse}</strong>`);
    }
    if (cfg.show_hours) {
        detailsParts.push(
            `con una duración lectiva de <strong>${safeHours} HORAS ACADÉMICAS</strong>`,
        );
    }
    if (safeHonorsText) {
        detailsParts.push(safeHonorsText);
    }

    const metricPills: string[] = [];
    if (hasPublicGrade) {
        metricPills.push(
            `Calificación Obtenida: <strong>${safeGradeDisplay}</strong> — ${safeGradeText}`,
        );
    }
    if (hasAttendance) {
        metricPills.push(
            `Asistencia Acreditada: <strong>${escapeHtml(record.attendance_percentage)}%</strong>`,
        );
    }
    const metricLineHtml =
        metricPills.length > 0
            ? `<div class="grade-badge-line">${metricPills.join(' &nbsp;•&nbsp; ')}</div>`
            : '';

    const instructorColHtml = cfg.show_instructor_signature
        ? `
                <div class="sign-col">
                    ${cfg.show_stamps ? `<div class="sign-stamp-overlay">${DOCENTE_STAMP_SVG}</div>` : ''}
                    ${safeInstrSignUrl ? `<img class="sign-upload-img" src="${safeInstrSignUrl}" alt="Firma Docente" />` : '<div class="sign-spacer"></div>'}
                    <div class="sign-line">
                        <div class="sign-name">${safeInstructorName}</div>
                        <div class="sign-role">${safeInstructorTitle}</div>
                        <div class="sign-univ">${safeInstitution}</div>
                    </div>
                </div>`
        : '';

    const centerEmblemHtml = cfg.show_gold_seal
        ? `<div class="sign-col" style="width: 100px; display: flex; justify-content: center; align-items: center;">${EMBLEM_SVG}</div>`
        : '';

    const directorColHtml = cfg.show_director_signature
        ? `
                <div class="sign-col">
                    ${cfg.show_stamps ? `<div class="sign-stamp-overlay">${DIRECCION_STAMP_SVG}</div>` : ''}
                    ${safeDirSignUrl ? `<img class="sign-upload-img" src="${safeDirSignUrl}" alt="Firma Dirección" />` : '<div class="sign-spacer"></div>'}
                    <div class="sign-line">
                        <div class="sign-name">${safeDirectorName}</div>
                        <div class="sign-role">${safeDirectorTitle}</div>
                        <div class="sign-univ">${safeInstitution}</div>
                    </div>
                </div>`
        : '';

    const modulesList = cfg.modules || [];
    const modulesHtml = cfg.show_modules
        ? modulesList.length > 0
            ? modulesList
                  .map(
                      (m, idx) => `
            <div class="module-card">
                <div class="module-header">
                    <span class="module-num">${escapeHtml(m.number || `MÓDULO 0${idx + 1}`)}</span>
                    <span class="module-title">${escapeHtml(m.title)}</span>
                    <span class="module-hours">${escapeHtml(m.hours || '8 hrs.')}</span>
                </div>
                <div class="module-topics">${escapeHtml(m.topics)}</div>
            </div>`,
                  )
                  .join('')
            : '<div class="module-card"><div class="module-topics">Programa aprobado conforme a la estructura académica vigente.</div></div>'
        : '<div class="module-card"><div class="module-topics">El temario detallado se encuentra archivado en el expediente oficial del curso.</div></div>';

    const backGradeBoxHtml =
        hasPublicGrade || hasAttendance
            ? `
                    <div class="grade-box-card">
                        <div class="grade-box-info">
                            <div class="grade-title">REGISTRO DE ACREDITACIÓN OFICIAL</div>
                            ${hasPublicGrade ? `<div class="grade-number-large">${safeGradeNumberOnly}</div><div class="grade-text-sub">${safeGradeText}</div>` : `<div class="grade-number-large">${escapeHtml(record.attendance_percentage)}%</div><div class="grade-text-sub">Asistencia Acreditada</div>`}
                            ${hasPublicGrade && hasAttendance ? `<div class="grade-text-sub" style="margin-top:2px;">Asistencia: ${escapeHtml(record.attendance_percentage)}%</div>` : ''}
                        </div>
                        <div class="grade-status-tag">
                            ${safeStatusLabel}
                        </div>
                    </div>`
            : '';

    const qrBlockHtml = cfg.show_qr
        ? `
                    <div class="qr-permanent-card">
                        <div class="qr-svg-holder">
                            ${record.qr_svg || '<svg viewBox="0 0 100 100"><rect width="100" height="100" fill="#ddd"/><text x="50" y="50" text-anchor="middle">QR</text></svg>'}
                        </div>
                        <div class="qr-info-right">
                            <div class="qr-main-instruction">ESCANEE PARA VERIFICAR AUTENTICIDAD EN LÍNEA</div>
                            <div class="qr-security-note">
                                El código QR enlaza permanentemente y sin caducidad al registro oficial verificable.
                            </div>
                            <span class="qr-url-display">${verificationUrl}</span>
                            <div style="font-size: 7.5px; color: #475569; margin-top: 2px;">
                                Código: <strong>${safeCertCode}</strong>${cfg.show_student_dni ? ` | DNI: <strong>${safeDni}</strong>` : ''}
                            </div>
                        </div>
                    </div>`
        : '';

    const hashFooterHtml = cfg.show_hash
        ? `
            <div class="back-crypto-footer">
                <div>
                    <strong>HUELLA DIGITAL CRIPTOGRÁFICA (HMAC-SHA-256):</strong>
                    <div class="hash-string">${safeCertHash}</div>
                </div>
                <div style="text-align: right; flex-shrink: 0; margin-left: 10px;">
                    FECHA DE REGISTRO EN ACTAS: <strong>${issuedDateProse}</strong>
                </div>
            </div>`
        : `
            <div class="back-crypto-footer">
                <div><strong>${safeFooterNote}</strong></div>
                <div style="text-align: right; flex-shrink: 0; margin-left: 10px;">
                    REGISTRO: <strong>${issuedDateProse}</strong>
                </div>
            </div>`;

    return `
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>${safeDocLabel} - ${safeCourseTitle} - ${safeStudentName}</title>
    <style>
        :root {
            --cert-primary: ${primaryColor};
            --cert-accent: ${accentColor};
        }
        @page {
            size: A4 landscape;
            margin: 0;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: 'Times New Roman', Times, 'Georgia', serif;
            background: #e2e8f0;
            color: #0f172a;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            padding: 20px 0;
        }
        .page-sheet {
            width: 297mm;
            height: 210mm;
            background: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0,0,0,0.18);
            page-break-after: always;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 10mm 12mm 8mm 12mm;
        }
        .page-sheet:last-child {
            page-break-after: auto;
            margin-top: 25px;
        }
        @media print {
            body {
                background: none !important;
                padding: 0 !important;
            }
            .page-sheet {
                box-shadow: none !important;
                margin: 0 !important;
                width: 297mm !important;
                height: 210mm !important;
                page-break-after: always !important;
            }
            .page-sheet:last-child {
                page-break-after: auto !important;
                margin-top: 0 !important;
            }
        }
        .page-border {
            position: absolute;
            top: 5mm;
            left: 5mm;
            right: 5mm;
            bottom: 5mm;
            border: 2.5px solid var(--cert-primary);
            pointer-events: none;
            z-index: 10;
        }
        .page-border-inner {
            position: absolute;
            top: 7.5mm;
            left: 7.5mm;
            right: 7.5mm;
            bottom: 7.5mm;
            border: 1px solid var(--cert-accent);
            pointer-events: none;
            z-index: 10;
        }
        .page-border-modern {
            position: absolute;
            top: 5mm;
            left: 5mm;
            right: 5mm;
            bottom: 5mm;
            border: 2px solid var(--cert-primary);
            border-radius: 6px;
            pointer-events: none;
            z-index: 10;
        }
        .modern-top-band {
            position: absolute;
            top: 5mm;
            left: 5mm;
            right: 5mm;
            height: 4mm;
            background: linear-gradient(90deg, var(--cert-primary), var(--cert-accent));
            pointer-events: none;
            z-index: 10;
        }
        .page-border-minimal {
            position: absolute;
            top: 6mm;
            left: 6mm;
            right: 6mm;
            bottom: 6mm;
            border: 1px solid #cbd5e1;
            pointer-events: none;
            z-index: 10;
        }
        .issue-date-line {
            font-size: 11px;
            font-weight: 700;
            color: #475569;
            font-style: italic;
            text-align: right;
            padding-right: 20mm;
            margin: 3px 0 2px 0;
            font-family: 'Times New Roman', Times, Georgia, serif;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 145mm;
            opacity: 0.055;
            pointer-events: none;
            z-index: 1;
        }
        .watermark-cover {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.13;
            pointer-events: none;
            z-index: 1;
        }
        .cert-content {
            position: relative;
            z-index: 5;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-align: center;
        }
        .header-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid var(--cert-primary);
            padding-bottom: 6px;
            margin-bottom: 6px;
        }
        .header-logo-box {
            width: 85px;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .header-logo-img {
            max-height: 70px;
            max-width: 80px;
            object-fit: contain;
        }
        .header-center-text {
            flex: 1;
            padding: 0 15px;
        }
        .gov-title {
            font-size: 11px;
            font-weight: bold;
            color: var(--cert-primary);
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        .univ-title {
            font-size: 17px;
            font-weight: 900;
            color: #0f172a;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin: 2px 0;
        }
        .fac-title {
            font-size: 9.5px;
            color: #475569;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .sigc-badge-title {
            display: inline-block;
            background: var(--cert-primary);
            color: #ffffff;
            font-size: 8.5px;
            font-weight: bold;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 2px 12px;
            border-radius: 3px;
            margin-top: 3px;
        }
        .diploma-title-box {
            margin: 3px 0 2px 0;
        }
        .main-diploma-title {
            font-size: 31px;
            font-weight: 900;
            color: var(--cert-primary);
            letter-spacing: 4px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .diploma-subtitle {
            font-size: 11px;
            color: #64748b;
            font-style: italic;
            letter-spacing: 0.8px;
        }
        .confer-text {
            font-size: 11px;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 1.8px;
            font-weight: bold;
            margin-top: 4px;
        }
        .student-name {
            font-size: 25px;
            font-weight: 900;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            display: inline-block;
            padding: 3px 25px;
            border-bottom: 2.5px solid var(--cert-primary);
            margin: 3px 0 3px 0;
        }
        .student-dni-tag {
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px;
            font-weight: bold;
            color: var(--cert-primary);
            background: #f0f7fa;
            padding: 3px 14px;
            border: 1px solid var(--cert-accent);
            border-radius: 9999px;
            display: inline-block;
            margin-bottom: 4px;
        }
        .cert-reason {
            font-size: 12.5px;
            line-height: 1.5;
            color: #334155;
            max-width: 250mm;
            margin: 0 auto;
        }
        .course-title-highlight {
            font-size: 17.5px;
            font-weight: 900;
            color: var(--cert-primary);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            display: block;
            margin: 4px 0;
        }
        .cert-details-line {
            font-size: 11px;
            color: #475569;
            margin-top: 3px;
        }
        .grade-badge-line {
            display: inline-block;
            background: #f8fafc;
            border: 1.2px solid #cbd5e1;
            padding: 3px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 5px;
        }
        .grade-badge-line strong {
            color: #047857;
            font-size: 12px;
        }
        .signatures-grid {
            display: flex;
            justify-content: space-around;
            align-items: flex-end;
            margin-top: 6px;
            padding: 0 35px;
        }
        .sign-col {
            width: 225px;
            text-align: center;
            position: relative;
        }
        .sign-stamp-overlay {
            position: absolute;
            top: -42px;
            left: 50%;
            transform: translateX(-50%);
            pointer-events: none;
            z-index: 2;
        }
        .sign-upload-img {
            max-height: 44px;
            max-width: 140px;
            object-fit: contain;
            margin: 0 auto 2px auto;
            display: block;
            position: relative;
            z-index: 3;
        }
        .sign-spacer {
            height: 30px;
        }
        .sign-line {
            border-top: 1.5px solid #475569;
            padding-top: 5px;
            position: relative;
            z-index: 3;
        }
        .sign-name {
            font-size: 12px;
            font-weight: 900;
            color: #0f172a;
            text-transform: uppercase;
        }
        .sign-role {
            font-size: 9.5px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 600;
        }
        .sign-univ {
            font-size: 8.5px;
            color: #94a3b8;
            text-transform: uppercase;
        }
        .cert-footer-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px dashed #cbd5e1;
            padding-top: 6px;
            font-size: 9px;
            color: #64748b;
            font-family: 'Courier New', Courier, monospace;
        }
        .meta-code {
            color: var(--cert-primary);
            font-weight: bold;
        }
        .back-header {
            border-bottom: 2.5px solid var(--cert-primary);
            padding-bottom: 6px;
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            text-align: left;
        }
        .back-header-left {
            flex: 1;
        }
        .back-title-sub {
            font-size: 10px;
            font-weight: bold;
            color: var(--cert-primary);
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }
        .back-title-main {
            font-size: 15.5px;
            font-weight: 900;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .back-course-tag {
            font-size: 11px;
            color: #475569;
            font-weight: 700;
        }
        .back-content-grid {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 14px;
            flex: 1;
            text-align: left;
            margin-bottom: 8px;
        }
        .syllabus-container {
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            gap: 6px;
        }
        .section-label {
            font-size: 11px;
            font-weight: 900;
            color: var(--cert-primary);
            text-transform: uppercase;
            letter-spacing: 1px;
            border-bottom: 1.5px solid #cbd5e1;
            padding-bottom: 3px;
            margin-bottom: 4px;
            display: flex;
            justify-content: space-between;
        }
        .module-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 3.5px solid var(--cert-primary);
            padding: 5px 8px;
            border-radius: 3px;
        }
        .module-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 10px;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 2px;
        }
        .module-num {
            color: var(--cert-primary);
            font-size: 9px;
            font-weight: 900;
            margin-right: 6px;
        }
        .module-title {
            flex: 1;
            font-size: 10px;
            color: #1e293b;
        }
        .module-hours {
            font-size: 9px;
            color: #64748b;
            font-family: monospace;
            background: #ffffff;
            padding: 1px 5px;
            border-radius: 3px;
            border: 1px solid #cbd5e1;
        }
        .module-topics {
            font-size: 8.5px;
            color: #475569;
            line-height: 1.35;
        }
        .meta-container {
            display: flex;
            flex-direction: column;
            gap: 8px;
            justify-content: space-between;
        }
        .grade-box-card {
            background: #f0fdf4;
            border: 1.5px solid #86efac;
            border-radius: 5px;
            padding: 8px 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .grade-box-info {
            flex: 1;
        }
        .grade-title {
            font-size: 9px;
            font-weight: bold;
            color: #166534;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .grade-number-large {
            font-size: 22px;
            font-weight: 900;
            color: #14532d;
            line-height: 1.1;
        }
        .grade-text-sub {
            font-size: 9px;
            color: #15803d;
            font-weight: bold;
        }
        .grade-status-tag {
            background: #15803d;
            color: #ffffff;
            font-size: 10px;
            font-weight: 900;
            padding: 4px 10px;
            border-radius: 4px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .docente-info-card {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 6px 10px;
        }
        .docente-label {
            font-size: 8.5px;
            color: #64748b;
            font-weight: bold;
            text-transform: uppercase;
        }
        .docente-val {
            font-size: 11px;
            font-weight: 900;
            color: #0f172a;
            text-transform: uppercase;
        }
        .docente-subval {
            font-size: 9px;
            color: #475569;
        }
        .qr-permanent-card {
            background: #ffffff;
            border: 1.5px solid var(--cert-primary);
            border-radius: 6px;
            padding: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .qr-svg-holder {
            width: 90px;
            height: 90px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            padding: 2px;
            border-radius: 4px;
        }
        .qr-svg-holder svg {
            width: 100%;
            height: 100%;
            display: block;
        }
        .qr-info-right {
            flex: 1;
            font-size: 8.5px;
            color: #334155;
            line-height: 1.35;
        }
        .qr-main-instruction {
            font-size: 9.5px;
            font-weight: 900;
            color: var(--cert-primary);
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .qr-url-display {
            font-family: monospace;
            font-size: 7.5px;
            color: #1e3a8a;
            word-break: break-all;
            background: #f1f5f9;
            padding: 2px 4px;
            border-radius: 3px;
            display: block;
            margin: 3px 0;
        }
        .qr-security-note {
            font-size: 8px;
            color: #64748b;
        }
        .back-crypto-footer {
            border-top: 1px solid #cbd5e1;
            padding-top: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 8px;
            font-family: 'Courier New', monospace;
            color: #64748b;
        }
        .hash-string {
            color: #0f172a;
            font-weight: bold;
            font-size: 7.5px;
            word-break: break-all;
            max-width: 180mm;
        }
    </style>
</head>
<body>
    <div class="page-sheet">
        ${borderHtml}
        ${watermarkHtml}

        <div class="cert-content">
            <div class="header-top">
                ${logoLeftHtml}
                <div class="header-center-text">
                    <div class="gov-title">REPÚBLICA DEL PERÚ • REGIÓN CUSCO</div>
                    <div class="univ-title">${safeInstitution}</div>
                    <div class="fac-title">${safeSubheader}</div>
                    <div class="sigc-badge-title">SISTEMA INTEGRAL DE GESTIÓN DE CAPACITACIONES</div>
                </div>
                ${medalRightHtml}
            </div>

            <div class="diploma-title-box">
                <div class="main-diploma-title">${safeDocLabel}</div>
                <div class="diploma-subtitle">${safeSubtitle}</div>
            </div>

            <div>
                <div class="confer-text">Conferido en testimonio de honor a:</div>
                <div class="student-name">${safeStudentName}</div>
                ${dniPillHtml}
            </div>

            <div class="cert-reason">
                ${safeBodyText}
                <span class="course-title-highlight">"${safeCourseTitle}"</span>
                ${detailsParts.length > 0 ? `<div class="cert-details-line">${detailsParts.join(', ')}.</div>` : ''}
                ${metricLineHtml}
            </div>

            <div class="issue-date-line">${cityIssuedProse}</div>

            <div class="signatures-grid">
                ${instructorColHtml}
                ${centerEmblemHtml}
                ${directorColHtml}
            </div>

            <div class="cert-footer-meta">
                <span>CÓDIGO: <strong class="meta-code">${safeCertCode}</strong></span>
                <span>EMISIÓN: <strong>${issuedDateProse}</strong></span>
                <span>${safeFooterNote}</span>
            </div>
        </div>
    </div>

    <div class="page-sheet">
        ${borderHtml}

        <div class="cert-content">
            <div class="back-header">
                <div class="back-header-left">
                    <div class="back-title-sub">${safeInstitution} • SIGC</div>
                    <div class="back-title-main">PLAN DE ESTUDIOS Y REGISTRO OFICIAL DE CALIFICACIONES</div>
                    <div class="back-course-tag">Curso: <strong>${safeCourseTitle}</strong> (Código: ${safeCourseCode})</div>
                </div>
                <div style="text-align: right; font-family: monospace; font-size: 9.5px; color: ${primaryColor};">
                    <div>REGISTRO N°: <strong>${safeCertCode}</strong></div>
                    ${cfg.show_hours ? `<div>TOTAL: <strong>${safeHours} HORAS ACADÉMICAS</strong></div>` : ''}
                </div>
            </div>

            <div class="back-content-grid">
                <div class="syllabus-container">
                    <div class="section-label">
                        <span>ESTRUCTURA CURRICULAR Y COMPETENCIAS</span>
                        ${cfg.show_hours ? `<span style="font-size: 9px; color: #64748b;">${safeHours} Horas Lectivas</span>` : ''}
                    </div>
                    ${modulesHtml}
                </div>

                <div class="meta-container">
                    ${backGradeBoxHtml}

                    <div class="docente-info-card">
                        <div class="docente-label">DOCENTE ASIGNADO / PONENTE:</div>
                        <div class="docente-val">${safeInstructorName}</div>
                        <div class="docente-subval">${safeInstructorTitle} • ${safeInstitution}</div>
                    </div>

                    ${qrBlockHtml}
                </div>
            </div>

            ${hashFooterHtml}
        </div>
    </div>
</body>
</html>
    `;
}
/**
 * Dispara la impresión / guardado directo en PDF del certificado oficial de dos páginas
 */
export function printCertificate(record: CertificateRecord): void {
    const html = generateOfficialCertificateHtml(record);

    const iframe = document.createElement('iframe');
    iframe.style.position = 'fixed';
    iframe.style.right = '0';
    iframe.style.bottom = '0';
    iframe.style.width = '0';
    iframe.style.height = '0';
    iframe.style.border = '0';
    document.body.appendChild(iframe);

    const doc = iframe.contentWindow?.document;
    if (!doc) return;

    doc.open();
    doc.write(html);
    doc.close();

    // Esperar brevemente para carga de fuentes e imágenes y disparar diálogo de impresión/PDF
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
