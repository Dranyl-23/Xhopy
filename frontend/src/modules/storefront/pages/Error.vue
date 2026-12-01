<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    Compass,
    PackageSearch,
    RefreshCw,
    Search,
    ShieldAlert,
    ShoppingBag,
    Store,
    Wrench,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import BrandLogo from '@shared/components/BrandLogo.vue';
import GlobalFeedbackHost from '@shared/components/GlobalFeedbackHost.vue';
import { Badge } from '@shared/components/ui/badge';
import { Button } from '@shared/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@shared/components/ui/card';
import { Input } from '@shared/components/ui/input';
import { dashboard, home } from '@/routes';
import { index as adminCatalogIndex } from '@/routes/admin/catalog';
import { index as adminOperationsIndex } from '@/routes/admin/operations';
import { index as adminSellersIndex } from '@/routes/admin/sellers';
import { index as catalogIndex } from '@/routes/catalog';
import {
    dashboard as sellerDashboard,
    onboarding as sellerOnboarding,
} from '@/routes/seller';
import { index as storesIndex } from '@/routes/stores';

const props = defineProps<{
    status: number;
}>();

const page = usePage();
const searchTerm = ref('');

const copy = computed(() => {
    switch (props.status) {
        case 403:
            return {
                badge: '403 Unauthorized',
                title: 'Access restricted to authorized accounts',
                description:
                    'Your current portal role or store permissions do not allow access to this workspace or resource.',
            };
        case 404:
            return {
                badge: '404 Not Found',
                title: 'We could not find that page',
                description:
                    'That aisle, listing, or page may have moved, sold out, or been removed. Search the marketplace below or head back to your XHopy home.',
            };
        case 503:
            return {
                badge: '503 Unavailable',
                title: 'XHopy is briefly under maintenance',
                description:
                    'We are updating platform services right now so everything runs smoothly. Please check back in a few moments.',
            };
        default:
            return {
                badge: `${props.status} Notice`,
                title: 'Something unexpected interrupted your request',
                description:
                    'We hit a temporary bump while loading this page. Your saved data is safe—try refreshing or return to your portal.',
            };
    }
});

const portalReturnTarget = computed(() => {
    const auth = page.props.auth;
    if (!auth?.user) {
        return { label: 'Return to Storefront', href: home() };
    }
    if (auth.canManageOperations) {
        return { label: 'Admin Operations', href: adminOperationsIndex() };
    }
    if (auth.canReviewSellers) {
        return { label: 'Seller Queue', href: adminSellersIndex() };
    }
    if (auth.canManageCatalog) {
        return { label: 'Catalog Admin', href: adminCatalogIndex() };
    }
    if (auth.isApprovedSeller) {
        return { label: 'Seller Dashboard', href: sellerDashboard() };
    }
    if (auth.isSeller) {
        return { label: 'Seller Onboarding', href: sellerOnboarding() };
    }

    return { label: 'My Account Dashboard', href: dashboard() };
});

function submitQuickSearch(): void {
    const trimmed = searchTerm.value.trim();

    router.get(catalogIndex.url(), trimmed !== '' ? { q: trimmed } : {});
}

function goBack(): void {
    if (window.history.length > 1) {
        window.history.back();

        return;
    }

    router.visit(catalogIndex.url());
}

function reloadPage(): void {
    window.location.reload();
}
</script>

