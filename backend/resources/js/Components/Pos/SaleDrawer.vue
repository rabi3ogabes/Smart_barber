<script setup lang="ts">
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbErrorState from '@/Components/Ui/SbErrorState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbSkeleton from '@/Components/Ui/SbSkeleton.vue';
import { json, newIdempotencyKey } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import InvoiceActions from './InvoiceActions.vue';
import type { OrderDto } from './types';

/** One sale: lines, payments, documents, and a refund of chosen units (payment.refund). */
const props = defineProps<{ orderId: string | null; timezone: string }>();
const emit = defineEmits<{ changed: [] }>();
const open = defineModel<boolean>('open', { default: false });
const { t, locale } = useI18n();
const tr = useTr();
const toast = useToast();

const order = ref<OrderDto | null>(null);
const loading = ref(false);
const failed = ref(false);
const load = async (): Promise<void> => {
    if (!props.orderId) return;
    loading.value = true;
    failed.value = false;
    const res = await json<OrderDto>('GET', `/sales/${props.orderId}`);
    loading.value = false;
    if (res.ok) order.value = res.data;
    else failed.value = true;
};
watch(
    () => [open.value, props.orderId],
    () => {
        if (open.value) {
            order.value = null;
            refunding.value = false;
            void load();
        }
    },
);
const when = (iso: string): string =>
    new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', {
        timeZone: props.timezone,
        dateStyle: 'medium',
        timeStyle: 'short',
        numberingSystem: 'latn',
    }).format(new Date(iso));

// Refund
const refunding = ref(false);
const qty = ref<Record<number, number>>({});
const method = ref('');
const reason = ref('');
const busy = ref(false);
const error = ref<string | null>(null);
let key: string | null = null;
const startRefund = (): void => {
    if (!order.value) return;
    qty.value = Object.fromEntries(order.value.items.map((i) => [i.id, 0]));
    const codes = order.value.payments.filter((p) => p.kind === 'payment' && p.status === 'succeeded').map((p) => p.method.code ?? '');
    method.value = codes[0] ?? '';
    reason.value = '';
    error.value = null;
    key = newIdempotencyKey();
    refunding.value = true;
};
const methodOptions = (): { value: string; label: string }[] => {
    const seen = new Map<string, string>();
    order.value?.payments
        .filter((p) => p.kind === 'payment' && p.status === 'succeeded')
        .forEach((p) => p.method.code && seen.set(p.method.code, tr(p.method.name)));
    return [...seen].map(([value, label]) => ({ value, label }));
};
const submitRefund = async (): Promise<void> => {
    if (!order.value) return;
    const items = Object.entries(qty.value)
        .filter(([, q]) => q > 0)
        .map(([item, quantity]) => ({ item: Number(item), quantity }));
    if (items.length === 0) {
        error.value = t('ui.invoices.refund_pick');
        return;
    }
    busy.value = true;
    key ??= newIdempotencyKey();
    const res = await json<OrderDto>(
        'POST',
        `/pos/orders/${order.value.id}/refunds`,
        { items, method: method.value, reason: reason.value },
        { 'Idempotency-Key': key },
    );
    busy.value = false;
    if (!res.ok) {
        error.value =
            res.code === 'CASH_SHIFT_REQUIRED'
                ? t('ui.pos.open_shift_first')
                : (Object.values(res.errors ?? {})[0]?.[0] ?? res.message ?? t('ui.pos.action_failed'));
        if (res.status !== 0 && res.status < 500) key = null;
        return;
    }
    order.value = res.data;
    refunding.value = false;
    toast.push(t('ui.invoices.refunded'), 'success');
    emit('changed');
};
</script>

