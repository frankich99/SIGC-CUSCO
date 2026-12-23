<?php

namespace App\Services;

use App\Models\Curso;
use App\Models\Inscripcion;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use RuntimeException;

class ServicioCertificado
{
    public static function formatearFechaEspanol(Carbon|DateTimeInterface|string|null $fecha): string
    {
        return (new FormateadorAcademicoEspanol)->formatearFecha($fecha);
    }

    public static function formatearRangoFechasEspanol(
        Carbon|DateTimeInterface|string|null $inicio,
        Carbon|DateTimeInterface|string|null $fin,
    ): string {
        return (new FormateadorAcademicoEspanol)->formatearRangoFechas($inicio, $fin);
    }

    public static function formatearNotaTexto(?float $nota): string
    {
        return (new FormateadorAcademicoEspanol)->formatearNotaTexto($nota);
    }

    public static function generarQrSvg(string $url, int $tamano = 200): string
    {
        return (new GeneradorQrSvg)->generar($url, $tamano);
    }

    /**
     * Obtiene los módulos curriculares estructurados para el reverso del certificado.
     *
     * @return array<int, array{numero: string, titulo: string, horas: string, temas: string}>
     */
    public static function obtenerModulosCurso(Curso $curso): array
    {
        $titulo = $curso->titulo;
        $horasPorModulo = max(4, (int) round(($curso->horas ?: 40) / 4));

        if (stripos($titulo, 'Laravel') !== false || stripos($titulo, 'Web') !== false) {
            return [
                [
                    'numero' => 'MÓDULO I',
                    'titulo' => 'Arquitectura de Software y Fundamentos de Laravel 13',
                    'horas' => "{$horasPorModulo} hrs.",
                    'temas' => 'Ecosistema moderno PHP 8.3, Inyección de dependencias, proveedores de servicios y migraciones relacionales.',
                ],
                [
                    'numero' => 'MÓDULO II',
                    'titulo' => 'Inertia.js v3 y Reactividad Moderna con Vue 3',
                    'horas' => "{$horasPorModulo} hrs.",
                    'temas' => 'Aplicaciones SPA sin API REST duplicada, Composition API y gestión reactiva tipada.',
                ],
                [
                    'numero' => 'MÓDULO III',
                    'titulo' => 'Seguridad Institucional, Autenticación Fortify y Políticas RBAC',
                    'horas' => "{$horasPorModulo} hrs.",
                    'temas' => 'Autenticación de dos factores, Passkeys WebAuthn, protección CSRF/XSS y políticas por rol.',
                ],
                [
                    'numero' => 'MÓDULO IV',
                    'titulo' => 'Pruebas Automatizadas, Calidad y Despliegue Continuo',
                    'horas' => "{$horasPorModulo} hrs.",
                    'temas' => 'Pruebas unitarias e integrales, optimización de consultas y canalizaciones CI/CD.',
                ],
            ];
        }

        return [
            [
                'numero' => 'MÓDULO I',
                'titulo' => 'Fundamentos Conceptuales y Marco Normativo Institucional',
                'horas' => "{$horasPorModulo} hrs.",
                'temas' => 'Introducción temática, principios metodológicos, estándares de calidad y contexto aplicativo.',
            ],
            [
                'numero' => 'MÓDULO II',
                'titulo' => 'Herramientas Técnicas y Desarrollo Práctico Especializado',
                'horas' => "{$horasPorModulo} hrs.",
                'temas' => 'Casos prácticos de estudio, aplicación de metodologías especializadas y talleres guiados.',
            ],
            [
                'numero' => 'MÓDULO III',
                'titulo' => 'Implementación Avanzada y Resolución de Problemas',
                'horas' => "{$horasPorModulo} hrs.",
                'temas' => 'Evaluación de escenarios complejos, buenas prácticas profesionales y optimización de procesos.',
            ],
            [
                'numero' => 'MÓDULO IV',
                'titulo' => 'Evaluación Integral, Síntesis y Acreditación de Competencias',
                'horas' => "{$horasPorModulo} hrs.",
                'temas' => 'Presentación de resultados finales, evaluación de competencias adquiridas y conclusiones.',
            ],
        ];
    }

