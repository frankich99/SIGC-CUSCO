<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Support\Carbon;

class CertificateService
{
    /**
     * Formatea una fecha en prosa formal en español: "08 de octubre de 2026".
     */
    public static function formatSpanishDate(Carbon|\DateTimeInterface|string|null $date): string
    {
        return (new SpanishAcademicFormatter)->formatDate($date);
    }

    /**
     * Formatea el rango académico en prosa formal en español:
     * Ejemplos:
     * - "del 19 de enero al 28 de febrero de 2026"
     * - "del 01 al 31 de marzo de 2026"
     */
    public static function formatSpanishDateRange(Carbon|\DateTimeInterface|string|null $start, Carbon|\DateTimeInterface|string|null $end): string
    {
        return (new SpanishAcademicFormatter)->formatDateRange($start, $end);
    }

    /**
     * Convierte la nota numérica a su representación oficial en texto académico.
     */
    public static function formatGradeText(?float $grade): string
    {
        return (new SpanishAcademicFormatter)->formatGradeText($grade);
    }

    /**
     * Genera el SVG del código QR permanente para verificación.
     */
    public static function generateQrSvg(string $url, int $size = 200): string
    {
        return (new QrSvgGenerator)->generate($url, $size);
    }

    /**
     * Obtiene los módulos curriculares estructurados para el reverso del certificado.
     *
     * @return array<int, array{number: string, title: string, hours: string, topics: string}>
     */
    public static function getCourseModules(Course $course): array
    {
        $title = $course->title;
        $hoursPerModule = max(4, (int) round(($course->hours ?: 40) / 4));

        if (stripos($title, 'Laravel') !== false || stripos($title, 'Web') !== false) {
            return [
                [
                    'number' => 'MÓDULO I',
                    'title' => 'Arquitectura de Software y Fundamentos de Laravel 13',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'Ecosistema moderno PHP 8.3, Inyección de dependencias, Service Providers, Enrutamiento tipado y Migraciones robustas.',
                ],
                [
                    'number' => 'MÓDULO II',
                    'title' => 'Inertia.js v3 y Reactividad Moderna con Vue 3',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'Single Page Applications sin API REST intermedia, Composition API, Gestión de estados reactivos y Optimistic UI.',
                ],
                [
                    'number' => 'MÓDULO III',
                    'title' => 'Seguridad Corporativa, Autenticación Fortify y Políticas',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'Two-Factor Authentication (2FA), Protección CSRF/XSS, Laravel Fortify headless, Gates, Policies y Roles RBAC.',
                ],
                [
                    'number' => 'MÓDULO IV',
                    'title' => 'Testing Automatizado con Pest, Rendimiento y Despliegue',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'Pruebas unitarias e integrales en Pest, Optimización de consultas Eloquent, Caché distribuido y Despliegue continuo.',
                ],
            ];
        }

        if (stripos($title, 'Ciberseguridad') !== false || stripos($title, 'Hacking') !== false) {
            return [
                [
                    'number' => 'MÓDULO I',
                    'title' => 'Fundamentos de Ciberseguridad y Gestión de Vulnerabilidades',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'Normativas ISO 27001, Modelo MITRE ATT&CK, Superficie de ataque y Análisis de riesgos en infraestructura.',
                ],
                [
                    'number' => 'MÓDULO II',
                    'title' => 'Reconocimiento, Escaneo y Técnicas de Ethical Hacking',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'Fase de reconocimiento OSINT, Auditoría de puertos con Nmap, Detección de servicios y Escáneres automatizados.',
                ],
                [
                    'number' => 'MÓDULO III',
                    'title' => 'Seguridad Perimetral, Redes Corporativas y Firewalls',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'Segmentación VLAN, IDS/IPS, Reglas de filtrado iptables/pfSense y Mitigación de ataques DDoS y Spoofing.',
                ],
                [
                    'number' => 'MÓDULO IV',
                    'title' => 'Respuesta a Incidentes y Criptografía Aplicada',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'Preservación de evidencia digital, Criptografía simétrica/asimétrica, Certificados TLS/SSL y Hardening de servidores.',
                ],
            ];
        }

        if (stripos($title, 'Scrum') !== false || stripos($title, 'Ágil') !== false || stripos($title, 'Proyectos') !== false) {
            return [
                [
                    'number' => 'MÓDULO I',
                    'title' => 'Marcos de Trabajo Ágiles y Manifiesto de Software',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'Principios ágiles, Roles en Scrum (Product Owner, Scrum Master, Developers) y Fundamentos de Kanban y XP.',
                ],
                [
                    'number' => 'MÓDULO II',
                    'title' => 'Gestión de Product Backlog y Estimación de Historias',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'User Stories, Criterios de Aceptación (DoD), Planning Poker, Priorización MoSCoW y Refinamiento continuo.',
                ],
                [
                    'number' => 'MÓDULO III',
                    'title' => 'Ejecución del Sprint, Ceremonias y Métricas Ágiles',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'Sprint Planning, Daily Standups, Gráficos Burndown/Burnup, Cálculo de Velocidad y Gestión visual del flujo WIP.',
                ],
                [
                    'number' => 'MÓDULO IV',
                    'title' => 'Sprint Review, Retrospectivas y Escalabilidad Organizacional',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'Demostración de incrementos con valor, Técnicas de retrospectiva efectiva, Dinámicas de equipo y Marcos escalados (SAFe/Nexus).',
                ],
            ];
        }

        if (stripos($title, 'Python') !== false || stripos($title, 'Datos') !== false) {
            return [
                [
                    'number' => 'MÓDULO I',
                    'title' => 'Fundamentos de Python y Manipulación Numérica',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'Estructuras de datos nativas, Operaciones vectorizadas con NumPy y Procesamiento tabular con Pandas.',
                ],
                [
                    'number' => 'MÓDULO II',
                    'title' => 'Limpieza, Transformación y Extracción de Datos (ETL)',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'Tratamiento de valores nulos, Normalización, Cruce de datasets complejos y Consultas optimizadas.',
                ],
                [
                    'number' => 'MÓDULO III',
                    'title' => 'Análisis Exploratorio y Visualización Interactiva',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'Gráficos estadísticos con Matplotlib y Seaborn, Dashboards analíticos y Análisis de correlaciones.',
                ],
                [
                    'number' => 'MÓDULO IV',
                    'title' => 'Modelado Predictivo y Análisis Estadístico Avanzado',
                    'hours' => "{$hoursPerModule} hrs.",
                    'topics' => 'Regresiones, Clasificadores básicos con Scikit-Learn, Métricas de precisión y Generación de reportes ejecutivos.',
                ],
            ];
        }

        // Módulos genéricos estructurados de alta calidad para cualquier otro curso universitario
        return [
            [
                'number' => 'MÓDULO I',
                'title' => 'Fundamentos Conceptuales y Marco Normativo Institucional',
                'hours' => "{$hoursPerModule} hrs.",
                'topics' => 'Introducción temática, Principios metodológicos, Estándares de calidad y Contexto aplicativo.',
            ],
            [
                'number' => 'MÓDULO II',
                'title' => 'Herramientas Técnicas y Desarrollo Práctico Especializado',
                'hours' => "{$hoursPerModule} hrs.",
                'topics' => 'Casos prácticos de estudio, Aplicación de metodologías especializadas y Talleres guiados.',
            ],
            [
                'number' => 'MÓDULO III',
                'title' => 'Implementación Avanzada y Resolución de Problemas',
                'hours' => "{$hoursPerModule} hrs.",
                'topics' => 'Evaluación de escenarios complejos, Buenas prácticas profesionales y Optimización de procesos.',
            ],
            [
                'number' => 'MÓDULO IV',
                'title' => 'Evaluación Integral, Síntesis y Acreditación de Competencias',
                'hours' => "{$hoursPerModule} hrs.",
                'topics' => 'Presentación de proyecto final, Evaluación de competencias adquiridas y Conclusiones del programa.',
            ],
        ];
    }

