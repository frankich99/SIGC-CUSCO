<?php

use App\DTOs\PersonaDni;

it('normaliza espacios y campos de respuesta de PeruDevs al construir PersonaDni', function (): void {
    $persona = PersonaDni::desdePeruDevs([
        'numero' => ' 71234567 ',
        'nombres' => '  JUAN CARLOS ',
        'apellido_paterno' => ' QUISPE ',
        'apellido_materno' => ' HUAMAN  ',
        'nombre_completo' => ' JUAN CARLOS QUISPE HUAMAN ',
    ]);

    expect($persona->aArreglo())->toBe([
        'dni' => '71234567',
        'nombres' => 'JUAN CARLOS',
        'apellido_paterno' => 'QUISPE',
        'apellido_materno' => 'HUAMAN',
        'nombre_completo' => 'JUAN CARLOS QUISPE HUAMAN',
    ]);
});

it('usa el DNI de respaldo cuando la carga externa no incluye identificador', function (): void {
    $persona = PersonaDni::desdePeruDevs([
        'nombres' => 'MARIA ELENA',
        'apellido_paterno' => 'CCAHUANA',
        'apellido_materno' => 'ROJAS',
    ], '45678912');

    expect($persona->dni)->toBe('45678912');
    expect($persona->nombres)->toBe('MARIA ELENA');
});
