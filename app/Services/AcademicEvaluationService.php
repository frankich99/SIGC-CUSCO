<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;

class AcademicEvaluationService
{
    public const PASSING_GRADE = 11.0;

    public const DEFAULT_MIN_ATTENDANCE = 75;

    /**
     * Total efectivo de sesiones de un curso (mínimo 1 para evitar divisiones por cero).
     */
    public function totalSessions(Course $course): int
    {
        return max(1, (int) ($course->total_sessions ?: 4));
    }

    /**
     * Porcentaje mínimo de asistencia configurado en el curso (preserva explícitamente el 0%).
     */
    public function requiredAttendancePercentage(Course $course): int
    {
        return $course->min_attendance_percentage ?? self::DEFAULT_MIN_ATTENDANCE;
    }

    /**
     * Porcentaje oficial de asistencia con tope en el total de sesiones del curso.
     */
    public function attendancePercentage(int $attendedSessions, Course $course): float
    {
        $totalSessions = $this->totalSessions($course);
        $cappedSessions = min(max(0, $attendedSessions), $totalSessions);

        return round(($cappedSessions / $totalSessions) * 100, 1);
    }

    /**
     * Cuenta las asistencias válidas de una matrícula usando registros ya cargados si están disponibles.
     */
    public function countAttendedRecords(Enrollment $enrollment): int
    {
        if ($enrollment->relationLoaded('attendanceRecords')) {
            return $enrollment->attendanceRecords
                ->whereIn('status', AttendanceStatus::countedValues())
                ->count();
        }

        return $enrollment->attendanceRecords()
            ->whereIn('status', AttendanceStatus::countedValues())
            ->count();
    }

    /**
     * Regla única institucional de aprobación: Asistencia >= mínimo del curso Y Nota >= 11.00.
     */
    public function meetsApprovalCriteria(Course $course, float $attendancePercentage, ?float $finalGrade): bool
    {
        $minAttendance = $this->requiredAttendancePercentage($course);
        $grade = $finalGrade ?? 0.0;

        return $attendancePercentage >= $minAttendance && $grade >= self::PASSING_GRADE;
    }

    /**
     * Evalúa integralmente una matrícula para cierre de acta, emisión en lote o emisión individual.
     *
     * @return array{attended_sessions: int, attendance_percentage: float, approved: bool, status: EnrollmentStatus}
     */
    public function evaluate(Course $course, Enrollment $enrollment, ?int $attendedCount = null): array
    {
        $sessions = $attendedCount ?? $this->countAttendedRecords($enrollment);
        $percentage = $this->attendancePercentage($sessions, $course);
        $grade = $enrollment->final_grade !== null ? (float) $enrollment->final_grade : null;
        $approved = $this->meetsApprovalCriteria($course, $percentage, $grade);

        return [
            'attended_sessions' => $sessions,
            'attendance_percentage' => $percentage,
            'approved' => $approved,
            'status' => $approved ? EnrollmentStatus::Aprobado : EnrollmentStatus::Reprobado,
        ];
    }
}
