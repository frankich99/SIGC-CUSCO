import { describe, expect, it } from 'vite-plus/test';
import { createOnlineStatus, type ConnectionTarget } from './useOnlineStatus';

function createFakeTarget(initialOnline = true): {
    target: ConnectionTarget;
    dispatch: (type: 'online' | 'offline') => void;
    listenerCount: (type: 'online' | 'offline') => number;
} {
    const listeners: Record<'online' | 'offline', Set<() => void>> = {
        online: new Set(),
        offline: new Set(),
    };

    const target: ConnectionTarget = {
        navigator: { onLine: initialOnline },
        addEventListener(type, listener) {
            listeners[type].add(listener);
        },
        removeEventListener(type, listener) {
            listeners[type].delete(listener);
        },
    };

    return {
        target,
        dispatch(type) {
            for (const listener of listeners[type]) {
                listener();
            }
        },
        listenerCount(type) {
            return listeners[type].size;
        },
    };
}

describe('createOnlineStatus', () => {
    it('inicializa según navigator.onLine y asume en línea cuando target es null', () => {
        const onlineTarget = createFakeTarget(true);
        const statusOnline = createOnlineStatus(onlineTarget.target);
        expect(statusOnline.browserOnline.value).toBe(true);
        expect(statusOnline.serverUnreachable.value).toBe(false);
        expect(statusOnline.isOffline.value).toBe(false);

        const offlineTarget = createFakeTarget(false);
        const statusOffline = createOnlineStatus(offlineTarget.target);
        expect(statusOffline.browserOnline.value).toBe(false);
        expect(statusOffline.isOffline.value).toBe(true);

        const nullStatus = createOnlineStatus(null);
        expect(nullStatus.browserOnline.value).toBe(true);
        expect(nullStatus.isOffline.value).toBe(false);
    });

    it('reacciona a eventos offline y online y limpia serverUnreachable al reconectar', () => {
        const fake = createFakeTarget(true);
        const status = createOnlineStatus(fake.target);

        status.reportNetworkFailure();
        expect(status.serverUnreachable.value).toBe(true);
        expect(status.isOffline.value).toBe(true);

        fake.dispatch('offline');
        expect(status.browserOnline.value).toBe(false);
        expect(status.isOffline.value).toBe(true);

        fake.dispatch('online');
        expect(status.browserOnline.value).toBe(true);
        expect(status.serverUnreachable.value).toBe(false);
        expect(status.isOffline.value).toBe(false);
    });

    it('permite marcar y recuperar fallos de red con el navegador aún en línea', () => {
        const fake = createFakeTarget(true);
        const status = createOnlineStatus(fake.target);

        status.reportNetworkFailure();
        expect(status.browserOnline.value).toBe(true);
        expect(status.isOffline.value).toBe(true);

        status.reportNetworkSuccess();
        expect(status.serverUnreachable.value).toBe(false);
        expect(status.isOffline.value).toBe(false);
    });

    it('deja de escuchar eventos después de invocar stop()', () => {
        const fake = createFakeTarget(true);
        const status = createOnlineStatus(fake.target);

        expect(fake.listenerCount('online')).toBe(1);
        expect(fake.listenerCount('offline')).toBe(1);

        status.stop();
        expect(fake.listenerCount('online')).toBe(0);
        expect(fake.listenerCount('offline')).toBe(0);

        fake.dispatch('offline');
        expect(status.browserOnline.value).toBe(true);
        expect(status.isOffline.value).toBe(false);
    });
});
