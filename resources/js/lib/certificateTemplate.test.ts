import { describe, expect, it } from 'vitest';
import {
    formatSpanishDate,
    formatSpanishDateRange,
    generateOfficialCertificateHtml,
    parseDateSafe,
    resolveCertificateConfig,
    type CertificateRecord,
} from './certificateTemplate';

function makeCertificateRecord(
    overrides: Partial<CertificateRecord> = {},
): CertificateRecord {
    return {
        id: 1,
        dni: '72345678',
        student_name: 'ANA LUCIA ROJAS',
        course_code: 'SIGC-2026-001',
        course_title: 'Gestión Pública Municipal',
        institution: 'Municipalidad Distrital de San Jerónimo',
        hours: 24,
        attendance_percentage: 92,
        start_date: '2026-10-01',
        end_date: '2026-10-15',
        instructor_name: 'Ing. Julio Pérez',
        status: 'aprobado',
        final_grade: '18.50',
        final_grade_text: 'Diecinueve (19) - Sobresaliente',
        certificate_code: 'CERT-2026-UNSAAC-001-0001',
        certificate_hash: 'abcdef1234567890',
        verification_url:
            'https://sigc.local/certificates/verify/CERT-2026-UNSAAC-001-0001?sig=0123456789abcdef',
        qr_svg: '<svg viewBox="0 0 10 10"><rect width="10" height="10"/></svg>',
        modules: [
            {
                number: '01',
                title: 'Marco Normativo PDP',
                hours: '12 h',
                topics: 'Ley SERVIR y gestión local',
            },
        ],
        ...overrides,
    };
}

describe('certificateTemplate utilities', () => {
    it('parses ISO and DD/MM/YYYY date strings without timezone shift', () => {
        const iso = parseDateSafe('2026-10-08T12:00:00Z');
        const slash = parseDateSafe('08/10/2026');

        expect(iso?.getFullYear()).toBe(2026);
        expect(iso?.getMonth()).toBe(9);
        expect(iso?.getDate()).toBe(8);
        expect(slash?.getDate()).toBe(8);
        expect(parseDateSafe('not-a-date')).toBeNull();
    });

    it('formats formal spanish dates and date ranges', () => {
        expect(formatSpanishDate('2026-09-05')).toBe('05 de setiembre de 2026');
        expect(formatSpanishDateRange('2026-10-01', '2026-10-15')).toBe(
            'del 01 al 15 de octubre de 2026',
        );
        expect(formatSpanishDateRange('2026-01-19', '2026-02-28')).toBe(
            'del 19 de enero al 28 de febrero de 2026',
        );
    });

    it('escapes HTML payloads in dynamic fields and omits invented grades', () => {
        const html = generateOfficialCertificateHtml(
            makeCertificateRecord({
                student_name: '<script>alert(1)</script>JUAN',
                course_title: 'Curso <img src=x onerror=alert(2)>',
                final_grade: null,
                final_grade_text: null,
            }),
        );

        expect(html).not.toContain('<script>alert(1)</script>');
        expect(html).not.toContain('<img src=x onerror=alert(2)>');
        expect(html).toContain('&lt;script&gt;alert(1)&lt;/script&gt;JUAN');
        expect(html).not.toContain('Veinte (20)');
        expect(html).toContain('Marco Normativo PDP');
    });

    it('respects per-course visibility toggles, colors, uploaded assets, and XSS-safe asset sanitization', () => {
        const record = makeCertificateRecord({
            template_config: {
                document_label: 'DIPLOMA DE HONOR',
                primary_color: '#800020',
                accent_color: '#d97706',
                border_style: 'moderno',
                institution_header: 'UNSAAC <script>evil()</script>',
                logo_url: 'javascript:alert(99)',
                background_url:
                    '/storage/certificates/courses/1/backgrounds/bg.png',
                instructor_signature_url:
                    '/storage/certificates/courses/1/signatures/doc.png',
                show_student_dni: false,
                show_grade: false,
                show_attendance: true,
                show_qr: false,
                show_hash: false,
                show_modules: false,
                show_stamps: false,
            },
        });

        const cfg = resolveCertificateConfig(record, 'https://sigc.test');
        expect(cfg.logo_url).toBe('https://sigc.test/images/mdsj/escudo.webp');
        expect(cfg.background_url).toBe(
            'https://sigc.test/storage/certificates/courses/1/backgrounds/bg.png',
        );

        const html = generateOfficialCertificateHtml(record);
        expect(html).toContain('DIPLOMA DE HONOR');
        expect(html).toContain('#800020');
        expect(html).toContain('Asistencia Acreditada: <strong>92%</strong>');
        expect(html).not.toContain('javascript:alert(99)');
        expect(html).not.toContain('<script>evil()</script>');
        expect(html).not.toContain('72345678');
        expect(html).not.toContain('18.50');
        expect(html).not.toContain('abcdef1234567890');
        expect(html).not.toContain('ESCANEE PARA VERIFICAR');
    });
});
