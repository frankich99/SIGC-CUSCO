<?php

namespace App\DTOs;

readonly class PersonaDni
{
    public function __construct(
        public string $dni,
        public string $nombres,
        public string $apellidoPaterno,
        public string $apellidoMaterno,
        public string $nombreCompleto,
    ) {}

    /**
     * Construye el objeto de transferencia desde la respuesta de la API PeruDevs.
     *
     * @param  array<string, mixed>  $datos
     */
    public static function desdePeruDevs(array $datos, ?string $dniRespaldo = null): self
    {
        return new self(
            dni: trim((string) ($datos['id'] ?? $datos['dni'] ?? $datos['numero'] ?? $dniRespaldo ?? '')),
            nombres: trim((string) ($datos['nombres'] ?? '')),
            apellidoPaterno: trim((string) ($datos['apellido_paterno'] ?? '')),
            apellidoMaterno: trim((string) ($datos['apellido_materno'] ?? '')),
            nombreCompleto: trim((string) ($datos['nombre_completo'] ?? '')),
        );
    }

    /**
     * Convierte los datos de la persona a un arreglo asociativo en español.
     *
     * @return array<string, string>
     */
    public function aArreglo(): array
    {
        return [
            'dni' => $this->dni,
            'nombres' => $this->nombres,
            'apellido_paterno' => $this->apellidoPaterno,
            'apellido_materno' => $this->apellidoMaterno,
            'nombre_completo' => $this->nombreCompleto,
        ];
    }
}
