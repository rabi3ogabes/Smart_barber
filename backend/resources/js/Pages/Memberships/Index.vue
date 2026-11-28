<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { BadgeCheck, Plus, Search, Trash2, UserRound } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import type { MoneyDto } from '@/Components/Catalog/types';
import { currencyScale, toDecimal } from '@/Components/Pos/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbCheckbox from '@/Components/Ui/SbCheckbox.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbErrorState from '@/Components/Ui/SbErrorState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbModal from '@/Components/Ui/SbModal.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbSkeleton from '@/Components/Ui/SbSkeleton.vue';
import SbTabs from '@/Components/Ui/SbTabs.vue';
import { json, newIdempotencyKey, query } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

type L = { ar?: string | null; en?: string | null };
type Status = 'active' | 'paused' | 'cancelled' | 'expired';
interface PlanService {
    service_id: number;
    quantity: number | null;
    fair_use_cap: number | null;
}
interface Plan {
    id: string;
    name: L;
    description: L;
    price: MoneyDto;
    period: 'monthly' | 'quarterly' | 'yearly';
    extras_discount_bp: number;
    max_uses_per_day: number;
    max_pauses_per_term: number;
    max_pause_days: number;
    branch_ids: number[];
    is_active: boolean;
    members: number;
    services: PlanService[];
}
interface MemberRow {
    id: string;
    customer: { id: string; name: string; phone: string } | null;
    plan: { id: string; name: L } | null;
    status: Status;
    ends_on: string;
    renew_at: string;
    cancelling: boolean;
    price: MoneyDto;
}
interface Detail {
    id: string;
    customer: { id: string; name: string } | null;
    plan: { id: string; name: L; period: Plan['period'] };
    status: Status;
    period_starts_on: string;
    ends_on: string;
    renew_at: string;
    auto_renew: boolean;
    cancelling: boolean;
    paused_until: string | null;
    pauses_left: number;
    max_pause_days: number;
    price: MoneyDto;
    uses_today: number;
    max_uses_per_day: number;
    services: { name: L; unlimited: boolean; allowance: number; used: number }[];
    timeline: { id: number; type: 'use' | 'reverse'; quantity: number; service: L; at: string; reversed: boolean }[];
    charges: { kind: 'purchase' | 'renewal'; status: 'pending' | 'paid' | 'failed' | 'waived'; period_start: string; period_end: string }[];
}
const props = defineProps<{
    plans: Plan[];
    members: { data: MemberRow[]; links: { prev: string | null; next: string | null }; total: number };
    stats: { active: number; paused: number; due_7d: number; monthly_value: MoneyDto };
    services: { id: number; name: L }[];
    branches: { id: number; public_id: string; name: L }[];
    filters: { status: string; q: string };
    currency: string;
    can: { manage: boolean; sell: boolean; pause_cancel: boolean };
}>();
const { t, locale } = useI18n();
const tr = useTr();
const toast = useToast();
const scale = currencyScale(props.currency);
const intl = computed(() => (locale.value === 'ar' ? 'ar-QA' : 'en-GB'));
const fmtDay = (d: string): string => new Intl.DateTimeFormat(intl.value, { dateStyle: 'medium', timeZone: 'UTC' }).format(new Date(`${d}T12:00:00Z`));
const fmtAt = (iso: string): string => new Intl.DateTimeFormat(intl.value, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(iso));
const fmtNumber = (n: number): string => new Intl.NumberFormat(intl.value).format(n);
const statusTone = (s: Status): 'success' | 'warning' | 'neutral' | 'error' => ({ active: 'success', paused: 'warning', cancelled: 'neutral', expired: 'error' })[s] as 'success';
const serviceName = (id: number): string => tr(props.services.find((s) => s.id === id)?.name);
const firstError = (errors?: Record<string, string[]>, fallback?: string): string | undefined => Object.values(errors ?? {})[0]?.[0] ?? fallback;

