import { describe, expect, it } from 'vite-plus/test';
import {
    INSIGNIAS_TEMA,
    obtenerInsigniaEstadoCurso,
    obtenerInsigniaEstadoInscripcion,
    obtenerInsigniaRolUsuario,
} from './tema';

describe('insignias de estado y rol del tema institucional', () => {
    describe('obtenerInsigniaEstadoCurso', () => {
        it.each([
            ['abierto', 'Inscripción Abierta', INSIGNIAS_TEMA.abierto],
            ['en_curso', 'En Curso', INSIGNIAS_TEMA.en_curso],
            ['cerrado', 'Cerrado', INSIGNIAS_TEMA.cerrado],
            ['concluido', 'Concluido', INSIGNIAS_TEMA.concluido],
            ['agotado', 'Agotado', INSIGNIAS_TEMA.agotado],
            ['cancelado', 'Cancelado', INSIGNIAS_TEMA.cancelado],
        ])(
            'devuelve etiqueta y clase correcta para "%s"',
            (estado, etiqueta, clase) => {
                expect(obtenerInsigniaEstadoCurso(estado)).toEqual({
                    etiqueta,
                    clase,
                });
            },
        );

        it('aplica respaldo en mayúsculas para estados desconocidos o ausentes', () => {
            expect(obtenerInsigniaEstadoCurso('en_espera')).toEqual({
                etiqueta: 'EN ESPERA',
                clase: INSIGNIAS_TEMA.concluido,
            });
            expect(obtenerInsigniaEstadoCurso(null)).toEqual({
                etiqueta: 'DESCONOCIDO',
                clase: INSIGNIAS_TEMA.concluido,
            });
            expect(obtenerInsigniaEstadoCurso(undefined)).toEqual({
                etiqueta: 'DESCONOCIDO',
                clase: INSIGNIAS_TEMA.concluido,
            });
        });
    });

    describe('obtenerInsigniaEstadoInscripcion', () => {
        it.each([
            ['aprobado', 'Aprobado', INSIGNIAS_TEMA.aprobado],
            ['en_curso', 'En Curso', INSIGNIAS_TEMA.en_curso],
            ['inscrito', 'Inscrito', INSIGNIAS_TEMA.inscrito],
            ['reprobado', 'Reprobado', INSIGNIAS_TEMA.reprobado],
            ['cancelado', 'Cancelado', INSIGNIAS_TEMA.cancelado],
        ])(
            'devuelve etiqueta y clase correcta para "%s"',
            (estado, etiqueta, clase) => {
                expect(obtenerInsigniaEstadoInscripcion(estado)).toEqual({
                    etiqueta,
                    clase,
                });
            },
        );

        it('aplica respaldo en mayúsculas para estados desconocidos o ausentes', () => {
            expect(obtenerInsigniaEstadoInscripcion('pre_inscrito')).toEqual({
                etiqueta: 'PRE INSCRITO',
                clase: INSIGNIAS_TEMA.concluido,
            });
            expect(obtenerInsigniaEstadoInscripcion(null)).toEqual({
                etiqueta: 'REGISTRADO',
                clase: INSIGNIAS_TEMA.concluido,
            });
            expect(obtenerInsigniaEstadoInscripcion('')).toEqual({
                etiqueta: 'REGISTRADO',
                clase: INSIGNIAS_TEMA.concluido,
            });
        });
    });

    describe('obtenerInsigniaRolUsuario', () => {
        it('retorna metadatos para superadmin', () => {
            const superadmin = obtenerInsigniaRolUsuario('superadmin');
            expect(superadmin.clave).toBe('superadmin');
            expect(superadmin.etiquetaCorta).toBe('Super Admin');
            expect(superadmin.etiqueta).toBe('Super Administrador');
        });

        it('retorna metadatos para admin y docente', () => {
            const admin = obtenerInsigniaRolUsuario('admin');
            expect(admin.clave).toBe('admin');
            expect(admin.etiquetaCorta).toBe('Administrador');
            expect(admin.etiqueta).toBe('Administrador General');

            const docente = obtenerInsigniaRolUsuario('docente');
            expect(docente.clave).toBe('docente');
            expect(docente.etiquetaCorta).toBe('Docente');
            expect(docente.etiqueta).toBe('Docente / Instructor');
        });

        it.each([['participante'], ['otro_rol'], [null], [undefined]])(
            'retorna insignia de participante para "%s"',
            (rol) => {
                const insignia = obtenerInsigniaRolUsuario(rol);
                expect(insignia.clave).toBe('participante');
                expect(insignia.etiquetaCorta).toBe('Participante');
                expect(insignia.etiqueta).toBe('Participante / Alumno');
            },
        );
    });
});
