<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Gift, Plus, Search, Stamp } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { MoneyDto } from '@/Components/Catalog/types';
import { currencyScale } from '@/Components/Pos/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbCheckbox from '@/Components/Ui/SbCheckbox.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbErrorState from '@/Components/Ui/SbErrorState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbSkeleton from '@/Components/Ui/SbSkeleton.vue';
import { json, newIdempotencyKey } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

type L = { ar?: string | null; en?: string | null };
interface Program {
    id: string;
    type: 'punch_card' | 'points';
    name: L;
    is_active: boolean;
    starts_at: string | null;
    ends_at: string | null;
    rules: Record<string, number | string | number[] | null>;
    branch_ids: number[];
    locked: boolean;
}
interface AccountRow {
    customer: { id: string; name: string; phone: string } | null;
    program: string | null;
    points: number;
    punches: number;
    rewards_ready: number;
    updated_at: string | null;
}
interface HistoryRow {
    id: number;
    type: 'earn' | 'redeem' | 'expire' | 'adjust' | 'reverse';
    points: number;
    punches: number;
    reason: string | null;
    source: string;
    at: string;
}
interface Summary {
    id: string;
    type: Program['type'];
    name: L;
    points?: number;
    points_value?: MoneyDto;
    punches?: number;
    required?: number;
    rewards?: { id: string; expires_at: string | null }[];
    history: HistoryRow[];
}
const props = defineProps<{
    programs: Program[];
    accounts: { data: AccountRow[]; links: { prev: string | null; next: string | null }; total: number };
    stats: { members: number; points_outstanding: number; rewards_ready: number; redeemed_30d: number };
    services: { id: number; name: L }[];
    addons: { id: number; name: L }[];
    branches: { id: number; name: L }[];
    filters: { q: string };
    currency: string;
    can: { manage: boolean; adjust: boolean };
}>();
const { t, locale } = useI18n();
const tr = useTr();
const toast = useToast();
const scale = currencyScale(props.currency);
const byId = computed(() => Object.fromEntries(props.programs.map((p) => [p.id, p])));
const fmtDate = (iso: string): string =>
    new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(iso));
const fmtNumber = (n: number): string => new Intl.NumberFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB').format(n);
const money = (minor: number): string =>
    new Intl.NumberFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { style: 'currency', currency: props.currency }).format(minor / 10 ** scale);

/** A rule summary in words, from the server's stored rules. */
const describe = (p: Program): string => {
    const r = p.rules;
    if (p.type === 'points') {
        return t('ui.loyalty.points_summary', { earn: r.earn_per_unit, value: money(Number(r.point_value)), min: r.min_redeem });
    }
    const reward =
        r.reward_type === 'discount'
            ? t('ui.loyalty.reward_discount_pct', { pct: Number(r.reward_discount_bp) / 100 })
            : r.reward_type === 'free_addon'
              ? tr(props.addons.find((a) => a.id === r.reward_addon_id)?.name)
              : tr(props.services.find((s) => s.id === r.reward_service_id)?.name);
    return t('ui.loyalty.punch_summary', { count: r.required_count, reward });
};

