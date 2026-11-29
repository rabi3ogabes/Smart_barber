<script setup lang="ts">
import { ClipboardList, Plus, Trash2, Truck } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { MoneyDto } from '@/Components/Catalog/types';
import InventoryTabs from '@/Components/Inventory/InventoryTabs.vue';
import type { BranchOption, ProductDto } from '@/Components/Inventory/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbModal from '@/Components/Ui/SbModal.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbSkeleton from '@/Components/Ui/SbSkeleton.vue';
import { json } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

/**
 * Purchase orders (ADR-018): draft → ordered → partially received → received (or cancelled).
 * Receiving adds stock at the PO's branch at the PO's unit cost.
 */
interface Supplier {
    id: string;
    name: string;
    contact_name: string | null;
    phone: string | null;
    email: string | null;
}
interface PoLine {
    product: ProductDto | null;
    ordered: number;
    received: number;
    unit_cost: MoneyDto;
    total: MoneyDto;
}
interface Po {
    id: string;
    reference: string;
    status: 'draft' | 'ordered' | 'partially_received' | 'received' | 'cancelled';
    supplier: { id: string | null; name: string | null };
    branch: { id: string | null; name: Record<string, string> | null };
    expected_on: string | null;
    total: MoneyDto;
    notes: string | null;
    created_at: string;
    lines?: PoLine[];
}
const props = defineProps<{ orders: Po[]; suppliers: Supplier[]; branches: BranchOption[]; products: ProductDto[] }>();
const { t, locale } = useI18n();
const tr = useTr();
const toast = useToast();

const orders = ref<Po[]>([...props.orders]);
const suppliers = ref<Supplier[]>([...props.suppliers]);
const tone = (s: Po['status']) =>
    ({ draft: 'neutral', ordered: 'info', partially_received: 'warning', received: 'success', cancelled: 'neutral' })[s] as 'neutral';
const when = (iso: string): string =>
    new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'medium' }).format(new Date(iso));
const currency = computed(() => props.products[0]?.price.currency ?? 'QAR');

// New / edit draft
const editor = ref(false);
const editingId = ref<string | null>(null);
const busy = ref(false);
const errors = ref<Record<string, string[]>>({});
const form = ref({
    supplier: '',
    branch: '',
    expected_on: '',
    notes: '',
    lines: [] as { product: string; quantity: string; unit_cost: string }[],
});
const blankLine = () => ({ product: '', quantity: '1', unit_cost: '' });
const openEditor = (po: Po | null): void => {
    editingId.value = po?.id ?? null;
    errors.value = {};
    form.value = po
        ? {
              supplier: po.supplier.id ?? '',
              branch: po.branch.id ?? '',
              expected_on: po.expected_on ?? '',
              notes: po.notes ?? '',
              lines: (po.lines ?? []).map((l) => ({
                  product: l.product?.id ?? '',
                  quantity: String(l.ordered),
                  unit_cost: (l.unit_cost.amount / 100).toFixed(2),
              })),
          }
        : { supplier: suppliers.value[0]?.id ?? '', branch: props.branches[0]?.id ?? '', expected_on: '', notes: '', lines: [blankLine()] };
    editor.value = true;
};
const setProduct = (i: number, id: string): void => {
    const line = form.value.lines[i];
    if (!line) return;
    line.product = id;
    if (line.unit_cost === '') line.unit_cost = ((props.products.find((p) => p.id === id)?.cost.amount ?? 0) / 100).toFixed(2);
};
async function saveDraft(): Promise<void> {
    busy.value = true;
    const body = {
        supplier: form.value.supplier,
        branch: form.value.branch,
        expected_on: form.value.expected_on || null,
        notes: form.value.notes || null,
        lines: form.value.lines
            .filter((l) => l.product)
            .map((l) => ({
                product: l.product,
                quantity: parseInt(l.quantity, 10) || 0,
                unit_cost: Math.round((parseFloat(l.unit_cost) || 0) * 100),
            })),
    };
    const res = editingId.value
        ? await json<Po>('PUT', `/inventory/purchase-orders/${editingId.value}`, body)
        : await json<Po>('POST', '/inventory/purchase-orders', body);
    busy.value = false;
    if (!res.ok) {
        errors.value = res.errors ?? {};
        toast.push(res.message ?? t('ui.inventory.failed'), 'error');
        return;
    }
    orders.value = [res.data, ...orders.value.filter((o) => o.id !== res.data.id)];
    editor.value = false;
    toast.push(t('ui.purchasing.saved'), 'success');
    await openDetail(res.data.id);
}

