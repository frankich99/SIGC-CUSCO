<?php

namespace App\Contracts;

use App\DTOs\PersonaDni;

interface ServicioConsultaDni
{
    /**
     * Consulta los datos de identificación de un ciudadano por número de DNI (8 dígitos).
     */
    public function buscar(string $dni): ?PersonaDni;
}
