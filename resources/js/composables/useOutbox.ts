import { onBeforeUnmount, onMounted, ref } from 'vue';
import { pendingItems } from '@/lib/offlineQueue';

/** Reactive count of answers waiting to be synced, plus the online state. */
export function useOutbox() {
    const pending = ref(0);
    const online = ref(
        typeof navigator === 'undefined' ? true : navigator.onLine,
    );
    const refresh = async () => {
        pending.value = (await pendingItems().catch(() => [])).length;
    };
    const setOnline = () => (online.value = navigator.onLine);

    onMounted(() => {
        void refresh();
        window.addEventListener('cognitive-x:outbox-changed', refresh);
        window.addEventListener('online', setOnline);
        window.addEventListener('offline', setOnline);
    });
    onBeforeUnmount(() => {
        window.removeEventListener('cognitive-x:outbox-changed', refresh);
        window.removeEventListener('online', setOnline);
        window.removeEventListener('offline', setOnline);
    });

    return { pending, online, refresh };
}
