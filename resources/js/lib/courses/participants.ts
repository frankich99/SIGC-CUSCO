export type EnrollmentStatusFilter =
    | 'todos'
    | 'inscrito'
    | 'en_curso'
    | 'aprobado'
    | 'reprobado'
    | 'cancelado';

export interface ParticipantSummaryTarget {
    dni: string;
    nombres: string;
    paterno: string;
    materno?: string | null;
    email: string;
    phone?: string | null;
    credential_code?: string | null;
    status: Exclude<EnrollmentStatusFilter, 'todos'>;
    attendance_percentage?: number;
}

export interface EnrollmentSummaryStats {
    totalEnrolled: number;
    registeredCount: number;
    inProgressCount: number;
    approvedCount: number;
    failedCount: number;
    cancelledCount: number;
    availableSpots: number;
    averageAttendance: number;
}

export function filterEnrollments<T extends ParticipantSummaryTarget>(
    enrollments: readonly T[],
    searchQuery: string,
    statusFilter: EnrollmentStatusFilter = 'todos',
): T[] {
    const query = searchQuery.toLowerCase().trim();

    return enrollments.filter((enrollment) => {
        if (statusFilter !== 'todos' && enrollment.status !== statusFilter) {
            return false;
        }

        if (!query) {
            return true;
        }

        const fullName =
            `${enrollment.nombres} ${enrollment.paterno} ${enrollment.materno || ''}`.toLowerCase();

        return (
            fullName.includes(query) ||
            (enrollment.dni || '').includes(query) ||
            (enrollment.email || '').toLowerCase().includes(query) ||
            (enrollment.phone || '').includes(query) ||
            (enrollment.credential_code || '').toLowerCase().includes(query)
        );
    });
}

export function summarizeEnrollments<T extends ParticipantSummaryTarget>(
    enrollments: readonly T[],
    capacity: number,
): EnrollmentSummaryStats {
    const totalEnrolled = enrollments.length;
    let registeredCount = 0;
    let inProgressCount = 0;
    let approvedCount = 0;
    let failedCount = 0;
    let cancelledCount = 0;
    let attendanceSum = 0;

    for (const enrollment of enrollments) {
        attendanceSum += enrollment.attendance_percentage || 0;

        switch (enrollment.status) {
            case 'inscrito':
                registeredCount++;
                break;
            case 'en_curso':
                inProgressCount++;
                break;
            case 'aprobado':
                approvedCount++;
                break;
            case 'reprobado':
                failedCount++;
                break;
            case 'cancelado':
                cancelledCount++;
                break;
        }
    }

    return {
        totalEnrolled,
        registeredCount,
        inProgressCount,
        approvedCount,
        failedCount,
        cancelledCount,
        availableSpots: Math.max(0, capacity - totalEnrolled),
        averageAttendance:
            totalEnrolled === 0 ? 0 : Math.round(attendanceSum / totalEnrolled),
    };
}