// ── Program builder ──────────────────────────────────────────────────────────────────────────
const editing = ref<Program | null>(null);
const builder = ref(false);
const form = useForm({
    type: 'punch_card' as Program['type'],
    name: { ar: '', en: '' },
    is_active: true,
    starts_at: '',
    ends_at: '',
    branch_ids: [] as number[],
    rules: {
        required_count: '5',
        eligible_service_ids: [] as number[],
        reward_type: 'free_service',
        reward_service_id: '',
        reward_addon_id: '',
        reward_discount_pct: '',
        min_spend: '',
        expiry_days: '',
        earn_per_unit: '1',
        point_value: '',
        min_redeem: '',
    },
});
const open = (p: Program | null): void => {
    editing.value = p;
    form.clearErrors();
    const r = p?.rules ?? {};
    const str = (v: unknown): string => (v === null || v === undefined ? '' : String(v));
    form.defaults({
        type: p?.type ?? 'punch_card',
        name: { ar: p?.name.ar ?? '', en: p?.name.en ?? '' },
        is_active: p?.is_active ?? true,
        starts_at: p?.starts_at ?? '',
        ends_at: p?.ends_at ?? '',
        branch_ids: [...(p?.branch_ids ?? [])],
        rules: {
            required_count: str(r.required_count ?? 5),
            eligible_service_ids: [...((r.eligible_service_ids as number[] | undefined) ?? [])],
            reward_type: str(r.reward_type ?? 'free_service'),
            reward_service_id: str(r.reward_service_id),
            reward_addon_id: str(r.reward_addon_id),
            reward_discount_pct: r.reward_discount_bp ? String(Number(r.reward_discount_bp) / 100) : '',
            min_spend: r.min_spend_amount ? (Number(r.min_spend_amount) / 10 ** scale).toFixed(scale) : '',
            expiry_days: str(r.expiry_days),
            earn_per_unit: str(r.earn_per_unit ?? 1),
            point_value: r.point_value ? (Number(r.point_value) / 10 ** scale).toFixed(scale) : '',
            min_redeem: str(r.min_redeem),
        },
    });
    form.reset();
    builder.value = true;
};
const toggle = (list: number[], id: number): void => {
    const i = list.indexOf(id);
    if (i >= 0) list.splice(i, 1);
    else list.push(id);
};
const save = (): void => {
    form.transform((d) => {
        const r = d.rules;
        const num = (v: string): number | null => (v === '' ? null : Number(v));
        const rules =
            d.type === 'points'
                ? { earn_per_unit: num(r.earn_per_unit), point_value: r.point_value || '0', min_redeem: num(r.min_redeem), expiry_days: num(r.expiry_days) }
                : {
                      required_count: num(r.required_count),
                      eligible_service_ids: r.eligible_service_ids,
                      reward_type: r.reward_type,
                      reward_service_id: r.reward_type === 'free_service' ? num(r.reward_service_id) : null,
                      reward_addon_id: r.reward_type === 'free_addon' ? num(r.reward_addon_id) : null,
                      reward_discount_bp: r.reward_type === 'discount' ? Math.round(Number(r.reward_discount_pct || 0) * 100) : 0,
                      min_spend: r.min_spend || '0',
                      expiry_days: num(r.expiry_days),
                  };
        return { ...d, starts_at: d.starts_at || null, ends_at: d.ends_at || null, rules };
    });
    const opts = { preserveScroll: true, onSuccess: () => (builder.value = false) };
    if (editing.value) form.put(`/loyalty/programs/${editing.value.id}`, opts);
    else form.post('/loyalty/programs', opts);
};

// ── Members ─────────────────────────────────────────────────────────────────────────────────
const q = ref(props.filters.q);
const search = (): void => router.get('/loyalty', { q: q.value || undefined }, { preserveState: true, preserveScroll: true, replace: true });

const member = ref<{ customer: { id: string; name: string }; programs: Summary[] } | null>(null);
const memberOpen = ref(false);
const memberState = ref<'loading' | 'error' | 'ready'>('loading');
const memberId = ref<string | null>(null);
const loadMember = async (id: string): Promise<void> => {
    memberId.value = id;
    memberOpen.value = true;
    memberState.value = 'loading';
    const res = await json<{ customer: { id: string; name: string }; programs: Summary[] }>('GET', `/loyalty/customers/${id}`);
    if (!res.ok) {
        memberState.value = 'error';
        return;
    }
    member.value = res.data;
    memberState.value = 'ready';
};

