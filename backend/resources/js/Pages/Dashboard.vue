<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarCheck, ChartColumn, Clock, Crown, Gift, Lock, Sparkles, UserX, UsersRound, Wallet } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AnalyticsFilters from '@/Components/Analytics/AnalyticsFilters.vue';
import BarList, { type BarItem } from '@/Components/Analytics/BarList.vue';
import DailyBars from '@/Components/Analytics/DailyBars.vue';
import KpiTile from '@/Components/Analytics/KpiTile.vue';
import type { AnalyticsFilters as Filters, AnalyticsPayload } from '@/Components/Analytics/types';
import AssistantDrawer from '@/Components/Assistant/AssistantDrawer.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import { usePageProps } from '@/Composables/usePageProps';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

/**
 * Dashboard home (ADR-017): KPI tiles and three charts for the chosen range and branch, read from
 * the daily aggregates. What appears depends on the user's analytics permissions; money is
 * absent (not zero) without `analytics.financial`.
 */
const props = defineProps<{ analytics: AnalyticsPayload; filters?: Filters }>();
const { props: page } = usePageProps();
const { t, locale } = useI18n();
const tr = useTr();
const askOpen = ref(false);

const greeting = computed(() => {
    const h = new Date().getHours();
    return h < 12 ? t('ui.dashboard.good_morning') : h < 17 ? t('ui.dashboard.good_afternoon') : t('ui.dashboard.good_evening');
});
const nf = computed(() => new Intl.NumberFormat(locale.value === 'ar' ? 'ar-QA' : 'en-QA', { maximumFractionDigits: 1 }));
const num = (v: number | null | undefined): string => (v === null || v === undefined ? '—' : nf.value.format(v));
const pct = (v: number | null | undefined): string => (v === null || v === undefined ? '—' : `${nf.value.format(v)}%`);
const currency = computed(() => props.analytics.tiles?.revenue?.current?.currency ?? 'QAR');
const money = (minor: number): string =>
    new Intl.NumberFormat(locale.value === 'ar' ? 'ar-QA' : 'en-QA', {
        style: 'currency',
        currency: currency.value,
        maximumFractionDigits: 0,
    }).format(minor / 100);

const tiles = computed(() => props.analytics.tiles);
const financial = computed(() => props.analytics.can.financial === true);
const series = computed(() =>
    (props.analytics.charts?.series ?? []).map((p) => ({
        date: p.date,
        value: financial.value ? (p.revenue_amount ?? 0) : p.bookings_total,
    })),
);
const hasData = computed(() => (props.analytics.charts?.statuses.total ?? 0) > 0 || (tiles.value?.revenue?.current?.amount ?? 0) > 0);
const statusItems = computed<BarItem[]>(() => {
    const s = props.analytics.charts?.statuses;
    if (!s) return [];
    return [
        { key: 'completed', label: t('ui.analytics.status.completed'), value: s.completed, display: num(s.completed), tone: 'success' },
        {
            key: 'upcoming',
            label: t('ui.analytics.status.upcoming_or_open'),
            value: s.upcoming_or_open,
            display: num(s.upcoming_or_open),
            tone: 'info',
        },
        { key: 'cancelled', label: t('ui.analytics.status.cancelled'), value: s.cancelled, display: num(s.cancelled), tone: 'neutral' },
        { key: 'no_show', label: t('ui.analytics.status.no_show'), value: s.no_show, display: num(s.no_show), tone: 'error' },
    ];
});
const serviceItems = computed<BarItem[]>(() =>
    (props.analytics.charts?.top_services ?? []).map((s, i) => ({
        key: s.id ?? String(i),
        label: tr(s.name),
        value: financial.value ? (s.revenue?.amount ?? 0) : s.count,
        display:
            financial.value && s.revenue
                ? `${s.revenue.formatted} · ${t('ui.analytics.sold', { n: s.count })}`
                : t('ui.analytics.sold', { n: s.count }),
    })),
);
const updated = computed(() =>
    props.analytics.computed_at
        ? new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'medium', timeStyle: 'short' }).format(
              new Date(props.analytics.computed_at),
          )
        : null,
);
const card = 'rounded-card border border-border bg-surface p-5 shadow-sm';
</script>

