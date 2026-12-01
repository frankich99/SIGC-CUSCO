<?php

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\AcademicEvaluationService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

it('preserves zero percent minimum attendance instead of falling back to 75', function () {
    $service = new AcademicEvaluationService;

    $zeroCourse = new Course(['min_attendance_percentage' => 0]);
    $nullCourse = new Course;
    $customCourse = new Course(['min_attendance_percentage' => 80]);

    expect($service->requiredAttendancePercentage($zeroCourse))->toBe(0)
        ->and($service->requiredAttendancePercentage($nullCourse))->toBe(75)
        ->and($service->requiredAttendancePercentage($customCourse))->toBe(80);
});

it('caps attendance percentage at 100 and guards invalid session totals', function () {
    $service = new AcademicEvaluationService;
    $course = new Course(['total_sessions' => 4]);

    expect($service->attendancePercentage(0, $course))->toBe(0.0)
        ->and($service->attendancePercentage(3, $course))->toBe(75.0)
        ->and($service->attendancePercentage(6, $course))->toBe(100.0)
        ->and($service->totalSessions(new Course(['total_sessions' => 0])))->toBe(4);
});

it('applies passing criteria boundaries for attendance and vigesimal grade', function (int $minAttendance, float $attendancePct, ?float $grade, bool $expected) {
    $service = new AcademicEvaluationService;
    $course = new Course(['min_attendance_percentage' => $minAttendance]);

    expect($service->meetsApprovalCriteria($course, $attendancePct, $grade))->toBe($expected);
})->with([
    'exact threshold pass' => [75, 75.0, 11.0, true],
    'grade just below passing' => [75, 100.0, 10.99, false],
    'missing grade fails' => [75, 100.0, null, false],
    'attendance below required fails' => [75, 74.9, 18.0, false],
    'zero minimum attendance allows zero percent with passing grade' => [0, 0.0, 11.0, true],
]);

it('evaluates enrollment using only counted attendance statuses from loaded records', function () {
    $service = new AcademicEvaluationService;
    $course = new Course([
        'total_sessions' => 4,
        'min_attendance_percentage' => 75,
    ]);

    $enrollment = new Enrollment(['final_grade' => 15.5]);
    $records = new EloquentCollection([
        new AttendanceRecord(['status' => AttendanceStatus::Presente->value]),
        new AttendanceRecord(['status' => AttendanceStatus::Tardanza->value]),
        new AttendanceRecord(['status' => AttendanceStatus::SinSalida->value]),
        new AttendanceRecord(['status' => AttendanceStatus::Parcial->value]),
    ]);
    $enrollment->setRelation('attendanceRecords', $records);

    $result = $service->evaluate($course, $enrollment);

    expect($result['attended_sessions'])->toBe(2)
        ->and($result['attendance_percentage'])->toBe(50.0)
        ->and($result['approved'])->toBeFalse()
        ->and($result['status'])->toBe(EnrollmentStatus::Reprobado);
});
