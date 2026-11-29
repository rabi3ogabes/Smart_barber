<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Download, FileText, Lock, Percent, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { MoneyDto } from '@/Components/Catalog/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbConfirmDialog from '@/Components/Ui/SbConfirmDialog.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbSkeleton from '@/Components/Ui/SbSkeleton.vue';
import { json, query } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

/**
 * Commission statements (ADR-018): build one for a barber and period, add deductions, approve —
 * which locks it — then download the PDF or the payroll CSV. Barbers see only their own.
 */
type L = Record<string, string> | null;
interface Statement {
    id: string;
    status: 'draft' | 'approved';
    locked: boolean;
    barber: { id: string | null; name: L };
    period: { from: string; to: string };
    services: MoneyDto;
    products: MoneyDto;
    tips: MoneyDto;
    deductions: MoneyDto;
    total: MoneyDto;
    approved_at: string | null;
    lines?: { kind: string; type: string; quantity: number; item: L; base: MoneyDto; commission: MoneyDto; at: string }[];
    deduction_items?: { id: number; amount: MoneyDto; reason: string }[];
}
const props = defineProps<{
    statements: Statement[];
    barbers: { id: string; name: L }[];
    can: { approve: boolean; rules: boolean };
    own: boolean;
}>();
const { t, locale } = useI18n();
const tr = useTr();
const toast = useToast();
const list = ref<Statement[]>([...props.statements]);

const today = new Date();
const iso = (d: Date): string => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const monthStart = iso(new Date(today.getFullYear(), today.getMonth(), 1));
const monthEnd = iso(new Date(today.getFullYear(), today.getMonth() + 1, 0));
const gen = ref({ barber: props.barbers[0]?.id ?? '', from: monthStart, to: monthEnd });
const exportRange = ref({ from: monthStart, to: monthEnd });
const busy = ref(false);

async function generate(): Promise<void> {
    busy.value = true;
    const res = await json<Statement>('POST', '/commissions/statements', gen.value);
    busy.value = false;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.commissions.failed'), 'error');
        return;
    }
    list.value = [res.data, ...list.value.filter((s) => s.id !== res.data.id)];
    open.value = res.data;
}

const open = ref<Statement | null>(null);
async function show(id: string): Promise<void> {
    open.value = list.value.find((s) => s.id === id) ?? null;
    const res = await json<Statement>('GET', `/commissions/statements/${id}`);
    if (res.ok) open.value = res.data;
    else toast.push(res.message ?? t('ui.commissions.failed'), 'error');
}
const update = (s: Statement): void => {
    open.value = s;
    list.value = list.value.map((x) => (x.id === s.id ? s : x));
};
const deduction = ref({ amount: '', reason: '' });
async function addDeduction(): Promise<void> {
    if (!open.value) return;
    busy.value = true;
    const res = await json<Statement>('POST', `/commissions/statements/${open.value.id}/deductions`, {
        amount: Math.round((parseFloat(deduction.value.amount) || 0) * 100),
        reason: deduction.value.reason,
    });
    busy.value = false;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.commissions.failed'), 'error');
        return;
    }
    deduction.value = { amount: '', reason: '' };
    update(res.data);
}
async function removeDeduction(id: number): Promise<void> {
    const res = await json<Statement>('DELETE', `/commissions/deductions/${id}`);
    if (res.ok) update(res.data);
    else toast.push(res.message ?? t('ui.commissions.failed'), 'error');
}
const confirming = ref(false);
async function approve(): Promise<void> {
    if (!open.value) return;
    busy.value = true;
    const res = await json<Statement>('POST', `/commissions/statements/${open.value.id}/approve`);
    busy.value = false;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.commissions.failed'), 'error');
        return;
    }
    update(res.data);
    toast.push(t('ui.commissions.approved_toast'), 'success');
}
const span = (p: { from: string; to: string }): string => `${p.from} – ${p.to}`;
const minus = (v: string): string => `−${v}`;
const when = (isoAt: string): string =>
    new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'medium' }).format(new Date(isoAt));
</script>

