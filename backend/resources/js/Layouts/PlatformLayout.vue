<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    Activity,
    BadgePercent,
    CreditCard,
    FileText,
    Languages,
    LayoutDashboard,
    LogOut,
    Package,
    WalletCards,
    ScrollText,
    Settings,
    ShieldCheck,
    Store,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import SbToaster from '@/Components/Ui/SbToaster.vue';
import { useLocale } from '@/Composables/useLocale';
import { usePageProps } from '@/Composables/usePageProps';
import { useConsoleUrl } from '@/Composables/useConsoleUrl';

const cu = useConsoleUrl();
/** Super Admin console shell (admin subdomain, platform guard, 2FA — ADR-019). */
defineProps<{ title: string }>();
const { t, locale } = useI18n();
const { setLocale } = useLocale();
const { props } = usePageProps();
const page = usePage();
const path = computed(() => (page.url.split('?')[0] ?? '/') || '/');
const items = [
    { href: cu('/'), label: 'ui.platform.nav.overview', icon: LayoutDashboard },
    { href: cu('/salons'), label: 'ui.platform.nav.salons', icon: Store },
    { href: cu('/subscriptions'), label: 'ui.platform.nav.subscriptions', icon: CreditCard },
    { href: cu('/invoices'), label: 'ui.platform.nav.invoices', icon: FileText },
    { href: cu('/plans'), label: 'ui.platform.nav.plans', icon: Package },
    { href: cu('/coupons'), label: 'ui.platform.nav.coupons', icon: BadgePercent },
    { href: cu('/wallet'), label: 'ui.platform.nav.wallet', icon: WalletCards },
    { href: cu('/audit-log'), label: 'ui.platform.nav.audit', icon: ScrollText },
    { href: cu('/health'), label: 'ui.platform.nav.health', icon: Activity },
    { href: cu('/settings'), label: 'ui.platform.nav.settings', icon: Settings },
];
const active = (href: string): boolean => (href === cu('/') ? path.value === cu('/') || path.value === `${cu('/')}/` : path.value.startsWith(href));
</script>

<template>
    <Head :title="title" />
    <div class="flex min-h-screen bg-background">
        <aside class="hidden w-60 shrink-0 flex-col border-e border-border bg-surface md:flex">
            <div class="px-5 py-5">
                <p class="text-label font-semibold text-accent">{{ t('ui.auth.console') }}</p>
                <p class="text-caption text-text-secondary">{{ props.auth?.user.name }}</p>
            </div>
            <nav class="flex flex-1 flex-col gap-1 px-3" :aria-label="t('ui.auth.console')">
                <Link
                    v-for="i in items"
                    :key="i.href"
                    :href="i.href"
                    :class="[
                        'flex h-10 items-center gap-3 rounded-input px-3 text-label',
                        active(i.href) ? 'bg-accent-soft text-accent' : 'text-text-secondary hover:bg-surface-muted',
                    ]"
                >
                    <component :is="i.icon" class="h-4 w-4" aria-hidden="true" />{{ t(i.label) }}
                </Link>
            </nav>
            <div class="flex flex-col gap-1 p-3">
                <button
                    type="button"
                    class="flex h-10 items-center gap-3 rounded-input px-3 text-label text-text-secondary hover:bg-surface-muted"
                    @click="setLocale(locale === 'ar' ? 'en' : 'ar')"
                >
                    <Languages class="h-4 w-4" aria-hidden="true" />{{ t('ui.platform.switch_language') }}
                </button>
                <Link :href="cu('/two-factor/setup')" class="flex h-10 items-center gap-3 rounded-input px-3 text-label text-text-secondary hover:bg-surface-muted">
                    <ShieldCheck class="h-4 w-4" aria-hidden="true" />{{ t('ui.auth.two_factor_menu') }}
                </Link>
                <button
                    type="button"
                    class="flex h-10 items-center gap-3 rounded-input px-3 text-label text-text-secondary hover:bg-surface-muted"
                    @click="router.post(cu('/logout'))"
                >
                    <LogOut class="flip-rtl h-4 w-4" aria-hidden="true" />{{ t('ui.auth.logout') }}
                </button>
            </div>
        </aside>
        <div class="flex min-w-0 flex-1 flex-col">
            <nav
                class="flex gap-1 overflow-x-auto border-b border-border bg-surface px-3 py-2 md:hidden"
                :aria-label="t('ui.auth.console')"
            >
                <Link
                    v-for="i in items"
                    :key="i.href"
                    :href="i.href"
                    :class="[
                        'shrink-0 rounded-input px-3 py-2 text-label',
                        active(i.href) ? 'bg-accent-soft text-accent' : 'text-text-secondary',
                    ]"
                >
                    {{ t(i.label) }}
                </Link>
            </nav>
            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-10">
                <div class="mx-auto flex max-w-6xl flex-col gap-5">
                    <h1 class="text-h2">{{ title }}</h1>
                    <slot />
                </div>
            </main>
        </div>
        <SbToaster />
    </div>
</template>
