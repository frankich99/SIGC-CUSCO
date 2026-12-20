import { describe, expect, it } from 'vite-plus/test';
import { adjustHex, hexToHsl } from './useBranding';

describe('utilidades de color de useBranding', () => {
    describe('adjustHex', () => {
        it('aclara y oscurece colores hexadecimales de 6 dígitos', () => {
            expect(adjustHex('#3484a5', 0)).toBe('#3484a5');
            expect(adjustHex('#808080', 10)).toBe('#9a9a9a');
            expect(adjustHex('#808080', -10)).toBe('#676767');
            expect(adjustHex('  #3484A5  ', 0)).toBe('#3484a5');
        });

        it('expande y ajusta colores abreviados de 3 dígitos como #f00', () => {
            expect(adjustHex('#f00', 0)).toBe('#ff0000');
            expect(adjustHex('#f00', 20)).toBe('#ff3333');
            expect(adjustHex('#f00', -20)).toBe('#cc0000');
        });

        it('acota los canales RGB dentro de 0 y 255', () => {
            expect(adjustHex('#f0f0f0', 50)).toBe('#ffffff');
            expect(adjustHex('#101010', -50)).toBe('#000000');
        });

        it.each([
            ['texto no hexadecimal', 'no-es-color'],
            ['2 dígitos', '#12'],
            ['5 dígitos', '#12345'],
            ['caracteres inválidos', '#ggg'],
            ['vacío', ''],
        ])(
            'devuelve la entrada original ante color inválido (%s)',
            (_caso, entrada) => {
                expect(adjustHex(entrada, 15)).toBe(entrada);
            },
        );
    });

    describe('hexToHsl', () => {
        it('convierte colores primarios, acromáticos y abreviados de 3 dígitos', () => {
            expect(hexToHsl('#ff0000')).toEqual({ h: 0, s: 100, l: 50 });
            expect(hexToHsl('#f00')).toEqual({ h: 0, s: 100, l: 50 });
            expect(hexToHsl('#00ff00')).toEqual({ h: 120, s: 100, l: 50 });
            expect(hexToHsl('#0000ff')).toEqual({ h: 240, s: 100, l: 50 });
            expect(hexToHsl('#ffffff')).toEqual({ h: 0, s: 0, l: 100 });
            expect(hexToHsl('#000000')).toEqual({ h: 0, s: 0, l: 0 });
            expect(hexToHsl('#808080')).toEqual({ h: 0, s: 0, l: 50 });
        });

        it('convierte el azul institucional MDSJ y usa respaldo ante valor no numérico', () => {
            expect(hexToHsl('#3484a5')).toEqual({ h: 198, s: 52, l: 43 });
            expect(hexToHsl('invalido')).toEqual({ h: 197, s: 52, l: 43 });
            expect(hexToHsl('#')).toEqual({ h: 197, s: 52, l: 43 });
        });
    });
});
