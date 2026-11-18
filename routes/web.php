<?php

use App\Http\Controllers\AttendanceKioskController;
use App\Http\Controllers\AttendanceScanController;
use App\Http\Controllers\CourseAcademicController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DniController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\UserController;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\CertificateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    $courses = Course::with('instructor:id,name,paterno,materno')
        ->withCount(['enrollments' => function ($query) {
            $query->where('status', '!=', 'cancelado');
        }])
        ->orderByRaw("FIELD(status, 'abierto', 'en_curso', 'concluido', 'cancelado')")
        ->latest('id')
        ->get();

    $stats = [
        'totalCourses' => Course::count(),
        'openCourses' => Course::where('status', 'abierto')->count(),
        'totalEnrolled' => Enrollment::where('status', '!=', 'cancelado')->count(),
    ];

    return Inertia::render('Welcome', [
        'courses' => $courses,
        'stats' => $stats,
    ]);
})->name('home');

Route::post('courses/{course}/enroll', [EnrollmentController::class, 'store'])
    ->middleware('throttle:public-enrollment')
    ->name('courses.enroll');

Route::resource('courses', CourseController::class);

Route::get('certificates', function (Request $request) {
    return Inertia::render('certificates/Index', [
        'initialDni' => (string) $request->query('dni', ''),
        'initialCode' => (string) $request->query('code', ''),
    ]);
})->name('certificates.index');

Route::get('certificados', function (Request $request) {
    return redirect()->route('certificates.index', array_filter([
        'dni' => $request->query('dni'),
        'code' => $request->query('code'),
    ]));
});

Route::get('certificates/verify/{code}', function (string $code) {
    $enrollment = Enrollment::where('certificate_code', $code)->first();
    if ($enrollment) {
        return redirect()->route('certificates.index', [
            'dni' => $enrollment->dni,
            'code' => $code,
        ]);
    }

    return redirect()->route('certificates.index', ['code' => $code]);
})->name('certificates.verify');

Route::get('api/dni/{dni}', [DniController::class, 'lookup'])->name('dni.lookup')->middleware('throttle:dni-lookup');

Route::get('api/sgd/servants/{dni}', [CourseAcademicController::class, 'sgdServantRecords'])->name('api.sgd.servants')->middleware('throttle:60,1');

