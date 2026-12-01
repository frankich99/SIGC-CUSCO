<?php

namespace App\Http\Controllers;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Services\CertificateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SgdController extends Controller
{
    /**
     * Consulta interoperable para el Sistema de Gestión Documental (SGD) Cero Papel.
     * Requiere sesión autenticada de personal autorizado o token de interoperabilidad configurado.
     */
    public function servantRecords(Request $request, string $dni): JsonResponse
    {
        $user = $request->user();
        $isStaff = $user !== null && ($user->isAdmin() || $user->isDocente());
        $configuredToken = (string) config('services.sigc.sgd_token', '');
        $providedToken = (string) ($request->bearerToken() ?: $request->header('X-SGD-Token', ''));
        $hasValidToken = $configuredToken !== '' && $providedToken !== '' && hash_equals($configuredToken, $providedToken);

        if (! $isStaff && ! $hasValidToken) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado para consultar el legajo SGD del servidor municipal.',
            ], 401);
        }

        $cleanDni = trim($dni);
        if (! preg_match('/^\d{8}$/', $cleanDni)) {
            return response()->json([
                'success' => false,
                'message' => 'El DNI debe contener exactamente 8 dígitos.',
            ], 422);
        }

        $enrollments = Enrollment::with(['course.instructor:id,name,paterno,materno'])
            ->where('dni', $cleanDni)
            ->where('status', '!=', EnrollmentStatus::Cancelado->value)
            ->whereNotNull('certificate_code')
            ->whereNotNull('certificate_hash')
            ->latest('id')
            ->get()
            ->filter(fn (Enrollment $enrollment): bool => CertificateService::verifySignature($enrollment))
            ->values();

        $totalHours = (int) $enrollments->sum(fn (Enrollment $e): int => (int) ($e->course->hours ?: 0));

        return response()->json([
            'success' => true,
            'institution' => 'Municipalidad Distrital de San Jerónimo',
            'system' => 'SIGC-MDSJ Interoperabilidad SGD Cero Papel',
            'dni' => $cleanDni,
            'servant_name' => $enrollments->first()?->full_name,
            'student_name' => $enrollments->first()?->full_name,
            'organizational_unit' => $enrollments->first()?->organizational_unit,
            'position' => $enrollments->first()?->position,
            'total_accredited_hours' => $totalHours,
            'certificates_count' => $enrollments->count(),
            'records' => $enrollments->map(fn (Enrollment $e): array => [
                'certificate_code' => $e->certificate_code,
                'certificate_hash' => $e->certificate_hash,
                'course_code' => $e->course->code,
                'course_title' => $e->course->title,
                'pdp_code' => $e->course->pdp_code,
                'hours' => $e->course->hours,
                'final_grade' => $e->final_grade,
                'issued_at' => $e->certificate_issued_at?->toIso8601String(),
                'verification_url' => route('certificates.index', ['code' => $e->certificate_code]),
            ]),
        ]);
    }
}
