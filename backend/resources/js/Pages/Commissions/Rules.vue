<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbCheckbox from '@/Components/Ui/SbCheckbox.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import { json } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

/**
 * Commission rules (ADR-018). The most specific rule wins: barber + item, barber + category,
 * barber, item, category, salon default. Percent or a fixed amount per unit, optional monthly tiers,
 * effective dates.
 */
type L = Record<string, string> | null;
type TargetType = 'service' | 'product' | 'service_category' | 'product_category';
interface Rule {
    id: string;
    level: number;
    barber: { id: string | null; name: L } | null;
    applies_to: 'service' | 'product';
    target_type: TargetType | null;
    target: { id: string; name: L } | null;
    calc: 'percent' | 'fixed';
    value: number;
    tiers: { from_amount: number; value: number }[];
    effective_from: string;
    effective_to: string | null;
    is_active: boolean;
}
const props = defineProps<{
    rules: Rule[];
    barbers: { id: string; name: L }[];
    targets: Record<TargetType, { id: string; name: L }[]>;
    currency: string;
    tipsShareBp: number;
}>();
const { t } = useI18n();
const tr = useTr();
const toast = useToast();
const rules = ref<Rule[]>([...props.rules]);
const sorted = computed(() => [...rules.value].sort((a, b) => a.applies_to.localeCompare(b.applies_to) || a.level - b.level));

const fmtValue = (calc: string, v: number): string =>
    calc === 'percent'
        ? `${(v / 100).toLocaleString('en', { maximumFractionDigits: 2 })}%`
        : new Intl.NumberFormat('en-QA', { style: 'currency', currency: props.currency }).format(v / 100);
const levelLine = (n: number): string => `${n}. ${t(`ui.commission_rules.level.${n}`)}`;
const dates = (r: Rule): string => `${r.effective_from} – ${r.effective_to ?? '…'}`;
const scope = (r: Rule): string => {
    const who = r.barber ? tr(r.barber.name) : t('ui.commission_rules.everyone');
    const what = r.target ? tr(r.target.name) : t(`ui.commission_rules.all_${r.applies_to}s`);
    return `${who} · ${what}`;
};

const open = ref(false);
const editing = ref<string | null>(null);
const busy = ref(false);
const blank = () => ({
    barber: '',
    applies_to: 'service' as 'service' | 'product',
    target_type: '' as TargetType | '',
    target: '',
    calc: 'percent' as 'percent' | 'fixed',
    value: '',
    tiers: [] as { from: string; value: string }[],
    effective_from: new Date().toISOString().slice(0, 10),
    effective_to: '',
    is_active: true,
});
const form = ref(blank());
const targetTypes = computed(
    () => (form.value.applies_to === 'service' ? ['service', 'service_category'] : ['product', 'product_category']) as TargetType[],
);
const toInput = (v: number): string => (v / 100).toString();
const edit = (r: Rule | null): void => {
    editing.value = r?.id ?? null;
    form.value = r
        ? {
              barber: r.barber?.id ?? '',
              applies_to: r.applies_to,
              target_type: r.target_type ?? '',
              target: r.target?.id ?? '',
              calc: r.calc,
              value: toInput(r.value),
              tiers: r.tiers.map((x) => ({ from: (x.from_amount / 100).toString(), value: toInput(x.value) })),
              effective_from: r.effective_from,
              effective_to: r.effective_to ?? '',
              is_active: r.is_active,
          }
        : blank();
    open.value = true;
};
async function save(): Promise<void> {
    const f = form.value;
    const minor = (s: string): number => Math.round((parseFloat(s) || 0) * 100); // percent → basis points; amount → minor units
    busy.value = true;
    const body = {
        barber: f.barber || null,
        applies_to: f.applies_to,
        target_type: f.target_type || null,
        target: f.target_type ? f.target : null,
        calc: f.calc,
        value: minor(f.value),
        tiers: f.tiers.filter((x) => x.from !== '').map((x) => ({ from_amount: minor(x.from), value: minor(x.value) })),
        effective_from: f.effective_from,
        effective_to: f.effective_to || null,
        is_active: f.is_active,
    };
    const res = editing.value
        ? await json<Rule>('PUT', `/commissions/rules/${editing.value}`, body)
        : await json<Rule>('POST', '/commissions/rules', body);
    busy.value = false;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.commissions.failed'), 'error');
        return;
    }
    rules.value = [...rules.value.filter((r) => r.id !== res.data.id), res.data];
    open.value = false;
    toast.push(t('ui.commission_rules.saved'), 'success');
}

