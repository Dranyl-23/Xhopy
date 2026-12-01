<script setup lang="ts">
import { AlertTriangle } from '@lucide/vue';
import { computed } from 'vue';
import {
    Alert,
    AlertDescription,
    AlertTitle,
} from '@shared/components/ui/alert';
import { extractValidationMessages } from '@shared/lib/flashToast';

const props = withDefaults(
    defineProps<{
        errors: Record<string, string | undefined>;
        title?: string;
    }>(),
    {
        title: 'Please check the highlighted details',
    },
);

const messages = computed(() => extractValidationMessages(props.errors));
</script>

<template>
    <Alert
        v-if="messages.length > 0"
        variant="destructive"
        data-test="validation-summary-alert"
    >
        <AlertTriangle class="size-4" aria-hidden="true" />
        <AlertTitle>{{ title }}</AlertTitle>
        <AlertDescription>
            <p v-if="messages.length === 1">{{ messages[0] }}</p>
            <ul v-else class="list-disc space-y-1 pl-4">
                <li v-for="message in messages" :key="message">
                    {{ message }}
                </li>
            </ul>
        </AlertDescription>
    </Alert>
</template>
