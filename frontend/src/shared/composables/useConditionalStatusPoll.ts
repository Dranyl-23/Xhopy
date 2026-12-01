import { usePoll } from '@inertiajs/vue3';
import { onMounted, watch } from 'vue';

/**
 * Poll lightweight partial Inertia props only while an item is awaiting review
 * or approval, stopping automatically once the transition completes.
 */
export function useConditionalStatusPoll(
    shouldPoll: () => boolean,
    only: string[],
    intervalMs = 4_000,
) {
    const { start, stop, polling } = usePoll(
        intervalMs,
        { only },
        { autoStart: false, background: 'throttle', mode: 'cancel' },
    );

    const syncPolling = (active: boolean): void => {
        if (typeof window === 'undefined') {
            return;
        }

        if (active && !polling.value) {
            start();
        } else if (!active && polling.value) {
            stop();
        }
    };

    onMounted(() => {
        syncPolling(shouldPoll());
    });

    watch(shouldPoll, (active) => {
        syncPolling(active);
    });

    return { polling, start, stop };
}