// ── Plan builder ──────────────────────────────────────────────────────────────────────────────
const editing = ref<Plan | null>(null);
const builder = ref(false);
const form = useForm({
    name: { ar: '', en: '' },
    description: { ar: '', en: '' },
    price: '',
    period: 'monthly' as Plan['period'],
    extras_discount_pct: '',
    max_uses_per_day: '1',
    max_pauses_per_term: '1',
    max_pause_days: '14',
    branch_ids: [] as number[],
    is_active: true,
    services: [] as { service_id: string; unlimited: boolean; quantity: string; fair_use_cap: string }[],
});
const openPlan = (p: Plan | null): void => {
    editing.value = p;
    form.clearErrors();
    form.defaults({
        name: { ar: p?.name.ar ?? '', en: p?.name.en ?? '' },
        description: { ar: p?.description.ar ?? '', en: p?.description.en ?? '' },
        price: p ? toDecimal(p.price, scale) : '',
        period: p?.period ?? 'monthly',
        extras_discount_pct: p && p.extras_discount_bp > 0 ? String(p.extras_discount_bp / 100) : '',
        max_uses_per_day: String(p?.max_uses_per_day ?? 1),
        max_pauses_per_term: String(p?.max_pauses_per_term ?? 1),
        max_pause_days: String(p?.max_pause_days ?? 14),
        branch_ids: [...(p?.branch_ids ?? [])],
        is_active: p?.is_active ?? true,
        services: (p?.services ?? []).map((s) => ({
            service_id: String(s.service_id),
            unlimited: s.quantity === null,
            quantity: s.quantity === null ? '' : String(s.quantity),
            fair_use_cap: s.fair_use_cap === null ? '' : String(s.fair_use_cap),
        })),
    });
    form.reset();
    if (form.services.length === 0) addService();
    builder.value = true;
};
const addService = (): void => {
    form.services.push({ service_id: '', unlimited: false, quantity: '1', fair_use_cap: '' });
};
const toggleBranch = (id: number): void => {
    const i = form.branch_ids.indexOf(id);
    if (i >= 0) form.branch_ids.splice(i, 1);
    else form.branch_ids.push(id);
};
const savePlan = (): void => {
    form.transform((d) => ({
        ...d,
        extras_discount_bp: Math.round(Number(d.extras_discount_pct || 0) * 100),
        max_uses_per_day: Number(d.max_uses_per_day),
        max_pauses_per_term: Number(d.max_pauses_per_term),
        max_pause_days: Number(d.max_pause_days),
        services: d.services
            .filter((s) => s.service_id !== '')
            .map((s) => ({
                service_id: Number(s.service_id),
                quantity: s.unlimited ? null : Number(s.quantity),
                fair_use_cap: s.unlimited ? Number(s.fair_use_cap) : null,
            })),
    }));
    const opts = { preserveScroll: true, onSuccess: () => (builder.value = false) };
    if (editing.value) form.put(`/membership-plans/${editing.value.id}`, opts);
    else form.post('/membership-plans', opts);
};

// ── Members table ─────────────────────────────────────────────────────────────────────────────
const tab = ref(props.filters.status);
const q = ref(props.filters.q);
const reload = (): void => router.get('/memberships', { status: tab.value, q: q.value || undefined }, { preserveState: true, preserveScroll: true, replace: true });
watch(tab, reload);

// ── Member detail ─────────────────────────────────────────────────────────────────────────────
const detail = ref<Detail | null>(null);
const detailOpen = ref(false);
const detailState = ref<'loading' | 'error' | 'ready'>('loading');
const detailId = ref<string | null>(null);
const busy = ref(false);
const pauseDays = ref('7');
const loadDetail = async (id: string): Promise<void> => {
    detailId.value = id;
    detailOpen.value = true;
    detailState.value = 'loading';
    const res = await json<Detail>('GET', `/memberships/${id}`);
    if (!res.ok) {
        detailState.value = 'error';
        return;
    }
    detail.value = res.data;
    detailState.value = 'ready';
};
const act = async (action: 'pause' | 'resume' | 'cancel', body: Record<string, unknown> = {}): Promise<void> => {
    if (!detailId.value) return;
    busy.value = true;
    const res = await json('POST', `/memberships/${detailId.value}/${action}`, body);
    busy.value = false;
    if (!res.ok) {
        toast.push(t('ui.memberships.action_failed'), 'error', firstError(res.errors, res.message));
        return;
    }
    toast.push(t(`ui.memberships.done.${action}`), 'success');
    await loadDetail(detailId.value);
    router.reload({ only: ['members', 'stats'] });
};

