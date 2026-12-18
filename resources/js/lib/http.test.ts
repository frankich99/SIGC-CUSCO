import { describe, expect, it } from 'vite-plus/test';
import { firstErrorMessage } from './http';

describe('firstErrorMessage para respuestas JSON en español', () => {
    it('prioriza errores de validación de Laravel y extrae la propiedad mensaje en español', () => {
        expect(
            firstErrorMessage(
                {
                    errors: {
                        dni: ['El DNI debe contener exactamente 8 dígitos.'],
                    },
                    mensaje: 'Datos inválidos.',
                },
                'Error genérico',
            ),
        ).toBe('El DNI debe contener exactamente 8 dígitos.');

        expect(
            firstErrorMessage(
                {
                    exito: false,
                    mensaje: 'El certificado no supera la verificación HMAC.',
                },
                'Error genérico',
            ),
        ).toBe('El certificado no supera la verificación HMAC.');

        expect(firstErrorMessage(null, 'Respaldo por defecto')).toBe(
            'Respaldo por defecto',
        );
    });
});
