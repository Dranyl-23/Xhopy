import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { showFriendlyError } from '@shared/composables/useFriendlyErrorModal';
import type { FlashErrorModal, FlashToast } from '@shared/types/ui';

export function extractValidationMessages(
    errors: Record<string, string | undefined>,
): string[] {
    return Array.from(
        new Set(
            Object.values(errors).filter(
                (msg): msg is string =>
                    typeof msg === 'string' && msg.trim() !== '',
            ),
        ),
    );
}

export function notifyValidationErrors(
    errors: Record<string, string | undefined>,
    fallbackMessage = 'Please check the highlighted fields before continuing.',
): void {
    const messages = extractValidationMessages(errors);

    toast.error(messages[0] ?? fallbackMessage);
}

const HTTP_EXCEPTION_COPY: Record<
    number,
    { toast: string; title: string; message: string; allowReload?: boolean }
> = {
    419: {
        toast: 'Your session expired. Please refresh and try again.',
        title: 'Session Expired',
        message:
            'Your session expired while you were inactive. Please refresh the page and submit again.',
        allowReload: true,
    },
    403: {
        toast: 'You do not have permission for that action.',
        title: 'Access Restricted',
        message:
            'Your current account role does not have permission to perform this action.',
    },
    404: {
        toast: 'The requested record could not be found.',
        title: 'Item Not Found',
        message:
            'We could not find that item anymore. It may have been removed or updated.',
        allowReload: true,
    },
};

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;
        const modal = flash?.error_modal as FlashErrorModal | undefined;

        if (data) {
            toast[data.type](data.message);
        }

        if (modal) {
            showFriendlyError(modal);
        }
    });

    router.on('httpException', (event) => {
        const status = event.detail.response.status;
        const entry = HTTP_EXCEPTION_COPY[status] ?? {
            toast: 'We ran into an unexpected error. Please try again.',
            title: 'We Ran Into a Snag',
            message:
                'Something unexpected happened while processing your request. Your saved data is safe—please check your details or try again in a moment.',
            allowReload: true,
        };

        event.preventDefault();
        toast.error(entry.toast);
        showFriendlyError({
            title: entry.title,
            message: entry.message,
            allowReload: entry.allowReload,
        });

        return false;
    });

    router.on('networkError', (event) => {
        event.preventDefault();

        toast.error(
            'Unable to reach XHopy right now. Please check your connection and try again.',
        );
        showFriendlyError({
            title: 'Connection Interrupted',
            message:
                'We could not reach the server right now. Check your internet connection and try submitting again.',
            allowReload: true,
        });

        return false;
    });
}
