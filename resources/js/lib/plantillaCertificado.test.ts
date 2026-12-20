import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import {
    formatearFechaEspanol,
    formatearRangoFechasEspanol,
    generarHtmlCertificadoOficial,
    parseDateSafe,
    resolverConfiguracionCertificado,
    type RegistroCertificado,
} from './plantillaCertificado';

function crearRegistroBase(
    overrides: Partial<RegistroCertificado> = {},
): RegistroCertificado {
    return {
        id: 1,
        dni: '70123456',
        nombre_estudiante: 'Rosa Quispe Huamán',
        codigo_curso: 'CUR-2026-01',
        titulo_curso: 'Gestión Pública Municipal',
        institucion: 'Municipalidad Distrital de San Jerónimo',
        horas: 40,
        porcentaje_asistencia: 95,
        fecha_inicio: '2026-09-08',
        fecha_fin: '2026-09-25',
        nombre_docente: 'Mg. Juan Pérez',
        cargo_docente: 'Docente Principal',
        estado: 'aprobado',
        nota_final: '18.50',
        nota_final_texto: 'Dieciocho con cincuenta',
        codigo_certificado: 'CERT-MDSJ-2026-0001',
        hash_certificado: 'abc123def456',
        url_verificacion: 'https://sigc.gob.pe/verificar/CERT-MDSJ-2026-0001',
        qr_svg: '<svg viewBox="0 0 10 10"></svg>',
        modulos: [
            {
                numero: 'M1',
                titulo: 'Planeamiento Estratégico',
                horas: '12 hrs.',
                temas: 'CEPLAN y políticas públicas',
            },
        ],
        ...overrides,
    };
}

afterEach(() => {
    vi.useRealTimers();
});

describe('utilidades de fechas de plantillaCertificado', () => {
    it('parseDateSafe interpreta ISO, DD/MM/YYYY y rechaza entradas inválidas', () => {
        const iso = parseDateSafe('2026-09-08');
        expect(iso?.getFullYear()).toBe(2026);
        expect(iso?.getMonth()).toBe(8);
        expect(iso?.getDate()).toBe(8);

        const latam = parseDateSafe('05/10/2026');
        expect(latam?.getFullYear()).toBe(2026);
        expect(latam?.getMonth()).toBe(9);
        expect(latam?.getDate()).toBe(5);

        expect(parseDateSafe(null)).toBeNull();
        expect(parseDateSafe('')).toBeNull();
        expect(parseDateSafe('fecha-invalida')).toBeNull();
    });

    it('formatearFechaEspanol formatea fechas válidas y usa la fecha actual ante respaldo', () => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date(2026, 9, 15, 12, 0, 0));

        expect(formatearFechaEspanol('2026-09-08')).toBe(
            '08 de setiembre de 2026',
        );
        expect(formatearFechaEspanol('03/01/2026')).toBe('03 de enero de 2026');
        expect(formatearFechaEspanol(null)).toBe('15 de octubre de 2026');
    });

    it('formatearRangoFechasEspanol cubre todas las combinaciones de fechas', () => {
        expect(formatearRangoFechasEspanol(null, null)).toBe(
            'del 19 de enero al 28 de febrero de 2026',
        );
        expect(formatearRangoFechasEspanol('2026-05-10', null)).toBe(
            'a partir del 10 de mayo de 2026',
        );
        expect(formatearRangoFechasEspanol(null, '2026-05-20')).toBe(
            'al 20 de mayo de 2026',
        );
        expect(formatearRangoFechasEspanol('2026-10-05', '2026-10-20')).toBe(
            'del 05 al 20 de octubre de 2026',
        );
        expect(formatearRangoFechasEspanol('2026-09-08', '2026-10-20')).toBe(
            'del 08 de setiembre al 20 de octubre de 2026',
        );
        expect(formatearRangoFechasEspanol('2025-12-15', '2026-01-20')).toBe(
            'del 15 de diciembre de 2025 al 20 de enero de 2026',
        );
    });
});

