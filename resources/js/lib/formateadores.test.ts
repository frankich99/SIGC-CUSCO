import { describe, expect, it } from 'vite-plus/test';
import {
    formatearFecha,
    formatearHoras,
    formatearNombrePersona,
    formatearRangoFechas,
    soloDigitos,
} from './formateadores';

describe('formateadores académicos en español', () => {
    it('formatea fechas ISO en estilos compacto, medio y completo sin desfase horario', () => {
        expect(formatearFecha('2026-09-08', 'compacto')).toBe('08/09/2026');
        expect(formatearFecha('2026-09-08', 'medio')).toBe('8 set. 2026');
        expect(formatearFecha('2026-09-08', 'completo')).toBe(
            '8 de setiembre de 2026',
        );
        expect(formatearFecha(null)).toBe('Por definir');
    });

    it('construye rangos de fechas y horas académicas', () => {
        expect(formatearRangoFechas('2026-10-05', '2026-10-20')).toBe(
            '05/10/2026 al 20/10/2026',
        );
        expect(formatearHoras(40)).toBe('40 hrs académicas');
        expect(formatearHoras(0)).toBe('0 hrs');
    });

    it('compone nombres completos y filtra solo dígitos para DNI', () => {
        expect(
            formatearNombrePersona({
                nombres: 'Rosa',
                paterno: 'Quispe',
                materno: 'Huamán',
            }),
        ).toBe('Rosa Quispe Huamán');
        expect(soloDigitos('DNI-7123-4567-99', 8)).toBe('71234567');
    });
});
