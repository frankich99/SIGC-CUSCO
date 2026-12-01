<?php

use App\Http\Controllers\AttendanceKioskController;
use App\Http\Controllers\AttendanceScanController;
use App\Http\Controllers\CertificateVerificationController;
use App\Http\Controllers\CourseAcademicController;
use App\Http\Controllers\CourseActaController;
use App\Http\Controllers\CourseCertificateConfigController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseMaterialController;
use App\Http\Controllers\CourseReportController;
use App\Http\Controllers\CourseScheduleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DniController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SgdController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::post('courses/{course}/enroll', [EnrollmentController::class, 'store'])
    ->middleware('throttle:public-enrollment')
    ->name('courses.enroll');

Route::resource('courses', CourseController::class);

Route::get('horarios', [CourseScheduleController::class, 'index'])->name('schedules.index');
Route::get('api/schedules', [CourseScheduleController::class, 'api'])->name('api.schedules')->middleware('throttle:60,1');

Route::get('certificates', [CertificateVerificationController::class, 'portal'])->name('certificates.index');

Route::get('certificados', [CertificateVerificationController::class, 'legacyPortalRedirect'])
    ->name('certificates.legacy-redirect');

Route::get('certificates/verify/{code}', [CertificateVerificationController::class, 'verifyRedirect'])
    ->name('certificates.verify');

Route::get('api/dni/{dni}', [DniController::class, 'lookup'])->name('dni.lookup')->middleware('throttle:dni-lookup');

Route::get('api/sgd/servants/{dni}', [SgdController::class, 'servantRecords'])
    ->name('api.sgd.servants')
    ->middleware('throttle:60,1');

Route::get('api/certificates/lookup', [CertificateVerificationController::class, 'lookup'])
    ->name('certificates.lookup')
    ->middleware('throttle:60,1');

Route::post('api/certificates/verify-integrity', [CertificateVerificationController::class, 'verifyIntegrity'])
    ->name('certificates.verify_integrity')
    ->middleware('throttle:60,1');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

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
    Route::post('courses/{course}/acta/close', [CourseActaController::class, 'close'])->name('courses.acta.close');
    Route::post('courses/{course}/acta/reopen', [CourseActaController::class, 'reopen'])->name('courses.acta.reopen');
    Route::post('courses/{course}/certificates/bulk-issue', [CourseActaController::class, 'bulkIssue'])->name('courses.certificates.bulk-issue');
    Route::post('courses/{course}/certificate-config', [CourseCertificateConfigController::class, 'update'])->name('courses.certificate-config.update');
    Route::post('courses/{course}/certificate-config/reset', [CourseCertificateConfigController::class, 'resetFromCourse'])->name('courses.certificate-config.reset');
    Route::get('courses/{course}/certificates/{enrollment}/payload', [CourseCertificateConfigController::class, 'enrollmentPayload'])->name('courses.certificates.payload');
    Route::get('courses/{course}/reports/attendance-csv', [CourseReportController::class, 'exportAttendanceCsv'])->name('courses.reports.attendance-csv');
    Route::get('courses/{course}/reports/acta-csv', [CourseReportController::class, 'exportActaCsv'])->name('courses.reports.acta-csv');
    Route::get('courses/{course}/reports/acta', [CourseReportController::class, 'reportActa'])->name('courses.reports.acta');
    Route::post('courses/{course}/attendance/by-credential', [CourseAcademicController::class, 'recordByCredential'])->name('courses.attendance.by-credential');
    Route::post('courses/{course}/attendance/permanence', [CourseAcademicController::class, 'recordPermanenceAttendance'])->name('courses.attendance.permanence');
    Route::post('courses/{course}/materials', [CourseMaterialController::class, 'store'])->name('courses.materials.store');
    Route::delete('courses/{course}/materials/{material}', [CourseMaterialController::class, 'destroy'])->name('courses.materials.destroy');

    // Administración Institucional de Usuarios, Roles y Permisos (Solo Administrador)
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::put('users/{user}/role', [UserController::class, 'updateRole'])->name('users.update-role');
});

require __DIR__.'/settings.php';
