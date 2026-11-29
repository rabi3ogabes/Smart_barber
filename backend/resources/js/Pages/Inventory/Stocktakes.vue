<script setup lang="ts">
import { ClipboardCheck, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { MoneyDto } from '@/Components/Catalog/types';
import InventoryTabs from '@/Components/Inventory/InventoryTabs.vue';
import type { BranchOption, L } from '@/Components/Inventory/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbConfirmDialog from '@/Components/Ui/SbConfirmDialog.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbSkeleton from '@/Components/Ui/SbSkeleton.vue';
import { json } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

/**
 * Stock counts (ADR-018): start a count (the ledger's quantities are the "expected" snapshot), enter
 * what's on the shelf, complete it — only the differences are posted — and read the variance report.
 */
interface Line {
    product: { id: string; name: L; sku: string; barcode: string | null } | null;
    expected: number;
    counted: number | null;
    variance: number | null;
}
interface Take {
    id: string;
    status: 'counting' | 'completed' | 'cancelled';
    branch: { id: string | null; name: L };
    created_at: string;
    completed_at: string | null;
    lines?: Line[];
    report?: {
        lines: { product: { id: string; name: L; sku: string }; expected: number; counted: number; variance: number; value: MoneyDto }[];
        counted: number;
        uncounted: number;
        variance_units: number;
        variance_value: MoneyDto;
    };
}
const props = defineProps<{ stocktakes: Take[]; branches: BranchOption[] }>();
const { t, locale } = useI18n();
const tr = useTr();
const toast = useToast();
const list = ref<Take[]>([...props.stocktakes]);
const countable = computed(() => props.branches.filter((b) => b.can_count));
const startBranch = ref(countable.value[0]?.id ?? '');
const busy = ref(false);
const when = (iso: string): string =>
    new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(iso));
const tone = (s: Take['status']) => (s === 'counting' ? 'warning' : s === 'completed' ? 'success' : 'neutral');

const open = ref<Take | null>(null);
const counts = ref<Record<string, string>>({});
const filter = ref('');
const confirmComplete = ref(false);
const shownLines = computed(() => {
    const q = filter.value.trim().toLowerCase();
    return (open.value?.lines ?? []).filter(
        (l) =>
            q === '' ||
            (l.product?.sku ?? '').toLowerCase().includes(q) ||
            (l.product?.barcode ?? '') === q ||
            tr(l.product?.name ?? null)
                .toLowerCase()
                .includes(q),
    );
});
const counted = computed(() => Object.values(counts.value).filter((v) => v !== '').length);

async function start(): Promise<void> {
    busy.value = true;
    const res = await json<Take>('POST', '/inventory/stocktakes', { branch: startBranch.value });
    busy.value = false;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.inventory.failed'), 'error');
        return;
    }
    list.value = [res.data, ...list.value];
    show(res.data);
}
function show(take: Take): void {
    open.value = take;
    counts.value = Object.fromEntries((take.lines ?? []).map((l) => [l.product?.id ?? '', l.counted === null ? '' : String(l.counted)]));
    filter.value = '';
}
async function openTake(id: string): Promise<void> {
    open.value = list.value.find((x) => x.id === id) ?? null;
    const res = await json<Take>('GET', `/inventory/stocktakes/${id}`);
    if (res.ok) show(res.data);
    else toast.push(res.message ?? t('ui.inventory.failed'), 'error');
}
async function saveCounts(): Promise<boolean> {
    if (!open.value) return false;
    busy.value = true;
    const res = await json<Take>('PUT', `/inventory/stocktakes/${open.value.id}/counts`, {
        counts: Object.entries(counts.value).map(([product, v]) => ({
            product,
            counted: v === '' ? null : Math.max(0, parseInt(v, 10) || 0),
        })),
    });
    busy.value = false;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.inventory.failed'), 'error');
        return false;
    }
    show(res.data);
    return true;
}
async function finish(action: 'complete' | 'cancel'): Promise<void> {
    if (!open.value || (action === 'complete' && !(await saveCounts()))) return;
    busy.value = true;
    const res = await json<Take>('POST', `/inventory/stocktakes/${open.value.id}/${action}`);
    busy.value = false;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.inventory.failed'), 'error');
        return;
    }
    show(res.data);
    list.value = list.value.map((x) => (x.id === res.data.id ? res.data : x));
    toast.push(t(`ui.stocktake.done.${action}`), 'success');
}
const signed = (n: number): string => (n > 0 ? `+${n}` : String(n));
</script>

