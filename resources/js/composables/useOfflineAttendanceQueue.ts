import { computed, ref } from 'vue';

export interface OfflineAttendanceItem {
    identifier: string;
    session_number: number;
    status: 'presente' | 'tardanza';
    recorded_at: string;
    timestamp: number;
}

export interface StorageAdapter {
    getItem(key: string): string | null;
    setItem(key: string, value: string): void;
}

export function useOfflineAttendanceQueue(
    courseId: () => number,
    storage?: StorageAdapter,
) {
    const queueKey = computed(() => `sigc_offline_attendance_${courseId()}`);
    const queue = ref<OfflineAttendanceItem[]>([]);
    const isSyncing = ref(false);
    const syncSuccessMessage = ref<string | null>(null);

    function resolveStorage(): StorageAdapter | undefined {
        if (storage) {
            return storage;
        }

        return typeof localStorage !== 'undefined' ? localStorage : undefined;
    }

    function load(): void {
        const store = resolveStorage();
        if (!store) {
            queue.value = [];
            return;
        }

        try {
            const raw = store.getItem(queueKey.value);
            queue.value = raw
                ? (JSON.parse(raw) as OfflineAttendanceItem[])
                : [];
        } catch {
            queue.value = [];
        }
    }

    function save(): void {
        const store = resolveStorage();
        if (!store) {
            return;
        }

        try {
            store.setItem(queueKey.value, JSON.stringify(queue.value));
        } catch (error) {
            console.error('Error guardando cola offline', error);
        }
    }

    function enqueue(
        identifier: string,
        sessionNumber: number,
        status: 'presente' | 'tardanza',
        now: Date = new Date(),
    ): OfflineAttendanceItem {
        const entry: OfflineAttendanceItem = {
            identifier,
            session_number: sessionNumber,
            status,
            recorded_at: now.toISOString(),
            timestamp: now.getTime(),
        };

        queue.value.push(entry);
        save();

        return entry;
    }

    function clearSynced(): number {
        const count = queue.value.length;
        queue.value = [];
        save();
        syncSuccessMessage.value = `¡Sincronización completada! Se registraron ${count} asistencias guardadas en el equipo.`;

        return count;
    }

    return {
        queueKey,
        queue,
        isSyncing,
        syncSuccessMessage,
        load,
        save,
        enqueue,
        clearSynced,
    };
}
