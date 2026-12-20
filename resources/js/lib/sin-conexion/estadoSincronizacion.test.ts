import { describe, expect, it } from 'vite-plus/test';
import { insigniaSincronizacion } from './estadoSincronizacion';

describe('insigniaSincronizacion del kiosco sin conexión', () => {
    it('prioriza el estado sin conexión e informa cuántas marcas están en cola', () => {
        expect(
            insigniaSincronizacion({
                sinConexion: true,
                sincronizando: false,
                pendientes: 3,
                sincronizadas: 0,
            }),
        ).toEqual({
            estado: 'sin_conexion',
            etiqueta: 'Sin conexión · 3 pendientes',
        });

        expect(
            insigniaSincronizacion({
                sinConexion: true,
                sincronizando: true,
                pendientes: 1,
                sincronizadas: 4,
            }),
        ).toEqual({
            estado: 'sin_conexion',
            etiqueta: 'Sin conexión · 1 pendiente',
        });

        expect(
            insigniaSincronizacion({
                sinConexion: true,
                sincronizando: false,
                pendientes: 0,
                sincronizadas: 2,
            }),
        ).toEqual({
            estado: 'sin_conexion',
            etiqueta: 'Sin conexión',
        });
    });

    it('muestra estado sincronizando, pendiente, sincronizado u oculto según la cola', () => {
        expect(
            insigniaSincronizacion({
                sinConexion: false,
                sincronizando: true,
                pendientes: 1,
                sincronizadas: 0,
            }),
        ).toEqual({
            estado: 'sincronizando',
            etiqueta: 'Enviando 1 pendiente…',
        });

        expect(
            insigniaSincronizacion({
                sinConexion: false,
                sincronizando: true,
                pendientes: 4,
                sincronizadas: 0,
            }),
        ).toEqual({
            estado: 'sincronizando',
            etiqueta: 'Enviando 4 pendientes…',
        });

        expect(
            insigniaSincronizacion({
                sinConexion: false,
                sincronizando: false,
                pendientes: 1,
                sincronizadas: 0,
            }),
        ).toEqual({
            estado: 'pendiente',
            etiqueta: '1 pendiente por enviar',
        });

        expect(
            insigniaSincronizacion({
                sinConexion: false,
                sincronizando: false,
                pendientes: 6,
                sincronizadas: 0,
            }),
        ).toEqual({
            estado: 'pendiente',
            etiqueta: '6 pendientes por enviar',
        });

        expect(
            insigniaSincronizacion({
                sinConexion: false,
                sincronizando: false,
                pendientes: 0,
                sincronizadas: 5,
            }),
        ).toEqual({
            estado: 'sincronizado',
            etiqueta: 'Todo sincronizado',
        });

        expect(
            insigniaSincronizacion({
                sinConexion: false,
                sincronizando: false,
                pendientes: 0,
                sincronizadas: 0,
            }),
        ).toEqual({
            estado: 'oculto',
            etiqueta: '',
        });
    });

    it('no muestra sincronizando sin pendientes y acota cantidades negativas a cero', () => {
        expect(
            insigniaSincronizacion({
                sinConexion: false,
                sincronizando: true,
                pendientes: 0,
                sincronizadas: 0,
            }),
        ).toEqual({
            estado: 'oculto',
            etiqueta: '',
        });

        expect(
            insigniaSincronizacion({
                sinConexion: false,
                sincronizando: true,
                pendientes: 0,
                sincronizadas: 2,
            }),
        ).toEqual({
            estado: 'sincronizado',
            etiqueta: 'Todo sincronizado',
        });

        expect(
            insigniaSincronizacion({
                sinConexion: false,
                sincronizando: true,
                pendientes: -5,
                sincronizadas: 0,
            }),
        ).toEqual({
            estado: 'oculto',
            etiqueta: '',
        });

        expect(
            insigniaSincronizacion({
                sinConexion: true,
                sincronizando: false,
                pendientes: -2,
                sincronizadas: 0,
            }),
        ).toEqual({
            estado: 'sin_conexion',
            etiqueta: 'Sin conexión',
        });
    });
});
