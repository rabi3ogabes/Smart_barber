<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { CheckCircle2, Gift, Minus, Percent, Plus, ReceiptText, Search, ShoppingBag, Trash2, UserRound, Wallet, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import type { MoneyDto } from '@/Components/Catalog/types';
import InvoiceActions from '@/Components/Pos/InvoiceActions.vue';
import PaymentModal from '@/Components/Pos/PaymentModal.vue';
import PerksPanel from '@/Components/Pos/PerksPanel.vue';
import { currencyScale, type L, type OrderDto, type PaymentMethodDto, toMinor } from '@/Components/Pos/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbModal from '@/Components/Ui/SbModal.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbSheet from '@/Components/Ui/SbSheet.vue';
import { usePageProps } from '@/Composables/usePageProps';
import { json, newIdempotencyKey, query } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

interface Named {
    id: string;
    name: L;
}
const props = defineProps<{
    branch: Named & { timezone: string };
    branches: Named[];
    catalog: {
        categories: Named[];
        services: (Named & {
            category: string | null;
            price: MoneyDto;
            duration_minutes: number;
            addons: (Named & { price: MoneyDto })[];
        })[];
        product_categories: Named[];
        products: (Named & { category: string | null; sku: string; barcode: string | null; price: MoneyDto })[];
    };
    barbers: Named[];
    methods: PaymentMethodDto[];
    shift: string | null;
    order: OrderDto | null;
    drafts: { id: string; customer: string | null; total: MoneyDto; created_at: string }[];
    currency: string;
    pricesIncludeTax: boolean;
    discountThresholdBp: number;
    can: { discount: boolean; discountAboveThreshold: boolean; take: boolean; void: boolean; shift: boolean };
}>();
const { t } = useI18n();
const tr = useTr();
const toast = useToast();
const scale = currencyScale(props.currency);

// ---- order state (the server order is the cart) ----
const order = ref<OrderDto | null>(props.order);
const busy = ref(false);
const setOrder = (o: OrderDto | null): void => {
    order.value = o;
    const url = new URL(window.location.href);
    if (o) url.searchParams.set('order', o.id);
    else url.searchParams.delete('order');
    window.history.replaceState(window.history.state, '', url.toString());
};
const fail = (res: { message?: string; errors?: Record<string, string[]> }): void => {
    toast.push(t('ui.pos.action_failed'), 'error', Object.values(res.errors ?? {})[0]?.[0] ?? res.message);
};
const call = async (
    method: 'POST' | 'PATCH' | 'PUT' | 'DELETE',
    path: string,
    body?: unknown,
    headers?: Record<string, string>,
): Promise<boolean> => {
    busy.value = true;
    const res = await json<OrderDto>(method, path, body, headers);
    busy.value = false;
    if (!res.ok) {
        fail(res);
        return false;
    }
    setOrder(res.data);
    return true;
};
const ensureOrder = async (): Promise<OrderDto | null> => {
    if (order.value && order.value.status === 'draft') return order.value;
    const ok = await call('POST', '/pos/orders', { branch: props.branch.id });
    return ok ? order.value : null;
};
/** Perk discounts carry a machine reason (e.g. "loyalty:points"); manual ones the cashier's words. */
const discountLabel = (d: OrderDto['discounts'][number]): string =>
    d.source === 'manual' ? d.reason : t(`ui.pos.perk_reason.${d.reason.replace(':', '_')}`);
const newSale = (): void => {
    setOrder(null);
    paid.value = null;
};

// ---- catalog ----
type Tab = 'services' | 'addons' | 'products';
const tab = ref<Tab>('services');
const category = ref<string | null>(null);
const search = ref('');
const nextBarber = ref('');
watch(tab, () => (category.value = null));
const match = (n: L, extra = ''): boolean => {
    const q = search.value.trim().toLowerCase();
    return q === '' || `${n.ar ?? ''} ${n.en ?? ''} ${extra}`.toLowerCase().includes(q);
};
const tiles = computed(() => {
    if (tab.value === 'services')
        return props.catalog.services
            .filter((s) => (!category.value || s.category === category.value) && match(s.name))
            .map((s) => ({ id: s.id, name: s.name, price: s.price, sub: t('ui.pos.minutes', { n: s.duration_minutes }) }));
    if (tab.value === 'addons') {
        const seen = new Map<string, { id: string; name: L; price: MoneyDto; sub: string }>();
        props.catalog.services.forEach((s) =>
            s.addons.forEach(
                (a) => match(a.name) && !seen.has(a.id) && seen.set(a.id, { id: a.id, name: a.name, price: a.price, sub: tr(s.name) }),
            ),
        );
        return [...seen.values()];
    }
    return props.catalog.products
        .filter((p) => (!category.value || p.category === category.value) && match(p.name, `${p.sku} ${p.barcode ?? ''}`))
        .map((p) => ({ id: p.id, name: p.name, price: p.price, sub: p.sku }));
});
const chips = computed(() =>
    tab.value === 'services' ? props.catalog.categories : tab.value === 'products' ? props.catalog.product_categories : [],
);
const add = async (id: string): Promise<void> => {
    const o = await ensureOrder();
    if (!o) return;
    const type = tab.value === 'services' ? 'service' : tab.value === 'addons' ? 'addon' : 'product';
    if (
        await call('POST', `/pos/orders/${o.id}/items`, {
            type,
            ref: id,
            barber: (type === 'service' || type === 'product') && nextBarber.value ? nextBarber.value : null,
        })
    ) {
        cartOpen.value = false;
    }
};

/**
 * A barcode scanner types the code and presses Enter (ADR-018): an exact barcode or SKU match adds
 * that product at once; otherwise the server looks it up (e.g. a product added since the page loaded).
 */
const scan = async (): Promise<void> => {
    const code = search.value.trim();
    if (code === '') return;
    let product = props.catalog.products.find((p) => p.barcode === code || p.sku === code)?.id;
    if (!product) {
        const res = await json<{ id: string }>('GET', `/products/lookup?${query({ code })}`);
        if (!res.ok) {
            toast.push(res.message ?? t('ui.pos.scan_not_found'), 'warning');
            return;
        }
        product = res.data.id;
    }
    tab.value = 'products';
    search.value = '';
    await add(product);
};

// ---- cart edits ----
const draft = computed(() => order.value?.status === 'draft');
const items = computed(() => order.value?.items ?? []);
const count = computed(() => items.value.reduce((n, i) => n + i.quantity, 0));
const setQty = (itemId: number, q: number): void => {
    if (order.value && q >= 1) void call('PATCH', `/pos/orders/${order.value.id}/items/${itemId}`, { quantity: q });
};
const setLineBarber = (itemId: number, barber: string): void => {
    if (order.value) void call('PATCH', `/pos/orders/${order.value.id}/items/${itemId}`, { barber: barber || null });
};
const remove = (itemId: number): void => {
    if (order.value) void call('DELETE', `/pos/orders/${order.value.id}/items/${itemId}`);
};
const removeDiscount = (id: number): void => {
    if (order.value) void call('DELETE', `/pos/orders/${order.value.id}/discounts/${id}`);
};
const addBalanceDue = (): void => {
    if (order.value) void call('POST', `/pos/orders/${order.value.id}/items`, { type: 'due' });
};
const voidOpen = ref(false);
const voidDraft = async (): Promise<void> => {
    if (order.value && (await call('POST', `/pos/orders/${order.value.id}/void`, {}))) {
        voidOpen.value = false;
        toast.push(t('ui.pos.voided'), 'success');
        newSale();
    }
};

// ---- customer ----
interface Hit {
    id: string;
    name: string;
    phone: string;
}
const customerOpen = ref(false);
const customerQuery = ref('');
const hits = ref<Hit[]>([]);
let timer: ReturnType<typeof setTimeout> | undefined;
watch(customerQuery, (v) => {
    clearTimeout(timer);
    if (v.trim().length < 2) {
        hits.value = [];
        return;
    }
    timer = setTimeout(async () => {
        const res = await json<Hit[]>('GET', `/customers/search?${query({ q: v })}`);
        hits.value = res.ok ? res.data : [];
    }, 250);
});
const pickCustomer = async (id: string | null): Promise<void> => {
    const o = await ensureOrder();
    if (o && (await call('PUT', `/pos/orders/${o.id}/customer`, { customer: id }))) customerOpen.value = false;
};

// ---- discount ----
const discountOpen = ref(false);
const discount = ref({ calc: 'percent' as 'percent' | 'fixed', value: '', reason: '', item: '' });
const discountError = ref<string | null>(null);
const applyDiscount = async (): Promise<void> => {
    if (!order.value) return;
    const v =
        discount.value.calc === 'percent'
            ? Math.round(Number(discount.value.value.replace(',', '.')) * 100)
            : toMinor(discount.value.value, scale);
    if (!Number.isFinite(v) || v <= 0) {
        discountError.value = t('ui.pos.discount_invalid');
        return;
    }
    busy.value = true;
    const res = await json<OrderDto>('POST', `/pos/orders/${order.value.id}/discounts`, {
        calc: discount.value.calc,
        value: v,
        reason: discount.value.reason,
        item: discount.value.item ? Number(discount.value.item) : null,
    });
    busy.value = false;
    if (!res.ok) {
        discountError.value =
            res.code === 'DISCOUNT_APPROVAL_REQUIRED'
                ? t('ui.pos.discount_needs_manager', { pct: props.discountThresholdBp / 100 })
                : (Object.values(res.errors ?? {})[0]?.[0] ?? res.message ?? null);
        return;
    }
    setOrder(res.data);
    discountOpen.value = false;
};
// ---- offer code (Phase 11) ----
const offerCode = ref('');
const offerError = ref<string | null>(null);
const pageStaff = usePageProps().staff;
const hasMarketing = computed(() => (pageStaff.value?.features ?? []).includes('marketing'));
const applyOffer = async (): Promise<void> => {
    if (!order.value || !offerCode.value.trim()) return;
    busy.value = true;
    const res = await json<OrderDto>('POST', `/pos/orders/${order.value.id}/offer-code`, { code: offerCode.value.trim() });
    busy.value = false;
    if (!res.ok) {
        offerError.value = res.message ?? t('ui.pos.offer_invalid');
        return;
    }
    setOrder(res.data);
    discountOpen.value = false;
};
watch(discountOpen, (v) => {
    if (v) {
        discount.value = { calc: 'percent', value: '', reason: '', item: '' };
        discountError.value = null;
        offerCode.value = '';
        offerError.value = null;
    }
});

// ---- tip ----
const tipOpen = ref(false);
const tip = ref({ amount: '', barber: '' });
const addTip = async (): Promise<void> => {
    const o = await ensureOrder();
    const amount = toMinor(tip.value.amount, scale);
    if (!o || !Number.isFinite(amount) || amount <= 0) return;
    if (await call('POST', `/pos/orders/${o.id}/items`, { type: 'tip', amount, barber: tip.value.barber || null })) tipOpen.value = false;
};
watch(tipOpen, (v) => v && (tip.value = { amount: '', barber: items.value.find((i) => i.barber)?.barber?.id ?? '' }));

// ---- payment ----
const payOpen = ref(false);
const payError = ref<string | null>(null);
let payKey: string | null = null; // one key per checkout intent, reused on retry (rule 6)
const paid = ref<OrderDto | null>(null);
const openPay = (): void => {
    payError.value = null;
    payKey = newIdempotencyKey();
    payOpen.value = true;
};
const pay = async (rows: { method: string; amount: number; tendered?: number }[]): Promise<void> => {
    if (!order.value) return;
    busy.value = true;
    payKey ??= newIdempotencyKey();
    const res = await json<OrderDto>('POST', `/pos/orders/${order.value.id}/complete`, { payments: rows }, { 'Idempotency-Key': payKey });
    busy.value = false;
    if (!res.ok) {
        payError.value = res.code === 'CASH_SHIFT_REQUIRED' ? t('ui.pos.open_shift_first') : (res.message ?? t('ui.pos.action_failed'));
        if (res.status !== 0 && res.status < 500) payKey = null; // a new attempt is a new intent; network errors retry with the same key
        return;
    }
    payOpen.value = false;
    paid.value = res.data;
    setOrder(res.data);
};
const link = async (): Promise<void> => {
    if (!order.value) return;
    busy.value = true;
    const res = await json<{ url: string }>('POST', `/pos/orders/${order.value.id}/payment-link`, {});
    busy.value = false;
    if (!res.ok) {
        payError.value = res.message ?? t('ui.pos.action_failed');
        return;
    }
    await navigator.clipboard?.writeText(res.data.url).catch(() => undefined);
    payOpen.value = false;
    toast.push(t('ui.pos.link_copied'), 'success', res.data.url);
};
const cashChange = computed(() => paid.value?.payments.find((p) => p.change && p.change.amount > 0)?.change ?? null);
const cartOpen = ref(false);
const switchBranch = (id: string | undefined): void => {
    if (id) router.get('/pos', { branch: id });
};
const openDraft = (id: string): void => router.get('/pos', { order: id });
</script>

<template>
    <AppLayout :title="t('nav.pos')">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 lg:h-[calc(100vh-8rem)] lg:flex-row">
            <!-- Catalog -->
            <section class="flex min-h-0 flex-1 flex-col gap-3" :aria-label="t('ui.pos.catalog')">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-h3 me-auto">{{ t('nav.pos') }}</h2>
                    <SbSelect
                        v-if="branches.length > 1"
                        :model-value="branch.id"
                        :options="branches.map((b) => ({ value: b.id, label: tr(b.name) }))"
                        class="w-48"
                        @update:model-value="switchBranch"
                    />
                    <SbBadge :tone="shift ? 'success' : 'warning'" dot>{{ shift ? t('ui.pos.shift_open') : t('ui.pos.no_shift') }}</SbBadge>
                    <SbButton v-if="!shift && can.shift" size="sm" variant="secondary" href="/cash-shifts">
                        <Wallet class="h-4 w-4" aria-hidden="true" />{{ t('ui.pos.open_shift') }}
                    </SbButton>
                </div>
                <div class="flex flex-wrap gap-2">
                    <div class="relative min-w-48 flex-1">
                        <Search
                            class="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-text-secondary"
                            aria-hidden="true"
                        />
                        <input
                            v-model="search"
                            type="search"
                            enterkeyhint="search"
                            :placeholder="t('ui.pos.search_scan')"
                            :aria-label="t('ui.pos.search_scan')"
                            class="h-11 w-full rounded-input border border-border bg-surface ps-9 pe-3 text-body focus:border-accent focus:outline-none"
                            @keydown.enter.prevent="scan"
                        />
                    </div>
                    <SbSelect
                        v-if="tab === 'services' || tab === 'products'"
                        v-model="nextBarber"
                        :options="[
                            { value: '', label: t('ui.pos.no_barber') },
                            ...barbers.map((b) => ({ value: b.id, label: tr(b.name) })),
                        ]"
                        class="w-48"
                        :aria-label="t('ui.pos.barber_for_service')"
                    />
                </div>
                <div class="flex gap-1 border-b border-border" role="tablist">
                    <button
                        v-for="tb in ['services', 'addons', 'products'] as const"
                        :key="tb"
                        role="tab"
                        :aria-selected="tab === tb"
                        class="h-11 px-4 text-label font-medium"
                        :class="tab === tb ? 'border-b-2 border-accent text-text-primary' : 'text-text-secondary'"
                        @click="tab = tb"
                    >
                        {{ t(`ui.pos.tab.${tb}`) }}
                    </button>
                </div>
                <div v-if="chips.length" class="flex gap-2 overflow-x-auto pb-1">
                    <button
                        type="button"
                        class="h-9 shrink-0 rounded-pill border px-3 text-label"
                        :class="category === null ? 'border-primary bg-primary text-on-primary' : 'border-border bg-surface'"
                        @click="category = null"
                    >
                        {{ t('ui.pos.all') }}
                    </button>
                    <button
                        v-for="c in chips"
                        :key="c.id"
                        type="button"
                        class="h-9 shrink-0 rounded-pill border px-3 text-label"
                        :class="category === c.id ? 'border-primary bg-primary text-on-primary' : 'border-border bg-surface'"
                        @click="category = c.id"
                    >
                        {{ tr(c.name) }}
                    </button>
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto pb-40 md:pb-24 lg:pb-0">
                    <SbEmptyState
                        v-if="tiles.length === 0"
                        :icon="ShoppingBag"
                        :title="t('ui.pos.nothing_found')"
                        :description="tab === 'products' ? t('ui.pos.no_products_hint') : t('ui.pos.nothing_found_hint')"
                    />
                    <div v-else class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                        <button
                            v-for="tile in tiles"
                            :key="tile.id"
                            type="button"
                            class="flex min-h-24 flex-col justify-between rounded-card border border-border bg-surface p-3 text-start shadow-sm transition hover:border-accent focus-visible:border-accent disabled:opacity-60"
                            :disabled="busy"
                            @click="add(tile.id)"
                        >
                            <span class="text-label font-medium">{{ tr(tile.name) }}</span>
                            <span class="mt-2 flex items-end justify-between gap-2">
                                <span class="text-caption text-text-secondary">{{ tile.sub }}</span>
                                <span class="text-label font-semibold tabular" dir="ltr">{{ tile.price.formatted }}</span>
                            </span>
                        </button>
                    </div>
                </div>
            </section>

            <!-- Cart: side panel on tablets and desktops, a sheet on phones -->
            <aside
                class="hidden w-full max-w-sm flex-col rounded-card border border-border bg-surface shadow-sm lg:flex"
                :aria-label="t('ui.pos.cart')"
            >
                <div class="flex items-center gap-2 border-b border-border p-4">
                    <ShoppingBag class="h-5 w-5 text-text-secondary" aria-hidden="true" />
                    <h3 class="text-h4 me-auto">{{ t('ui.pos.cart') }}</h3>
                    <SbButton v-if="order" size="sm" variant="ghost" @click="newSale">{{ t('ui.pos.new_sale') }}</SbButton>
                </div>
                <div class="flex min-h-0 flex-1 flex-col">
                    <div class="border-b border-border p-4">
                        <button
                            type="button"
                            class="flex w-full items-center gap-3 rounded-input border border-dashed border-border p-3 text-start hover:bg-surface-muted"
                            :disabled="!!order && !draft"
                            @click="customerOpen = true"
                        >
                            <UserRound class="h-5 w-5 text-text-secondary" aria-hidden="true" />
                            <span class="flex-1">
                                <span class="block text-label font-medium">{{ order?.customer?.name ?? t('ui.pos.walk_in') }}</span>
                                <span class="block text-caption text-text-secondary" dir="ltr">{{
                                    order?.customer?.phone ?? t('ui.pos.add_customer')
                                }}</span>
                            </span>
                        </button>
                        <div
                            v-if="order?.customer && order.customer.balance_owed.amount > 0"
                            class="mt-2 flex items-center justify-between rounded-input bg-warning-soft p-2 text-caption"
                        >
                            <span>{{ t('ui.pos.balance_owed', { amount: order.customer.balance_owed.formatted }) }}</span>
                            <SbButton v-if="order.can.balance_due" size="sm" variant="ghost" @click="addBalanceDue">
                                {{ t('ui.pos.add_to_bill') }}
                            </SbButton>
                        </div>
                        <PerksPanel v-if="order?.customer" :order="order" @updated="setOrder" />
                    </div>
                    <ul class="min-h-0 flex-1 divide-y divide-border overflow-y-auto">
                        <li v-if="items.length === 0" class="p-6 text-center text-label text-text-secondary">
                            {{ t('ui.pos.cart_empty') }}
                        </li>
                        <li v-for="it in items" :key="it.id" class="flex flex-col gap-2 p-4">
                            <div class="flex items-start gap-2">
                                <div class="min-w-0 flex-1">
                                    <p class="text-label font-medium">{{ tr(it.name) }}</p>
                                    <p v-if="it.discount.amount" class="text-caption text-success" dir="ltr">
                                        {{ `−${it.discount.formatted}` }}
                                    </p>
                                </div>
                                <span class="text-label font-semibold tabular" dir="ltr">{{ it.total.formatted }}</span>
                                <SbButton
                                    v-if="draft"
                                    variant="ghost"
                                    size="sm"
                                    icon-only
                                    :label="t('ui.common.remove')"
                                    @click="remove(it.id)"
                                >
                                    <Trash2 class="h-4 w-4" aria-hidden="true" />
                                </SbButton>
                            </div>
                            <div
                                v-if="draft && (it.type === 'product' || it.type === 'service' || it.type === 'tip')"
                                class="flex items-center gap-2"
                            >
                                <div v-if="it.type === 'product'" class="flex items-center rounded-input border border-border">
                                    <button
                                        type="button"
                                        class="grid h-9 w-9 place-items-center"
                                        :aria-label="t('ui.pos.less')"
                                        @click="setQty(it.id, it.quantity - 1)"
                                    >
                                        <Minus class="h-4 w-4" aria-hidden="true" />
                                    </button>
                                    <span class="w-8 text-center text-label tabular">{{ it.quantity }}</span>
                                    <button
                                        type="button"
                                        class="grid h-9 w-9 place-items-center"
                                        :aria-label="t('ui.pos.more')"
                                        @click="setQty(it.id, it.quantity + 1)"
                                    >
                                        <Plus class="h-4 w-4" aria-hidden="true" />
                                    </button>
                                </div>
                                <select
                                    v-else
                                    class="h-9 flex-1 rounded-input border border-border bg-surface px-2 text-caption"
                                    :value="it.barber?.id ?? ''"
                                    :aria-label="t('ui.schedules.barber')"
                                    @change="setLineBarber(it.id, ($event.target as HTMLSelectElement).value)"
                                >
                                    <option value="">{{ t('ui.pos.no_barber') }}</option>
                                    <option v-for="b in barbers" :key="b.id" :value="b.id">{{ tr(b.name) }}</option>
                                </select>
                            </div>
                            <p v-else-if="it.barber" class="text-caption text-text-secondary">{{ tr(it.barber.name) }}</p>
                        </li>
                        <li
                            v-for="d in order?.discounts ?? []"
                            :key="`d${d.id}`"
                            class="flex items-center gap-2 bg-surface-muted p-3 text-caption"
                        >
                            <Percent class="h-4 w-4 text-success" aria-hidden="true" />
                            <span class="flex-1">{{ discountLabel(d) }}<template v-if="d.approved"> · {{ t('ui.pos.approved') }}</template></span>
                            <span class="tabular text-success" dir="ltr">{{ `−${d.amount.formatted}` }}</span>
                            <button
                                v-if="draft && can.discount"
                                type="button"
                                class="grid h-8 w-8 place-items-center"
                                :aria-label="t('ui.common.remove')"
                                @click="removeDiscount(d.id)"
                            >
                                <X class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </li>
                    </ul>
                    <div class="border-t border-border p-4">
                        <div v-if="draft" class="mb-3 flex gap-2">
                            <SbButton
                                v-if="can.discount"
                                size="sm"
                                variant="secondary"
                                :disabled="!items.length"
                                @click="discountOpen = true"
                            >
                                <Percent class="h-4 w-4" aria-hidden="true" />{{ t('ui.pos.discount') }}
                            </SbButton>
                            <SbButton size="sm" variant="secondary" :disabled="!items.length" @click="tipOpen = true">
                                <Gift class="h-4 w-4" aria-hidden="true" />{{ t('ui.pos.tip') }}
                            </SbButton>
                            <SbButton v-if="can.void" size="sm" variant="ghost" class="ms-auto" @click="voidOpen = true">
                                {{ t('ui.pos.void') }}
                            </SbButton>
                        </div>
                        <dl v-if="order" class="flex flex-col gap-1 text-label">
                            <div class="flex justify-between">
                                <dt>{{ t('ui.pos.subtotal') }}</dt>
                                <dd class="tabular" dir="ltr">{{ order.totals.subtotal.formatted }}</dd>
                            </div>
                            <div v-if="order.totals.discount.amount" class="flex justify-between text-success">
                                <dt>{{ t('ui.pos.discount') }}</dt>
                                <dd class="tabular" dir="ltr">{{ `−${order.totals.discount.formatted}` }}</dd>
                            </div>
                            <div v-if="order.totals.tax.amount" class="flex justify-between text-text-secondary">
                                <dt>{{ pricesIncludeTax ? t('ui.pos.vat_included') : t('ui.pos.vat') }}</dt>
                                <dd class="tabular" dir="ltr">{{ order.totals.tax.formatted }}</dd>
                            </div>
                            <div v-if="order.totals.tip.amount" class="flex justify-between">
                                <dt>{{ t('ui.pos.tip') }}</dt>
                                <dd class="tabular" dir="ltr">{{ order.totals.tip.formatted }}</dd>
                            </div>
                            <div v-if="order.totals.paid.amount && draft" class="flex justify-between text-text-secondary">
                                <dt>{{ t('ui.pos.paid_online') }}</dt>
                                <dd class="tabular" dir="ltr">{{ order.totals.paid.formatted }}</dd>
                            </div>
                            <div class="mt-1 flex justify-between border-t border-border pt-2 text-h4">
                                <dt>{{ t('ui.pos.total') }}</dt>
                                <dd class="tabular" dir="ltr">{{ order.totals.total.formatted }}</dd>
                            </div>
                        </dl>
                        <SbButton
                            v-if="draft && can.take"
                            class="mt-3"
                            variant="accent"
                            size="lg"
                            block
                            :disabled="!items.length || busy"
                            @click="openPay"
                        >
                            {{ t('ui.pos.charge', { amount: order?.totals.due.formatted ?? '' }) }}
                        </SbButton>
                        <div v-if="order && !draft && !paid" class="mt-3 flex flex-col gap-2">
                            <SbBadge :tone="order.status === 'void' ? 'neutral' : 'success'">
                                {{ t(`ui.pos.status.${order.status}`) }}
                            </SbBadge>
                            <InvoiceActions v-if="order.invoices[0]" :invoice-id="order.invoices[0].id" />
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        <!-- Phone: cart bar opens the same cart in a sheet -->
        <div class="fixed inset-x-0 bottom-16 z-20 border-t border-border bg-surface p-3 md:bottom-0 lg:hidden">
            <SbButton block size="lg" variant="accent" @click="cartOpen = true">
                <ShoppingBag class="h-5 w-5" aria-hidden="true" />{{ t('ui.pos.view_cart', { n: count }) }} ·
                <span dir="ltr">{{ order?.totals.total.formatted ?? '—' }}</span>
            </SbButton>
        </div>
        <SbSheet v-model:open="cartOpen" :title="t('ui.pos.cart')" size="md">
            <div class="flex flex-col gap-3">
                <button
                    type="button"
                    class="flex items-center gap-3 rounded-input border border-dashed border-border p-3 text-start"
                    :disabled="!!order && !draft"
                    @click="customerOpen = true"
                >
                    <UserRound class="h-5 w-5 text-text-secondary" aria-hidden="true" /><span>{{
                        order?.customer?.name ?? t('ui.pos.walk_in')
                    }}</span>
                </button>
                <PerksPanel v-if="order?.customer" :order="order" @updated="setOrder" />
                <p v-if="items.length === 0" class="text-center text-label text-text-secondary">{{ t('ui.pos.cart_empty') }}</p>
                <div v-for="it in items" :key="it.id" class="flex items-center gap-2 text-label">
                    <span class="flex-1">{{ it.quantity > 1 ? `${it.quantity} × ` : '' }}{{ tr(it.name) }}</span>
                    <span class="tabular" dir="ltr">{{ it.total.formatted }}</span>
                    <SbButton v-if="draft" variant="ghost" size="sm" icon-only :label="t('ui.common.remove')" @click="remove(it.id)">
                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                    </SbButton>
                </div>
                <div v-if="order" class="flex justify-between border-t border-border pt-2 text-h4">
                    <span>{{ t('ui.pos.total') }}</span><span class="tabular" dir="ltr">{{ order.totals.total.formatted }}</span>
                </div>
                <div v-if="draft" class="flex flex-wrap gap-2">
                    <SbButton v-if="can.discount" size="sm" variant="secondary" :disabled="!items.length" @click="discountOpen = true">
                        {{ t('ui.pos.discount') }}
                    </SbButton>
                    <SbButton size="sm" variant="secondary" :disabled="!items.length" @click="tipOpen = true">
                        {{ t('ui.pos.tip') }}
                    </SbButton>
                </div>
                <SbButton
                    v-if="draft && can.take"
                    variant="accent"
                    size="lg"
                    block
                    :disabled="!items.length"
                    @click="((cartOpen = false), openPay())"
                >
                    {{ t('ui.pos.charge', { amount: order?.totals.due.formatted ?? '' }) }}
                </SbButton>
            </div>
        </SbSheet>

        <!-- Open drafts -->
        <div v-if="drafts.length && !order" class="mx-auto mt-4 max-w-7xl">
            <h3 class="mb-2 text-label text-text-secondary">{{ t('ui.pos.open_drafts') }}</h3>
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="d in drafts"
                    :key="d.id"
                    type="button"
                    class="flex items-center gap-2 rounded-pill border border-border bg-surface px-3 py-2 text-label hover:bg-surface-muted"
                    @click="openDraft(d.id)"
                >
                    <ReceiptText class="h-4 w-4" aria-hidden="true" />{{ d.customer ?? t('ui.pos.walk_in') }} ·
                    <span dir="ltr">{{ d.total.formatted }}</span>
                </button>
            </div>
        </div>

        <!-- Customer -->
        <SbModal v-model:open="customerOpen" :title="t('ui.pos.customer')" size="sm">
            <div class="flex flex-col gap-3">
                <SbInput v-model="customerQuery" type="search" :label="t('ui.bookings.search_customer')" autofocus />
                <ul class="divide-y divide-border">
                    <li v-for="h in hits" :key="h.id">
                        <button
                            type="button"
                            class="flex w-full items-center justify-between gap-2 p-3 text-start hover:bg-surface-muted"
                            @click="pickCustomer(h.id)"
                        >
                            <span class="text-label font-medium">{{ h.name }}</span><span
                                class="text-caption text-text-secondary"
                                dir="ltr"
                            >{{ h.phone }}</span>
                        </button>
                    </li>
                </ul>
                <SbButton v-if="order?.customer" variant="ghost" @click="pickCustomer(null)">{{ t('ui.pos.walk_in') }}</SbButton>
            </div>
        </SbModal>

        <!-- Discount -->
        <SbModal
            v-model:open="discountOpen"
            :title="t('ui.pos.discount')"
            :description="can.discountAboveThreshold ? undefined : t('ui.pos.discount_limit', { pct: discountThresholdBp / 100 })"
            size="sm"
        >
            <form v-if="hasMarketing" class="mb-4 flex items-end gap-2 border-b border-border pb-4" @submit.prevent="applyOffer">
                <SbInput v-model="offerCode" class="flex-1" :label="t('ui.pos.offer_code')" :error="offerError ?? undefined" ltr />
                <SbButton type="submit" variant="secondary" :loading="busy" :disabled="!offerCode.trim()">
                    {{ t('ui.pos.offer_apply') }}
                </SbButton>
            </form>
            <form class="flex flex-col gap-3" @submit.prevent="applyDiscount">
                <div class="flex gap-2" role="radiogroup">
                    <button
                        v-for="c in ['percent', 'fixed'] as const"
                        :key="c"
                        type="button"
                        role="radio"
                        :aria-checked="discount.calc === c"
                        class="h-10 flex-1 rounded-input border text-label"
                        :class="discount.calc === c ? 'border-primary bg-primary text-on-primary' : 'border-border'"
                        @click="discount.calc = c"
                    >
                        {{ c === 'percent' ? '%' : currency }}
                    </button>
                </div>
                <SbInput
                    v-model="discount.value"
                    inputmode="decimal"
                    :label="discount.calc === 'percent' ? t('ui.pos.percent') : t('ui.pos.amount')"
                    required
                    ltr
                />
                <SbSelect
                    v-model="discount.item"
                    :label="t('ui.pos.applies_to')"
                    :options="[
                        { value: '', label: t('ui.pos.whole_order') },
                        ...items
                            .filter((i) => ['service', 'addon', 'product'].includes(i.type))
                            .map((i) => ({ value: String(i.id), label: tr(i.name) })),
                    ]"
                />
                <SbInput v-model="discount.reason" :label="t('ui.pos.reason')" required maxlength="190" />
                <p v-if="discountError" class="text-label text-error" role="alert">{{ discountError }}</p>
                <SbButton type="submit" :loading="busy">{{ t('ui.pos.apply_discount') }}</SbButton>
            </form>
        </SbModal>

        <!-- Tip -->
        <SbModal v-model:open="tipOpen" :title="t('ui.pos.tip')" :description="t('ui.pos.tip_hint')" size="sm">
            <form class="flex flex-col gap-3" @submit.prevent="addTip">
                <SbInput v-model="tip.amount" inputmode="decimal" :label="t('ui.pos.amount')" required ltr />
                <SbSelect
                    v-model="tip.barber"
                    :label="t('ui.schedules.barber')"
                    :options="[{ value: '', label: t('ui.pos.no_barber') }, ...barbers.map((b) => ({ value: b.id, label: tr(b.name) }))]"
                />
                <SbButton type="submit" :loading="busy">{{ t('ui.pos.add_tip') }}</SbButton>
            </form>
        </SbModal>

        <!-- Void -->
        <SbModal v-model:open="voidOpen" :title="t('ui.pos.void_title')" :description="t('ui.pos.void_hint')" size="sm">
            <div class="flex justify-end gap-2">
                <SbButton variant="ghost" @click="voidOpen = false">{{ t('ui.common.cancel') }}</SbButton>
                <SbButton variant="danger" :loading="busy" @click="voidDraft">{{ t('ui.pos.void') }}</SbButton>
            </div>
        </SbModal>

        <PaymentModal
            v-if="order"
            v-model:open="payOpen"
            :due="order.totals.due"
            :methods="methods"
            :scale="scale"
            :busy="busy"
            :error="payError"
            :can-link="methods.some((m) => m.type === 'online')"
            @pay="pay"
            @link="link"
        />

        <!-- Success -->
        <SbModal :open="paid !== null" :title="t('ui.pos.paid_title')" size="sm" @update:open="(v) => !v && newSale()">
            <div v-if="paid" class="flex flex-col items-center gap-4 text-center">
                <CheckCircle2 class="h-14 w-14 text-success" aria-hidden="true" />
                <p class="text-h3 tabular" dir="ltr">{{ paid.totals.total.formatted }}</p>
                <p v-if="cashChange" class="rounded-card bg-success-soft px-4 py-2 text-h4">
                    {{ t('ui.pos.give_change', { amount: cashChange.formatted }) }}
                </p>
                <p v-if="paid.invoices[0]" class="text-label text-text-secondary">
                    {{ t('ui.pos.invoice_no', { n: paid.invoices[0].number }) }}
                </p>
                <InvoiceActions v-if="paid.invoices[0]" :invoice-id="paid.invoices[0].id" />
                <SbButton block variant="accent" @click="newSale">{{ t('ui.pos.new_sale') }}</SbButton>
            </div>
        </SbModal>
    </AppLayout>
</template>
