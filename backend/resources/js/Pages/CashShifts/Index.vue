<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Wallet } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { MoneyDto } from '@/Components/Catalog/types';
import { currencyScale, toMinor } from '@/Components/Pos/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbModal from '@/Components/Ui/SbModal.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

type Report = Record<'opening' | 'cash_sales' | 'cash_refunds' | 'paid_in' | 'paid_out' | 'expected', MoneyDto> & {
    counted: MoneyDto | null;
    variance: MoneyDto | null;
};
interface Shift {
    id: string;
    status: 'open' | 'closed';
    opened_at: string;
    closed_at: string | null;
    opened_by: string | null;
    closed_by: string | null;
    report: Report;
    sales_count: number;
}
const props = defineProps<{
    branch: { id: string; name: Record<string, string>; timezone: string };
    branches: { id: string; name: Record<string, string> }[];
    open: (Shift & { movements: { type: 'paid_in' | 'paid_out'; amount: MoneyDto; reason: string; at: string }[] }) | null;
    history: Shift[];
    can: { operate: boolean; report: boolean };
    currency: string;
}>();
const { t, locale } = useI18n();
const tr = useTr();
const scale = currencyScale(props.currency);
const when = (iso: string | null): string =>
    iso
        ? new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', {
              timeZone: props.branch.timezone,
              dateStyle: 'medium',
              timeStyle: 'short',
              numberingSystem: 'latn',
          }).format(new Date(iso))
        : '—';

const amountError = (v: string): string | undefined =>
    v === '' || Number.isNaN(toMinor(v, scale)) ? t('ui.shifts.amount_invalid') : undefined;

const openForm = useForm({ branch: props.branch.id, opening_float: '', notes: '' });
const openError = ref<string>();
const openShift = (): void => {
    openError.value = amountError(openForm.opening_float);
    if (openError.value) return;
    openForm.transform((d) => ({ ...d, opening_float: toMinor(d.opening_float, scale) })).post('/cash-shifts', { preserveScroll: true });
};

const moveOpen = ref(false);
const moveForm = useForm({ type: 'paid_out' as 'paid_in' | 'paid_out', amount: '', reason: '' });
const moveError = ref<string>();
const move = (): void => {
    moveError.value = amountError(moveForm.amount);
    if (moveError.value || !props.open) return;
    moveForm
        .transform((d) => ({ ...d, amount: toMinor(d.amount, scale) }))
        .post(`/cash-shifts/${props.open.id}/movements`, {
            preserveScroll: true,
            onSuccess: () => ((moveOpen.value = false), moveForm.reset()),
        });
};

const closeOpen = ref(false);
const closeForm = useForm({ counted_cash: '', notes: '' });
const closeError = ref<string>();
const counted = computed(() => toMinor(closeForm.counted_cash, scale));
const preview = computed(() => (props.open && !Number.isNaN(counted.value) ? counted.value - props.open.report.expected.amount : null));
const fmt = (minor: number): string =>
    new Intl.NumberFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', {
        style: 'currency',
        currency: props.currency,
        numberingSystem: 'latn',
    }).format(minor / 10 ** scale);
const close = (): void => {
    closeError.value = amountError(closeForm.counted_cash);
    if (closeError.value || !props.open) return;
    closeForm
        .transform((d) => ({ ...d, counted_cash: toMinor(d.counted_cash, scale) }))
        .put(`/cash-shifts/${props.open.id}/close`, { preserveScroll: true, onSuccess: () => (closeOpen.value = false) });
};
const rows = (r: Report): [string, MoneyDto | null, string?][] => [
    [t('ui.shifts.opening'), r.opening],
    [t('ui.shifts.cash_sales'), r.cash_sales, '+'],
    [t('ui.shifts.cash_refunds'), r.cash_refunds, '−'],
    [t('ui.shifts.paid_in'), r.paid_in, '+'],
    [t('ui.shifts.paid_out'), r.paid_out, '−'],
];
</script>

