import { describe, expect, it } from 'vite-plus/test';
import {
    filtrarInscripciones,
    resumirInscripciones,
    type ParticipanteResumible,
} from './participantes';

const inscripcionesEjemplo: ParticipanteResumible[] = [
    {
        dni: '70123456',
        nombres: 'Rosa María',
        paterno: 'Quispe',
        materno: 'Huamán',
        correo: 'rosa.quispe@mdsj.gob.pe',
        telefono: '984111222',
        codigo_credencial: 'INS-10-70123456',
        estado: 'inscrito',
        porcentaje_asistencia: 80,
    },
    {
        dni: '41234567',
        nombres: 'Carlos',
        paterno: 'Mendoza',
        materno: null,
        correo: 'carlos.mendoza@ejemplo.pe',
        telefono: null,
        codigo_credencial: 'INS-11-41234567',
        estado: 'en_curso',
        porcentaje_asistencia: 90,
    },
    {
        dni: '72345678',
        nombres: 'Ana Lucía',
        paterno: 'Condori',
        materno: 'Mamani',
        correo: 'ana.condori@mdsj.gob.pe',
        telefono: '974333444',
        codigo_credencial: 'INS-12-72345678',
        estado: 'aprobado',
        porcentaje_asistencia: 100,
    },
    {
        dni: '73456789',
        nombres: 'Luis',
        paterno: 'Flores',
        materno: 'Ramos',
        correo: 'luis.flores@ejemplo.pe',
        telefono: '954555666',
        codigo_credencial: null,
        estado: 'reprobado',
        porcentaje_asistencia: 40,
    },
    {
        dni: '74567890',
        nombres: 'Elena',
        paterno: 'Vargas',
        materno: 'Paredes',
        correo: 'elena.vargas@ejemplo.pe',
        telefono: '944777888',
        codigo_credencial: 'INS-14-74567890',
        estado: 'cancelado',
        porcentaje_asistencia: 0,
    },
];

describe('filtrarInscripciones', () => {
    it('retorna todas las inscripciones cuando el filtro es todos y la búsqueda está vacía', () => {
        expect(
            filtrarInscripciones(inscripcionesEjemplo, '   ', 'todos'),
        ).toHaveLength(5);
        expect(filtrarInscripciones(inscripcionesEjemplo, '')).toHaveLength(5);
    });

    it('filtra por estado exacto', () => {
        const aprobados = filtrarInscripciones(
            inscripcionesEjemplo,
            '',
            'aprobado',
        );
        expect(aprobados).toHaveLength(1);
        expect(aprobados[0].dni).toBe('72345678');

        const cancelados = filtrarInscripciones(
            inscripcionesEjemplo,
            '',
            'cancelado',
        );
        expect(cancelados).toHaveLength(1);
        expect(cancelados[0].dni).toBe('74567890');
    });

    it('busca sin distinguir mayúsculas por nombre completo, incluso con materno nulo', () => {
        const porNombre = filtrarInscripciones(
            inscripcionesEjemplo,
            '  ROSA MARÍA QUISPE  ',
        );
        expect(porNombre.map((i) => i.dni)).toEqual(['70123456']);

        const sinMaterno = filtrarInscripciones(
            inscripcionesEjemplo,
            'carlos mendoza',
        );
        expect(sinMaterno.map((i) => i.dni)).toEqual(['41234567']);
    });

    it('busca por DNI, correo, teléfono y código de credencial', () => {
        expect(
            filtrarInscripciones(inscripcionesEjemplo, '723456').map(
                (i) => i.dni,
            ),
        ).toEqual(['72345678']);

        expect(
            filtrarInscripciones(
                inscripcionesEjemplo,
                'ANA.CONDORI@MDSJ.GOB.PE',
            ).map((i) => i.dni),
        ).toEqual(['72345678']);

        expect(
            filtrarInscripciones(inscripcionesEjemplo, '954555').map(
                (i) => i.dni,
            ),
        ).toEqual(['73456789']);

        expect(
            filtrarInscripciones(inscripcionesEjemplo, 'ins-11-41234567').map(
                (i) => i.dni,
            ),
        ).toEqual(['41234567']);
    });

    it('combina filtro de estado y texto de búsqueda', () => {
        expect(
            filtrarInscripciones(
                inscripcionesEjemplo,
                'mdsj.gob.pe',
                'aprobado',
            ).map((i) => i.dni),
        ).toEqual(['72345678']);

        expect(
            filtrarInscripciones(
                inscripcionesEjemplo,
                'mdsj.gob.pe',
                'cancelado',
            ),
        ).toEqual([]);
    });
});

describe('resumirInscripciones', () => {
    it('retorna estadísticas en cero y todas las vacantes disponibles para una lista vacía', () => {
        expect(resumirInscripciones([], 30)).toEqual({
            totalInscritos: 0,
            cantidadRegistrados: 0,
            cantidadEnCurso: 0,
            cantidadAprobados: 0,
            cantidadReprobados: 0,
            cantidadCancelados: 0,
            vacantesDisponibles: 30,
            asistenciaPromedio: 0,
        });
    });

    it('cuenta cada estado, calcula asistencia promedio redondeada y no descuenta vacantes por inscripciones canceladas', () => {
        const resumen = resumirInscripciones(inscripcionesEjemplo, 6);

        expect(resumen.totalInscritos).toBe(5);
        expect(resumen.cantidadRegistrados).toBe(1);
        expect(resumen.cantidadEnCurso).toBe(1);
        expect(resumen.cantidadAprobados).toBe(1);
        expect(resumen.cantidadReprobados).toBe(1);
        expect(resumen.cantidadCancelados).toBe(1);
        // 4 activos (5 totales - 1 cancelado), capacidad 6 => 2 vacantes disponibles
        expect(resumen.vacantesDisponibles).toBe(2);
        // Solo activos: (80 + 90 + 100 + 40) / 4 = 77.5 => 78
        expect(resumen.asistenciaPromedio).toBe(78);
    });

    it('no permite vacantes negativas cuando los inscritos activos superan la capacidad', () => {
        const activos: ParticipanteResumible[] = [
            { ...inscripcionesEjemplo[0], estado: 'inscrito' },
            { ...inscripcionesEjemplo[1], estado: 'en_curso' },
            { ...inscripcionesEjemplo[2], estado: 'aprobado' },
            { ...inscripcionesEjemplo[4], estado: 'cancelado' },
        ];

        const resumen = resumirInscripciones(activos, 2);

        expect(resumen.cantidadCancelados).toBe(1);
        expect(resumen.vacantesDisponibles).toBe(0);
    });

    it('redondea el promedio de asistencia y trata porcentajes ausentes como cero', () => {
        const lista: ParticipanteResumible[] = [
            {
                ...inscripcionesEjemplo[0],
                porcentaje_asistencia: 100,
            },
            {
                ...inscripcionesEjemplo[1],
                porcentaje_asistencia: 50,
            },
            {
                ...inscripcionesEjemplo[2],
                porcentaje_asistencia: undefined,
            },
        ];

        expect(resumirInscripciones(lista, 10).asistenciaPromedio).toBe(50);

        const redondeo: ParticipanteResumible[] = [
            { ...inscripcionesEjemplo[0], porcentaje_asistencia: 100 },
            { ...inscripcionesEjemplo[1], porcentaje_asistencia: 100 },
            { ...inscripcionesEjemplo[2], porcentaje_asistencia: 50 },
        ];

        expect(resumirInscripciones(redondeo, 10).asistenciaPromedio).toBe(83);
    });
});
