import { describe, expect, it } from 'vitest';
import {
    useOfflineAttendanceQueue,
    type StorageAdapter,
} from './useOfflineAttendanceQueue';

function createMemoryStorage(
    initial: Record<string, string> = {},
): StorageAdapter & { dump: () => Record<string, string> } {
    const map = new Map<string, string>(Object.entries(initial));

    return {
        getItem: (key) => map.get(key) ?? null,
        setItem: (key, value) => {
            map.set(key, value);
        },
        dump: () => Object.fromEntries(map.entries()),
    };
}

describe('useOfflineAttendanceQueue composable', () => {
    it('enqueues and persists offline marks under course-scoped key', () => {
        const storage = createMemoryStorage();
        const manager = useOfflineAttendanceQueue(() => 42, storage);

        const fixedDate = new Date('2026-11-20T14:30:00.000Z');
        manager.enqueue('72345678', 2, 'tardanza', fixedDate);

        expect(manager.queueKey.value).toBe('sigc_offline_attendance_42');
        expect(manager.queue.value).toHaveLength(1);
        expect(manager.queue.value[0]).toEqual({
            identifier: '72345678',
            session_number: 2,
            status: 'tardanza',
            recorded_at: '2026-11-20T14:30:00.000Z',
            timestamp: fixedDate.getTime(),
        });

        const reloaded = useOfflineAttendanceQueue(() => 42, storage);
        reloaded.load();
        expect(reloaded.queue.value).toHaveLength(1);
    });

    it('recovers cleanly from corrupted storage JSON and clears synced items', () => {
        const storage = createMemoryStorage({
            sigc_offline_attendance_9: '{not-valid-json',
        });
        const manager = useOfflineAttendanceQueue(() => 9, storage);

        manager.load();
        expect(manager.queue.value).toEqual([]);

        manager.enqueue('70112233', 1, 'presente');
        const syncedCount = manager.clearSynced();

        expect(syncedCount).toBe(1);
        expect(manager.queue.value).toEqual([]);
        expect(manager.syncSuccessMessage.value).toContain('1 asistencias');
        expect(storage.dump().sigc_offline_attendance_9).toBe('[]');
    });
});
