import { describe, expect, it } from 'vite-plus/test';
import {
    colorHexSeguro,
    escaparHtml,
    urlHttpSegura,
    urlRecursoSeguro,
} from './sanitizar';

describe('sanitizar utilidades contra XSS', () => {
    describe('escaparHtml', () => {
        it('escapa los cinco caracteres HTML reservados', () => {
            expect(escaparHtml('&<>"\'')).toBe('&amp;&lt;&gt;&quot;&#039;');
            expect(escaparHtml('<script>alert("xss")</script>')).toBe(
                '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;',
            );
        });

        it('maneja valores nulos, indefinidos, numéricos y booleanos', () => {
            expect(escaparHtml(null)).toBe('');
            expect(escaparHtml(undefined)).toBe('');
            expect(escaparHtml(0)).toBe('0');
            expect(escaparHtml(19.5)).toBe('19.5');
            expect(escaparHtml(true)).toBe('true');
            expect(escaparHtml(false)).toBe('false');
        });

        it('conserva texto plano sin caracteres especiales', () => {
            expect(escaparHtml('Certificado Oficial MDSJ 2026')).toBe(
                'Certificado Oficial MDSJ 2026',
            );
        });
    });

    describe('urlHttpSegura', () => {
        it('acepta URLs http y https recortando espacios en blanco', () => {
            expect(urlHttpSegura('https://cusco.gob.pe/cert')).toBe(
                'https://cusco.gob.pe/cert',
            );
            expect(urlHttpSegura('  http://localhost:8000/verificar  ')).toBe(
                'http://localhost:8000/verificar',
            );
            expect(urlHttpSegura('HTTPS://EXAMPLE.COM/archivo.png')).toBe(
                'https://example.com/archivo.png',
            );
        });

        it.each([
            ['javascript:', 'javascript:alert(1)'],
            ['javascript con espacios', '  javascript:alert(1)'],
            ['data:', 'data:text/html,<script>alert(1)</script>'],
            ['vbscript:', 'vbscript:msgbox(1)'],
            ['malformada', 'no-es-una-url'],
            ['ruta relativa', '/images/escudo.png'],
            ['solo espacios', '   '],
            ['cadena vacía', ''],
            ['null', null],
            ['undefined', undefined],
        ])('rechaza entrada insegura o inválida (%s)', (_caso, entrada) => {
            expect(urlHttpSegura(entrada)).toBeNull();
        });
    });

    describe('urlRecursoSeguro', () => {
        it('acepta rutas relativas seguras con y sin prefijo de origen', () => {
            expect(urlRecursoSeguro('/images/mdsj/escudo.webp')).toBe(
                '/images/mdsj/escudo.webp',
            );
            expect(
                urlRecursoSeguro(
                    '  /images/mdsj/escudo.webp  ',
                    'https://sigc.gob.pe',
                ),
            ).toBe('https://sigc.gob.pe/images/mdsj/escudo.webp');
        });

        it('acepta URLs blob y http/https válidas', () => {
            const blobUrl = 'blob:https://sigc.gob.pe/550e8400-e29b';
            expect(urlRecursoSeguro(blobUrl)).toBe(blobUrl);
            expect(urlRecursoSeguro('https://cdn.sigc.gob.pe/firma.png')).toBe(
                'https://cdn.sigc.gob.pe/firma.png',
            );
            expect(urlRecursoSeguro('http://localhost/logo.png')).toBe(
                'http://localhost/logo.png',
            );
        });

        it.each([
            ['protocol-relative //', '//evil.com/payload.png'],
            ['backslash /\\', '/\\evil.com/payload.png'],
            ['javascript:', 'javascript:alert(1)'],
            ['data:', 'data:image/svg+xml,<svg onload=alert(1)>'],
            ['vbscript:', 'vbscript:msgbox(1)'],
            ['solo espacios', '   '],
            ['null', null],
            ['undefined', undefined],
        ])('rechaza recurso no permitido (%s)', (_caso, entrada) => {
            expect(urlRecursoSeguro(entrada, 'https://sigc.gob.pe')).toBeNull();
        });
    });

    describe('colorHexSeguro', () => {
        it('acepta colores hexadecimales de 6 dígitos y recorta espacios', () => {
            expect(colorHexSeguro('#3484a5')).toBe('#3484a5');
            expect(colorHexSeguro('  #2CA792  ')).toBe('#2CA792');
            expect(colorHexSeguro('#00ff99')).toBe('#00ff99');
        });

        it.each([
            ['3 dígitos', '#f00'],
            ['8 dígitos con alfa', '#11223344'],
            ['sin almohadilla', '3484a5'],
            ['caracteres no hex', '#12345g'],
            ['inyección CSS', '#1a6b8a;background:url(javascript:alert(1))'],
            ['nombre CSS', 'red'],
            ['vacío', ''],
            ['null', null],
            ['undefined', undefined],
        ])('usa el respaldo ante color inválido (%s)', (_caso, entrada) => {
            expect(colorHexSeguro(entrada)).toBe('#1a6b8a');
            expect(colorHexSeguro(entrada, '#c99c2e')).toBe('#c99c2e');
        });
    });
});