const adjust = ref({ program: '', amount: '', reason: '' });
const adjustErrors = ref<Record<string, string[]>>({});
const adjusting = ref(false);
const adjustProgram = computed(() => byId.value[adjust.value.program]);
const sendAdjust = async (): Promise<void> => {
    if (!memberId.value || !adjustProgram.value) return;
    adjusting.value = true;
    const amount = Number(adjust.value.amount);
    const body = { program: adjust.value.program, reason: adjust.value.reason, [adjustProgram.value.type === 'points' ? 'points' : 'punches']: amount };
    const res = await json('POST', `/loyalty/customers/${memberId.value}/adjust`, body, { 'Idempotency-Key': newIdempotencyKey() });
    adjusting.value = false;
    if (!res.ok) {
        adjustErrors.value = res.errors ?? {};
        toast.push(t('ui.loyalty.adjust_failed'), 'error', Object.values(res.errors ?? {})[0]?.[0] ?? res.message);
        return;
    }
    adjustErrors.value = {};
    adjust.value = { program: adjust.value.program, amount: '', reason: '' };
    toast.push(t('ui.loyalty.adjusted'), 'success');
    await loadMember(memberId.value);
    router.reload({ only: ['accounts', 'stats'] });
};
const signed = (n: number): string => (n > 0 ? `+${fmtNumber(n)}` : fmtNumber(n));
const toneFor = (type: HistoryRow['type']): 'success' | 'accent' | 'warning' | 'neutral' | 'error' =>
    ({ earn: 'success', redeem: 'accent', expire: 'warning', adjust: 'neutral', reverse: 'error' })[type] as 'success';
</script>

