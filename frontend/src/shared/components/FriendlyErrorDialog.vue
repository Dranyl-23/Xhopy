<script setup lang="ts">
import { AlertCircle, RotateCcw } from '@lucide/vue';
import { Button } from '@shared/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@shared/components/ui/dialog';
import { useFriendlyErrorModal } from '@shared/composables/useFriendlyErrorModal';

const { open, modalData, close } = useFriendlyErrorModal();

function handleReload(): void {
    close();
    window.location.reload();
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md" data-test="friendly-error-dialog">
            <DialogHeader class="space-y-2.5">
                <DialogTitle class="flex items-center gap-2.5">
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-destructive/10 text-destructive"
                    >
                        <AlertCircle class="size-5" aria-hidden="true" />
                    </span>
                    <span>{{ modalData.title }}</span>
                </DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    {{ modalData.message }}
                </DialogDescription>
            </DialogHeader>

            <div
                v-if="modalData.hint"
                class="rounded-lg border border-border bg-muted/50 px-3.5 py-2.5 text-xs leading-relaxed text-muted-foreground"
            >
                {{ modalData.hint }}
            </div>

            <DialogFooter class="gap-2 sm:justify-end">
                <Button
                    v-if="modalData.allowReload"
                    type="button"
                    variant="outline"
                    class="gap-1.5"
                    @click="handleReload"
                >
                    <RotateCcw class="size-3.5" aria-hidden="true" />
                    <span>Refresh page</span>
                </Button>
                <Button
                    type="button"
                    data-test="friendly-error-close"
                    @click="close"
                >
                    Got it
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
