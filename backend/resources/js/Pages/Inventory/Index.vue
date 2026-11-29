<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ArrowLeftRight, History, Minus, Package, ScanBarcode, Scissors } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import InventoryTabs from '@/Components/Inventory/InventoryTabs.vue';
import type { BranchOption, MovementDto, StockRow } from '@/Components/Inventory/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbModal from '@/Components/Ui/SbModal.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbSkeleton from '@/Components/Ui/SbSkeleton.vue';
import { json, query } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

/**
 * Stock at one branch (ADR-018): on hand from the movement ledger, low-stock thresholds, and the
 * hand-made movements — adjustment with a reason, use in a service, transfer to another branch.
 * A barcode scanner types into the search box and presses Enter.
 */
const props = defineProps<{
    branch: string | null;
    branches: BranchOption[];
    rows: StockRow[];
    can: { adjust: boolean; transfer: boolean; manage: boolean; purchase_orders: boolean; stocktake: boolean };
}>();
const { t, locale } = useI18n();
const tr = useTr();
const toast = useToast();

const rows = ref<StockRow[]>(props.rows.map((r) => ({ ...r })));
const search = ref('');
const onlyLow = ref(false);
const highlight = ref<string | null>(null);
const shown = computed(() => {
    const q = search.value.trim().toLowerCase();
    return rows.value.filter(
        (r) =>
            (!onlyLow.value || r.low || r.on_hand < 0) &&
            (q === '' || r.sku.toLowerCase().includes(q) || (r.barcode ?? '').includes(q) || tr(r.name).toLowerCase().includes(q)),
    );
});
const lowCount = computed(() => rows.value.filter((r) => r.low || r.on_hand < 0).length);
const branchName = (id: string | null): string => tr(props.branches.find((b) => b.id === id)?.name ?? null);

const switchBranch = (id: string): void => router.get('/inventory', { branch: id }, { preserveScroll: true });

/** Enter in the search box: an exact barcode/SKU match jumps to that product. */
async function scan(): Promise<void> {
    const code = search.value.trim();
    if (code === '') return;
    const local = rows.value.find((r) => r.barcode === code || r.sku === code);
    if (local) {
        highlight.value = local.id;
        search.value = '';
        document.getElementById(`row-${local.id}`)?.scrollIntoView({ block: 'center', behavior: 'smooth' });
        return;
    }
    const res = await json<{ id: string }>('GET', `/products/lookup?${query({ code })}`);
    toast.push(res.ok ? t('ui.inventory.not_in_list') : (res.message ?? t('ui.inventory.not_found')), res.ok ? 'info' : 'warning');
}

// One dialog for the three hand-made movements.
type Mode = 'adjust' | 'use' | 'transfer';
const dialog = ref<{ mode: Mode; row: StockRow } | null>(null);
const form = ref({ quantity: '1', direction: 'out', reason: '', to: '', note: '' });
const busy = ref(false);
const errors = ref<Record<string, string[]>>({});
const open = (mode: Mode, row: StockRow): void => {
    form.value = { quantity: '1', direction: 'out', reason: '', to: props.branches.find((b) => b.id !== props.branch)?.id ?? '', note: '' };
    errors.value = {};
    dialog.value = { mode, row };
};
async function submit(): Promise<void> {
    if (!dialog.value || !props.branch) return;
    const { mode, row } = dialog.value;
    const qty = Math.abs(parseInt(form.value.quantity, 10) || 0);
    busy.value = true;
    const res =
        mode === 'adjust'
            ? await json<{ quantity: number }>('POST', '/inventory/adjustments', {
                  branch: props.branch,
                  product: row.id,
                  quantity: form.value.direction === 'out' ? -qty : qty,
                  reason: form.value.reason,
              })
            : mode === 'use'
              ? await json<{ quantity: number }>('POST', '/inventory/service-use', { branch: props.branch, product: row.id, quantity: qty })
              : await json<{ out: { quantity: number } }>('POST', '/inventory/transfers', {
                    from: props.branch,
                    to: form.value.to,
                    product: row.id,
                    quantity: qty,
                    note: form.value.note || null,
                });
    busy.value = false;
    if (!res.ok) {
        errors.value = res.errors ?? {};
        if (!res.errors) toast.push(res.message ?? t('ui.inventory.failed'), 'error');
        return;
    }
    const delta = mode === 'transfer' ? -qty : mode === 'use' ? -qty : form.value.direction === 'out' ? -qty : qty;
    row.on_hand += delta;
    row.low = row.threshold !== null && row.on_hand <= row.threshold;
    toast.push(t(`ui.inventory.done.${mode}`), 'success');
    dialog.value = null;
}

async function saveThreshold(row: StockRow, value: string): Promise<void> {
    const threshold = value.trim() === '' ? null : Math.max(0, parseInt(value, 10) || 0);
    const res = await json<{ threshold: number | null; low: boolean }>('PUT', '/inventory/thresholds', {
        branch: props.branch,
        product: row.id,
        threshold,
    });
    if (!res.ok) {
        toast.push(res.message ?? t('ui.inventory.failed'), 'error');
        return;
    }
    row.threshold = res.data.threshold;
    row.low = res.data.low;
}

