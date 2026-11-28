<script setup lang="ts">
import { Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import type { MoneyDto } from '@/Components/Catalog/types';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbModal from '@/Components/Ui/SbModal.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import { useTr } from '@/Composables/useTr';
import { type PaymentMethodDto, toDecimal, toMinor } from './types';

/**
 * Payment entry: one row per method (split payments), the cash row takes what was handed over.
 * The server checks that the rows add up to what is due; amounts leave as integer minor units.
 */
const props = defineProps<{
    due: MoneyDto;
    methods: PaymentMethodDto[];
    scale: number;
    busy: boolean;
    error: string | null;
    canLink: boolean;
}>();
const emit = defineEmits<{ pay: [rows: { method: string; amount: number; tendered?: number }[]]; link: [] }>();
const open = defineModel<boolean>('open', { default: false });
const { t, locale } = useI18n();
const tr = useTr();

const counter = props.methods.filter((m) => m.type !== 'online');
interface Row {
    method: string;
    amount: string;
    tendered: string;
}
const rows = ref<Row[]>([]);
const reset = (): void => {
    rows.value = [{ method: counter[0]?.code ?? '', amount: toDecimal(props.due, props.scale), tendered: '' }];
};
watch(open, (v) => v && reset(), { immediate: true });

const methodOf = (code: string) => props.methods.find((m) => m.code === code);
const minor = (s: string): number => toMinor(s, props.scale);
const entered = computed(() => rows.value.reduce((sum, r) => sum + (Number.isNaN(minor(r.amount)) ? 0 : minor(r.amount)), 0));
const remaining = computed(() => props.due.amount - entered.value);
const fmt = (m: number): string =>
    new Intl.NumberFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', {
        style: 'currency',
        currency: props.due.currency,
        numberingSystem: 'latn',
    }).format(m / 10 ** props.scale);
const changeFor = (r: Row): number | null => {
    if (methodOf(r.method)?.type !== 'cash' || r.tendered === '') return null;
    const diff = minor(r.tendered) - minor(r.amount);
    return Number.isNaN(diff) ? null : diff;
};
const invalid = computed(
    () =>
        rows.value.some((r) => Number.isNaN(minor(r.amount)) || minor(r.amount) <= 0 || (r.tendered !== '' && (changeFor(r) ?? 0) < 0)) ||
        remaining.value !== 0,
);

const addRow = (): void => {
    rows.value.push({
        method: counter.find((m) => !rows.value.some((r) => r.method === m.code))?.code ?? counter[0]?.code ?? '',
        amount: remaining.value > 0 ? (remaining.value / 10 ** props.scale).toFixed(props.scale) : '',
        tendered: '',
    });
};
const submit = (): void => {
    if (invalid.value) return;
    emit(
        'pay',
        rows.value.map((r) => ({
            method: r.method,
            amount: minor(r.amount),
            ...(r.tendered !== '' && methodOf(r.method)?.type === 'cash' ? { tendered: minor(r.tendered) } : {}),
        })),
    );
};
const quick = (r: Row, value: number): void => {
    r.tendered = (value / 10 ** props.scale).toFixed(props.scale);
};
const quickCash = computed(() => {
    const due = props.due.amount;
    const unit = 10 ** props.scale;
    return [
        ...new Set([
            Math.ceil(due / (10 * unit)) * 10 * unit,
            Math.ceil(due / (50 * unit)) * 50 * unit,
            Math.ceil(due / (100 * unit)) * 100 * unit,
        ]),
    ]
        .filter((v) => v > due)
        .slice(0, 3);
});
</script>

<template>
    <SbModal
        v-model:open="open"
        :title="t('ui.pos.take_payment')"
        :description="t('ui.pos.amount_due', { amount: due.formatted })"
        size="md"
    >
        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <div v-for="(r, i) in rows" :key="i" class="flex flex-col gap-3 rounded-card border border-border p-3">
                <div class="grid grid-cols-[1fr_auto] items-end gap-2 sm:grid-cols-[1fr_1fr_auto]">
                    <SbSelect
                        v-model="r.method"
                        :label="t('ui.pos.method')"
                        :options="counter.map((m) => ({ value: m.code, label: tr(m.name) }))"
                    />
                    <SbInput v-model="r.amount" inputmode="decimal" :label="t('ui.pos.amount')" ltr class="col-span-2 sm:col-span-1" />
                    <SbButton
                        v-if="rows.length > 1"
                        variant="ghost"
                        size="sm"
                        icon-only
                        :label="t('ui.common.remove')"
                        @click="rows.splice(i, 1)"
                    >
                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                    </SbButton>
                </div>
                <div v-if="methodOf(r.method)?.type === 'cash'" class="flex flex-col gap-2">
                    <SbInput
                        v-model="r.tendered"
                        inputmode="decimal"
                        :label="t('ui.pos.cash_received')"
                        :hint="t('ui.pos.cash_received_hint')"
                        ltr
                    />
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="q in quickCash"
                            :key="q"
                            type="button"
                            class="h-9 rounded-pill border border-border px-3 text-label tabular hover:bg-surface-muted"
                            dir="ltr"
                            @click="quick(r, q)"
                        >
                            {{ fmt(q) }}
                        </button>
                    </div>
                    <p v-if="changeFor(r) !== null" class="text-label" :class="(changeFor(r) ?? 0) < 0 ? 'text-error' : 'text-success'">
                        {{
                            (changeFor(r) ?? 0) < 0
                                ? t('ui.pos.cash_short', { amount: fmt(-(changeFor(r) ?? 0)) })
                                : t('ui.pos.change_due', { amount: fmt(changeFor(r) ?? 0) })
                        }}
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <SbButton v-if="counter.length > 1 && rows.length < counter.length" variant="ghost" size="sm" @click="addRow">
                    <Plus class="h-4 w-4" aria-hidden="true" />{{ t('ui.pos.split') }}
                </SbButton>
                <span class="text-label tabular" :class="remaining === 0 ? 'text-success' : 'text-warning'" aria-live="polite">
                    {{
                        remaining === 0
                            ? t('ui.pos.balanced')
                            : remaining > 0
                                ? t('ui.pos.left_to_pay', { amount: fmt(remaining) })
                                : t('ui.pos.over_by', { amount: fmt(-remaining) })
                    }}
                </span>
            </div>
            <p v-if="error" class="text-label text-error" role="alert">{{ error }}</p>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
                <SbButton v-if="canLink" variant="secondary" :loading="busy" @click="emit('link')">{{ t('ui.pos.payment_link') }}</SbButton>
                <SbButton type="submit" variant="accent" :disabled="invalid" :loading="busy">
                    {{
                        t('ui.pos.confirm_payment', { amount: due.formatted })
                    }}
                </SbButton>
            </div>
        </form>
    </SbModal>
</template>
