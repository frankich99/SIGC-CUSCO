<?php

namespace App\Http\Controllers;

use App\Contracts\ServicioConsultaDni;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ControladorDni extends Controller
{
    /**
     * Consulta datos de identificación ciudadana por número de DNI (8 dígitos).
     */
    public function consultar(Request $solicitud, string $dni, ServicioConsultaDni $servicioDni): JsonResponse
    {
        $dniLimpio = trim($dni);

        if (! preg_match('/^\d{8}$/', $dniLimpio)) {
            return response()->json([
                'exito' => false,
                'datos' => null,
                'mensaje' => 'El DNI debe contener exactamente 8 dígitos numéricos.',
            ], 422);
        }

        $persona = $servicioDni->buscar($dniLimpio);

        if (! $persona) {
            return response()->json([
                'exito' => false,
                'datos' => null,
                'mensaje' => 'No se encontraron datos para el DNI ingresado.',
            ], 404);
        }

        return response()->json([
            'exito' => true,
            'datos' => [
                'dni' => $persona->dni,
                'nombres' => $persona->nombres,
                'apellido_paterno' => $persona->apellidoPaterno,
                'apellido_materno' => $persona->apellidoMaterno,
                'paterno' => $persona->apellidoPaterno,
                'materno' => $persona->apellidoMaterno,
                'nombre_completo' => $persona->nombreCompleto,
            ],
            'mensaje' => 'Datos obtenidos correctamente.',
        ]);
    }
}