    /**
     * Genera un código de certificado único y determinista.
     */
    public static function generarCodigoCertificado(Inscripcion $inscripcion): string
    {
        $anio = date('Y');

        return "CERT-{$anio}-UNSAAC-".str_pad((string) $inscripcion->curso_id, 3, '0', STR_PAD_LEFT).'-'.str_pad((string) $inscripcion->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Construye el mensaje canónico firmado criptográficamente para un certificado.
     */
    public static function mensajeCanonicoFirma(Inscripcion $inscripcion): string
    {
        $curso = $inscripcion->curso;
        $nota = $inscripcion->nota_final !== null ? (float) $inscripcion->nota_final : 0.0;

        return implode('|', [
            'SIGC-UNSAAC',
            (string) $inscripcion->codigo_certificado,
            $inscripcion->dni,
            $inscripcion->nombre_completo,
            (string) $curso->codigo,
            (string) $curso->horas,
            number_format($nota, 2),
        ]);
    }

    /**
     * Firma HMAC-SHA-256 del mensaje canónico usando la clave secreta del servidor.
     */
    public static function firmar(Inscripcion $inscripcion): string
    {
        if ($inscripcion->nota_final === null) {
            throw new InvalidArgumentException('No se puede firmar un certificado sin calificación vigesimal registrada.');
        }

        return hash_hmac('sha256', self::mensajeCanonicoFirma($inscripcion), self::obtenerClaveFirma());
    }

    /**
     * Genera la firma HMAC permanente para el código QR del diploma.
     */
    public static function generarFirmaQr(Inscripcion $inscripcion): string
    {
        if (empty($inscripcion->codigo_certificado) || empty($inscripcion->hash_certificado)) {
            return '';
        }

        $mensaje = implode('|', [
            'SIGC-QR-V2',
            (string) $inscripcion->codigo_certificado,
            (string) $inscripcion->hash_certificado,
            (string) $inscripcion->curso_id,
        ]);

        return substr(hash_hmac('sha256', $mensaje, self::obtenerClaveFirma()), 0, 32);
    }

    private static function obtenerClaveFirma(): string
    {
        $clave = (string) config('services.sigc.signing_key');
        if ($clave === '') {
            throw new RuntimeException('La clave de firma criptográfica (SIGC_SIGNING_KEY / APP_KEY) no está configurada.');
        }

        return $clave;
    }

    /**
     * Valida en tiempo constante el token criptográfico del QR permanente.
     */
    public static function verificarFirmaQr(Inscripcion $inscripcion, ?string $firma): bool
    {
        if (empty($firma) || empty($inscripcion->codigo_certificado) || empty($inscripcion->hash_certificado)) {
            return false;
        }

        $esperada = self::generarFirmaQr($inscripcion);
        if ($esperada === '') {
            return false;
        }

        return hash_equals($esperada, strtolower(trim($firma)));
    }

    /**
     * Enmascara parcialmente el DNI para consultas públicas por código.
     */
    public static function enmascararDni(?string $dni): string
    {
        $limpio = trim((string) $dni);
        if (strlen($limpio) <= 4) {
            return str_repeat('*', strlen($limpio));
        }

        return str_repeat('*', strlen($limpio) - 4).substr($limpio, -4);
    }

    /**
     * Verifica que el hash almacenado coincida con la firma HMAC-SHA-256 del servidor.
     */
    public static function verificarFirma(Inscripcion $inscripcion): bool
    {
        if (empty($inscripcion->codigo_certificado) || empty($inscripcion->hash_certificado) || $inscripcion->nota_final === null) {
            return false;
        }

        return hash_equals((string) $inscripcion->hash_certificado, self::firmar($inscripcion));
    }

    /**
     * Construye todos los datos listos para mostrar o imprimir un certificado oficial.
     *
     * @return array<string, mixed>
     */
    public static function obtenerDatosCertificado(
        Inscripcion $inscripcion,
        bool $incluirNota = true,
        bool $ocultarDni = false,
        bool $incluirFirmaQr = true,
    ): array {
        $curso = $inscripcion->curso;
        $configuracion = app(ServicioConfiguracionCertificado::class)->resolverParaRenderizar($curso);
        $inicioFormateado = Carbon::parse($curso->fecha_inicio)->format('d/m/Y');
        $finFormateado = Carbon::parse($curso->fecha_fin)->format('d/m/Y');

        $esEmitido = ! empty($inscripcion->codigo_certificado) && ! empty($inscripcion->hash_certificado);
        $codigoCertificado = $inscripcion->codigo_certificado ?: self::generarCodigoCertificado($inscripcion);
        $tieneNota = $inscripcion->nota_final !== null;

        if ($esEmitido) {
            $hashCertificado = (string) $inscripcion->hash_certificado;
            $firmaValida = self::verificarFirma($inscripcion);
        } else {
            // Vista previa sin emitir: firmar sobre un clon con el código generado para no dejar un hash inválido.
            $copiaVistaPrevia = clone $inscripcion;
            $copiaVistaPrevia->setRelation('curso', $curso);
            $copiaVistaPrevia->codigo_certificado = $codigoCertificado;
            $hashCertificado = $tieneNota ? self::firmar($copiaVistaPrevia) : null;
            $firmaValida = false;
        }

        $fechaBaseEmision = ! empty($configuracion['fecha_emision_manual'])
            ? Carbon::parse((string) $configuracion['fecha_emision_manual'])
            : ($inscripcion->certificado_emitido_en ?? $curso->fecha_fin ?? now());

        $emitidoEn = $inscripcion->certificado_emitido_en
            ? $inscripcion->certificado_emitido_en->format('d/m/Y')
            : (! empty($configuracion['fecha_emision_manual']) ? $fechaBaseEmision->format('d/m/Y') : $finFormateado);

        $firmaQr = ($incluirFirmaQr && ! empty($inscripcion->codigo_certificado) && ! empty($inscripcion->hash_certificado))
            ? self::generarFirmaQr($inscripcion)
            : '';

        $urlVerificacion = route('certificados.verificar', ['codigo' => $codigoCertificado]);
        if ($firmaQr !== '') {
            $urlVerificacion .= '?sig='.$firmaQr;
        }

        $qrSvg = ! empty($configuracion['mostrar_qr'])
            ? self::generarQrSvg($urlVerificacion, 220)
            : '';

        $modulos = is_array($configuracion['modulos'] ?? null)
            ? $configuracion['modulos']
            : self::obtenerModulosCurso($curso);

        $notaNumerica = $tieneNota ? (float) $inscripcion->nota_final : null;
        $mostrarNota = $incluirNota && ! empty($configuracion['mostrar_nota']);
        $notaFormateada = $mostrarNota
            ? ($notaNumerica !== null ? number_format($notaNumerica, 2) : null)
            : null;
        $notaTexto = $mostrarNota
            ? ($notaNumerica !== null ? self::formatearNotaTexto($notaNumerica) : 'Pendiente de calificación')
            : 'Calificación reservada (configuración del evento)';

        $rangoFechasFormal = self::formatearRangoFechasEspanol($curso->fecha_inicio, $curso->fecha_fin);
        $fechaEmisionFormal = self::formatearFechaEspanol($fechaBaseEmision);
        $ciudad = trim((string) ($configuracion['ciudad_emision'] ?? 'Cusco')) ?: 'Cusco';
        $ciudadFechaFormal = "{$ciudad}, {$fechaEmisionFormal}";
        $dniEnmascarado = self::enmascararDni($inscripcion->dni);

        return [
            'id' => $inscripcion->id,
            'curso_id' => $curso->id,
            'dni' => $ocultarDni ? $dniEnmascarado : $inscripcion->dni,
            'dni_enmascarado' => $dniEnmascarado,
            'nombre_estudiante' => $inscripcion->nombre_completo,
            'nombre_completo' => $inscripcion->nombre_completo,
            'codigo_curso' => $curso->codigo,
            'titulo_curso' => $curso->titulo,
            'institucion' => (string) ($configuracion['encabezado_institucion'] ?? $curso->institucion),
            'horas' => $curso->horas,
            'porcentaje_asistencia' => $inscripcion->porcentaje_asistencia,
            'fecha_inicio' => $inicioFormateado,
            'fecha_fin' => $finFormateado,
            'rango_fechas_formal' => $rangoFechasFormal,
            'fecha_emision_formal' => $fechaEmisionFormal,
            'ciudad_fecha_formal' => $ciudadFechaFormal,
            'nombre_docente' => (string) ($configuracion['nombre_firmante_docente'] ?? $curso->nombre_docente_mostrar),
            'cargo_docente' => (string) ($configuracion['cargo_firmante_docente'] ?? 'Docente Principal e Investigador'),
            'estado' => $inscripcion->estado,
            'nota_final' => $notaFormateada,
            'nota_final_texto' => $notaTexto,
            'nota_numerica' => $notaFormateada,
            'nota_texto' => $notaTexto,
            'codigo_certificado' => $codigoCertificado,
            'hash_certificado' => $hashCertificado,
            'firma_valida' => $firmaValida,
            'firma_qr' => $firmaQr,
            'qr_permanente' => true,
            'certificado_emitido_en' => $emitidoEn,
            'url_verificacion' => $urlVerificacion,
            'qr_svg' => $qrSvg,
            'modulos' => $modulos,
            'configuracion_plantilla' => $configuracion,
        ];
    }
}