// ── Sell / renew (opens a POS sale; money is taken at checkout) ──────────────────────────────
const sellOpen = ref(false);
const sell = ref({ plan: '', branch: props.branches[0]?.public_id ?? '', customer: '' });
const sellError = ref<string | null>(null);
const customerQuery = ref('');
const hits = ref<{ id: string; name: string; phone: string }[]>([]);
let timer: ReturnType<typeof setTimeout> | undefined;
watch(customerQuery, (v) => {
    clearTimeout(timer);
    if (v.trim().length < 2) {
        hits.value = [];
        return;
    }
    timer = setTimeout(async () => {
        const res = await json<{ id: string; name: string; phone: string }[]>('GET', `/customers/search?${query({ q: v })}`);
        hits.value = res.ok ? res.data : [];
    }, 250);
});
const startSale = async (body: Record<string, string>): Promise<void> => {
    busy.value = true;
    sellError.value = null;
    const res = await json<{ pos_url: string }>('POST', '/memberships/sell', body, { 'Idempotency-Key': newIdempotencyKey() });
    busy.value = false;
    if (!res.ok) {
        sellError.value = firstError(res.errors, res.message) ?? t('ui.memberships.action_failed');
        toast.push(t('ui.memberships.action_failed'), 'error', sellError.value);
        return;
    }
    router.visit(res.data.pos_url);
};
const renew = (): void => {
    if (detailId.value) void startSale({ membership: detailId.value, branch: props.branches[0]?.public_id ?? '' });
};
const used = (s: Detail['services'][number]): number => (s.allowance > 0 ? Math.min(100, Math.round((s.used / s.allowance) * 100)) : 0);
</script>

