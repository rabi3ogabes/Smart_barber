<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { AlertTriangle, LifeBuoy, Lock, Sparkles } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { usePageProps } from '@/Composables/usePageProps';

/**
 * Dashboard banners (ADR-019): support access in progress, read-only (suspended or ended),
 * grace period, an overdue invoice, and the trial's end. One banner at a time, most urgent first.
 */
const { props } = usePageProps();
const { t, locale } = useI18n();
const account = computed(() => props.value.account ?? null);
const day = (iso: string | null): string =>
    iso ? new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'medium' }).format(new Date(iso)) : '';

const banner = computed<{ tone: 'danger' | 'warning' | 'info'; text: string; link: boolean } | null>(() => {
    const a = account.value;
    if (!a) return null;
    if (a.readOnly) return { tone: 'danger', text: a.status === 'cancelled' ? t('ui.billing.banner.ended') : t('ui.billing.banner.read_only'), link: true };
    if (a.status === 'grace') return { tone: 'danger', text: t('ui.billing.banner.grace', { date: day(a.graceEndsAt) }), link: true };
    if (a.openInvoice?.overdue) return { tone: 'warning', text: t('ui.billing.banner.overdue', { number: a.openInvoice.number }), link: true };
    if (a.endsAt) return { tone: 'info', text: t('ui.billing.banner.ending', { date: day(a.endsAt) }), link: true };
    if (a.trialEndsAt) return { tone: 'info', text: t('ui.billing.banner.trial', { date: day(a.trialEndsAt) }), link: true };
    return null;
});
const toneClass = (tone: string): string =>
    ({ danger: 'border-error/30 bg-error-soft text-error', warning: 'border-warning/30 bg-warning-soft text-warning', info: 'border-accent/30 bg-accent-soft text-text-primary' })[tone] ?? '';
const endSupport = (): void => router.post('/support-access/end');
</script>

<template>
    <div v-if="account?.impersonation" class="flex flex-wrap items-center gap-3 border-b border-warning/30 bg-warning-soft px-4 py-2 text-label text-warning sm:px-6 lg:px-10" role="status">
        <LifeBuoy class="h-4 w-4 shrink-0" aria-hidden="true" />
        <span class="min-w-0 flex-1">{{ t('ui.billing.banner.support', { admin: account.impersonation.admin, reason: account.impersonation.reason }) }}</span>
        <button type="button" class="rounded-input border border-warning/40 px-3 py-1 hover:bg-surface" @click="endSupport">{{ t('ui.billing.banner.end_support') }}</button>
    </div>
    <div v-if="banner" :class="['flex flex-wrap items-center gap-3 border-b px-4 py-2 text-label sm:px-6 lg:px-10', toneClass(banner.tone)]" role="status">
        <Lock v-if="account?.readOnly" class="h-4 w-4 shrink-0" aria-hidden="true" />
        <AlertTriangle v-else-if="banner.tone !== 'info'" class="h-4 w-4 shrink-0" aria-hidden="true" />
        <Sparkles v-else class="h-4 w-4 shrink-0" aria-hidden="true" />
        <span class="min-w-0 flex-1">{{ banner.text }}</span>
        <Link v-if="banner.link" href="/settings/billing" class="font-semibold underline-offset-2 hover:underline">{{ t('ui.billing.banner.open') }}</Link>
    </div>
</template>