// Detail: order, receive, cancel
const detail = ref<Po | null>(null);
const loading = ref(false);
const receiving = ref<Record<string, string>>({});
async function openDetail(id: string): Promise<void> {
    loading.value = true;
    detail.value = orders.value.find((o) => o.id === id) ?? null;
    const res = await json<Po>('GET', `/inventory/purchase-orders/${id}`);
    loading.value = false;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.inventory.failed'), 'error');
        return;
    }
    detail.value = res.data;
    receiving.value = Object.fromEntries(
        (res.data.lines ?? []).map((l) => [l.product?.id ?? '', String(Math.max(0, l.ordered - l.received))]),
    );
}
async function act(action: 'order' | 'cancel' | 'receive'): Promise<void> {
    if (!detail.value) return;
    busy.value = true;
    const body =
        action === 'receive'
            ? { lines: Object.entries(receiving.value).map(([product, q]) => ({ product, quantity: parseInt(q, 10) || 0 })) }
            : undefined;
    const res = await json<Po>('POST', `/inventory/purchase-orders/${detail.value.id}/${action}`, body);
    busy.value = false;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.inventory.failed'), 'error');
        return;
    }
    detail.value = res.data;
    orders.value = orders.value.map((o) => (o.id === res.data.id ? res.data : o));
    receiving.value = Object.fromEntries(
        (res.data.lines ?? []).map((l) => [l.product?.id ?? '', String(Math.max(0, l.ordered - l.received))]),
    );
    toast.push(t(`ui.purchasing.done.${action}`), 'success');
}

// Suppliers
const supplierOpen = ref(false);
const supplierForm = ref({ name: '', contact_name: '', phone: '', email: '' });
async function saveSupplier(): Promise<void> {
    busy.value = true;
    const res = await json<Supplier>('POST', '/inventory/suppliers', supplierForm.value);
    busy.value = false;
    if (!res.ok) {
        errors.value = res.errors ?? {};
        return;
    }
    suppliers.value = [...suppliers.value, res.data].sort((a, b) => a.name.localeCompare(b.name));
    form.value.supplier = res.data.id;
    supplierOpen.value = false;
    supplierForm.value = { name: '', contact_name: '', phone: '', email: '' };
}
const lineTotal = computed(() =>
    form.value.lines.reduce((sum, l) => sum + (parseInt(l.quantity, 10) || 0) * Math.round((parseFloat(l.unit_cost) || 0) * 100), 0),
);
const fmt = (minor: number): string => new Intl.NumberFormat('en-QA', { style: 'currency', currency: currency.value }).format(minor / 100);
</script>