<template>
    <AppLayout :title="t('nav.loyalty')">
        <div class="mx-auto flex max-w-6xl flex-col gap-6">
            <header class="flex flex-wrap items-end gap-3">
                <div class="me-auto">
                    <h2 class="text-h2">{{ t('nav.loyalty') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.loyalty.subtitle') }}</p>
                </div>
                <SbButton v-if="can.manage" @click="open(null)"><Plus class="h-4 w-4" aria-hidden="true" />{{ t('ui.loyalty.new_program') }}</SbButton>
            </header>

            <section class="grid grid-cols-2 gap-3 lg:grid-cols-4" :aria-label="t('ui.loyalty.stats')">
                <div v-for="s in ['members', 'points_outstanding', 'rewards_ready', 'redeemed_30d'] as const" :key="s" class="rounded-card border border-border bg-surface p-4 shadow-sm">
                    <p class="text-caption text-text-secondary">{{ t(`ui.loyalty.stat.${s}`) }}</p>
                    <p class="mt-1 text-h3 tabular">{{ fmtNumber(stats[s]) }}</p>
                </div>
            </section>

            <section class="flex flex-col gap-3">
                <h3 class="text-h4">{{ t('ui.loyalty.programs') }}</h3>
                <div v-if="programs.length === 0" class="rounded-card border border-border bg-surface shadow-sm">
                    <SbEmptyState :icon="Gift" :title="t('ui.loyalty.empty')" :description="t('ui.loyalty.empty_hint')">
                        <SbButton v-if="can.manage" @click="open(null)">{{ t('ui.loyalty.new_program') }}</SbButton>
                    </SbEmptyState>
                </div>
                <div v-else class="grid gap-3 md:grid-cols-2">
                    <button
                        v-for="p in programs"
                        :key="p.id"
                        type="button"
                        class="flex items-start gap-3 rounded-card border border-border bg-surface p-4 text-start shadow-sm hover:bg-surface-muted disabled:cursor-default"
                        :disabled="!can.manage"
                        @click="open(p)"
                    >
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-pill bg-accent-soft text-accent">
                            <component :is="p.type === 'points' ? Gift : Stamp" class="h-5 w-5" aria-hidden="true" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="text-label font-medium">{{ tr(p.name) }}</span>
                                <SbBadge :tone="p.is_active ? 'success' : 'neutral'">{{ p.is_active ? t('ui.loyalty.active') : t('ui.loyalty.inactive') }}</SbBadge>
                                <SbBadge tone="info">{{ t(`ui.loyalty.type.${p.type}`) }}</SbBadge>
                            </span>
                            <span class="mt-1 block text-caption text-text-secondary">{{ describe(p) }}</span>
                        </span>
                    </button>
                </div>
            </section>

            <section class="flex flex-col gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <h3 class="me-auto text-h4">{{ t('ui.loyalty.members') }}</h3>
                    <form class="flex items-center gap-2" role="search" @submit.prevent="search">
                        <SbInput v-model="q" type="search" inputmode="search" :placeholder="t('ui.loyalty.search')" />
                        <SbButton type="submit" variant="secondary" icon-only :label="t('ui.loyalty.search')"><Search class="h-4 w-4" aria-hidden="true" /></SbButton>
                    </form>
                </div>
                <div class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
                    <SbEmptyState v-if="accounts.data.length === 0" :icon="Stamp" :title="t('ui.loyalty.no_members')" :description="t('ui.loyalty.no_members_hint')" />
                    <ul v-else class="divide-y divide-border">
                        <li v-for="(a, i) in accounts.data" :key="i">
                            <button
                                type="button"
                                class="flex w-full items-center gap-3 p-4 text-start hover:bg-surface-muted"
                                :disabled="!a.customer"
                                @click="a.customer && loadMember(a.customer.id)"
                            >
                                <span class="min-w-0 flex-1">
                                    <span class="block text-label font-medium">{{ a.customer?.name }}</span>
                                    <span class="block text-caption text-text-secondary" dir="ltr">{{ a.customer?.phone }}</span>
                                </span>
                                <span class="hidden text-caption text-text-secondary sm:inline">{{ tr(byId[a.program ?? '']?.name) }}</span>
                                <SbBadge v-if="a.rewards_ready > 0" tone="accent" dot>{{ t('ui.loyalty.reward_ready') }}</SbBadge>
                                <span class="text-label font-semibold tabular">
                                    {{
                                        byId[a.program ?? '']?.type === 'points'
                                            ? t('ui.loyalty.points_n', { n: fmtNumber(a.points) })
                                            : t('ui.loyalty.punches_of', { n: fmtNumber(a.punches), of: byId[a.program ?? '']?.rules.required_count })
                                    }}
                                </span>
                            </button>
                        </li>
                    </ul>
                </div>
                <nav v-if="accounts.links.prev || accounts.links.next" class="flex justify-end gap-2">
                    <SbButton v-if="accounts.links.prev" variant="secondary" :href="accounts.links.prev">{{ t('ui.common.previous') }}</SbButton>
                    <SbButton v-if="accounts.links.next" variant="secondary" :href="accounts.links.next">{{ t('ui.common.next') }}</SbButton>
                </nav>
            </section>
        </div>

        <SbDrawer v-model:open="builder" :title="editing ? t('ui.loyalty.edit_program') : t('ui.loyalty.new_program')" size="md">
            <form class="flex flex-col gap-4" @submit.prevent="save">
                <p v-if="editing?.locked" class="rounded-input bg-warning-soft p-3 text-caption text-warning">{{ t('ui.loyalty.locked_hint') }}</p>
                <SbSelect
                    v-model="form.type"
                    :label="t('ui.loyalty.program_type')"
                    :disabled="!!editing"
                    :options="[
                        { value: 'punch_card', label: t('ui.loyalty.type.punch_card') },
                        { value: 'points', label: t('ui.loyalty.type.points') },
                    ]"
                />
                <SbInput v-model="form.name.ar" :label="t('ui.settings.name_ar')" :error="form.errors['name.ar']" required />
                <SbInput v-model="form.name.en" :label="t('ui.settings.name_en')" :error="form.errors['name.en']" required ltr />

                <template v-if="form.type === 'punch_card'">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <SbInput v-model="form.rules.required_count" inputmode="numeric" :label="t('ui.loyalty.required_count')" :error="form.errors['rules.required_count']" :disabled="editing?.locked" required ltr />
                        <SbInput v-model="form.rules.min_spend" inputmode="decimal" :label="t('ui.loyalty.min_spend', { currency })" :error="form.errors['rules.min_spend']" :disabled="editing?.locked" ltr />
                    </div>
                    <fieldset class="flex flex-col gap-1">
                        <legend class="text-label font-medium">{{ t('ui.loyalty.eligible_services') }}</legend>
                        <p class="text-caption text-text-secondary">{{ t('ui.loyalty.eligible_hint') }}</p>
                        <SbCheckbox
                            v-for="s in services"
                            :key="s.id"
                            :model-value="form.rules.eligible_service_ids.includes(s.id)"
                            :label="tr(s.name)"
                            :disabled="editing?.locked"
                            @update:model-value="toggle(form.rules.eligible_service_ids, s.id)"
                        />
                    </fieldset>
                    <SbSelect
                        v-model="form.rules.reward_type"
                        :label="t('ui.loyalty.reward')"
                        :disabled="editing?.locked"
                        :options="['free_service', 'free_addon', 'discount'].map((v) => ({ value: v, label: t(`ui.loyalty.reward_type.${v}`) }))"
                    />
                    <SbSelect
                        v-if="form.rules.reward_type === 'free_service'"
                        v-model="form.rules.reward_service_id"
                        :label="t('ui.loyalty.reward_service')"
                        :disabled="editing?.locked"
                        :error="form.errors['rules.reward_service_id']"
                        :options="services.map((s) => ({ value: String(s.id), label: tr(s.name) }))"
                    />
                    <SbSelect
                        v-else-if="form.rules.reward_type === 'free_addon'"
                        v-model="form.rules.reward_addon_id"
                        :label="t('ui.loyalty.reward_addon')"
                        :disabled="editing?.locked"
                        :error="form.errors['rules.reward_addon_id']"
                        :options="addons.map((s) => ({ value: String(s.id), label: tr(s.name) }))"
                    />
                    <SbInput v-else v-model="form.rules.reward_discount_pct" inputmode="decimal" :label="t('ui.loyalty.reward_pct')" :disabled="editing?.locked" required ltr />
                    <SbInput v-model="form.rules.expiry_days" inputmode="numeric" :label="t('ui.loyalty.reward_expiry_days')" :hint="t('ui.loyalty.no_expiry_hint')" :disabled="editing?.locked" ltr />
                </template>
                <template v-else>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <SbInput v-model="form.rules.earn_per_unit" inputmode="numeric" :label="t('ui.loyalty.earn_per_unit', { currency })" :disabled="editing?.locked" required ltr />
                        <SbInput v-model="form.rules.point_value" inputmode="decimal" :label="t('ui.loyalty.point_value', { currency })" :error="form.errors['rules.point_value']" :disabled="editing?.locked" required ltr />
                        <SbInput v-model="form.rules.min_redeem" inputmode="numeric" :label="t('ui.loyalty.min_redeem')" :disabled="editing?.locked" required ltr />
                        <SbInput v-model="form.rules.expiry_days" inputmode="numeric" :label="t('ui.loyalty.points_expiry_days')" :hint="t('ui.loyalty.no_expiry_hint')" :disabled="editing?.locked" ltr />
                    </div>
                </template>
                <p v-if="form.errors.rules || form.hasErrors" class="text-caption text-error" role="alert">{{ form.errors.rules ?? Object.values(form.errors)[0] }}</p>

                <div class="grid gap-4 sm:grid-cols-2">
                    <SbInput v-model="form.starts_at" type="date" :label="t('ui.loyalty.starts_at')" :error="form.errors.starts_at" ltr />
                    <SbInput v-model="form.ends_at" type="date" :label="t('ui.loyalty.ends_at')" :error="form.errors.ends_at" ltr />
                </div>
                <fieldset v-if="branches.length > 1" class="flex flex-col gap-1">
                    <legend class="text-label font-medium">{{ t('ui.loyalty.branches') }}</legend>
                    <p class="text-caption text-text-secondary">{{ t('ui.loyalty.branches_hint') }}</p>
                    <SbCheckbox
                        v-for="b in branches"
                        :key="b.id"
                        :model-value="form.branch_ids.includes(b.id)"
                        :label="tr(b.name)"
                        @update:model-value="toggle(form.branch_ids, b.id)"
                    />
                </fieldset>
                <SbCheckbox v-model="form.is_active" :label="t('ui.loyalty.active')" />
                <SbButton type="submit" :loading="form.processing">{{ t('ui.common.save') }}</SbButton>
            </form>
        </SbDrawer>

        <SbDrawer v-model:open="memberOpen" :title="member?.customer.name ?? t('ui.loyalty.member')" size="md">
            <SbSkeleton v-if="memberState === 'loading'" :lines="6" />
            <SbErrorState v-else-if="memberState === 'error'" @retry="memberId && loadMember(memberId)" />
            <div v-else-if="member" class="flex flex-col gap-6">
                <section v-for="p in member.programs" :key="p.id" class="flex flex-col gap-3">
                    <div class="flex items-center gap-2">
                        <h4 class="me-auto text-label font-medium">{{ tr(p.name) }}</h4>
                        <SbBadge v-if="p.rewards && p.rewards.length > 0" tone="accent" dot>{{ t('ui.loyalty.rewards_n', { n: p.rewards.length }) }}</SbBadge>
                    </div>
                    <p class="text-h3 tabular">
                        <template v-if="p.type === 'points'">{{ t('ui.loyalty.points_n', { n: fmtNumber(p.points ?? 0) }) }}</template>
                        <template v-else>{{ t('ui.loyalty.punches_of', { n: fmtNumber(p.punches ?? 0), of: p.required }) }}</template>
                    </p>
                    <p v-if="p.points_value" class="-mt-2 text-caption text-text-secondary">{{ t('ui.loyalty.worth', { amount: p.points_value.formatted }) }}</p>
                    <p v-if="p.history.length === 0" class="text-caption text-text-secondary">{{ t('ui.loyalty.no_history') }}</p>
                    <ol v-else class="flex flex-col divide-y divide-border rounded-card border border-border">
                        <li v-for="h in p.history" :key="h.id" class="flex items-center gap-3 p-3">
                            <SbBadge :tone="toneFor(h.type)">{{ t(`ui.loyalty.tx.${h.type}`) }}</SbBadge>
                            <span class="min-w-0 flex-1 truncate text-caption text-text-secondary">{{ h.reason && h.type === 'adjust' ? h.reason : fmtDate(h.at) }}</span>
                            <span class="text-label font-semibold tabular" dir="ltr">{{ p.type === 'points' ? signed(h.points) : signed(h.punches) }}</span>
                        </li>
                    </ol>
                </section>

                <form v-if="can.adjust && member.programs.length > 0" class="flex flex-col gap-3 rounded-card border border-border p-4" @submit.prevent="sendAdjust">
                    <h4 class="text-label font-medium">{{ t('ui.loyalty.adjust') }}</h4>
                    <SbSelect
                        v-model="adjust.program"
                        :label="t('ui.loyalty.program')"
                        :options="member.programs.map((p) => ({ value: p.id, label: tr(p.name) }))"
                        :error="adjustErrors.program?.[0]"
                    />
                    <SbInput
                        v-model="adjust.amount"
                        inputmode="numeric"
                        :label="adjustProgram?.type === 'points' ? t('ui.loyalty.adjust_points') : t('ui.loyalty.adjust_punches')"
                        :hint="t('ui.loyalty.adjust_hint')"
                        :error="adjustErrors.points?.[0] ?? adjustErrors.punches?.[0]"
                        required
                        ltr
                    />
                    <SbInput v-model="adjust.reason" :label="t('ui.loyalty.reason')" :error="adjustErrors.reason?.[0]" required />
                    <SbButton type="submit" variant="secondary" :loading="adjusting" :disabled="!adjust.program || !adjust.amount">{{ t('ui.loyalty.adjust') }}</SbButton>
                </form>
            </div>
        </SbDrawer>
    </AppLayout>
</template>
