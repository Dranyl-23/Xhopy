<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import BrandLogo from '@shared/components/BrandLogo.vue';
import GlobalFeedbackHost from '@shared/components/GlobalFeedbackHost.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10"
    >
        <div class="w-full max-w-sm">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4">
                    <Link
                        :href="home()"
                        class="flex flex-col items-center gap-2 rounded-lg py-1 font-medium focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <BrandLogo size="lg" />
                        <span class="sr-only">{{ title }}</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1 class="text-xl font-medium">{{ title }}</h1>
                        <p class="text-center text-sm text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                </div>
                <slot />
            </div>
        </div>
        <GlobalFeedbackHost />
    </div>
</template>
