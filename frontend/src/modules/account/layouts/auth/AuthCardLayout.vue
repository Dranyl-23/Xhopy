<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import BrandLogo from '@shared/components/BrandLogo.vue';
import GlobalFeedbackHost from '@shared/components/GlobalFeedbackHost.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@shared/components/ui/card';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center gap-6 bg-muted p-6 md:p-10"
    >
        <div class="flex w-full max-w-md flex-col gap-6">
            <Link
                :href="home()"
                class="flex items-center self-center rounded-lg py-1 font-medium focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <BrandLogo size="lg" />
            </Link>

            <div class="flex flex-col gap-6">
                <Card class="rounded-xl">
                    <CardHeader class="px-10 pt-8 pb-0 text-center">
                        <CardTitle class="text-xl">{{ title }}</CardTitle>
                        <CardDescription>
                            {{ description }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="px-10 py-8">
                        <slot />
                    </CardContent>
                </Card>
            </div>
        </div>
        <GlobalFeedbackHost />
    </div>
</template>