Route::get('api/certificates/lookup', function (Request $request) {
    $dni = trim((string) $request->query('dni', ''));
    $code = trim((string) $request->query('code', ''));

    // Si viene código directo sin DNI (escaneo directo de QR o enlace verificado)
    if (! empty($code) && empty($dni)) {
        $single = Enrollment::with(['course.instructor:id,name,paterno,materno'])
            ->where('certificate_code', $code)
            ->where('status', '!=', 'cancelado')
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

        return response()->json([
            'success' => true,
            'dni' => $single->dni,
            'student_name' => $single->full_name,
            'records' => [CertificateService::getCertificatePayload($single)],
        ]);
    }

    if (! preg_match('/^\d{8}$/', $dni)) {
        return response()->json([
            'success' => false,
            'message' => 'Ingrese un número de DNI válido de 8 dígitos.',
            'records' => [],
        ], 422);
    }

    // Verificación preliminar de existencia
    if ($request->boolean('check_only')) {
        $first = Enrollment::where('dni', $dni)
            ->where('status', '!=', 'cancelado')
            ->whereNotNull('certificate_code')
            ->whereNotNull('certificate_hash')
            ->whereNotNull('certificate_issued_at')
            ->first();

        return response()->json([
            'success' => true,
            'dni' => $dni,
            'has_records' => $first !== null,
            'student_name' => $first?->full_name,
        ]);
    }

    // Solo certificaciones aprobadas o con código de certificado emitido para consulta pública
    $enrollments = Enrollment::with(['course.instructor:id,name,paterno,materno'])
        ->where('dni', $dni)
        ->where('status', '!=', 'cancelado')
        ->whereNotNull('certificate_code')
        ->whereNotNull('certificate_hash')
        ->whereNotNull('certificate_issued_at')
        ->latest('id')
        ->get();

    $studentName = $enrollments->first()?->full_name;

    return response()->json([
        'success' => true,
        'dni' => $dni,
        'student_name' => $studentName,
        'records' => $enrollments->map(function ($e) {
            return CertificateService::getCertificatePayload($e);
        }),
    ]);
})->name('certificates.lookup')->middleware('throttle:60,1');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        $user = Auth::user();

        $taughtCourses = [];
        $studentEnrollments = [];

        // Si es admin o docente (persona que gestiona/imparte capacitación)
        if ($user->isAdmin() || $user->isDocente()) {
            $query = Course::with('instructor:id,name,paterno,materno')
                ->withCount(['enrollments' => fn ($q) => $q->where('status', '!=', 'cancelado')]);

            if ($user->isDocente()) {
                $query->where('instructor_id', $user->id);
            }

            $taughtCourses = $query->latest('id')->take(6)->get();
        }

        // Matrículas del usuario como participante (estudiante, docente o admin que se inscribe)
        $studentEnrollments = Enrollment::with(['course.instructor:id,name,paterno,materno'])
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id);
                if ($user->dni) {
                    $query->orWhere('dni', $user->dni);
                }
            })
            ->where('status', '!=', 'cancelado')
            ->latest('id')
            ->get();

        $openCourses = Course::with('instructor:id,name,paterno,materno')
            ->withCount(['enrollments' => fn ($q) => $q->where('status', '!=', 'cancelado')])
            ->where('status', 'abierto')
            ->latest('id')
            ->take(6)
            ->get();

        // Métricas avanzadas para la gestión del PDP (SERVIR • MDSJ)
        $pdpTotal = Course::whereNotNull('pdp_code')->count();
        $pdpCompleted = Course::whereNotNull('pdp_code')->where('status', 'concluido')->count();
        $pdpRate = $pdpTotal > 0 ? round(($pdpCompleted / $pdpTotal) * 100, 1) : 0.0;

        $pdpMetrics = [
            'pdpTotal' => $pdpTotal,
            'pdpCompleted' => $pdpCompleted,
            'pdpExecutionRate' => $pdpRate,
            'budgetAllocated' => (float) Course::sum('budget_allocated'),
            'budgetExecuted' => (float) Course::sum('budget_executed'),
            'totalTrainingHours' => (int) Course::sum('hours'),
            'unitBreakdown' => Enrollment::whereNotNull('organizational_unit')
                ->where('status', '!=', 'cancelado')
                ->toBase()
                ->selectRaw('organizational_unit, count(*) as total')
                ->groupBy('organizational_unit')
                ->orderByDesc('total')
                ->take(6)
                ->get(),
            'modalityBreakdown' => Course::query()
                ->toBase()
                ->selectRaw('modality, count(*) as total')
                ->groupBy('modality')
                ->get(),
        ];

        return Inertia::render('Dashboard', [
            'metrics' => [
                'totalCourses' => Course::count(),
                'openCourses' => Course::where('status', 'abierto')->count(),
                'taughtCount' => $user->isDocente() ? Course::where('instructor_id', $user->id)->count() : Course::count(),
                'enrolledCount' => count($studentEnrollments),
            ],
            'pdpMetrics' => $pdpMetrics,
            'taughtCourses' => $taughtCourses,
            'studentEnrollments' => $studentEnrollments,
            'openCourses' => $openCourses,
        ]);
    })->name('dashboard');

    Route::put('enrollments/{enrollment}', [EnrollmentController::class, 'update'])->name('enrollments.update');
    Route::get('enrollments/{enrollment}/credential-qr', [EnrollmentController::class, 'credentialQr'])->name('enrollments.credential-qr');
    Route::get('courses/{course}/qr', [CourseController::class, 'courseQr'])->name('courses.qr');
    Route::delete('enrollments/{enrollment}', [EnrollmentController::class, 'destroy'])->name('enrollments.destroy');
    Route::post('enrollments/{enrollment}/attendance', [EnrollmentController::class, 'recordAttendance'])->name('enrollments.attendance');
    Route::post('enrollments/{enrollment}/certificate', [EnrollmentController::class, 'generateCertificate'])->name('enrollments.certificate');

    // Módulo Académico Oficial SIGC (Asistencia, Actas, Certificados en Lote, Reportes)
    Route::post('courses/{course}/sessions/{session}/attendance', [CourseAcademicController::class, 'recordSessionAttendance'])->name('courses.sessions.attendance');
    Route::get('courses/{course}/sessions/{session}/qr', [CourseAcademicController::class, 'sessionQr'])->name('courses.sessions.qr');
    Route::post('courses/{course}/attendance/sync', [CourseAcademicController::class, 'syncOfflineAttendance'])->name('courses.attendance.sync');

    // Control de permanencia con lector de DNI (SC-32) y padrón en vivo por sesión (SC-33)
    Route::get('courses/{course}/kiosco/{session}', [AttendanceKioskController::class, 'show'])->whereNumber('session')->name('courses.sessions.kiosk');
    Route::post('courses/{course}/sessions/{session}/marks', [AttendanceKioskController::class, 'storeMark'])->whereNumber('session')->name('courses.sessions.marks');
    Route::post('courses/{course}/sessions/{session}/marks/sync', [AttendanceKioskController::class, 'syncMarks'])->whereNumber('session')->name('courses.sessions.marks.sync');
    Route::get('courses/{course}/sessions/{session}/roster', [AttendanceKioskController::class, 'roster'])->whereNumber('session')->name('courses.sessions.roster');
    Route::post('courses/{course}/sessions/{session}/close', [AttendanceKioskController::class, 'close'])->whereNumber('session')->name('courses.sessions.close');
    Route::post('courses/{course}/sessions/{session}/justify/{enrollment}', [AttendanceKioskController::class, 'justify'])->whereNumber('session')->name('courses.sessions.justify');

    Route::get('attendance/scan/{course}/{session}', [AttendanceScanController::class, 'show'])
        ->middleware('signed')
        ->name('attendance.scan');
    Route::post('attendance/scan/{course}/{session}', [AttendanceScanController::class, 'store'])
        ->middleware('signed')
        ->name('attendance.scan.store');
    Route::post('courses/{course}/acta/close', [CourseAcademicController::class, 'closeActa'])->name('courses.acta.close');
    Route::post('courses/{course}/acta/reopen', [CourseAcademicController::class, 'reopenActa'])->name('courses.acta.reopen');
    Route::post('courses/{course}/certificates/bulk-issue', [CourseAcademicController::class, 'bulkIssueCertificates'])->name('courses.certificates.bulk-issue');
    Route::get('courses/{course}/reports/attendance-csv', [CourseAcademicController::class, 'exportAttendanceCsv'])->name('courses.reports.attendance-csv');
    Route::get('courses/{course}/reports/acta-csv', [CourseAcademicController::class, 'exportActaCsv'])->name('courses.reports.acta-csv');
    Route::get('courses/{course}/reports/acta', [CourseAcademicController::class, 'reportActa'])->name('courses.reports.acta');
    Route::post('courses/{course}/attendance/by-credential', [CourseAcademicController::class, 'recordByCredential'])->name('courses.attendance.by-credential');
    Route::post('courses/{course}/attendance/permanence', [CourseAcademicController::class, 'recordPermanenceAttendance'])->name('courses.attendance.permanence');
    Route::post('courses/{course}/materials', [CourseAcademicController::class, 'storeMaterial'])->name('courses.materials.store');
    Route::delete('courses/{course}/materials/{material}', [CourseAcademicController::class, 'destroyMaterial'])->name('courses.materials.destroy');

    // Administración Institucional de Usuarios, Roles y Permisos (Solo Administrador)
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::put('users/{user}/role', [UserController::class, 'updateRole'])->name('users.update-role');
});

require __DIR__.'/settings.php';