<template>
    <AppLayout :title="t('nav.commissions')">
        <div class="mx-auto flex max-w-6xl flex-col gap-5">
            <header class="flex flex-wrap items-end gap-3">
                <div class="me-auto">
                    <h2 class="text-h2">{{ t('nav.commissions') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">
                        {{ own ? t('ui.commissions.subtitle_own') : t('ui.commissions.subtitle') }}
                    </p>
                </div>
                <Link
                    v-if="can.rules"
                    href="/commissions/rules"
                    class="inline-flex h-11 items-center gap-2 rounded-input border border-border px-4 text-label hover:bg-surface-muted"
                >
                    <Percent class="h-4 w-4" aria-hidden="true" />{{ t('ui.commissions.rules') }}
                </Link>
            </header>

            <section v-if="can.approve" class="grid gap-4 lg:grid-cols-2">
                <form class="flex flex-col gap-3 rounded-card border border-border bg-surface p-4 shadow-sm" @submit.prevent="generate">
                    <h3 class="text-h4">{{ t('ui.commissions.build') }}</h3>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <SbSelect
                            v-model="gen.barber"
                            :label="t('ui.analytics.barber')"
                            :options="barbers.map((b) => ({ value: b.id, label: tr(b.name) }))"
                        />
                        <SbInput v-model="gen.from" type="date" :label="t('ui.common.from')" ltr />
                        <SbInput v-model="gen.to" type="date" :label="t('ui.common.to')" ltr />
                    </div>
                    <p class="text-caption text-text-secondary">{{ t('ui.commissions.build_hint') }}</p>
                    <SbButton type="submit" :loading="busy" class="self-start">
                        <Plus class="h-4 w-4" aria-hidden="true" />{{ t('ui.commissions.build_button') }}
                    </SbButton>
                </form>
                <div class="flex flex-col gap-3 rounded-card border border-border bg-surface p-4 shadow-sm">
                    <h3 class="text-h4">{{ t('ui.commissions.payroll') }}</h3>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <SbInput v-model="exportRange.from" type="date" :label="t('ui.common.from')" ltr />
                        <SbInput v-model="exportRange.to" type="date" :label="t('ui.common.to')" ltr />
                    </div>
                    <p class="text-caption text-text-secondary">{{ t('ui.commissions.payroll_hint') }}</p>
                    <a
                        :href="`/commissions/export.csv?${query(exportRange)}`"
                        class="inline-flex h-11 items-center gap-2 self-start rounded-input border border-border px-4 text-label hover:bg-surface-muted"
                        download
                    >
                        <Download class="h-4 w-4" aria-hidden="true" />{{ t('ui.commissions.payroll_csv') }}
                    </a>
                </div>
            </section>

            <section class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
                <SbEmptyState
                    v-if="list.length === 0"
                    :icon="FileText"
                    :title="t('ui.commissions.empty')"
                    :description="own ? t('ui.commissions.empty_own') : t('ui.commissions.empty_hint')"
                />
                <ul v-else class="divide-y divide-border">
                    <li v-for="s in list" :key="s.id">
                        <button
                            type="button"
                            class="flex w-full flex-wrap items-center gap-3 p-4 text-start hover:bg-surface-muted"
                            @click="show(s.id)"
                        >
                            <span class="min-w-0 flex-1">
                                <span class="block text-label">{{ tr(s.barber.name) }}</span>
                                <span class="block text-caption text-text-secondary tabular" dir="ltr">{{ span(s.period) }}</span>
                            </span>
                            <SbBadge :tone="s.locked ? 'success' : 'neutral'">
                                <Lock v-if="s.locked" class="h-3 w-3" aria-hidden="true" />{{ t(`ui.commissions.status.${s.status}`) }}
                            </SbBadge>
                            <span class="text-label tabular" dir="ltr">{{ s.total.formatted }}</span>
                        </button>
                    </li>
                </ul>
            </section>
        </div>

        <SbDrawer
            :open="open !== null"
            :title="open ? tr(open.barber.name) : ''"
            size="lg"
            @update:open="(v: boolean) => !v && (open = null)"
        >
            <div v-if="open" class="flex flex-col gap-5">
                <div class="flex flex-wrap items-center gap-2">
                    <SbBadge :tone="open.locked ? 'success' : 'neutral'">{{ t(`ui.commissions.status.${open.status}`) }}</SbBadge>
                    <span class="text-caption text-text-secondary tabular" dir="ltr">{{ span(open.period) }}</span>
                    <span v-if="open.approved_at" class="text-caption text-text-secondary">· {{ t('ui.commissions.approved_on', { date: when(open.approved_at) }) }}</span>
                </div>
                <dl class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                    <div
                        v-for="k in ['services', 'products', 'tips', 'deductions', 'total'] as const"
                        :key="k"
                        class="rounded-card border border-border p-3"
                    >
                        <dt class="text-caption text-text-secondary">{{ t(`ui.commissions.${k}`) }}</dt>
                        <dd class="text-label tabular" :class="k === 'total' ? 'text-h4' : ''" dir="ltr">
                            {{ k === 'deductions' && open[k].amount ? '−' : '' }}{{ open[k].formatted }}
                        </dd>
                    </div>
                </dl>

                <div v-if="!open.lines" class="flex flex-col gap-2"><SbSkeleton v-for="i in 4" :key="i" class="h-10 w-full" /></div>
                <template v-else>
                    <p v-if="open.lines.length === 0" class="text-body text-text-secondary">{{ t('ui.commissions.no_lines') }}</p>
                    <table v-else class="w-full">
                        <thead>
                            <tr class="text-caption text-text-secondary">
                                <th class="py-2 text-start font-medium">{{ t('ui.commissions.item') }}</th>
                                <th class="py-2 text-start font-medium">{{ t('ui.commissions.sale') }}</th>
                                <th class="py-2 text-end font-medium">{{ t('ui.commissions.commission') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(l, i) in open.lines" :key="i" class="border-t border-border">
                                <td class="py-2">
                                    <span class="block text-body">{{ tr(l.item) }}
                                        <span v-if="l.quantity !== 1" class="text-text-secondary" dir="ltr">× {{ l.quantity }}</span></span>
                                    <span class="block text-caption text-text-secondary">
                                        {{ t(`ui.commissions.kinds.${l.kind}`) }} · {{ when(l.at)
                                        }}<template v-if="l.type === 'reverse'"> · {{ t('ui.commissions.refund') }}</template>
                                    </span>
                                </td>
                                <td class="py-2 tabular" dir="ltr">{{ l.base.formatted }}</td>
                                <td class="py-2 text-end tabular" :class="l.commission.amount < 0 ? 'text-error' : ''" dir="ltr">
                                    {{ l.commission.formatted }}
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <section class="flex flex-col gap-2">
                        <h4 class="text-label">{{ t('ui.commissions.deductions') }}</h4>
                        <p v-if="(open.deduction_items ?? []).length === 0" class="text-caption text-text-secondary">
                            {{ t('ui.commissions.no_deductions') }}
                        </p>
                        <div v-for="d in open.deduction_items ?? []" :key="d.id" class="flex items-center gap-3">
                            <span class="flex-1 text-body">{{ d.reason }}</span>
                            <span class="tabular" dir="ltr">{{ minus(d.amount.formatted) }}</span>
                            <SbButton
                                v-if="can.approve && !open.locked"
                                size="sm"
                                variant="ghost"
                                :aria-label="t('ui.commissions.remove_deduction')"
                                @click="removeDeduction(d.id)"
                            >
                                <Trash2 class="h-4 w-4" aria-hidden="true" />
                            </SbButton>
                        </div>
                        <form
                            v-if="can.approve && !open.locked"
                            class="grid grid-cols-[7rem_1fr_auto] items-end gap-2"
                            @submit.prevent="addDeduction"
                        >
                            <SbInput v-model="deduction.amount" inputmode="decimal" :label="t('ui.commissions.amount')" ltr required />
                            <SbInput
                                v-model="deduction.reason"
                                :label="t('ui.commissions.reason')"
                                :placeholder="t('ui.commissions.reason_hint')"
                                required
                            />
                            <SbButton type="submit" variant="secondary" :loading="busy">{{ t('ui.commissions.add') }}</SbButton>
                        </form>
                    </section>
                </template>

                <div class="flex flex-wrap gap-2 border-t border-border pt-4">
                    <SbButton v-if="can.approve && !open.locked" :loading="busy" @click="confirming = true">
                        <Lock class="h-4 w-4" aria-hidden="true" />{{ t('ui.commissions.approve') }}
                    </SbButton>
                    <a
                        :href="`/commissions/statements/${open.id}/pdf`"
                        class="inline-flex h-11 items-center gap-2 rounded-input border border-border px-4 text-label hover:bg-surface-muted"
                        download
                    >
                        <Download class="h-4 w-4" aria-hidden="true" />{{ t('ui.commissions.pdf') }}
                    </a>
                </div>
                <p v-if="open.locked" class="text-caption text-text-secondary">{{ t('ui.commissions.locked_note') }}</p>
            </div>
        </SbDrawer>
        <SbConfirmDialog
            v-model:open="confirming"
            :title="t('ui.commissions.approve_title')"
            :description="t('ui.commissions.approve_body')"
            :confirm-label="t('ui.commissions.approve')"
            @confirm="approve"
        />
    </AppLayout>
</template>
