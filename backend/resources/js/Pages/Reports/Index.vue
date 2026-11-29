<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Star, UsersRound } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AnalyticsFilters from '@/Components/Analytics/AnalyticsFilters.vue';
import type { AnalyticsFilters as Filters, AnalyticsPayload, ServiceRow } from '@/Components/Analytics/types';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import { usePageProps } from '@/Composables/usePageProps';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

/** Reports (ADR-017): the team and services tables for the chosen range, from the daily aggregates. */
const props = defineProps<{ analytics: AnalyticsPayload; services: ServiceRow[]; filters: Filters }>();
const { t, locale } = useI18n();
const tr = useTr();
const { can } = usePageProps();
const financial = computed(() => props.analytics.can.financial === true);
const barbers = computed(() => props.analytics.charts?.barbers ?? []);
const nf = computed(() => new Intl.NumberFormat(locale.value === 'ar' ? 'ar-QA' : 'en-QA', { maximumFractionDigits: 1 }));
const num = (v: number | null | undefined): string => (v === null || v === undefined ? '—' : nf.value.format(v));
const pct = (v: number | null | undefined): string => (v === null || v === undefined ? '—' : `${nf.value.format(v)}%`);
const th = 'px-4 py-3 text-start text-caption font-medium text-text-secondary';
const td = 'px-4 py-3 text-body tabular';
const card = 'overflow-hidden rounded-card border border-border bg-surface shadow-sm';
</script>

<template>
    <AppLayout :title="t('nav.reports')">
        <div class="mx-auto flex max-w-7xl flex-col gap-5">
            <header class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-h2">{{ t('nav.reports') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.analytics.reports_subtitle') }}</p>
                </div>
                <Link v-if="can('report.sales.view')" href="/reports/sales" class="text-label text-accent hover:underline">
                    {{
                        t('nav.sales_report')
                    }}
                </Link>
            </header>
            <AnalyticsFilters :filters="filters" path="/reports" :can-export="analytics.can.export" />

            <section :class="card">
                <h3 class="border-b border-border px-4 py-3 text-h4">{{ t('ui.analytics.team') }}</h3>
                <div v-if="barbers.length" class="overflow-x-auto">
                    <table class="w-full min-w-[640px]">
                        <thead class="bg-surface-muted">
                            <tr>
                                <th :class="th">{{ t('ui.analytics.barber') }}</th>
                                <th v-if="financial" :class="th">{{ t('ui.analytics.revenue') }}</th>
                                <th :class="th">{{ t('ui.analytics.customers_served') }}</th>
                                <th :class="th">{{ t('ui.analytics.utilisation') }}</th>
                                <th :class="th">{{ t('ui.analytics.no_show_rate') }}</th>
                                <th :class="th">{{ t('ui.analytics.rating') }}</th>
                                <th v-if="financial" :class="th">{{ t('ui.analytics.commission') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="b in barbers" :key="b.id ?? ''" class="border-t border-border">
                                <td class="px-4 py-3 text-body">{{ tr(b.name) }}</td>
                                <td v-if="financial" :class="td" dir="ltr">{{ b.revenue?.formatted ?? '—' }}</td>
                                <td :class="td">{{ num(b.customers_served) }}</td>
                                <td :class="td">{{ pct(b.utilisation_pct) }}</td>
                                <td :class="td">{{ pct(b.no_show_rate_pct) }}</td>
                                <td :class="td">
                                    <span v-if="b.rating !== null" class="inline-flex items-center gap-1">
                                        <Star class="h-3.5 w-3.5 text-accent" aria-hidden="true" />{{ num(b.rating) }}
                                        <span class="text-caption text-text-secondary">({{ num(b.rating_count) }})</span>
                                    </span>
                                    <span v-else class="text-text-secondary">—</span>
                                </td>
                                <td v-if="financial" class="px-4 py-3 text-caption text-text-secondary">
                                    {{ t('ui.analytics.commission_soon') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <SbEmptyState
                    v-else
                    :icon="UsersRound"
                    :title="t('ui.analytics.no_team_title')"
                    :description="t('ui.analytics.empty_body')"
                />
            </section>

            <section :class="card">
                <h3 class="border-b border-border px-4 py-3 text-h4">{{ t('ui.analytics.services') }}</h3>
                <div v-if="services.length" class="overflow-x-auto">
                    <table class="w-full min-w-[480px]">
                        <thead class="bg-surface-muted">
                            <tr>
                                <th :class="th">{{ t('ui.analytics.service') }}</th>
                                <th :class="th">{{ t('ui.analytics.sold_col') }}</th>
                                <th v-if="financial" :class="th">{{ t('ui.analytics.revenue') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(s, i) in services" :key="s.id ?? i" class="border-t border-border">
                                <td class="px-4 py-3 text-body">{{ tr(s.name) }}</td>
                                <td :class="td">{{ num(s.count) }}</td>
                                <td v-if="financial" :class="td" dir="ltr">{{ s.revenue?.formatted ?? '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="px-4 py-6 text-body text-text-secondary">{{ t('ui.analytics.no_services') }}</p>
            </section>
        </div>
    </AppLayout>
</template>