<template>
    <SbDrawer v-model:open="open" :title="t('ui.invoices.sale')" size="md">
        <div v-if="loading" class="flex flex-col gap-3"><SbSkeleton :lines="5" class="h-6 w-full" /></div>
        <SbErrorState v-else-if="failed" @retry="load" />
        <div v-else-if="order" class="flex flex-col gap-5">
            <div class="flex flex-wrap items-center gap-2">
                <SbBadge :tone="order.status === 'completed' ? 'success' : order.status === 'draft' ? 'warning' : 'neutral'" dot>
                    {{
                        t(`ui.pos.status.${order.status}`)
                    }}
                </SbBadge>
                <span class="text-caption text-text-secondary">{{ order.completed_at ? when(order.completed_at) : '' }}</span>
                <span v-if="order.customer" class="ms-auto text-label">{{ order.customer.name }}</span>
            </div>
            <ul class="divide-y divide-border rounded-card border border-border">
                <li v-for="i in order.items" :key="i.id" class="flex items-center gap-3 p-3 text-label">
                    <span class="flex-1">
                        {{ i.quantity > 1 ? `${i.quantity} × ` : '' }}{{ tr(i.name) }}
                        <span v-if="i.refunded_quantity" class="block text-caption text-error">{{
                            t('ui.invoices.refunded_units', { n: i.refunded_quantity })
                        }}</span>
                    </span>
                    <span class="tabular" dir="ltr">{{ i.total.formatted }}</span>
                    <input
                        v-if="refunding"
                        v-model.number="qty[i.id]"
                        type="number"
                        min="0"
                        :max="i.quantity - i.refunded_quantity"
                        :disabled="i.quantity === i.refunded_quantity"
                        class="h-9 w-16 rounded-input border border-border bg-surface px-2 text-center tabular"
                        :aria-label="t('ui.invoices.refund_qty', { item: tr(i.name) })"
                    />
                </li>
            </ul>
            <dl class="flex flex-col gap-1 text-label">
                <div class="flex justify-between">
                    <dt>{{ t('ui.pos.total') }}</dt>
                    <dd class="tabular font-semibold" dir="ltr">{{ order.totals.total.formatted }}</dd>
                </div>
                <div v-if="order.totals.refunded.amount" class="flex justify-between text-error">
                    <dt>{{ t('ui.invoices.refunded') }}</dt>
                    <dd class="tabular" dir="ltr">{{ `−${order.totals.refunded.formatted}` }}</dd>
                </div>
            </dl>
            <section>
                <h4 class="mb-2 text-label font-semibold">{{ t('ui.invoices.payments') }}</h4>
                <ul class="flex flex-col gap-1 text-label">
                    <li v-for="p in order.payments" :key="p.id" class="flex justify-between gap-2">
                        <span>{{ tr(p.method.name) }}
                            <span v-if="p.status !== 'succeeded'" class="text-caption text-text-secondary">· {{ t(`ui.invoices.payment_status.${p.status}`) }}</span></span>
                        <span class="tabular" :class="p.amount.amount < 0 ? 'text-error' : ''" dir="ltr">{{ p.amount.formatted }}</span>
                    </li>
                </ul>
            </section>
            <section v-for="inv in order.invoices" :key="inv.id" class="flex flex-col gap-2 rounded-card border border-border p-3">
                <div class="flex justify-between text-label">
                    <span class="font-medium" dir="ltr">{{ inv.number }}</span><span class="tabular" dir="ltr">{{ inv.total.formatted }}</span>
                </div>
                <InvoiceActions :invoice-id="inv.id" />
            </section>
            <template v-if="order.can.refund">
                <SbButton v-if="!refunding" variant="danger" @click="startRefund">{{ t('ui.invoices.refund') }}</SbButton>
                <form v-else class="flex flex-col gap-3 rounded-card border border-error p-3" @submit.prevent="submitRefund">
                    <p class="text-label text-text-secondary">{{ t('ui.invoices.refund_hint') }}</p>
                    <SbSelect v-model="method" :label="t('ui.invoices.refund_to')" :options="methodOptions()" />
                    <SbInput v-model="reason" :label="t('ui.pos.reason')" required maxlength="190" />
                    <p v-if="error" class="text-label text-error" role="alert">{{ error }}</p>
                    <div class="flex justify-end gap-2">
                        <SbButton variant="ghost" @click="refunding = false">{{ t('ui.common.cancel') }}</SbButton>
                        <SbButton type="submit" variant="danger" :loading="busy">{{ t('ui.invoices.confirm_refund') }}</SbButton>
                    </div>
                </form>
            </template>
        </div>
    </SbDrawer>
</template>
