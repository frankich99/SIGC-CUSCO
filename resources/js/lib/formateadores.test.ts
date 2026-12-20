import { describe, expect, it } from 'vite-plus/test';
import {
    formatearFecha,
    formatearFechaHora,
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

    it('formatea instancias Date y responde Por definir ante entradas inválidas', () => {
        expect(formatearFecha(new Date(2026, 0, 5), 'compacto')).toBe(
            '05/01/2026',
        );
        expect(formatearFecha(new Date('fecha-invalida'))).toBe('Por definir');
        expect(formatearFecha('no-es-fecha')).toBe('Por definir');
        expect(formatearFecha('   ')).toBe('Por definir');
    });

    it('formatea fecha y hora desde cadenas ISO, espacios, Date y valores inválidos', () => {
        expect(formatearFechaHora('2026-09-08T14:35:00')).toBe(
            '08/09/2026 • 14:35 hrs',
        );
        expect(formatearFechaHora('2026-09-08 09:05')).toBe(
            '08/09/2026 • 09:05 hrs',
        );
        expect(formatearFechaHora('2026-09-08')).toBe('08/09/2026 • 00:00 hrs');
        expect(formatearFechaHora(new Date(2026, 10, 12, 8, 7))).toBe(
            '12/11/2026 • 08:07 hrs',
        );
        expect(formatearFechaHora(null)).toBe('Por definir');
        expect(formatearFechaHora('invalida')).toBe('Por definir');
    });

    it('construye rangos de fechas en todas sus variantes y horas académicas', () => {
        expect(formatearRangoFechas('2026-10-05', '2026-10-20')).toBe(
            '05/10/2026 al 20/10/2026',
        );
        expect(formatearRangoFechas('2026-10-05', '2026-10-20', 'medio')).toBe(
            '5 oct. 2026 — 20 oct. 2026',
        );
        expect(formatearRangoFechas('2026-10-05', null)).toBe(
            'Desde 05/10/2026',
        );
        expect(formatearRangoFechas(null, '2026-10-20', 'medio')).toBe(
            'Hasta 20 oct. 2026',
        );
        expect(formatearRangoFechas(null, null)).toBe('Fechas por definir');
        expect(formatearHoras(40)).toBe('40 hrs académicas');
        expect(formatearHoras(0)).toBe('0 hrs');
        expect(formatearHoras(-5)).toBe('0 hrs');
        expect(formatearHoras(undefined)).toBe('0 hrs');
    });

    it('respeta la precedencia al componer nombres completos y filtra solo dígitos', () => {
        expect(
            formatearNombrePersona({
                nombre_completo: '  Dra. María Quispe  ',
                name: 'Otro',
                nombres: 'Ignorado',
            }),
        ).toBe('Dra. María Quispe');
        expect(
            formatearNombrePersona({
                name: 'Pedro',
                nombres: 'Ignorado',
                paterno: 'Salazar',
                materno: 'Ríos',
            }),
        ).toBe('Pedro Salazar Ríos');
        expect(
            formatearNombrePersona({
                nombres: 'Rosa',
                paterno: 'Quispe',
                materno: 'Huamán',
            }),
        ).toBe('Rosa Quispe Huamán');
        expect(formatearNombrePersona(null)).toBe('Por asignar');
        expect(formatearNombrePersona({}, 'Sin docente')).toBe('Sin docente');
        expect(soloDigitos('DNI-7123-4567-99', 8)).toBe('71234567');
        expect(soloDigitos('AB-984 123 456!')).toBe('984123456');
    });
});
