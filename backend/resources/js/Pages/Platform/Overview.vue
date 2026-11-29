<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import type { Money } from '@/Components/Billing/types';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';

/** Super Admin overview (ADR-019). Every number is a database query (PlatformMetrics), never estimated. */
const props = defineProps<{
    metrics: {
        salons: { total: number; active: number; suspended: number; new_this_month: number };
        subscriptions: Record<string, number>;
        mrr: Money[];
        arr: Money[];
        churn_bp: number | null;
        churned_30d: number;
        trials: { active: number; ended_90d: number; converted_90d: number; conversion_bp: number | null };
        bookings_30d: number;
        payments_30d: Money[];
        platform_revenue_30d: Money[];
        ai_generations_30d: number;
        assistant_questions_30d: number;
        whatsapp_messages_30d: number;
        storage_bytes: number;
        api_requests_30d: number;
        open_invoices: Money[];
    };
}>();
const { t } = useI18n();
const money = (list: Money[]): string => (list.length ? list.map((m) => m.formatted).join(' · ') : '0');
const pct = (bp: number | null): string => (bp === null ? '—' : `${(bp / 100).toFixed(1)}%`);
const num = (n: number): string => n.toLocaleString('en');
const gb = (b: number): string => `${(b / 1073741824).toFixed(1)} GB`;
const m = props.metrics;
const tiles = [
    { k: 'mrr', v: money(m.mrr), hint: t('ui.platform.overview.arr', { v: money(m.arr) }) },
    { k: 'salons', v: num(m.salons.total), hint: t('ui.platform.overview.salons_hint', { active: m.salons.active, suspended: m.salons.suspended, new: m.salons.new_this_month }) },
    { k: 'churn', v: pct(m.churn_bp), hint: t('ui.platform.overview.churn_hint', { n: m.churned_30d }) },
    { k: 'trials', v: pct(m.trials.conversion_bp), hint: t('ui.platform.overview.trials_hint', { active: m.trials.active, converted: m.trials.converted_90d, ended: m.trials.ended_90d }) },
    { k: 'revenue', v: money(m.platform_revenue_30d), hint: t('ui.platform.overview.open', { v: money(m.open_invoices) }) },
    { k: 'bookings', v: num(m.bookings_30d), hint: t('ui.platform.overview.last_30') },
    { k: 'payments', v: money(m.payments_30d), hint: t('ui.platform.overview.last_30') },
    { k: 'ai', v: num(m.ai_generations_30d), hint: t('ui.platform.overview.assistant', { n: num(m.assistant_questions_30d) }) },
    { k: 'whatsapp', v: num(m.whatsapp_messages_30d), hint: t('ui.platform.overview.last_30') },
    { k: 'storage', v: gb(m.storage_bytes), hint: t('ui.platform.overview.all_salons') },
    { k: 'api', v: num(m.api_requests_30d), hint: t('ui.platform.overview.last_30') },
];
</script>

<template>
    <PlatformLayout :title="t('ui.platform.nav.overview')">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <article v-for="tile in tiles" :key="tile.k" class="rounded-card border border-border bg-surface p-4 shadow-sm">
                <p class="text-caption text-text-secondary">{{ t(`ui.platform.overview.${tile.k}`) }}</p>
                <p class="mt-1 text-h3 tabular" dir="ltr">{{ tile.v }}</p>
                <p class="mt-1 text-caption text-text-secondary">{{ tile.hint }}</p>
            </article>
        </div>
        <section class="rounded-card border border-border bg-surface p-4 shadow-sm">
            <h2 class="text-h4">{{ t('ui.platform.overview.by_status') }}</h2>
            <ul class="mt-3 flex flex-wrap gap-3">
                <li v-for="(n, s) in metrics.subscriptions" :key="s" class="rounded-input bg-surface-muted px-3 py-2 text-label">
                    {{ t(`ui.billing.status.${s}`) }} · <span class="tabular">{{ n }}</span>
                </li>
                <li v-if="Object.keys(metrics.subscriptions).length === 0" class="text-caption text-text-secondary">{{ t('ui.platform.overview.no_subscriptions') }}</li>
            </ul>
        </section>
    </PlatformLayout>
</template>
