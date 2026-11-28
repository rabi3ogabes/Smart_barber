<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ChartColumn } from 'lucide-vue-next';
import { reactive } from 'vue';
import { useI18n } from 'vue-i18n';
import type { MoneyDto } from '@/Components/Catalog/types';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

type L = Record<string, string> | null;
const props = defineProps<{
    report: {
        summary?: {
            orders: number;
            sales: MoneyDto;
            discounts: MoneyDto;
            tax: MoneyDto;
            tips: MoneyDto;
            refunds: MoneyDto;
            net_collected: MoneyDto;
        };
        by_method?: { method: { code: string | null; name: L }; payments: MoneyDto; refunds: MoneyDto; net: MoneyDto; count: number }[];
        by_barber: { barber: { id: string | null; name: L }; services: MoneyDto; products: MoneyDto; tips: MoneyDto; lines: number }[];
        refunds?: { number: string; invoice: string | null; amount: MoneyDto; reason: string | null; at: string }[];
    };
    filters: { from: string; to: string; branch: string | null };
    branches: { id: string; name: L }[];
    ownOnly: boolean;
}>();
const { t, locale } = useI18n();
const tr = useTr();
const f = reactive({ from: props.filters.from, to: props.filters.to, branch: props.filters.branch ?? '' });
const apply = (): void => router.get('/reports/sales', Object.fromEntries(Object.entries(f).filter(([, v]) => v)), { preserveState: true });
const when = (iso: string): string =>
    new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', {
        dateStyle: 'medium',
        timeStyle: 'short',
        numberingSystem: 'latn',
    }).format(new Date(iso));
const card = 'rounded-card border border-border bg-surface p-4 shadow-sm';
</script>