<template>
    <AppLayout :title="t('nav.cash_shifts')">
        <div class="mx-auto flex max-w-5xl flex-col gap-5">
            <header class="flex flex-wrap items-end gap-3">
                <div class="me-auto">
                    <h2 class="text-h2">{{ t('nav.cash_shifts') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.shifts.subtitle') }}</p>
                </div>
                <SbSelect
                    v-if="branches.length > 1"
                    :model-value="branch.id"
                    class="w-56"
                    :options="branches.map((b) => ({ value: b.id, label: tr(b.name) }))"
                    @update:model-value="(v) => v && router.get('/cash-shifts', { branch: v })"
                />
            </header>

            <section v-if="open" class="rounded-card border border-border bg-surface p-5 shadow-sm">
                <div class="flex flex-wrap items-center gap-2">
                    <SbBadge tone="success" dot>{{ t('ui.shifts.open') }}</SbBadge>
                    <span class="text-label text-text-secondary">{{
                        t('ui.shifts.opened_by', { name: open.opened_by ?? '—', at: when(open.opened_at) })
                    }}</span>
                </div>
                <dl class="mt-4 grid gap-2 sm:grid-cols-2">
                    <div v-for="[label, m, sign] in rows(open.report)" :key="label" class="flex justify-between text-label">
                        <dt class="text-text-secondary">{{ label }}</dt>
                        <dd class="tabular" dir="ltr">{{ sign ?? '' }} {{ m?.formatted }}</dd>
                    </div>
                </dl>
                <div class="mt-4 flex items-center justify-between rounded-card bg-surface-muted p-4">
                    <span class="text-h4">{{ t('ui.shifts.expected') }}</span><span class="text-h3 tabular" dir="ltr">{{
                        open.report.expected.formatted
                    }}</span>
                </div>
                <ul v-if="open.movements.length" class="mt-4 divide-y divide-border text-label">
                    <li v-for="(m, i) in open.movements" :key="i" class="flex justify-between gap-2 py-2">
                        <span>{{ t(`ui.shifts.${m.type}`) }} · {{ m.reason }}</span><span class="tabular" dir="ltr">{{ m.amount.formatted }}</span>
                    </li>
                </ul>
                <div v-if="can.operate" class="mt-4 flex flex-wrap gap-2">
                    <SbButton variant="secondary" @click="moveOpen = true">{{ t('ui.shifts.paid_in_out') }}</SbButton>
                    <SbButton variant="accent" @click="closeOpen = true">{{ t('ui.shifts.close') }}</SbButton>
                </div>
            </section>
            <section v-else class="rounded-card border border-border bg-surface p-5 shadow-sm">
                <SbEmptyState :icon="Wallet" :title="t('ui.shifts.none_open')" :description="t('ui.shifts.none_open_hint')" />
                <form v-if="can.operate" class="mx-auto grid max-w-md gap-3" @submit.prevent="openShift">
                    <SbInput
                        v-model="openForm.opening_float"
                        inputmode="decimal"
                        :label="t('ui.shifts.opening_float', { currency })"
                        :error="openError ?? openForm.errors.opening_float"
                        ltr
                        required
                    />
                    <SbInput v-model="openForm.notes" :label="t('ui.shifts.notes')" />
                    <SbButton type="submit" :loading="openForm.processing">{{ t('ui.shifts.open_shift') }}</SbButton>
                </form>
            </section>

            <section v-if="can.report" class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
                <h3 class="border-b border-border p-4 text-h4">{{ t('ui.shifts.history') }}</h3>
                <p v-if="history.length === 0" class="p-6 text-center text-label text-text-secondary">{{ t('ui.shifts.history_empty') }}</p>
                <table v-else class="w-full text-start text-label">
                    <thead class="hidden bg-surface-muted text-caption text-text-secondary md:table-header-group">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-start font-medium">{{ t('ui.shifts.closed_at') }}</th>
                            <th scope="col" class="px-4 py-3 text-end font-medium">{{ t('ui.shifts.expected') }}</th>
                            <th scope="col" class="px-4 py-3 text-end font-medium">{{ t('ui.shifts.counted') }}</th>
                            <th scope="col" class="px-4 py-3 text-end font-medium">{{ t('ui.shifts.variance') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="s in history" :key="s.id" class="flex flex-col gap-1 p-4 md:table-row md:p-0">
                            <td class="md:px-4 md:py-3">
                                {{ when(s.closed_at) }} <span class="block text-caption text-text-secondary">{{ s.closed_by }}</span>
                            </td>
                            <td class="tabular md:px-4 md:py-3 md:text-end" dir="ltr">{{ s.report.expected.formatted }}</td>
                            <td class="tabular md:px-4 md:py-3 md:text-end" dir="ltr">{{ s.report.counted?.formatted }}</td>
                            <td
                                class="tabular md:px-4 md:py-3 md:text-end"
                                :class="(s.report.variance?.amount ?? 0) === 0 ? 'text-success' : 'text-error'"
                                dir="ltr"
                            >
                                {{ s.report.variance?.formatted }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>

        <SbModal v-model:open="moveOpen" :title="t('ui.shifts.paid_in_out')" size="sm">
            <form class="flex flex-col gap-3" @submit.prevent="move">
                <SbSelect
                    v-model="moveForm.type"
                    :label="t('ui.shifts.type')"
                    :options="[
                        { value: 'paid_out', label: t('ui.shifts.paid_out') },
                        { value: 'paid_in', label: t('ui.shifts.paid_in') },
                    ]"
                />
                <SbInput
                    v-model="moveForm.amount"
                    inputmode="decimal"
                    :label="t('ui.pos.amount')"
                    :error="moveError ?? moveForm.errors.amount"
                    ltr
                    required
                />
                <SbInput v-model="moveForm.reason" :label="t('ui.pos.reason')" :error="moveForm.errors.reason" required />
                <SbButton type="submit" :loading="moveForm.processing">{{ t('ui.shifts.record') }}</SbButton>
            </form>
        </SbModal>
        <SbModal v-model:open="closeOpen" :title="t('ui.shifts.close')" :description="t('ui.shifts.close_hint')" size="sm">
            <form class="flex flex-col gap-3" @submit.prevent="close">
                <SbInput
                    v-model="closeForm.counted_cash"
                    inputmode="decimal"
                    :label="t('ui.shifts.counted_cash', { currency })"
                    :error="closeError ?? closeForm.errors.counted_cash"
                    ltr
                    required
                />
                <p v-if="preview !== null" class="text-label" :class="preview === 0 ? 'text-success' : 'text-warning'">
                    {{
                        preview === 0
                            ? t('ui.shifts.balanced')
                            : preview > 0
                                ? t('ui.shifts.over', { amount: fmt(preview) })
                                : t('ui.shifts.short', { amount: fmt(-preview) })
                    }}
                </p>
                <SbInput v-model="closeForm.notes" :label="t('ui.shifts.notes')" />
                <SbButton type="submit" variant="accent" :loading="closeForm.processing">{{ t('ui.shifts.close') }}</SbButton>
            </form>
        </SbModal>
    </AppLayout>
</template>