<template>
    <AppLayout :title="t('nav.inventory')">
        <div class="mx-auto flex max-w-6xl flex-col gap-5">
            <header class="flex flex-wrap items-end gap-3">
                <div class="me-auto">
                    <h2 class="text-h2">{{ t('ui.inventory.tabs.purchase_orders') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.purchasing.subtitle') }}</p>
                </div>
                <SbButton variant="secondary" @click="supplierOpen = true">
                    <Truck class="h-4 w-4" aria-hidden="true" />{{ t('ui.purchasing.new_supplier') }}
                </SbButton>
                <SbButton :disabled="suppliers.length === 0" @click="openEditor(null)">
                    <Plus class="h-4 w-4" aria-hidden="true" />{{ t('ui.purchasing.new') }}
                </SbButton>
            </header>
            <InventoryTabs current="purchase_orders" />
            <p v-if="suppliers.length === 0" class="rounded-input bg-info-soft px-4 py-3 text-body text-info">
                {{ t('ui.purchasing.need_supplier') }}
            </p>

            <section class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
                <SbEmptyState
                    v-if="orders.length === 0"
                    :icon="ClipboardList"
                    :title="t('ui.purchasing.empty')"
                    :description="t('ui.purchasing.empty_hint')"
                />
                <ul v-else class="divide-y divide-border">
                    <li v-for="o in orders" :key="o.id">
                        <button
                            type="button"
                            class="flex w-full flex-wrap items-center gap-3 p-4 text-start hover:bg-surface-muted"
                            @click="openDetail(o.id)"
                        >
                            <span class="min-w-0 flex-1">
                                <span class="block text-label" dir="ltr">{{ o.reference }}</span>
                                <span class="block text-caption text-text-secondary">{{ o.supplier.name }} · {{ tr(o.branch.name) }} · {{ when(o.created_at) }}</span>
                            </span>
                            <SbBadge :tone="tone(o.status)">{{ t(`ui.purchasing.status.${o.status}`) }}</SbBadge>
                            <span class="text-label tabular" dir="ltr">{{ o.total.formatted }}</span>
                        </button>
                    </li>
                </ul>
            </section>
        </div>

        <SbDrawer v-model:open="editor" :title="editingId ? t('ui.purchasing.edit') : t('ui.purchasing.new')" size="lg">
            <form class="flex flex-col gap-4" @submit.prevent="saveDraft">
                <div class="grid gap-4 sm:grid-cols-2">
                    <SbSelect
                        v-model="form.supplier"
                        :label="t('ui.purchasing.supplier')"
                        :options="suppliers.map((s) => ({ value: s.id, label: s.name }))"
                    />
                    <SbSelect
                        v-model="form.branch"
                        :label="t('ui.reports.branch')"
                        :options="branches.map((b) => ({ value: b.id, label: tr(b.name) }))"
                    />
                    <SbInput v-model="form.expected_on" type="date" :label="t('ui.purchasing.expected_on')" ltr />
                    <SbInput v-model="form.notes" :label="t('ui.inventory.note')" />
                </div>
                <fieldset class="flex flex-col gap-3">
                    <legend class="mb-2 text-label">{{ t('ui.purchasing.lines') }}</legend>
                    <div v-for="(l, i) in form.lines" :key="i" class="grid grid-cols-[1fr_5rem_7rem_auto] items-end gap-2">
                        <SbSelect
                            :model-value="l.product"
                            :label="i === 0 ? t('ui.inventory.product') : undefined"
                            :placeholder="t('ui.purchasing.choose_product')"
                            :options="products.map((p) => ({ value: p.id, label: `${tr(p.name)} · ${p.sku}` }))"
                            @update:model-value="(v?: string) => setProduct(i, v ?? '')"
                        />
                        <SbInput v-model="l.quantity" type="number" min="1" :label="i === 0 ? t('ui.inventory.quantity') : undefined" ltr />
                        <SbInput
                            v-model="l.unit_cost"
                            inputmode="decimal"
                            :label="i === 0 ? t('ui.purchasing.unit_cost', { currency }) : undefined"
                            ltr
                        />
                        <SbButton
                            variant="ghost"
                            :aria-label="t('ui.purchasing.remove_line')"
                            :disabled="form.lines.length === 1"
                            @click="form.lines.splice(i, 1)"
                        >
                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                        </SbButton>
                    </div>
                    <SbButton variant="secondary" size="sm" class="self-start" @click="form.lines.push(blankLine())">
                        <Plus class="h-4 w-4" aria-hidden="true" />{{ t('ui.purchasing.add_line') }}
                    </SbButton>
                    <p v-if="errors.lines" class="text-caption text-error">{{ errors.lines[0] }}</p>
                </fieldset>
                <p class="text-label">
                    {{ t('ui.purchasing.total') }}: <span class="tabular" dir="ltr">{{ fmt(lineTotal) }}</span>
                </p>
                <SbButton type="submit" :loading="busy">{{ t('ui.purchasing.save_draft') }}</SbButton>
            </form>
        </SbDrawer>

        <SbDrawer :open="detail !== null" :title="detail?.reference ?? ''" size="lg" @update:open="(v: boolean) => !v && (detail = null)">
            <div v-if="detail" class="flex flex-col gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    <SbBadge :tone="tone(detail.status)">{{ t(`ui.purchasing.status.${detail.status}`) }}</SbBadge>
                    <span class="text-caption text-text-secondary">{{ detail.supplier.name }} · {{ tr(detail.branch.name) }}</span>
                    <span v-if="detail.expected_on" class="text-caption text-text-secondary">· {{ t('ui.purchasing.expected', { date: detail.expected_on }) }}</span>
                </div>
                <div v-if="loading" class="flex flex-col gap-2"><SbSkeleton v-for="i in 3" :key="i" class="h-10 w-full" /></div>
                <table v-else class="w-full">
                    <thead>
                        <tr class="text-caption text-text-secondary">
                            <th class="py-2 text-start font-medium">{{ t('ui.inventory.product') }}</th>
                            <th class="py-2 text-start font-medium">{{ t('ui.purchasing.ordered') }}</th>
                            <th class="py-2 text-start font-medium">{{ t('ui.purchasing.received') }}</th>
                            <th class="py-2 text-end font-medium">{{ t('ui.purchasing.total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="l in detail.lines ?? []" :key="l.product?.id ?? ''" class="border-t border-border">
                            <td class="py-2 text-body">{{ tr(l.product?.name ?? null) }}</td>
                            <td class="py-2 tabular">{{ l.ordered }}</td>
                            <td class="py-2">
                                <input
                                    v-if="['ordered', 'partially_received'].includes(detail.status) && l.received < l.ordered"
                                    v-model="receiving[l.product?.id ?? '']"
                                    type="number"
                                    min="0"
                                    :max="l.ordered - l.received"
                                    class="h-9 w-20 rounded-input border border-border bg-surface px-2 tabular"
                                    :aria-label="t('ui.purchasing.receive_qty', { name: tr(l.product?.name ?? null) })"
                                />
                                <span class="ms-2 text-caption text-text-secondary tabular">{{
                                    t('ui.purchasing.so_far', { n: l.received })
                                }}</span>
                            </td>
                            <td class="py-2 text-end tabular" dir="ltr">{{ l.total.formatted }}</td>
                        </tr>
                    </tbody>
                </table>
                <p class="text-label">
                    {{ t('ui.purchasing.total') }}: <span class="tabular" dir="ltr">{{ detail.total.formatted }}</span>
                </p>
                <div class="flex flex-wrap gap-2">
                    <template v-if="detail.status === 'draft'">
                        <SbButton :loading="busy" @click="act('order')">{{ t('ui.purchasing.mark_ordered') }}</SbButton>
                        <SbButton variant="secondary" @click="openEditor(detail)">{{ t('ui.purchasing.edit') }}</SbButton>
                    </template>
                    <SbButton v-if="['ordered', 'partially_received'].includes(detail.status)" :loading="busy" @click="act('receive')">
                        {{ t('ui.purchasing.receive') }}
                    </SbButton>
                    <SbButton v-if="['draft', 'ordered'].includes(detail.status)" variant="ghost" :loading="busy" @click="act('cancel')">
                        {{ t('ui.purchasing.cancel') }}
                    </SbButton>
                </div>
            </div>
        </SbDrawer>

        <SbModal v-model:open="supplierOpen" :title="t('ui.purchasing.new_supplier')" size="sm">
            <form class="flex flex-col gap-3" @submit.prevent="saveSupplier">
                <SbInput v-model="supplierForm.name" :label="t('ui.purchasing.supplier_name')" :error="errors.name?.[0]" required />
                <SbInput v-model="supplierForm.contact_name" :label="t('ui.purchasing.contact')" />
                <SbInput v-model="supplierForm.phone" :label="t('ui.purchasing.phone')" ltr />
                <SbInput v-model="supplierForm.email" type="email" :label="t('ui.purchasing.email')" :error="errors.email?.[0]" ltr />
                <SbButton type="submit" :loading="busy">{{ t('ui.common.save') }}</SbButton>
            </form>
        </SbModal>
    </AppLayout>
</template>