// The ledger for one product.
const history = ref<{ row: StockRow; items: MovementDto[] | null; failed: boolean } | null>(null);
async function openHistory(row: StockRow): Promise<void> {
    history.value = { row, items: null, failed: false };
    const res = await json<MovementDto[]>('GET', `/inventory/movements?${query({ branch: props.branch, product: row.id })}`);
    if (history.value) history.value = { row, items: res.ok ? res.data : [], failed: !res.ok };
}
const when = (iso: string): string =>
    new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(iso));
const signed = (n: number): string => (n > 0 ? `+${n}` : String(n));
</script>

<template>
    <AppLayout :title="t('nav.inventory')">
        <div class="mx-auto flex max-w-6xl flex-col gap-5">
            <header class="flex flex-wrap items-end gap-3">
                <div class="me-auto">
                    <h2 class="text-h2">{{ t('nav.inventory') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.inventory.subtitle') }}</p>
                </div>
                <SbSelect
                    v-if="branches.length > 1"
                    :model-value="branch ?? ''"
                    :label="t('ui.reports.branch')"
                    :options="branches.map((b) => ({ value: b.id, label: tr(b.name) }))"
                    @update:model-value="(v?: string) => switchBranch(v ?? '')"
                />
            </header>
            <InventoryTabs current="stock" />

            <SbEmptyState
                v-if="!branch"
                :icon="Package"
                :title="t('ui.inventory.no_branch')"
                :description="t('ui.inventory.no_branch_hint')"
            />
            <template v-else>
                <form class="flex flex-wrap items-end gap-3" @submit.prevent="scan">
                    <div class="min-w-64 flex-1">
                        <SbInput
                            v-model="search"
                            :label="t('ui.inventory.search')"
                            :placeholder="t('ui.inventory.search_hint')"
                            autocomplete="off"
                        />
                    </div>
                    <SbButton type="submit" variant="secondary">
                        <ScanBarcode class="h-4 w-4" aria-hidden="true" />{{ t('ui.inventory.find') }}
                    </SbButton>
                    <button
                        type="button"
                        class="inline-flex h-11 items-center gap-2 rounded-input border px-3 text-label"
                        :class="onlyLow ? 'border-warning bg-warning-soft text-warning' : 'border-border hover:bg-surface-muted'"
                        :aria-pressed="onlyLow"
                        @click="onlyLow = !onlyLow"
                    >
                        {{ t('ui.inventory.low_only', { n: lowCount }) }}
                    </button>
                </form>

                <section class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
                    <SbEmptyState
                        v-if="rows.length === 0"
                        :icon="Package"
                        :title="t('ui.inventory.empty')"
                        :description="t('ui.inventory.empty_hint')"
                    />
                    <p v-else-if="shown.length === 0" class="p-6 text-body text-text-secondary">{{ t('ui.inventory.no_match') }}</p>
                    <div v-else class="overflow-x-auto">
                        <table class="w-full min-w-[760px]">
                            <thead class="bg-surface-muted">
                                <tr class="text-start text-caption text-text-secondary">
                                    <th class="px-4 py-3 text-start font-medium">{{ t('ui.inventory.product') }}</th>
                                    <th class="px-4 py-3 text-start font-medium">{{ t('ui.inventory.on_hand') }}</th>
                                    <th class="px-4 py-3 text-start font-medium">{{ t('ui.inventory.threshold') }}</th>
                                    <th class="px-4 py-3 text-start font-medium">{{ t('ui.inventory.value') }}</th>
                                    <th class="px-4 py-3 text-end font-medium">
                                        <span class="sr-only">{{ t('ui.inventory.actions') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="r in shown"
                                    :id="`row-${r.id}`"
                                    :key="r.id"
                                    class="border-t border-border"
                                    :class="highlight === r.id ? 'bg-accent-soft' : ''"
                                >
                                    <td class="px-4 py-3">
                                        <p class="text-label">{{ tr(r.name) }}</p>
                                        <p class="text-caption text-text-secondary" dir="ltr">
                                            {{ r.sku }}<template v-if="r.barcode"> · {{ r.barcode }}</template>
                                        </p>
                                        <SbBadge v-if="r.usage !== 'retail'" tone="info" class="mt-1">
                                            {{ t(`ui.products.usages.${r.usage}`) }}
                                        </SbBadge>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="text-h4 tabular" :class="r.on_hand < 0 ? 'text-error' : ''">{{ r.on_hand }}</span>
                                        <SbBadge v-if="r.on_hand < 0" tone="error" class="ms-2">{{ t('ui.inventory.negative') }}</SbBadge>
                                        <SbBadge v-else-if="r.low" tone="warning" class="ms-2">{{ t('ui.inventory.low') }}</SbBadge>
                                    </td>
                                    <td class="px-4 py-3">
                                        <input
                                            v-if="can.manage"
                                            type="number"
                                            min="0"
                                            inputmode="numeric"
                                            class="h-9 w-24 rounded-input border border-border bg-surface px-2 text-body tabular"
                                            :value="r.threshold ?? ''"
                                            :aria-label="t('ui.inventory.threshold_for', { name: tr(r.name) })"
                                            :placeholder="t('ui.inventory.none')"
                                            @change="(e) => saveThreshold(r, (e.target as HTMLInputElement).value)"
                                        />
                                        <span v-else class="tabular text-text-secondary">{{ r.threshold ?? '—' }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-body tabular" dir="ltr">
                                        {{
                                            new Intl.NumberFormat('en-QA', { style: 'currency', currency: r.cost.currency }).format(
                                                (Math.max(0, r.on_hand) * r.cost.amount) / 100,
                                            )
                                        }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex justify-end gap-1">
                                            <SbButton v-if="can.adjust" size="sm" variant="ghost" @click="open('adjust', r)">
                                                <Minus class="h-4 w-4" aria-hidden="true" />{{ t('ui.inventory.adjust') }}
                                            </SbButton>
                                            <SbButton
                                                v-if="can.adjust && r.usage !== 'retail'"
                                                size="sm"
                                                variant="ghost"
                                                @click="open('use', r)"
                                            >
                                                <Scissors class="h-4 w-4" aria-hidden="true" />{{ t('ui.inventory.use') }}
                                            </SbButton>
                                            <SbButton v-if="can.transfer" size="sm" variant="ghost" @click="open('transfer', r)">
                                                <ArrowLeftRight class="h-4 w-4" aria-hidden="true" />{{ t('ui.inventory.transfer') }}
                                            </SbButton>
                                            <SbButton
                                                size="sm"
                                                variant="ghost"
                                                :aria-label="t('ui.inventory.history_for', { name: tr(r.name) })"
                                                @click="openHistory(r)"
                                            >
                                                <History class="h-4 w-4" aria-hidden="true" />
                                            </SbButton>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
                <p class="text-caption text-text-secondary">{{ t('ui.inventory.ledger_note') }}</p>
            </template>
        </div>

        <SbModal
            :open="dialog !== null"
            :title="dialog ? t(`ui.inventory.dialog.${dialog.mode}`, { name: tr(dialog.row.name) }) : ''"
            size="sm"
            @update:open="(v: boolean) => !v && (dialog = null)"
        >
            <form v-if="dialog" class="flex flex-col gap-4" @submit.prevent="submit">
                <p class="text-caption text-text-secondary">
                    {{ t('ui.inventory.on_hand_at', { n: dialog.row.on_hand, branch: branchName(branch) }) }}
                </p>
                <SbSelect
                    v-if="dialog.mode === 'adjust'"
                    v-model="form.direction"
                    :label="t('ui.inventory.direction')"
                    :options="[
                        { value: 'out', label: t('ui.inventory.remove') },
                        { value: 'in', label: t('ui.inventory.add') },
                    ]"
                />
                <SbSelect
                    v-if="dialog.mode === 'transfer'"
                    v-model="form.to"
                    :label="t('ui.inventory.to_branch')"
                    :options="branches.filter((b) => b.id !== branch).map((b) => ({ value: b.id, label: tr(b.name) }))"
                />
                <SbInput
                    v-model="form.quantity"
                    type="number"
                    min="1"
                    inputmode="numeric"
                    :label="t('ui.inventory.quantity')"
                    :error="errors.quantity?.[0]"
                    required
                    ltr
                />
                <SbInput
                    v-if="dialog.mode === 'adjust'"
                    v-model="form.reason"
                    :label="t('ui.inventory.reason')"
                    :placeholder="t('ui.inventory.reason_hint')"
                    :error="errors.reason?.[0]"
                    required
                />
                <SbInput v-if="dialog.mode === 'transfer'" v-model="form.note" :label="t('ui.inventory.note')" />
                <SbButton type="submit" :loading="busy">{{ t('ui.common.save') }}</SbButton>
            </form>
        </SbModal>

        <SbDrawer
            :open="history !== null"
            :title="history ? t('ui.inventory.history_for', { name: tr(history.row.name) }) : ''"
            size="md"
            @update:open="(v: boolean) => !v && (history = null)"
        >
            <div v-if="history">
                <div v-if="history.items === null" class="flex flex-col gap-2">
                    <SbSkeleton v-for="i in 5" :key="i" class="h-12 w-full" />
                </div>
                <p v-else-if="history.failed" class="text-body text-text-secondary">{{ t('ui.inventory.failed') }}</p>
                <p v-else-if="history.items.length === 0" class="text-body text-text-secondary">{{ t('ui.inventory.no_movements') }}</p>
                <ul v-else class="divide-y divide-border">
                    <li v-for="m in history.items" :key="m.id" class="flex items-center gap-3 py-3">
                        <span class="w-14 shrink-0 text-h4 tabular" :class="m.quantity < 0 ? 'text-error' : 'text-success'" dir="ltr">{{
                            signed(m.quantity)
                        }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-label">{{ t(`ui.inventory.types.${m.type}`) }}</span>
                            <span class="block text-caption text-text-secondary">{{ when(m.at) }}<template v-if="m.reason"> · {{ m.reason }}</template></span>
                        </span>
                    </li>
                </ul>
            </div>
        </SbDrawer>
    </AppLayout>
</template>