<template>
    <Head :title="`${copy.badge} — XHopy`" />

    <div
        class="relative flex min-h-screen flex-col items-center justify-center overflow-x-hidden bg-background px-4 py-10 sm:px-6"
    >
        <!-- Subtle ambient marketplace glow -->
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-x-0 top-0 -z-0 h-80 bg-gradient-to-b from-primary/[0.06] via-muted/40 to-transparent"
        />

        <div class="relative z-10 mb-8 flex items-center justify-center">
            <Link :href="home()" class="transition-opacity hover:opacity-90">
                <BrandLogo
                    name="XHopy"
                    size="lg"
                    subtitle="Official Marketplace"
                />
            </Link>
        </div>

        <!-- Custom 404 Not Found Experience -->
        <section
            v-if="status === 404"
            data-test="error-404-view"
            class="relative z-10 w-full max-w-3xl overflow-hidden rounded-3xl border border-border/80 bg-card/95 shadow-xl"
        >
            <div
                aria-hidden="true"
                class="h-1.5 w-full bg-gradient-to-r from-primary/70 via-primary to-primary/50"
            />

            <div class="space-y-7 p-6 sm:p-10">
                <div
                    class="flex flex-col items-center gap-5 text-center sm:flex-row sm:items-center sm:justify-between sm:text-left"
                >
                    <div class="space-y-3">
                        <div
                            class="inline-flex items-center gap-2 rounded-full border border-border bg-muted/60 px-3 py-1 text-xs font-medium text-muted-foreground"
                        >
                            <Compass
                                class="size-3.5 text-primary"
                                aria-hidden="true"
                            />
                            <span>{{ copy.badge }}</span>
                        </div>
                        <h1
                            class="text-2xl font-bold tracking-tight text-foreground sm:text-3xl"
                        >
                            {{ copy.title }}
                        </h1>
                        <p
                            class="max-w-lg text-sm leading-relaxed text-muted-foreground"
                        >
                            {{ copy.description }}
                        </p>
                    </div>

                    <div
                        class="flex shrink-0 flex-col items-center justify-center rounded-2xl border border-border/70 bg-muted/40 px-5 py-4"
                    >
                        <div
                            class="mb-1.5 flex size-11 items-center justify-center rounded-xl bg-primary/10 text-primary"
                        >
                            <PackageSearch class="size-6" aria-hidden="true" />
                        </div>
                        <span
                            class="font-mono text-4xl font-black tracking-tighter text-foreground/90 sm:text-5xl"
                        >
                            404
                        </span>
                    </div>
                </div>

                <!-- Quick Marketplace Search -->
                <form
                    class="rounded-2xl border border-border/70 bg-muted/35 p-3 sm:p-4"
                    @submit.prevent="submitQuickSearch"
                >
                    <label
                        for="error-404-search"
                        class="mb-2 block text-xs font-medium text-muted-foreground"
                    >
                        Looking for a specific product or gear? Search the
                        catalog directly
                    </label>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <div class="relative flex-1">
                            <Search
                                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <Input
                                id="error-404-search"
                                v-model="searchTerm"
                                type="search"
                                class="h-10 bg-background pl-9"
                                placeholder="Search products, brands, or stores..."
                                data-test="error-404-search-input"
                            />
                        </div>
                        <Button
                            type="submit"
                            class="h-10 shrink-0 px-5"
                            data-test="error-404-search-submit"
                        >
                            Search Catalog
                        </Button>
                    </div>
                </form>

                <!-- Primary Recovery Actions -->
                <div
                    class="flex flex-col gap-2.5 border-t border-border/70 pt-5 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between"
                >
                    <div class="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap">
                        <Button as-child class="h-10 gap-2">
                            <Link :href="portalReturnTarget.href">
                                <ArrowLeft class="size-4" aria-hidden="true" />
                                <span>{{ portalReturnTarget.label }}</span>
                            </Link>
                        </Button>
                        <Button as-child variant="outline" class="h-10 gap-2">
                            <Link :href="catalogIndex()">
                                <ShoppingBag
                                    class="size-4"
                                    aria-hidden="true"
                                />
                                <span>Browse Catalog</span>
                            </Link>
                        </Button>
                        <Button as-child variant="outline" class="h-10 gap-2">
                            <Link :href="storesIndex()">
                                <Store class="size-4" aria-hidden="true" />
                                <span>Verified Stores</span>
                            </Link>
                        </Button>
                    </div>

                    <Button
                        type="button"
                        variant="ghost"
                        class="h-10 text-muted-foreground"
                        @click="goBack"
                    >
                        Go Back
                    </Button>
                </div>
            </div>
        </section>

        <!-- Friendly 403 / 500 / 503 Status Card -->
        <Card
            v-else
            data-test="error-status-view"
            class="relative z-10 w-full max-w-lg border-border/80 shadow-lg"
        >
            <CardHeader class="space-y-3 text-center">
                <div class="mx-auto flex items-center justify-center">
                    <div
                        class="flex size-12 items-center justify-center rounded-2xl bg-destructive/10 text-destructive"
                    >
                        <ShieldAlert
                            v-if="status === 403"
                            class="size-6"
                            aria-hidden="true"
                        />
                        <Wrench
                            v-else-if="status === 503"
                            class="size-6"
                            aria-hidden="true"
                        />
                        <AlertTriangle
                            v-else
                            class="size-6"
                            aria-hidden="true"
                        />
                    </div>
                </div>
                <div class="flex justify-center">
                    <Badge
                        :variant="status === 403 ? 'destructive' : 'secondary'"
                    >
                        {{ copy.badge }}
                    </Badge>
                </div>
                <CardTitle class="text-xl">{{ copy.title }}</CardTitle>
                <CardDescription class="text-sm leading-relaxed">
                    {{ copy.description }}
                </CardDescription>
            </CardHeader>

            <CardContent
                class="flex flex-col justify-center gap-2.5 sm:flex-row sm:flex-wrap"
            >
                <Button as-child class="h-10 gap-2">
                    <Link :href="portalReturnTarget.href">
                        <ArrowLeft class="size-4" aria-hidden="true" />
                        <span>{{ portalReturnTarget.label }}</span>
                    </Link>
                </Button>
                <Button
                    v-if="status >= 500"
                    type="button"
                    variant="outline"
                    class="h-10 gap-2"
                    @click="reloadPage"
                >
                    <RefreshCw class="size-4" aria-hidden="true" />
                    <span>Refresh Page</span>
                </Button>
                <Button as-child variant="outline" class="h-10 gap-2">
                    <Link :href="catalogIndex()">
                        <ShoppingBag class="size-4" aria-hidden="true" />
                        <span>Browse Catalog</span>
                    </Link>
                </Button>
            </CardContent>
        </Card>

        <GlobalFeedbackHost />
    </div>
</template>