<template>
    <AppLayout :title="t('nav.sales_report')">
        <div class="mx-auto flex max-w-6xl flex-col gap-5">
            <header>
                <h2 class="text-h2">{{ t('nav.sales_report') }}</h2>
                <p class="mt-1 text-body text-text-secondary">{{ t('ui.reports.subtitle') }}</p>
            </header>
            <form class="grid gap-3 rounded-card border border-border bg-surface p-4 shadow-sm sm:grid-cols-4" @submit.prevent="apply">
                <SbInput v-model="f.from" type="date" :label="t('ui.common.from')" ltr />
                <SbInput v-model="f.to" type="date" :label="t('ui.common.to')" ltr />
                <SbSelect
                    v-if="branches.length > 1"
                    v-model="f.branch"
                    :label="t('ui.reports.branch')"
                    :options="[
                        { value: '', label: t('ui.reports.all_branches') },
                        ...branches.map((b) => ({ value: b.id, label: tr(b.name) })),
                    ]"
                />
                <div class="flex items-end">
                    <SbButton type="submit" block>{{ t('ui.bookings.apply') }}</SbButton>
                </div>
            </form>

            <section v-if="report.summary" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div :class="card">
                    <p class="text-caption text-text-secondary">{{ t('ui.reports.sales') }}</p>
                    <p class="mt-1 text-h3 tabular" dir="ltr">{{ report.summary.sales.formatted }}</p>
                    <p class="text-caption text-text-secondary">
                        {{ t('ui.reports.orders', { n: report.summary.orders }, report.summary.orders) }}
                    </p>
                </div>
                <div :class="card">
                    <p class="text-caption text-text-secondary">{{ t('ui.reports.net_collected') }}</p>
                    <p class="mt-1 text-h3 tabular" dir="ltr">{{ report.summary.net_collected.formatted }}</p>
                </div>
                <div :class="card">
                    <p class="text-caption text-text-secondary">{{ t('ui.reports.refunds') }}</p>
                    <p class="mt-1 text-h3 tabular text-error" dir="ltr">{{ report.summary.refunds.formatted }}</p>
                </div>
                <div :class="card">
                    <p class="text-caption text-text-secondary">{{ t('ui.reports.tips_discounts') }}</p>
                    <p class="mt-1 text-h4 tabular" dir="ltr">
                        {{ report.summary.tips.formatted }} · {{ `−${report.summary.discounts.formatted}` }}
                    </p>
                    <p v-if="report.summary.tax.amount" class="text-caption text-text-secondary" dir="ltr">
                        {{ t('ui.pos.vat') }} {{ report.summary.tax.formatted }}
                    </p>
                </div>
            </section>

            <section v-if="report.by_method" :class="card">
                <h3 class="mb-3 text-h4">{{ t('ui.reports.by_method') }}</h3>
                <SbEmptyState v-if="report.by_method.length === 0" :icon="ChartColumn" :title="t('ui.reports.empty')" />
                <table v-else class="w-full text-label">
                    <thead class="text-caption text-text-secondary">
                        <tr>
                            <th scope="col" class="py-2 text-start font-medium">{{ t('ui.pos.method') }}</th>
                            <th scope="col" class="py-2 text-end font-medium">{{ t('ui.reports.payments') }}</th>
                            <th scope="col" class="py-2 text-end font-medium">{{ t('ui.reports.refunds') }}</th>
                            <th scope="col" class="py-2 text-end font-medium">{{ t('ui.reports.net') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="m in report.by_method" :key="m.method.code ?? ''">
                            <td class="py-2">
                                {{ tr(m.method.name) }} <span class="text-caption text-text-secondary">({{ m.count }})</span>
                            </td>
                            <td class="py-2 text-end tabular" dir="ltr">{{ m.payments.formatted }}</td>
                            <td class="py-2 text-end tabular text-error" dir="ltr">
                                {{ m.refunds.amount ? `−${m.refunds.formatted}` : '—' }}
                            </td>
                            <td class="py-2 text-end tabular font-semibold" dir="ltr">{{ m.net.formatted }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section :class="card">
                <h3 class="mb-3 text-h4">{{ ownOnly ? t('ui.reports.my_sales') : t('ui.reports.by_barber') }}</h3>
                <SbEmptyState v-if="report.by_barber.length === 0" :icon="ChartColumn" :title="t('ui.reports.empty')" />
                <table v-else class="w-full text-label">
                    <thead class="text-caption text-text-secondary">
                        <tr>
                            <th scope="col" class="py-2 text-start font-medium">{{ t('ui.schedules.barber') }}</th>
                            <th scope="col" class="py-2 text-end font-medium">{{ t('ui.reports.services') }}</th>
                            <th scope="col" class="py-2 text-end font-medium">{{ t('ui.reports.products') }}</th>
                            <th scope="col" class="py-2 text-end font-medium">{{ t('ui.pos.tip') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="b in report.by_barber" :key="b.barber.id ?? ''">
                            <td class="py-2">
                                {{ tr(b.barber.name) }} <span class="text-caption text-text-secondary">({{ b.lines }})</span>
                            </td>
                            <td class="py-2 text-end tabular" dir="ltr">{{ b.services.formatted }}</td>
                            <td class="py-2 text-end tabular" dir="ltr">{{ b.products.formatted }}</td>
                            <td class="py-2 text-end tabular" dir="ltr">{{ b.tips.formatted }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section v-if="report.refunds" :class="card">
                <h3 class="mb-3 text-h4">{{ t('ui.reports.refunds_list') }}</h3>
                <p v-if="report.refunds.length === 0" class="text-label text-text-secondary">{{ t('ui.reports.no_refunds') }}</p>
                <ul v-else class="divide-y divide-border text-label">
                    <li v-for="r in report.refunds" :key="r.number" class="flex flex-wrap justify-between gap-2 py-2">
                        <span><span dir="ltr">{{ r.number }}</span>
                            <span class="text-caption text-text-secondary">· {{ t('ui.reports.for_invoice', { n: r.invoice ?? '—' }) }} · {{ when(r.at) }}</span><span v-if="r.reason" class="block text-caption text-text-secondary">{{ r.reason }}</span></span>
                        <span class="tabular text-error" dir="ltr">{{ `−${r.amount.formatted}` }}</span>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
