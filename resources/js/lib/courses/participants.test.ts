import { describe, expect, it } from 'vitest';
import {
    filterEnrollments,
    summarizeEnrollments,
    type ParticipantSummaryTarget,
} from './participants';

const SAMPLE_PARTICIPANTS: ParticipantSummaryTarget[] = [
    {
        dni: '70112233',
        nombres: 'MARIA',
        paterno: 'QUISPE',
        materno: 'DIAZ',
        email: 'maria@mdsj.gob.pe',
        phone: '984111222',
        credential_code: 'INS-1-70112233',
        status: 'aprobado',
        attendance_percentage: 100,
    },
    {
        dni: '70223344',
        nombres: 'CARLOS',
        paterno: 'MAMANI',
        materno: null,
        email: 'carlos@mdsj.gob.pe',
        phone: null,
        credential_code: 'INS-1-70223344',
        status: 'reprobado',
        attendance_percentage: 50,
    },
    {
        dni: '70334455',
        nombres: 'ELENA',
        paterno: 'SOTO',
        email: 'elena@mdsj.gob.pe',
        status: 'inscrito',
        attendance_percentage: 0,
    },
];

describe('participants filtering and metrics', () => {
    it('filters by name, dni, email, credential code and status', () => {
        expect(filterEnrollments(SAMPLE_PARTICIPANTS, '7022')).toHaveLength(1);
        expect(
            filterEnrollments(SAMPLE_PARTICIPANTS, 'INS-1-70112233'),
        ).toHaveLength(1);
        expect(filterEnrollments(SAMPLE_PARTICIPANTS, 'quispe')).toHaveLength(
            1,
        );
        expect(
            filterEnrollments(SAMPLE_PARTICIPANTS, '', 'inscrito'),
        ).toHaveLength(1);
        expect(
            filterEnrollments(SAMPLE_PARTICIPANTS, 'maria', 'reprobado'),
        ).toHaveLength(0);
    });

    it('summarizes counts, available spots floor and average attendance', () => {
        const stats = summarizeEnrollments(SAMPLE_PARTICIPANTS, 2);

        expect(stats.totalEnrolled).toBe(3);
        expect(stats.approvedCount).toBe(1);
        expect(stats.failedCount).toBe(1);
        expect(stats.registeredCount).toBe(1);
        expect(stats.availableSpots).toBe(0);
        expect(stats.averageAttendance).toBe(50);
    });

    it('returns zero average attendance for empty list', () => {
        const stats = summarizeEnrollments([], 15);

        expect(stats.averageAttendance).toBe(0);
        expect(stats.availableSpots).toBe(15);
    });
});