const tips = ref(String(props.tipsShareBp / 100));
async function saveTips(): Promise<void> {
    const res = await json('PUT', '/commissions/tips-share', { tips_share_bp: Math.round((parseFloat(tips.value) || 0) * 100) });
    toast.push(res.ok ? t('ui.commission_rules.saved') : (res.message ?? t('ui.commissions.failed')), res.ok ? 'success' : 'error');
}
</script>

<template>
    <AppLayout :title="t('ui.commissions.rules')">
        <div class="mx-auto flex max-w-5xl flex-col gap-5">
            <header class="flex flex-wrap items-end gap-3">
                <div class="me-auto">
                    <Link href="/commissions" class="text-label text-accent hover:underline">{{ t('nav.commissions') }}</Link>
                    <h2 class="mt-1 text-h2">{{ t('ui.commissions.rules') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.commission_rules.subtitle') }}</p>
                </div>
                <SbButton @click="edit(null)"><Plus class="h-4 w-4" aria-hidden="true" />{{ t('ui.commission_rules.new') }}</SbButton>
            </header>

            <section class="rounded-card border border-border bg-surface p-4 shadow-sm">
                <h3 class="text-h4">{{ t('ui.commission_rules.precedence_title') }}</h3>
                <ol class="mt-2 grid gap-1 text-body text-text-secondary sm:grid-cols-2">
                    <li v-for="n in 6" :key="n">{{ levelLine(n) }}</li>
                </ol>
            </section>

            <section class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
                <SbEmptyState
                    v-if="sorted.length === 0"
                    :icon="Plus"
                    :title="t('ui.commission_rules.empty')"
                    :description="t('ui.commission_rules.empty_hint')"
                />
                <ul v-else class="divide-y divide-border">
                    <li v-for="r in sorted" :key="r.id">
                        <button
                            type="button"
                            class="flex w-full flex-wrap items-center gap-3 p-4 text-start hover:bg-surface-muted"
                            @click="edit(r)"
                        >
                            <SbBadge tone="neutral">{{ t('ui.commission_rules.level_n', { n: r.level }) }}</SbBadge>
                            <span class="min-w-0 flex-1">
                                <span class="block text-label">{{ scope(r) }}</span>
                                <span class="block text-caption text-text-secondary tabular" dir="ltr">
                                    {{ dates(r)
                                    }}<template v-if="r.tiers.length">
                                        · {{ t('ui.commission_rules.tiers_n', { n: r.tiers.length }) }}</template>
                                </span>
                            </span>
                            <SbBadge v-if="!r.is_active" tone="neutral">{{ t('ui.commission_rules.inactive') }}</SbBadge>
                            <span class="text-label tabular" dir="ltr">{{ fmtValue(r.calc, r.value) }}{{ r.calc === 'fixed' ? ` / ${t('ui.commission_rules.unit')}` : '' }}</span>
                        </button>
                    </li>
                </ul>
            </section>

            <form
                class="flex flex-wrap items-end gap-3 rounded-card border border-border bg-surface p-4 shadow-sm"
                @submit.prevent="saveTips"
            >
                <div class="min-w-48">
                    <SbInput v-model="tips" inputmode="decimal" :label="t('ui.commission_rules.tips_share')" ltr />
                </div>
                <p class="flex-1 text-caption text-text-secondary">{{ t('ui.commission_rules.tips_hint') }}</p>
                <SbButton type="submit" variant="secondary">{{ t('ui.common.save') }}</SbButton>
            </form>
        </div>

        <SbDrawer v-model:open="open" :title="editing ? t('ui.commission_rules.edit') : t('ui.commission_rules.new')" size="md">
            <form class="flex flex-col gap-4" @submit.prevent="save">
                <SbSelect
                    v-model="form.barber"
                    :label="t('ui.analytics.barber')"
                    :options="[
                        { value: '', label: t('ui.commission_rules.everyone') },
                        ...barbers.map((b) => ({ value: b.id, label: tr(b.name) })),
                    ]"
                />
                <SbSelect
                    v-model="form.applies_to"
                    :label="t('ui.commission_rules.applies_to')"
                    :options="[
                        { value: 'service', label: t('ui.commission_rules.services') },
                        { value: 'product', label: t('ui.commission_rules.products') },
                    ]"
                    @update:model-value="() => ((form.target_type = ''), (form.target = ''))"
                />
                <SbSelect
                    v-model="form.target_type"
                    :label="t('ui.commission_rules.target')"
                    :options="[
                        { value: '', label: t(`ui.commission_rules.all_${form.applies_to}s`) },
                        ...targetTypes.map((x) => ({ value: x, label: t(`ui.commission_rules.targets.${x}`) })),
                    ]"
                />
                <SbSelect
                    v-if="form.target_type"
                    v-model="form.target"
                    :label="t(`ui.commission_rules.targets.${form.target_type}`)"
                    :options="targets[form.target_type].map((x) => ({ value: x.id, label: tr(x.name) }))"
                />
                <div class="grid grid-cols-2 gap-3">
                    <SbSelect
                        v-model="form.calc"
                        :label="t('ui.commission_rules.calc')"
                        :options="[
                            { value: 'percent', label: t('ui.commission_rules.percent') },
                            { value: 'fixed', label: t('ui.commission_rules.fixed', { currency }) },
                        ]"
                    />
                    <SbInput
                        v-model="form.value"
                        inputmode="decimal"
                        :label="
                            form.calc === 'percent'
                                ? t('ui.commission_rules.percent_value')
                                : t('ui.commission_rules.fixed_value', { currency })
                        "
                        required
                        ltr
                    />
                </div>
                <fieldset class="flex flex-col gap-2">
                    <legend class="text-label">{{ t('ui.commission_rules.tiers') }}</legend>
                    <p class="text-caption text-text-secondary">{{ t('ui.commission_rules.tiers_hint', { currency }) }}</p>
                    <div v-for="(tier, i) in form.tiers" :key="i" class="grid grid-cols-[1fr_1fr_auto] items-end gap-2">
                        <SbInput v-model="tier.from" inputmode="decimal" :label="t('ui.commission_rules.tier_from', { currency })" ltr />
                        <SbInput
                            v-model="tier.value"
                            inputmode="decimal"
                            :label="
                                form.calc === 'percent'
                                    ? t('ui.commission_rules.percent_value')
                                    : t('ui.commission_rules.fixed_value', { currency })
                            "
                            ltr
                        />
                        <SbButton variant="ghost" :aria-label="t('ui.commission_rules.remove_tier')" @click="form.tiers.splice(i, 1)">
                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                        </SbButton>
                    </div>
                    <SbButton size="sm" variant="secondary" class="self-start" @click="form.tiers.push({ from: '', value: '' })">
                        <Plus class="h-4 w-4" aria-hidden="true" />{{ t('ui.commission_rules.add_tier') }}
                    </SbButton>
                </fieldset>
                <div class="grid grid-cols-2 gap-3">
                    <SbInput v-model="form.effective_from" type="date" :label="t('ui.commission_rules.from')" required ltr />
                    <SbInput v-model="form.effective_to" type="date" :label="t('ui.commission_rules.to')" ltr />
                </div>
                <SbCheckbox v-model="form.is_active" :label="t('ui.commission_rules.active')" />
                <SbButton type="submit" :loading="busy">{{ t('ui.common.save') }}</SbButton>
            </form>
        </SbDrawer>
    </AppLayout>
</template>
