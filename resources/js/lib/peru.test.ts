import { describe, expect, it } from 'vite-plus/test';
import {
    formatCurrencyPEN,
    formatPeruPhone,
    validatePeruDni,
    validatePeruPhone,
} from './peru';

describe('utilidades de validación y formato para Perú', () => {
    describe('validatePeruDni', () => {
        it('acepta exactamente 8 dígitos numéricos incluyendo espacios exteriores', () => {
            expect(validatePeruDni('70123456')).toBe(true);
            expect(validatePeruDni('  01234567  ')).toBe(true);
        });

        it.each([
            ['7 dígitos', '1234567'],
            ['9 dígitos', '123456789'],
            ['alfanumérico', '7012345A'],
            ['con guión', '7012-3456'],
            ['vacío', ''],
            ['null', null],
            ['undefined', undefined],
        ])('rechaza DNI inválido (%s)', (_caso, entrada) => {
            expect(validatePeruDni(entrada)).toBe(false);
        });
    });

    describe('validatePeruPhone', () => {
        it.each([
            ['9 dígitos empezando en 9', '984123456'],
            ['9 dígitos con espacios', '984 123 456'],
            ['9 dígitos con guiones', '984-123-456'],
            ['prefijo +51 válido', '+51 984 123 456'],
            ['prefijo 51 sin signo', '51984123456'],
        ])('acepta celular peruano válido (%s)', (_caso, entrada) => {
            expect(validatePeruPhone(entrada)).toBe(true);
        });

        it.each([
            ['no empieza con 9', '884123456'],
            ['teléfono fijo', '084221234'],
            ['8 dígitos', '98412345'],
            ['prefijo 51 pero fijo', '+51 884 123 456'],
            ['muy largo', '519841234567'],
            ['vacío', ''],
            ['null', null],
            ['undefined', undefined],
        ])('rechaza número inválido (%s)', (_caso, entrada) => {
            expect(validatePeruPhone(entrada)).toBe(false);
        });
    });

    describe('formatPeruPhone', () => {
        it('formatea números nacionales de 9 dígitos y números con prefijo 51', () => {
            expect(formatPeruPhone('984123456')).toBe('+51 984 123 456');
            expect(formatPeruPhone('+51984123456')).toBe('+51 984 123 456');
            expect(formatPeruPhone('51 984-123-456')).toBe('+51 984 123 456');
        });

        it('devuelve guión cuando está ausente y texto recortado si no tiene 9 dígitos', () => {
            expect(formatPeruPhone(null)).toBe('-');
            expect(formatPeruPhone(undefined)).toBe('-');
            expect(formatPeruPhone('')).toBe('-');
            expect(formatPeruPhone('  084-221100  ')).toBe('+51 084 221 100');
            expect(formatPeruPhone('  221-100  ')).toBe('221-100');
        });
    });

    describe('formatCurrencyPEN', () => {
        it('retorna S/ 0.00 para null, undefined o NaN', () => {
            expect(formatCurrencyPEN(null)).toBe('S/ 0.00');
            expect(formatCurrencyPEN(undefined)).toBe('S/ 0.00');
            expect(formatCurrencyPEN(Number.NaN)).toBe('S/ 0.00');
        });

        it('formatea montos positivos, cero, decimales y negativos en soles peruanos', () => {
            const normalizar = (valor: string): string =>
                valor.replace(/\u00a0/g, ' ');

            expect(normalizar(formatCurrencyPEN(0))).toBe('S/ 0.00');
            expect(normalizar(formatCurrencyPEN(150))).toBe('S/ 150.00');
            expect(normalizar(formatCurrencyPEN(1234.5))).toBe('S/ 1,234.50');
            expect(normalizar(formatCurrencyPEN(-45.75))).toContain('45.75');
            expect(normalizar(formatCurrencyPEN(-45.75))).toContain('S/');
        });
    });
});