<template>
    <AppLayout :title="t('nav.dashboard')">
        <div class="mx-auto flex max-w-7xl flex-col gap-6">
            <section class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-label text-text-secondary">{{ page.salon?.name }}</p>
                    <h2 class="mt-1 text-h2 sm:text-h1">
                        {{ t('ui.dashboard.greeting', { greeting, name: page.auth?.user.name ?? '' }) }}
                    </h2>
                    <p v-if="updated" class="mt-1 text-caption text-text-secondary">{{ t('ui.analytics.updated', { at: updated }) }}</p>
                </div>
                <SbButton v-if="analytics.can.assistant" variant="secondary" @click="askOpen = true">
                    <Sparkles class="h-4 w-4" aria-hidden="true" />{{ t('ui.assistant.ask') }}
                </SbButton>
            </section>

            <!-- No analytics permission: say so instead of showing zeros. -->
            <article v-if="!analytics.can.view" :class="card">
                <SbEmptyState :icon="Lock" :title="t('ui.analytics.no_access_title')" :description="t('ui.analytics.no_access_body')" />
            </article>

            <template v-else-if="tiles && filters">
                <AnalyticsFilters :filters="filters" path="/" :can-export="analytics.can.export" />
                <p v-if="analytics.scope === 'own'" class="text-label text-text-secondary">{{ t('ui.analytics.own_scope') }}</p>

                <!-- Bento: 4 columns desktop, 2 tablet, swipeable single column on mobile -->
                <section
                    :aria-label="t('ui.dashboard.kpis')"
                    class="-mx-4 flex snap-x snap-mandatory scroll-ps-4 gap-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:grid sm:grid-cols-2 sm:overflow-visible sm:px-0 lg:grid-cols-4"
                >
                    <KpiTile
                        v-if="tiles.revenue"
                        wide
                        :label="t('ui.analytics.revenue')"
                        :value="tiles.revenue.current?.formatted ?? '—'"
                        :change="tiles.revenue.change_pct"
                        :hint="
                            t('ui.analytics.revenue_hint', {
                                net: tiles.revenue.net?.formatted ?? '—',
                                refunds: tiles.revenue.refunds?.formatted ?? '—',
                            })
                        "
                    >
                        <template #icon><Wallet class="h-4 w-4 text-accent" aria-hidden="true" /></template>
                    </KpiTile>
                    <KpiTile
                        :label="t('ui.analytics.bookings')"
                        :value="num(tiles.bookings.current)"
                        :change="tiles.bookings.change_pct"
                        :hint="t('ui.analytics.completed_n', { n: num(tiles.bookings.completed) })"
                    >
                        <template #icon><CalendarCheck class="h-4 w-4 text-accent" aria-hidden="true" /></template>
                    </KpiTile>
                    <KpiTile
                        :label="t('ui.analytics.utilisation')"
                        :value="pct(tiles.utilisation.current)"
                        :change="tiles.utilisation.change_pct"
                        :hint="t('ui.analytics.utilisation_hint')"
                    >
                        <template #icon><ChartColumn class="h-4 w-4 text-accent" aria-hidden="true" /></template>
                    </KpiTile>
                    <KpiTile
                        :label="t('ui.analytics.no_show_rate')"
                        :value="pct(tiles.no_show_rate.current)"
                        :change="tiles.no_show_rate.change_pct"
                        good-when="down"
                    >
                        <template #icon><UserX class="h-4 w-4 text-accent" aria-hidden="true" /></template>
                    </KpiTile>
                    <KpiTile
                        :label="t('ui.analytics.new_customers')"
                        :value="num(tiles.customers.new)"
                        :change="tiles.customers.new_change_pct"
                        :hint="
                            t('ui.analytics.customers_hint', {
                                returning: num(tiles.customers.returning),
                                inactive: num(tiles.customers.inactive),
                                days: tiles.customers.inactive_days,
                            })
                        "
                    >
                        <template #icon><UsersRound class="h-4 w-4 text-accent" aria-hidden="true" /></template>
                    </KpiTile>
                    <KpiTile
                        v-if="tiles.memberships"
                        :label="t('ui.analytics.mrr')"
                        :value="tiles.memberships.mrr?.formatted ?? '—'"
                        :hint="t('ui.analytics.members_n', { n: num(tiles.memberships.active_members) })"
                    >
                        <template #icon><Crown class="h-4 w-4 text-accent" aria-hidden="true" /></template>
                    </KpiTile>
                    <KpiTile
                        v-if="tiles.loyalty"
                        :label="t('ui.analytics.loyalty')"
                        :value="num(tiles.loyalty.points_issued)"
                        :hint="
                            t('ui.analytics.loyalty_hint', {
                                redeemed: num(tiles.loyalty.points_redeemed),
                                rewards: num(tiles.loyalty.redemptions),
                            })
                        "
                    >
                        <template #icon><Gift class="h-4 w-4 text-accent" aria-hidden="true" /></template>
                    </KpiTile>
                </section>

                <article v-if="!hasData" :class="card">
                    <SbEmptyState :icon="Clock" :title="t('ui.analytics.empty_title')" :description="t('ui.analytics.empty_body')" />
                </article>

                <section v-else class="grid gap-4 lg:grid-cols-3">
                    <article :class="[card, 'lg:col-span-2']">
                        <h3 class="text-h4">{{ financial ? t('ui.analytics.revenue_by_day') : t('ui.analytics.bookings_by_day') }}</h3>
                        <div class="mt-6">
                            <DailyBars
                                :points="series"
                                :format="financial ? money : num"
                                :label="financial ? t('ui.analytics.revenue_by_day') : t('ui.analytics.bookings_by_day')"
                            />
                        </div>
                    </article>
                    <article :class="card">
                        <h3 class="text-h4">{{ t('ui.analytics.bookings_by_status') }}</h3>
                        <div class="mt-5"><BarList :items="statusItems" :label="t('ui.analytics.bookings_by_status')" /></div>
                    </article>
                    <article :class="[card, 'lg:col-span-3']">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-h4">
                                {{ financial ? t('ui.analytics.top_services_revenue') : t('ui.analytics.top_services_count') }}
                            </h3>
                            <Link href="/reports" class="text-label text-accent hover:underline">{{ t('ui.analytics.full_report') }}</Link>
                        </div>
                        <div class="mt-5">
                            <BarList v-if="serviceItems.length" :items="serviceItems" :label="t('ui.analytics.top_services_count')" />
                            <p v-else class="text-body text-text-secondary">{{ t('ui.analytics.no_services') }}</p>
                        </div>
                    </article>
                </section>
            </template>
        </div>
        <AssistantDrawer v-if="analytics.can.assistant" v-model:open="askOpen" />
    </AppLayout>
</template>
