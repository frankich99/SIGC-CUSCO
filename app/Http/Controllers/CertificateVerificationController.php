<?php

namespace App\Http\Controllers;

use App\Enums\EnrollmentStatus;
use App\Http\Requests\VerifyCertificateIntegrityRequest;
use App\Models\Enrollment;
use App\Services\CertificateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CertificateVerificationController extends Controller
{
    /**
     * Renderiza el portal público de verificación de certificados.
     */
    public function portal(Request $request): InertiaResponse
    {
        return Inertia::render('certificates/Index', [
            'initialDni' => (string) $request->query('dni', ''),
            'initialCode' => (string) $request->query('code', ''),
            'initialSig' => (string) $request->query('sig', ''),
        ]);
    }

    /**
     * Alias heredado (/certificados) que preserva únicamente código y firma QR sin DNI en la URL.
     */
    public function legacyPortalRedirect(Request $request): RedirectResponse
    {
        return redirect()->route('certificates.index', array_filter([
            'code' => $request->query('code'),
            'sig' => $request->query('sig'),
        ]));
    }

    /**
     * Redirige desde un código corto hacia el portal evitando exponer el DNI en la URL.
     */
    public function verifyRedirect(Request $request, string $code): RedirectResponse
    {
        $sig = trim((string) $request->query('sig', ''));

        return redirect()->route('certificates.index', array_filter([
            'code' => $code,
            'sig' => $sig !== '' ? $sig : null,
        ]));
    }

    /**
     * Consulta pública y verificación HMAC-SHA256 de certificados oficiales emitidos.
     */
    public function lookup(Request $request): JsonResponse
    {
        $dni = trim((string) $request->query('dni', ''));
        $code = trim((string) $request->query('code', ''));
        $sig = trim((string) $request->query('sig', ''));

        if (! empty($code) && empty($dni)) {
            $single = Enrollment::with(['course.instructor:id,name,paterno,materno', 'course.certificateSetting', 'course.materials'])
                ->where('certificate_code', $code)
                ->where('status', '!=', EnrollmentStatus::Cancelado->value)
                ->whereNotNull('certificate_code')
                ->whereNotNull('certificate_hash')
                ->whereNotNull('certificate_issued_at')
                ->first();

            if (! $single) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontró ningún certificado emitido con el código proporcionado.',
                    'records' => [],
                ], 404);
            }

            if (! CertificateService::verifySignature($single)) {
                return response()->json([
                    'success' => false,
                    'signature_valid' => false,
                    'message' => 'El certificado encontrado no supera la verificación criptográfica HMAC-SHA256.',
                    'records' => [],
                ], 422);
            }

            $qrSignatureValid = $sig === '' ? null : CertificateService::verifyQrSignature($single, $sig);
            if ($qrSignatureValid === false) {
                return response()->json([
                    'success' => false,
                    'signature_valid' => false,
                    'qr_signature_valid' => false,
                    'message' => 'El token criptográfico del código QR escaneado es inválido o fue alterado.',
                    'records' => [],
                ], 422);
            }

            $user = $request->user();
            $canSeeSensitive = $user !== null
                && ($user->isAdmin() || $user->isDocente() || $user->dni === $single->dni);

            $certificateSetting = $single->course->certificateSetting;
            $showDniSetting = $certificateSetting ? $certificateSetting->show_student_dni : true;
            $maskDni = ! $canSeeSensitive || ! $showDniSetting;

            return response()->json([
                'success' => true,
                'dni' => $maskDni ? CertificateService::maskDni($single->dni) : $single->dni,
                'qr_signature_valid' => $qrSignatureValid,
                'student_name' => $single->full_name,
                'records' => [CertificateService::getCertificatePayload($single, true, $maskDni)],
            ]);
        }

        if (! preg_match('/^\d{8}$/', $dni)) {
            return response()->json([
                'success' => false,
                'message' => 'Ingrese un número de DNI válido de 8 dígitos.',
                'records' => [],
            ], 422);
        }

        $enrollments = Enrollment::with(['course.instructor:id,name,paterno,materno', 'course.certificateSetting', 'course.materials'])
            ->where('dni', $dni)
            ->where('status', '!=', 'cancelado')
            ->whereNotNull('certificate_code')
            ->whereNotNull('certificate_hash')
            ->whereNotNull('certificate_issued_at')
            ->latest('id')
            ->get()
            ->filter(fn (Enrollment $enrollment): bool => CertificateService::verifySignature($enrollment))
            ->values();

        if ($request->boolean('check_only')) {
            $first = $enrollments->first();

            return response()->json([
                'success' => true,
                'dni' => $dni,
                'has_records' => $first !== null,
                'student_name' => $first?->full_name,
            ]);
        }

        $user = $request->user();
        $canViewGrades = $user !== null
            && ($user->isAdmin() || $user->isDocente() || $user->dni === $dni);

        $studentName = $enrollments->first()?->full_name;

        return response()->json([
            'success' => true,
            'dni' => $dni,
            'student_name' => $studentName,
            'records' => $enrollments->map(
                fn (Enrollment $enrollment): array => CertificateService::getCertificatePayload($enrollment, $canViewGrades),
            ),
        ]);
    }

    /**
     * Verifica criptográficamente un certificado emitido contra la firma HMAC-SHA256 del servidor.
     */
    public function verifyIntegrity(VerifyCertificateIntegrityRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $code = trim($validated['certificate_code']);
        $enrollment = Enrollment::with(['course'])
            ->where('certificate_code', $code)
            ->where('status', '!=', EnrollmentStatus::Cancelado->value)
            ->whereNotNull('certificate_code')
            ->whereNotNull('certificate_hash')
            ->whereNotNull('certificate_issued_at')
            ->first();

        if (! $enrollment) {
            return response()->json([
                'success' => false,
                'verified' => false,
                'signature_valid' => false,
                'message' => 'No existe ningún certificado oficial emitido y vigente con ese código.',
            ], 404);
        }

        $signatureValid = CertificateService::verifySignature($enrollment);
        $hashMatchesProvided = true;

        if (! empty($validated['certificate_hash'])) {
            $hashMatchesProvided = hash_equals(
                strtolower((string) $enrollment->certificate_hash),
                strtolower($validated['certificate_hash']),
            );
        }

        $verified = $signatureValid && $hashMatchesProvided;

        return response()->json([
            'success' => true,
            'verified' => $verified,
            'signature_valid' => $signatureValid,
            'hash_matched' => $hashMatchesProvided,
            'certificate_code' => $enrollment->certificate_code,
            'certificate_hash' => $enrollment->certificate_hash,
            'student_name' => $enrollment->full_name,
            'course_code' => $enrollment->course->code,
            'course_title' => $enrollment->course->title,
            'issued_at' => $enrollment->certificate_issued_at?->format('d/m/Y H:i'),
            'message' => $verified
                ? 'Certificado auténtico: el código y la firma HMAC-SHA256 coinciden con el registro oficial del servidor.'
                : 'Alerta de integridad: el código o firma proporcionada no coincide con la huella criptográfica oficial registrada.',
        ], $verified ? 200 : 422);
    }
}
