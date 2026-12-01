import { readonly, ref } from 'vue';
import type { FlashErrorModal } from '@shared/types/ui';

const open = ref(false);
const modalData = ref<FlashErrorModal>({
    title: 'Something went wrong',
    message: 'We could not complete your request right now. Please try again.',
});

export function showFriendlyError(payload: FlashErrorModal): void {
    modalData.value = payload;
    open.value = true;
}

export function closeFriendlyError(): void {
    open.value = false;
}

export function useFriendlyErrorModal() {
    return {
        open,
        modalData: readonly(modalData),
        close: closeFriendlyError,
    };
}