<template>
    <AppLayout :title="t('nav.memberships')">
        <div class="mx-auto flex max-w-6xl flex-col gap-6">
            <header class="flex flex-wrap items-end gap-3">
                <div class="me-auto">
                    <h2 class="text-h2">{{ t('nav.memberships') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.memberships.subtitle') }}</p>
                </div>
                <SbButton v-if="can.sell && plans.some((p) => p.is_active)" variant="secondary" @click="sellOpen = true">{{ t('ui.memberships.sell') }}</SbButton>
                <SbButton v-if="can.manage" @click="openPlan(null)"><Plus class="h-4 w-4" aria-hidden="true" />{{ t('ui.memberships.new_plan') }}</SbButton>
            </header>

            <section class="grid grid-cols-2 gap-3 lg:grid-cols-4" :aria-label="t('ui.memberships.stats')">
                <div v-for="s in ['active', 'paused', 'due_7d'] as const" :key="s" class="rounded-card border border-border bg-surface p-4 shadow-sm">
                    <p class="text-caption text-text-secondary">{{ t(`ui.memberships.stat.${s}`) }}</p>
                    <p class="mt-1 text-h3 tabular">{{ fmtNumber(stats[s]) }}</p>
                </div>
                <div class="rounded-card border border-border bg-surface p-4 shadow-sm">
                    <p class="text-caption text-text-secondary">{{ t('ui.memberships.stat.monthly_value') }}</p>
                    <p class="mt-1 text-h3 tabular" dir="ltr">{{ stats.monthly_value.formatted }}</p>
                </div>
            </section>

            <section class="flex flex-col gap-3">
                <h3 class="text-h4">{{ t('ui.memberships.plans') }}</h3>
                <div v-if="plans.length === 0" class="rounded-card border border-border bg-surface shadow-sm">
                    <SbEmptyState :icon="BadgeCheck" :title="t('ui.memberships.empty')" :description="t('ui.memberships.empty_hint')">
                        <SbButton v-if="can.manage" @click="openPlan(null)">{{ t('ui.memberships.new_plan') }}</SbButton>
                    </SbEmptyState>
                </div>
                <div v-else class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
                    <button
                        v-for="p in plans"
                        :key="p.id"
                        type="button"
                        class="flex flex-col gap-2 rounded-card border border-border bg-surface p-4 text-start shadow-sm hover:bg-surface-muted disabled:cursor-default"
                        :disabled="!can.manage"
                        @click="openPlan(p)"
                    >
                        <span class="flex items-center gap-2">
                            <span class="me-auto text-label font-medium">{{ tr(p.name) }}</span>
                            <SbBadge v-if="!p.is_active" tone="neutral">{{ t('ui.memberships.inactive') }}</SbBadge>
                        </span>
                        <span class="text-h3 tabular" dir="ltr">{{ p.price.formatted }}</span>
                        <span class="text-caption text-text-secondary">{{ t(`ui.memberships.period.${p.period}`) }}</span>
                        <ul class="flex flex-col gap-1 text-caption">
                            <li v-for="s in p.services" :key="s.service_id">
                                {{
                                    s.quantity === null
                                        ? t('ui.memberships.includes_unlimited', { service: serviceName(s.service_id), cap: s.fair_use_cap })
                                        : t('ui.memberships.includes_n', { service: serviceName(s.service_id), n: s.quantity })
                                }}
                            </li>
                            <li v-if="p.extras_discount_bp > 0">{{ t('ui.memberships.extras', { pct: p.extras_discount_bp / 100 }) }}</li>
                        </ul>
                        <span class="text-caption text-text-secondary">{{ t('ui.memberships.members_n', { n: fmtNumber(p.members) }) }}</span>
                    </button>
                </div>
            </section>

            <section class="flex flex-col gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <h3 class="me-auto text-h4">{{ t('ui.memberships.members') }}</h3>
                    <form class="flex items-center gap-2" role="search" @submit.prevent="reload">
                        <SbInput v-model="q" type="search" inputmode="search" :placeholder="t('ui.memberships.search')" />
                        <SbButton type="submit" variant="secondary" icon-only :label="t('ui.memberships.search')"><Search class="h-4 w-4" aria-hidden="true" /></SbButton>
                    </form>
                </div>
                <SbTabs v-model="tab" :tabs="['live', 'due', 'paused', 'cancelled', 'expired'].map((v) => ({ value: v, label: t(`ui.memberships.tab.${v}`) }))" />
                <div class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
                    <SbEmptyState v-if="members.data.length === 0" :icon="UserRound" :title="t('ui.memberships.no_members')" :description="t('ui.memberships.no_members_hint')" />
                    <ul v-else class="divide-y divide-border">
                        <li v-for="m in members.data" :key="m.id">
                            <button type="button" class="flex w-full items-center gap-3 p-4 text-start hover:bg-surface-muted" @click="loadDetail(m.id)">
                                <span class="min-w-0 flex-1">
                                    <span class="block text-label font-medium">{{ m.customer?.name }}</span>
                                    <span class="block text-caption text-text-secondary">{{ tr(m.plan?.name) }}</span>
                                </span>
                                <span class="hidden text-caption text-text-secondary sm:inline">{{
                                    m.cancelling ? t('ui.memberships.ends_on', { date: fmtDay(m.ends_on) }) : t('ui.memberships.renews_on', { date: fmtDay(m.renew_at) })
                                }}</span>
                                <SbBadge :tone="statusTone(m.status)">{{ t(`ui.memberships.status.${m.status}`) }}</SbBadge>
                            </button>
                        </li>
                    </ul>
                </div>
                <nav v-if="members.links.prev || members.links.next" class="flex justify-end gap-2">
                    <SbButton v-if="members.links.prev" variant="secondary" :href="members.links.prev">{{ t('ui.common.previous') }}</SbButton>
                    <SbButton v-if="members.links.next" variant="secondary" :href="members.links.next">{{ t('ui.common.next') }}</SbButton>
                </nav>
            </section>
        </div>

        <SbDrawer v-model:open="builder" :title="editing ? t('ui.memberships.edit_plan') : t('ui.memberships.new_plan')" size="lg">
            <form class="flex flex-col gap-4" @submit.prevent="savePlan">
                <div class="grid gap-4 sm:grid-cols-2">
                    <SbInput v-model="form.name.ar" :label="t('ui.settings.name_ar')" :error="form.errors['name.ar']" required />
                    <SbInput v-model="form.name.en" :label="t('ui.settings.name_en')" :error="form.errors['name.en']" required ltr />
                    <SbInput v-model="form.description.ar" :label="t('ui.memberships.description_ar')" />
                    <SbInput v-model="form.description.en" :label="t('ui.memberships.description_en')" ltr />
                    <SbInput v-model="form.price" inputmode="decimal" :label="t('ui.memberships.price', { currency })" :hint="editing ? t('ui.memberships.price_hint') : undefined" :error="form.errors.price" required ltr />
                    <SbSelect
                        v-model="form.period"
                        :label="t('ui.memberships.period_label')"
                        :options="['monthly', 'quarterly', 'yearly'].map((v) => ({ value: v, label: t(`ui.memberships.period.${v}`) }))"
                    />
                </div>

                <fieldset class="flex flex-col gap-3">
                    <legend class="text-label font-medium">{{ t('ui.memberships.included') }}</legend>
                    <div v-for="(s, i) in form.services" :key="i" class="grid items-end gap-3 rounded-input border border-border p-3 sm:grid-cols-[1fr_auto_auto_auto]">
                        <SbSelect
                            v-model="s.service_id"
                            :label="t('ui.memberships.service')"
                            :error="form.errors[`services.${i}.service_id`]"
                            :options="services.map((x) => ({ value: String(x.id), label: tr(x.name) }))"
                        />
                        <SbCheckbox v-model="s.unlimited" :label="t('ui.memberships.unlimited')" />
                        <SbInput
                            v-if="s.unlimited"
                            v-model="s.fair_use_cap"
                            inputmode="numeric"
                            :label="t('ui.memberships.fair_use_cap')"
                            :error="form.errors[`services.${i}.fair_use_cap`]"
                            required
                            ltr
                        />
                        <SbInput v-else v-model="s.quantity" inputmode="numeric" :label="t('ui.memberships.per_term')" :error="form.errors[`services.${i}.quantity`]" required ltr />
                        <SbButton variant="ghost" icon-only :label="t('ui.memberships.remove_service')" :disabled="form.services.length === 1" @click="form.services.splice(i, 1)">
                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                        </SbButton>
                    </div>
                    <SbButton variant="secondary" size="sm" @click="addService"><Plus class="h-4 w-4" aria-hidden="true" />{{ t('ui.memberships.add_service') }}</SbButton>
                    <p v-if="form.errors.services" class="text-caption text-error" role="alert">{{ form.errors.services }}</p>
                </fieldset>

                <div class="grid gap-4 sm:grid-cols-2">
                    <SbInput v-model="form.extras_discount_pct" inputmode="decimal" :label="t('ui.memberships.extras_pct')" :error="(form.errors as Record<string, string>).extras_discount_bp" ltr />
                    <SbInput v-model="form.max_uses_per_day" inputmode="numeric" :label="t('ui.memberships.max_uses_per_day')" :error="form.errors.max_uses_per_day" required ltr />
                    <SbInput v-model="form.max_pauses_per_term" inputmode="numeric" :label="t('ui.memberships.max_pauses')" :error="form.errors.max_pauses_per_term" required ltr />
                    <SbInput v-model="form.max_pause_days" inputmode="numeric" :label="t('ui.memberships.max_pause_days')" :error="form.errors.max_pause_days" required ltr />
                </div>
                <fieldset v-if="branches.length > 1" class="flex flex-col gap-1">
                    <legend class="text-label font-medium">{{ t('ui.loyalty.branches') }}</legend>
                    <p class="text-caption text-text-secondary">{{ t('ui.loyalty.branches_hint') }}</p>
                    <SbCheckbox v-for="b in branches" :key="b.id" :model-value="form.branch_ids.includes(b.id)" :label="tr(b.name)" @update:model-value="toggleBranch(b.id)" />
                </fieldset>
                <SbCheckbox v-model="form.is_active" :label="t('ui.memberships.on_sale')" />
                <p v-if="form.hasErrors" class="text-caption text-error" role="alert">{{ Object.values(form.errors)[0] }}</p>
                <SbButton type="submit" :loading="form.processing">{{ t('ui.common.save') }}</SbButton>
            </form>
        </SbDrawer>

        <SbDrawer v-model:open="detailOpen" :title="detail?.customer?.name ?? t('ui.memberships.member')" size="md">
            <SbSkeleton v-if="detailState === 'loading'" :lines="8" />
            <SbErrorState v-else-if="detailState === 'error'" @retry="detailId && loadDetail(detailId)" />
            <div v-else-if="detail" class="flex flex-col gap-6">
                <section class="flex flex-col gap-2">
                    <div class="flex items-center gap-2">
                        <h4 class="me-auto text-label font-medium">{{ tr(detail.plan.name) }}</h4>
                        <SbBadge :tone="statusTone(detail.status)">{{ t(`ui.memberships.status.${detail.status}`) }}</SbBadge>
                    </div>
                    <p class="text-caption text-text-secondary">{{ t('ui.memberships.term', { from: fmtDay(detail.period_starts_on), to: fmtDay(detail.ends_on) }) }}</p>
                    <p class="text-caption text-text-secondary">
                        <template v-if="detail.paused_until">{{ t('ui.memberships.paused_until', { date: fmtDay(detail.paused_until) }) }}</template>
                        <template v-else-if="detail.cancelling">{{ t('ui.memberships.ends_on', { date: fmtDay(detail.ends_on) }) }}</template>
                        <template v-else-if="detail.status === 'active'">{{ t('ui.memberships.renews_on', { date: fmtDay(detail.renew_at) }) }} · <span dir="ltr">{{ detail.price.formatted }}</span></template>
                    </p>
                    <p class="text-caption text-text-secondary">{{ t('ui.memberships.uses_today', { n: detail.uses_today, max: detail.max_uses_per_day }) }}</p>
                </section>

                <section class="flex flex-col gap-3">
                    <h4 class="text-label font-medium">{{ t('ui.memberships.this_term') }}</h4>
                    <div v-for="(s, i) in detail.services" :key="i" class="flex flex-col gap-1">
                        <div class="flex text-caption">
                            <span class="me-auto">{{ tr(s.name) }}</span>
                            <span class="tabular">{{ t('ui.memberships.used_of', { used: s.used, of: s.allowance }) }}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-pill bg-surface-muted" role="progressbar" :aria-valuenow="s.used" aria-valuemin="0" :aria-valuemax="s.allowance">
                            <div class="h-full rounded-pill bg-accent" :style="{ width: `${used(s)}%` }"></div>
                        </div>
                    </div>
                </section>

                <section v-if="can.pause_cancel && (detail.status === 'active' || detail.status === 'paused')" class="flex flex-col gap-3 rounded-card border border-border p-4">
                    <h4 class="text-label font-medium">{{ t('ui.memberships.manage') }}</h4>
                    <div v-if="detail.status === 'active' && !detail.cancelling && detail.pauses_left > 0" class="flex items-end gap-2">
                        <SbInput v-model="pauseDays" inputmode="numeric" :label="t('ui.memberships.pause_days', { max: detail.max_pause_days })" ltr />
                        <SbButton variant="secondary" :loading="busy" @click="act('pause', { days: Number(pauseDays) })">{{ t('ui.memberships.pause') }}</SbButton>
                    </div>
                    <SbButton v-if="detail.status === 'paused'" variant="secondary" :loading="busy" @click="act('resume')">{{ t('ui.memberships.resume') }}</SbButton>
                    <div class="flex flex-wrap gap-2">
                        <SbButton v-if="!detail.cancelling" variant="secondary" :loading="busy" @click="act('cancel', { at_period_end: true })">{{ t('ui.memberships.cancel_end') }}</SbButton>
                        <SbButton variant="danger" :loading="busy" @click="act('cancel', { at_period_end: false })">{{ t('ui.memberships.cancel_now') }}</SbButton>
                    </div>
                </section>
                <SbButton v-if="can.sell && detail.status !== 'cancelled' && detail.status !== 'expired' && !detail.cancelling" :loading="busy" @click="renew">{{ t('ui.memberships.renew_pos') }}</SbButton>

                <section class="flex flex-col gap-2">
                    <h4 class="text-label font-medium">{{ t('ui.memberships.timeline') }}</h4>
                    <p v-if="detail.timeline.length === 0" class="text-caption text-text-secondary">{{ t('ui.memberships.no_usage') }}</p>
                    <ol v-else class="flex flex-col gap-3 border-s-2 border-border ps-4">
                        <li v-for="u in detail.timeline" :key="u.id" class="flex flex-col">
                            <span class="text-label" :class="u.reversed ? 'line-through text-text-secondary' : ''">{{ tr(u.service) }}</span>
                            <span class="text-caption text-text-secondary">
                                {{ u.type === 'use' ? t('ui.memberships.used') : t('ui.memberships.given_back') }} · {{ fmtAt(u.at) }}
                            </span>
                        </li>
                    </ol>
                </section>

                <section v-if="detail.charges.length > 0" class="flex flex-col gap-2">
                    <h4 class="text-label font-medium">{{ t('ui.memberships.charges') }}</h4>
                    <ul class="flex flex-col divide-y divide-border rounded-card border border-border">
                        <li v-for="(c, i) in detail.charges" :key="i" class="flex items-center gap-3 p-3 text-caption">
                            <span class="me-auto">{{ t(`ui.memberships.charge.${c.kind}`) }} · {{ fmtDay(c.period_start) }}</span>
                            <SbBadge :tone="c.status === 'paid' ? 'success' : c.status === 'failed' ? 'error' : 'warning'">{{ t(`ui.memberships.charge_status.${c.status}`) }}</SbBadge>
                        </li>
                    </ul>
                </section>
            </div>
        </SbDrawer>

        <SbModal v-model:open="sellOpen" :title="t('ui.memberships.sell')" size="sm">
            <form class="flex flex-col gap-3" @submit.prevent="startSale({ plan: sell.plan, branch: sell.branch, customer: sell.customer })">
                <SbSelect
                    v-model="sell.plan"
                    :label="t('ui.memberships.plan')"
                    :options="plans.filter((p) => p.is_active).map((p) => ({ value: p.id, label: `${tr(p.name)} · ${p.price.formatted}` }))"
                />
                <SbSelect v-if="branches.length > 1" v-model="sell.branch" :label="t('ui.memberships.branch')" :options="branches.map((b) => ({ value: b.public_id, label: tr(b.name) }))" />
                <SbInput v-model="customerQuery" type="search" inputmode="search" :label="t('ui.memberships.customer')" :placeholder="t('ui.memberships.customer_search')" />
                <ul v-if="hits.length > 0" class="flex max-h-48 flex-col overflow-y-auto rounded-input border border-border">
                    <li v-for="h in hits" :key="h.id">
                        <button
                            type="button"
                            class="flex w-full items-center gap-2 p-2 text-start hover:bg-surface-muted"
                            :class="sell.customer === h.id ? 'bg-accent-soft' : ''"
                            :aria-pressed="sell.customer === h.id"
                            @click="sell.customer = h.id"
                        >
                            <span class="me-auto text-label">{{ h.name }}</span>
                            <span class="text-caption text-text-secondary" dir="ltr">{{ h.phone }}</span>
                        </button>
                    </li>
                </ul>
                <p class="text-caption text-text-secondary">{{ t('ui.memberships.sell_hint') }}</p>
                <p v-if="sellError" class="text-caption text-error" role="alert">{{ sellError }}</p>
                <SbButton type="submit" :loading="busy" :disabled="!sell.plan || !sell.customer">{{ t('ui.memberships.to_checkout') }}</SbButton>
            </form>
        </SbModal>
    </AppLayout>
</template>
