<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { LogOut } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@shared/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@shared/components/ui/dialog';
import { Spinner } from '@shared/components/ui/spinner';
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

function handleOpenChange(nextOpen: boolean): void {
    if (processing.value && !nextOpen) {
        return;
    }

    open.value = nextOpen;
}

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
    <Dialog :open="open" @update:open="handleOpenChange">
        <DialogContent class="sm:max-w-md" data-test="logout-confirm-dialog">
            <DialogHeader class="space-y-2">
                <DialogTitle class="flex items-center gap-2">
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-full bg-destructive/10 text-destructive"
                    >
                        <LogOut class="size-4" aria-hidden="true" />
                    </span>
                    <span>Sign out of XHopy?</span>
                </DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    <template v-if="userEmail">
                        You are currently signed in as
                        <span class="font-medium text-foreground">{{
                            userEmail
                        }}</span
                        >.
                    </template>
                    You will need to sign back in to access your account,
                    checkout, or portal tools, and any unsaved form changes will
                    be discarded.
                </DialogDescription>
            </DialogHeader>

            <DialogFooter class="gap-2 sm:justify-end">
                <Button
                    type="button"
                    variant="outline"
                    :disabled="processing"
                    data-test="cancel-logout-button"
                    @click="open = false"
                >
                    Stay signed in
                </Button>
                <Button
                    type="button"
                    variant="destructive"
                    :disabled="processing"
                    data-test="confirm-logout-button"
                    @click="handleConfirmLogout"
                >
                    <Spinner v-if="processing" />
                    <span>{{ processing ? 'Signing out...' : 'Log out' }}</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
