<script setup lang="ts">
import type { Component } from 'vue';
import { AlertTriangle } from '@lucide/vue';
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

const open = defineModel<boolean>('open', { default: false });

const props = withDefaults(
    defineProps<{
        title: string;
        description?: string;
        confirmLabel?: string;
        cancelLabel?: string;
        processingLabel?: string;
        variant?: 'default' | 'destructive';
        processing?: boolean;
        icon?: Component;
        dialogTestId?: string;
        confirmTestId?: string;
        cancelTestId?: string;
    }>(),
    {
        description: '',
        confirmLabel: 'Confirm',
        cancelLabel: 'Cancel',
        processingLabel: 'Processing...',
        variant: 'destructive',
        processing: false,
        icon: () => AlertTriangle,
        dialogTestId: 'confirm-dialog',
        confirmTestId: 'confirm-dialog-submit',
        cancelTestId: 'confirm-dialog-cancel',
    },
);

const emit = defineEmits<{
    confirm: [];
}>();

function handleOpenChange(nextOpen: boolean): void {
    if (props.processing && !nextOpen) {
        return;
    }

    open.value = nextOpen;
}
</script>

<template>
    <Dialog :open="open" @update:open="handleOpenChange">
        <DialogContent class="sm:max-w-md" :data-test="dialogTestId">
            <DialogHeader class="space-y-2">
                <DialogTitle class="flex items-center gap-2">
                    <span
                        :class="[
                            'flex size-8 shrink-0 items-center justify-center rounded-full',
                            variant === 'destructive'
                                ? 'bg-destructive/10 text-destructive'
                                : 'bg-primary/10 text-primary',
                        ]"
                    >
                        <component
                            :is="icon"
                            class="size-4"
                            aria-hidden="true"
                        />
                    </span>
                    <span>{{ title }}</span>
                </DialogTitle>
                <DialogDescription class="text-sm leading-relaxed">
                    <slot name="description">
                        {{ description }}
                    </slot>
                </DialogDescription>
            </DialogHeader>

            <DialogFooter class="gap-2 sm:justify-end">
                <Button
                    type="button"
                    variant="outline"
                    :disabled="processing"
                    :data-test="cancelTestId"
                    @click="open = false"
                >
                    {{ cancelLabel }}
                </Button>
                <Button
                    type="button"
                    :variant="variant"
                    :disabled="processing"
                    :data-test="confirmTestId"
                    @click="emit('confirm')"
                >
                    <Spinner v-if="processing" />
                    <span>{{
                        processing ? processingLabel : confirmLabel
                    }}</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