describe('resolverConfiguracionCertificado', () => {
    it('sanitiza URLs maliciosas, colores inválidos y estilos desconocidos', () => {
        const cfg = resolverConfiguracionCertificado(
            crearRegistroBase({
                configuracion_plantilla: {
                    color_primario: '#123;background:url(javascript:alert(1))',
                    color_acento: '#f00',
                    estilo_borde: 'desconocido' as never,
                    url_logo: 'javascript:alert(1)',
                    url_fondo: '//evil.com/fondo.png',
                    url_firma_docente: 'data:image/svg+xml,<svg onload=1>',
                    url_firma_director: 'vbscript:msgbox(1)',
                },
            }),
            'https://sigc.gob.pe',
        );

        expect(cfg.color_primario).toBe('#1a6b8a');
        expect(cfg.color_acento).toBe('#c99c2e');
        expect(cfg.estilo_borde).toBe('clasico');
        expect(cfg.url_logo).toBe(
            'https://sigc.gob.pe/images/mdsj/escudo.webp',
        );
        expect(cfg.url_fondo).toBeNull();
        expect(cfg.url_firma_docente).toBeNull();
        expect(cfg.url_firma_director).toBeNull();
    });

    it('conserva URLs seguras, colores hex de 6 dígitos y estilos válidos', () => {
        const cfg = resolverConfiguracionCertificado(
            crearRegistroBase({
                configuracion_plantilla: {
                    color_primario: '#2ca792',
                    color_acento: '#f0c84f',
                    estilo_borde: 'diplomado',
                    url_logo: '/images/logo-custom.png',
                    url_firma_docente: 'https://cdn.sigc.gob.pe/docente.png',
                },
            }),
            'https://sigc.gob.pe',
        );

        expect(cfg.color_primario).toBe('#2ca792');
        expect(cfg.color_acento).toBe('#f0c84f');
        expect(cfg.estilo_borde).toBe('diplomado');
        expect(cfg.url_logo).toBe('https://sigc.gob.pe/images/logo-custom.png');
        expect(cfg.url_firma_docente).toBe(
            'https://cdn.sigc.gob.pe/docente.png',
        );
    });
});

describe('generarHtmlCertificadoOficial', () => {
    it('escapa cargas XSS en estudiante, curso, módulo y firmantes sin inyectar scripts', () => {
        const xss = '<script>alert(1)</script>';
        const escaped = '&lt;script&gt;alert(1)&lt;/script&gt;';

        const html = generarHtmlCertificadoOficial(
            crearRegistroBase({
                nombre_estudiante: `Ana ${xss}`,
                titulo_curso: `Curso ${xss}`,
                nombre_docente: `Docente ${xss}`,
                modulos: [
                    {
                        numero: `M1 ${xss}`,
                        titulo: `Título ${xss}`,
                        horas: '8 hrs.',
                        temas: `Tema ${xss}`,
                    },
                ],
                configuracion_plantilla: {
                    nombre_firmante_docente: `Firmante Docente ${xss}`,
                    cargo_firmante_docente: `Cargo ${xss}`,
                    nombre_firmante_director: `Firmante Director ${xss}`,
                    cargo_firmante_director: `Dirección ${xss}`,
                    url_logo: 'javascript:alert(1)',
                    color_primario: 'red',
                },
            }),
        );

        expect(html).not.toContain(xss);
        expect(html).not.toContain('javascript:alert(1)');
        expect(html).toContain(`Ana ${escaped}`);
        expect(html).toContain(`Curso ${escaped}`);
        expect(html).toContain(`M1 ${escaped}`);
        expect(html).toContain(`Título ${escaped}`);
        expect(html).toContain(`Tema ${escaped}`);
        expect(html).toContain(`Firmante Docente ${escaped}`);
        expect(html).toContain(`Firmante Director ${escaped}`);
        expect(html).toContain('--cert-primary: #1a6b8a;');
    });

    it('escapa ciudad_fecha_formal una sola vez sin doble escape', () => {
        const html = generarHtmlCertificadoOficial(
            crearRegistroBase({
                ciudad_fecha_formal:
                    "Cusco & Valle, 08 de setiembre de 2026 — 'Oficial'",
            }),
        );

        expect(html).toContain(
            'Cusco &amp; Valle, 08 de setiembre de 2026 — &#039;Oficial&#039;',
        );
        expect(html).not.toContain('&amp;amp;');
        expect(html).not.toContain('&amp;#039;');
    });
});
