<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { toast } from 'vue-sonner';
import AdminSidebar from '@modules/admin/components/AdminSidebar.vue';
import AppContent from '@shared/components/AppContent.vue';
import AppShell from '@shared/components/AppShell.vue';
import PortalProgressBar from '@shared/components/PortalProgressBar.vue';
import PortalShellHeader from '@shared/components/PortalShellHeader.vue';
import GlobalFeedbackHost from '@shared/components/GlobalFeedbackHost.vue';
import { useConditionalStatusPoll } from '@shared/composables/useConditionalStatusPoll';
import type { BreadcrumbItem } from '@shared/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage();

const portalLabel = computed(() =>
    page.props.auth?.canManageUsers
        ? 'Super Admin Portal'
        : 'Admin Staff Portal',
);

useConditionalStatusPoll(
    () => Boolean(page.props.auth?.canAccessAdmin),
    ['adminPendingCounts'],
    8_000,
);

watch(
    () => page.props.adminPendingCounts,
    (next, prev) => {
        if (!next || !prev) {
            return;
        }

        if (next.sellers > prev.sellers) {
            toast.info(
                `${next.sellers} seller application${next.sellers === 1 ? '' : 's'} awaiting review.`,
            );
        }

        if (next.products > prev.products) {
            toast.info(
                `${next.products} product listing${next.products === 1 ? '' : 's'} pending catalog moderation.`,
            );
        }

        if (next.payouts > prev.payouts) {
            toast.info(
                `${next.payouts} seller payout request${next.payouts === 1 ? '' : 's'} pending review.`,
            );
        }
    },
);
</script>

<template>
    <PortalProgressBar />
    <AppShell variant="sidebar">
        <AdminSidebar />
        <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
            <PortalShellHeader
                :portal-label="portalLabel"
                portal-tone="admin"
                :breadcrumbs="breadcrumbs"
            />
            <slot />
        </AppContent>
        <GlobalFeedbackHost />
    </AppShell>
</template>