<template>
    <AppLayout :title="t('nav.inventory')">
        <div class="mx-auto flex max-w-6xl flex-col gap-5">
            <header class="flex flex-wrap items-end gap-3">
                <div class="me-auto">
                    <h2 class="text-h2">{{ t('ui.inventory.tabs.stocktakes') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.stocktake.subtitle') }}</p>
                </div>
                <template v-if="countable.length">
                    <SbSelect
                        v-if="countable.length > 1"
                        v-model="startBranch"
                        :options="countable.map((b) => ({ value: b.id, label: tr(b.name) }))"
                        :label="t('ui.reports.branch')"
                    />
                    <SbButton :loading="busy" @click="start">
                        <Plus class="h-4 w-4" aria-hidden="true" />{{ t('ui.stocktake.start') }}
                    </SbButton>
                </template>
            </header>
            <InventoryTabs current="stocktakes" />
            <section class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
                <SbEmptyState
                    v-if="list.length === 0"
                    :icon="ClipboardCheck"
                    :title="t('ui.stocktake.empty')"
                    :description="t('ui.stocktake.empty_hint')"
                />
                <ul v-else class="divide-y divide-border">
                    <li v-for="s in list" :key="s.id">
                        <button
                            type="button"
                            class="flex w-full items-center gap-3 p-4 text-start hover:bg-surface-muted"
                            @click="openTake(s.id)"
                        >
                            <span class="min-w-0 flex-1">
                                <span class="block text-label">{{ tr(s.branch.name) }}</span>
                                <span class="block text-caption text-text-secondary">{{ when(s.completed_at ?? s.created_at) }}</span>
                            </span>
                            <SbBadge :tone="tone(s.status)">{{ t(`ui.stocktake.status.${s.status}`) }}</SbBadge>
                        </button>
                    </li>
                </ul>
            </section>
        </div>

        <SbDrawer
            :open="open !== null"
            :title="open ? t('ui.stocktake.title', { branch: tr(open.branch.name) }) : ''"
            size="lg"
            @update:open="(v: boolean) => !v && (open = null)"
        >
            <div v-if="open" class="flex flex-col gap-4">
                <div v-if="!open.lines" class="flex flex-col gap-2"><SbSkeleton v-for="i in 5" :key="i" class="h-10 w-full" /></div>

                <!-- Counting -->
                <template v-else-if="open.status === 'counting'">
                    <p class="text-caption text-text-secondary">{{ t('ui.stocktake.counting_hint') }}</p>
                    <SbInput v-model="filter" :label="t('ui.inventory.search')" :placeholder="t('ui.inventory.search_hint')" />
                    <p class="text-label">{{ t('ui.stocktake.progress', { n: counted, total: open.lines.length }) }}</p>
                    <ul class="divide-y divide-border">
                        <li v-for="l in shownLines" :key="l.product?.id ?? ''" class="flex items-center gap-3 py-2">
                            <span class="min-w-0 flex-1">
                                <span class="block text-label">{{ tr(l.product?.name ?? null) }}</span>
                                <span class="block text-caption text-text-secondary">{{
                                    t('ui.stocktake.expected', { n: l.expected })
                                }}</span>
                            </span>
                            <input
                                v-model="counts[l.product?.id ?? '']"
                                type="number"
                                min="0"
                                inputmode="numeric"
                                class="h-10 w-24 rounded-input border border-border bg-surface px-2 text-body tabular"
                                :aria-label="t('ui.stocktake.counted_for', { name: tr(l.product?.name ?? null) })"
                            />
                        </li>
                    </ul>
                    <div class="flex flex-wrap gap-2">
                        <SbButton variant="secondary" :loading="busy" @click="saveCounts">{{ t('ui.stocktake.save') }}</SbButton>
                        <SbButton :loading="busy" :disabled="counted === 0" @click="confirmComplete = true">
                            {{ t('ui.stocktake.complete') }}
                        </SbButton>
                        <SbButton variant="ghost" :loading="busy" @click="finish('cancel')">{{ t('ui.stocktake.cancel') }}</SbButton>
                    </div>
                </template>

                <!-- Variance report -->
                <template v-else-if="open.report">
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div class="rounded-card border border-border p-4">
                            <p class="text-caption text-text-secondary">{{ t('ui.stocktake.counted') }}</p>
                            <p class="text-h3 tabular">{{ open.report.counted }}</p>
                        </div>
                        <div class="rounded-card border border-border p-4">
                            <p class="text-caption text-text-secondary">{{ t('ui.stocktake.variance_units') }}</p>
                            <p class="text-h3 tabular" dir="ltr">{{ signed(open.report.variance_units) }}</p>
                        </div>
                        <div class="rounded-card border border-border p-4">
                            <p class="text-caption text-text-secondary">{{ t('ui.stocktake.variance_value') }}</p>
                            <p class="text-h3 tabular" dir="ltr">{{ open.report.variance_value.formatted }}</p>
                        </div>
                    </div>
                    <p v-if="open.report.lines.length === 0" class="text-body text-text-secondary">{{ t('ui.stocktake.no_variance') }}</p>
                    <table v-else class="w-full">
                        <thead>
                            <tr class="text-caption text-text-secondary">
                                <th class="py-2 text-start font-medium">{{ t('ui.inventory.product') }}</th>
                                <th class="py-2 text-start font-medium">{{ t('ui.stocktake.expected_col') }}</th>
                                <th class="py-2 text-start font-medium">{{ t('ui.stocktake.counted_col') }}</th>
                                <th class="py-2 text-start font-medium">{{ t('ui.stocktake.variance') }}</th>
                                <th class="py-2 text-end font-medium">{{ t('ui.inventory.value') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="r in open.report.lines" :key="r.product.id" class="border-t border-border">
                                <td class="py-2">{{ tr(r.product.name) }}</td>
                                <td class="py-2 tabular">{{ r.expected }}</td>
                                <td class="py-2 tabular">{{ r.counted }}</td>
                                <td class="py-2 tabular" :class="r.variance < 0 ? 'text-error' : 'text-success'" dir="ltr">
                                    {{ signed(r.variance) }}
                                </td>
                                <td class="py-2 text-end tabular" dir="ltr">{{ r.value.formatted }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-if="open.report.uncounted" class="text-caption text-text-secondary">
                        {{ t('ui.stocktake.uncounted', { n: open.report.uncounted }) }}
                    </p>
                </template>
            </div>
        </SbDrawer>
        <SbConfirmDialog
            v-model:open="confirmComplete"
            :title="t('ui.stocktake.complete_title')"
            :description="t('ui.stocktake.complete_body')"
            :confirm-label="t('ui.stocktake.complete')"
            @confirm="finish('complete')"
        />
    </AppLayout>
</template>
