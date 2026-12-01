<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCourseCertificateConfigRequest;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\CertificateService;
use App\Services\CourseCertificateConfigService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class CourseCertificateConfigController extends Controller
{
    public function __construct(
        private readonly CourseCertificateConfigService $configService,
    ) {}

    /**
     * Guarda o actualiza de forma independiente la plantilla del certificado de este curso/evento.
     */
    public function update(UpdateCourseCertificateConfigRequest $request, Course $course): RedirectResponse
    {
        $this->configService->upsert(
            $course,
            $request->validated(),
            [
                'logo_image' => $request->file('logo_image'),
                'background_image' => $request->file('background_image'),
                'instructor_signature_image' => $request->file('instructor_signature_image'),
                'director_signature_image' => $request->file('director_signature_image'),
            ],
        );

        return back()->with('success', 'Plantilla y configuración del certificado guardadas para este evento.');
    }

    /**
     * Recupera los datos del curso, docente y temario actual en la configuración de su certificado.
     */
    public function resetFromCourse(Course $course): RedirectResponse
    {
        Gate::authorize('manageAcademic', $course);

        $this->configService->resetFromCourse($course);

        return back()->with('success', 'Se recuperaron los datos, ponente y temario desde la información del evento.');
    }

    /**
     * Retorna el payload oficial completo del diploma para previsualizar o imprimir desde gestión académica.
     */
    public function enrollmentPayload(Course $course, Enrollment $enrollment): JsonResponse
    {
        Gate::authorize('manageAcademic', $course);

        if ($enrollment->course_id !== $course->id) {
            abort(404);
        }

        $course->loadMissing(['certificateSetting', 'materials', 'instructor']);
        $enrollment->setRelation('course', $course);

        return response()->json([
            'success' => true,
            'record' => CertificateService::getCertificatePayload($enrollment, true, false),
        ]);
    }
}
