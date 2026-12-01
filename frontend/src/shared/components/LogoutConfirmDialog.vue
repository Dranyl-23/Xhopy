<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { LogOut } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@shared/components/ConfirmDialog.vue';
import { logout } from '@/routes';

const open = defineModel<boolean>('open', { default: false });

withDefaults(
    defineProps<{
        userEmail?: string | null;
    }>(),
    {
        userEmail: null,
    },
);

const processing = ref(false);

function handleConfirmLogout(): void {
    if (processing.value) {
        return;
    }

    processing.value = true;
    router.flushAll();

    router.post(
        logout.url(),
        {},
        {
            onFinish: () => {
                processing.value = false;
                open.value = false;
            },
        },
    );
}
</script>

<template>
    <ConfirmDialog
        v-model:open="open"
        title="Sign out of XHopy?"
        confirm-label="Log out"
        cancel-label="Stay signed in"
        processing-label="Signing out..."
        :processing="processing"
        :icon="LogOut"
        dialog-test-id="logout-confirm-dialog"
        confirm-test-id="confirm-logout-button"
        cancel-test-id="cancel-logout-button"
        @confirm="handleConfirmLogout"
    >
        <template #description>
            <template v-if="userEmail">
                You are currently signed in as
                <span class="font-medium text-foreground">{{ userEmail }}</span
                >.
            </template>
            You will need to sign back in to access your account, checkout, or
            portal tools, and any unsaved form changes will be discarded.
        </template>
    </ConfirmDialog>
</template>