    /**
     * Genera un código de certificado único y determinista.
     */
    public static function makeCertificateCode(Enrollment $enrollment): string
    {
        $year = date('Y');

        return "CERT-{$year}-UNSAAC-".str_pad((string) $enrollment->course_id, 3, '0', STR_PAD_LEFT).'-'.str_pad((string) $enrollment->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Devuelve el mensaje canónico que se firma para un certificado.
     */
    public static function signaturePayload(Enrollment $enrollment): string
    {
        $course = $enrollment->course;
        $grade = $enrollment->final_grade !== null ? (float) $enrollment->final_grade : 0.0;

        return implode('|', [
            'SIGC-UNSAAC',
            (string) $enrollment->certificate_code,
            $enrollment->dni,
            $enrollment->full_name,
            (string) $course->code,
            (string) $course->hours,
            number_format($grade, 2),
        ]);
    }

    /**
     * Firma HMAC-SHA-256 del payload canónico con el secreto de la aplicación.
     */
    public static function sign(Enrollment $enrollment): string
    {
        if ($enrollment->final_grade === null) {
            throw new \InvalidArgumentException('No se puede firmar un certificado sin calificación vigesimal registrada.');
        }

        return hash_hmac('sha256', self::signaturePayload($enrollment), (string) config('services.sigc.signing_key'));
    }

    /**
     * Genera la firma HMAC permanente (sin vencimiento) del enlace QR del certificado.
     */
    public static function makeQrSignature(Enrollment $enrollment): string
    {
        if (empty($enrollment->certificate_code) || empty($enrollment->certificate_hash)) {
            return '';
        }

        $message = implode('|', [
            'SIGC-QR-V2',
            (string) $enrollment->certificate_code,
            (string) $enrollment->certificate_hash,
            (string) $enrollment->course_id,
        ]);

        return substr(hash_hmac('sha256', $message, (string) config('services.sigc.signing_key')), 0, 32);
    }

    /**
     * Valida en tiempo constante la firma criptográfica del QR permanente del certificado.
     */
    public static function verifyQrSignature(Enrollment $enrollment, ?string $signature): bool
    {
        if (empty($signature) || empty($enrollment->certificate_code) || empty($enrollment->certificate_hash)) {
            return false;
        }

        $expected = self::makeQrSignature($enrollment);
        if ($expected === '') {
            return false;
        }

        return hash_equals($expected, strtolower(trim($signature)));
    }

    /**
     * Enmascara un DNI para vistas públicas sin exponer el documento completo.
     */
    public static function maskDni(?string $dni): string
    {
        $clean = trim((string) $dni);
        if (strlen($clean) <= 4) {
            return str_repeat('*', strlen($clean));
        }

        return str_repeat('*', strlen($clean) - 4).substr($clean, -4);
    }

    /**
     * Verifica que la huella almacenada corresponda al certificado firmado.
     */
    public static function verifySignature(Enrollment $enrollment): bool
    {
        if (empty($enrollment->certificate_code) || empty($enrollment->certificate_hash) || $enrollment->final_grade === null) {
            return false;
        }

        return hash_equals((string) $enrollment->certificate_hash, self::sign($enrollment));
    }

    /**
     * Construye el payload completo y enriquecido para un certificado oficial.
     *
     * @return array<string, mixed>
     */
    public static function getCertificatePayload(Enrollment $enrollment, bool $includeGrade = true, bool $maskDni = false): array
    {
        $course = $enrollment->course;
        $config = app(CourseCertificateConfigService::class)->resolveForRender($course);
        $formattedStart = Carbon::parse($course->start_date)->format('d/m/Y');
        $formattedEnd = Carbon::parse($course->end_date)->format('d/m/Y');

        // El código y la huella solo se persisten en la emisión oficial (acta cerrada).
        // Aquí se calculan en memoria para mostrar el diploma sin escribir en una ruta de lectura.
        $certCode = $enrollment->certificate_code ?: self::makeCertificateCode($enrollment);
        $hasGrade = $enrollment->final_grade !== null;
        $certHash = $enrollment->certificate_hash ?: ($hasGrade ? self::sign($enrollment) : null);
        $signatureValid = ! empty($enrollment->certificate_code) && ! empty($enrollment->certificate_hash)
            ? self::verifySignature($enrollment)
            : false;

        $issuedBaseDate = ! empty($config['issue_date_override'])
            ? Carbon::parse((string) $config['issue_date_override'])
            : ($enrollment->certificate_issued_at ?? $course->end_date ?? now());

        $issuedAt = $enrollment->certificate_issued_at
            ? $enrollment->certificate_issued_at->format('d/m/Y')
            : (! empty($config['issue_date_override']) ? $issuedBaseDate->format('d/m/Y') : $formattedEnd);

        $qrSignature = (! empty($enrollment->certificate_code) && ! empty($enrollment->certificate_hash))
            ? self::makeQrSignature($enrollment)
            : '';

        // URL permanente sin vencimiento y sin DNI en querystring (Ley N.º 29733)
        $verificationUrl = route('certificates.verify', ['code' => $certCode]);
        if ($qrSignature !== '') {
            $verificationUrl .= '?sig='.$qrSignature;
        }

        // SVG QR nítido permanente
        $qrSvg = ! empty($config['show_qr'])
            ? self::generateQrSvg($verificationUrl, 220)
            : '';

        // Módulos del temario (personalizados o extraídos del curso)
        $modules = is_array($config['modules'] ?? null) ? $config['modules'] : self::getCourseModules($course);

        $gradeNumeric = $hasGrade ? (float) $enrollment->final_grade : null;
        $showGrade = $includeGrade && ! empty($config['show_grade']);
        $gradeFormatted = $showGrade
            ? ($gradeNumeric !== null ? number_format($gradeNumeric, 2) : null)
            : null;
        $gradeText = $showGrade
            ? ($gradeNumeric !== null ? self::formatGradeText($gradeNumeric) : 'Pendiente de calificación')
            : 'Calificación reservada (configuración del evento)';

        $dateRangeFormal = self::formatSpanishDateRange($course->start_date, $course->end_date);
        $issuedFormal = self::formatSpanishDate($issuedBaseDate);
        $cityName = trim((string) ($config['issue_city'] ?? 'Cusco')) ?: 'Cusco';
        $cityIssuedFormal = "{$cityName}, {$issuedFormal}";
        $maskedDni = self::maskDni($enrollment->dni);

        return [
            'id' => $enrollment->id,
            'course_id' => $course->id,
            'dni' => $maskDni ? $maskedDni : $enrollment->dni,
            'dni_masked' => $maskedDni,
            'student_name' => $enrollment->full_name,
            'full_name' => $enrollment->full_name,
            'course_code' => $course->code,
            'course_title' => $course->title,
            'institution' => (string) ($config['institution_header'] ?? $course->institution),
            'hours' => $course->hours,
            'attendance_percentage' => $enrollment->attendance_percentage,
            'start_date' => $formattedStart,
            'end_date' => $formattedEnd,
            'date_range_formal' => $dateRangeFormal,
            'issued_date_formal' => $issuedFormal,
            'city_issued_formal' => $cityIssuedFormal,
            'instructor_name' => (string) ($config['instructor_signer_name'] ?? $course->instructor_display_name),
            'instructor_title' => (string) ($config['instructor_signer_title'] ?? 'Docente Principal e Investigador'),
            'status' => $enrollment->status,
            'final_grade' => $gradeFormatted,
            'final_grade_text' => $gradeText,
            'grade_numeric' => $gradeFormatted,
            'grade_text' => $gradeText,
            'certificate_code' => $certCode,
            'certificate_hash' => $certHash,
            'signature_valid' => $signatureValid,
            'qr_signature' => $qrSignature,
            'qr_permanent' => true,
            'certificate_issued_at' => $issuedAt,
            'verification_url' => $verificationUrl,
            'qr_svg' => $qrSvg,
            'modules' => $modules,
            'template_config' => $config,
        ];
    }
}
