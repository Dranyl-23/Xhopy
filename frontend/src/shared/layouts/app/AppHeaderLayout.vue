<script setup lang="ts">
import AppContent from '@shared/components/AppContent.vue';
import AppHeader from '@shared/components/AppHeader.vue';
import AppShell from '@shared/components/AppShell.vue';
import GlobalFeedbackHost from '@shared/components/GlobalFeedbackHost.vue';
import type { BreadcrumbItem } from '@shared/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell variant="header">
        <AppHeader :breadcrumbs="breadcrumbs" />
        <AppContent variant="header">
            <slot />
        </AppContent>
        <GlobalFeedbackHost />
    </AppShell>
</template>
