<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Package, Plus } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { PERIODS, type Addon, type Plan } from '@/Components/Billing/types';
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
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useConsoleUrl } from '@/Composables/useConsoleUrl';

const cu = useConsoleUrl();
/**
 * Super Admin → Plans and add-ons (ADR-019). Prices per billing period in major units here, sent
 * as minor units. Running subscriptions keep their price until they change plan; feature and limit
 * edits re-compute every salon on the plan.
 */
const props = defineProps<{ plans: Plan[]; addons: Addon[]; featureKeys: string[]; limitKeys: string[] }>();
const { t } = useI18n();
const tr = useTr();
const toast = useToast();
const major = (minor: number | undefined | null): string => (minor === undefined || minor === null ? '' : (minor / 100).toString());
const minor = (s: string): number | null => (s.trim() === '' ? null : Math.round((parseFloat(s) || 0) * 100));
const periodLabel = (m: number): string => t('ui.billing.period_n', { n: m });

const kind = ref<'plan' | 'addon'>('plan');
const editing = ref<string | null>(null);
const open = ref(false);
const busy = ref(false);
const blank = () => ({
    code: '', name_en: '', name_ar: '', description_en: '', description_ar: '', currency: 'QAR', feature: props.featureKeys[0] ?? '',
    prices: Object.fromEntries(PERIODS.map((m) => [String(m), ''])) as Record<string, string>,
    limits: Object.fromEntries(props.limitKeys.map((k) => [k, ''])) as Record<string, string>,
    features: [] as string[], trial_days: '14', is_public: true, is_active: true, sort_order: '0',
});
const form = ref(blank());
function editPlan(p: Plan | null): void {
    kind.value = 'plan';
    editing.value = p?.id ?? null;
    form.value = blank();
    if (p) {
        Object.assign(form.value, { code: p.code, name_en: p.name?.en ?? '', name_ar: p.name?.ar ?? '', description_en: p.description?.en ?? '', description_ar: p.description?.ar ?? '',
            currency: p.currency, features: [...p.features], trial_days: String(p.trial_days), is_public: p.is_public, is_active: p.is_active, sort_order: String(p.sort_order) });
        p.prices.forEach((x) => (form.value.prices[String(x.months)] = major(x.price?.amount)));
        props.limitKeys.forEach((k) => (form.value.limits[k] = p.limits[k] === null || p.limits[k] === undefined ? '' : String(p.limits[k])));
    }
    open.value = true;
}
function editAddon(a: Addon | null): void {
    kind.value = 'addon';
    editing.value = a?.id ?? null;
    form.value = blank();
    if (a) {
        Object.assign(form.value, { code: a.code, name_en: a.name?.en ?? '', name_ar: a.name?.ar ?? '', currency: a.currency, feature: a.feature, is_active: a.is_active });
        a.prices.forEach((x) => (form.value.prices[String(x.months)] = major(x.price?.amount)));
        props.limitKeys.forEach((k) => (form.value.limits[k] = a.limits[k] === undefined ? '' : String(a.limits[k])));
    }
    open.value = true;
}
const toggleFeature = (k: string, on: boolean): void => {
    form.value.features = on ? [...new Set([...form.value.features, k])] : form.value.features.filter((x) => x !== k);
};
async function save(): Promise<void> {
    const f = form.value;
    const prices = Object.fromEntries(Object.entries(f.prices).map(([m, v]) => [m, minor(v)]).filter(([, v]) => v !== null));
    const limits = Object.fromEntries(Object.entries(f.limits).map(([k, v]) => [k, v.trim() === '' ? null : Number(v)]));
    const body = kind.value === 'plan'
        ? { code: f.code, name: { en: f.name_en, ar: f.name_ar }, description: { en: f.description_en, ar: f.description_ar }, currency: f.currency, prices, limits,
            features: f.features, trial_days: Number(f.trial_days), is_public: f.is_public, is_active: f.is_active, sort_order: Number(f.sort_order) }
        : { code: f.code, feature: f.feature, name: { en: f.name_en, ar: f.name_ar }, currency: f.currency, prices, limits, is_active: f.is_active };
    const url = kind.value === 'plan' ? cu('/plans') : cu('/addons');
    busy.value = true;
    const res = editing.value ? await json('PUT', `${url}/${editing.value}`, body) : await json('POST', url, body);
    busy.value = false;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.billing.failed'), 'error');
        return;
    }
    open.value = false;
    toast.push(t('ui.platform.saved'), 'success');
    router.reload();
}
const limitLine = (k: string, v: number | null | undefined): string =>
    v === null || v === undefined ? t('ui.billing.limit_unlimited', { what: t(`ui.billing.limits.${k}`) }) : t('ui.billing.limit_n', { n: v.toLocaleString('en'), what: t(`ui.billing.limits.${k}`) });
</script>

<template>
    <PlatformLayout :title="t('ui.platform.nav.plans')">
        <p class="rounded-card border border-warning/30 bg-warning-soft p-3 text-caption text-warning">{{ t('ui.platform.plans.price_note') }}</p>
        <div class="flex items-center justify-between">
            <h2 class="text-h3">{{ t('ui.platform.plans.plans') }}</h2>
            <SbButton @click="editPlan(null)"><Plus class="h-4 w-4" aria-hidden="true" />{{ t('ui.platform.plans.new_plan') }}</SbButton>
        </div>
        <SbEmptyState v-if="plans.length === 0" :icon="Package" :title="t('ui.platform.plans.empty')" />
        <div class="grid gap-4 md:grid-cols-3">
            <button v-for="p in plans" :key="p.id" type="button" class="flex flex-col gap-2 rounded-card border border-border bg-surface p-4 text-start shadow-sm hover:border-accent" @click="editPlan(p)">
                <span class="flex items-center gap-2">
                    <span class="me-auto text-h4">{{ tr(p.name) }}</span>
                    <SbBadge v-if="!p.is_active" tone="neutral">{{ t('ui.platform.plans.inactive') }}</SbBadge>
                    <SbBadge tone="accent">{{ t('ui.platform.plans.subscribers', { n: p.subscribers ?? 0 }) }}</SbBadge>
                </span>
                <span v-for="x in p.prices" :key="x.months" class="flex justify-between text-caption">
                    <span>{{ periodLabel(x.months) }}</span><span class="tabular" dir="ltr">{{ x.price?.formatted ?? '—' }}</span>
                </span>
                <span class="mt-1 flex flex-col gap-0.5 text-caption text-text-secondary">
                    <span v-for="k in limitKeys" :key="k">{{ limitLine(k, p.limits[k]) }}</span>
                </span>
                <span class="text-caption">{{ t('ui.platform.plans.features_n', { n: p.features.length }) }}</span>
            </button>
        </div>

        <div class="flex items-center justify-between">
            <h2 class="text-h3">{{ t('ui.billing.addons') }}</h2>
            <SbButton variant="secondary" @click="editAddon(null)"><Plus class="h-4 w-4" aria-hidden="true" />{{ t('ui.platform.plans.new_addon') }}</SbButton>
        </div>
        <ul class="divide-y divide-border overflow-hidden rounded-card border border-border bg-surface shadow-sm">
            <li v-for="a in addons" :key="a.id">
                <button type="button" class="flex w-full flex-wrap items-center gap-3 p-4 text-start hover:bg-surface-muted" @click="editAddon(a)">
                    <span class="me-auto text-label">{{ tr(a.name) }}</span>
                    <span class="text-caption text-text-secondary">{{ t(`ui.platform.features.${a.feature}`) }}</span>
                    <span class="text-caption tabular" dir="ltr">{{ a.prices.find((x) => x.months === 1)?.price?.formatted ?? '—' }}</span>
                    <SbBadge v-if="!a.is_active" tone="neutral">{{ t('ui.platform.plans.inactive') }}</SbBadge>
                </button>
            </li>
        </ul>

        <SbDrawer v-model:open="open" :title="kind === 'plan' ? t('ui.platform.plans.edit_plan') : t('ui.platform.plans.edit_addon')" size="lg">
            <form class="flex flex-col gap-4" @submit.prevent="save">
                <div class="grid gap-3 sm:grid-cols-3">
                    <SbInput v-model="form.code" :label="t('ui.platform.plans.code')" :disabled="!!editing" ltr required />
                    <SbInput v-model="form.name_en" :label="t('ui.platform.plans.name_en')" required />
                    <SbInput v-model="form.name_ar" :label="t('ui.platform.plans.name_ar')" required />
                </div>
                <div v-if="kind === 'plan'" class="grid gap-3 sm:grid-cols-2">
                    <SbInput v-model="form.description_en" :label="t('ui.platform.plans.description_en')" />
                    <SbInput v-model="form.description_ar" :label="t('ui.platform.plans.description_ar')" />
                </div>
                <SbSelect v-if="kind === 'addon'" v-model="form.feature" :label="t('ui.platform.plans.feature')" :options="featureKeys.map((k) => ({ value: k, label: t(`ui.platform.features.${k}`) }))" />
                <fieldset class="flex flex-col gap-2">
                    <legend class="text-label">{{ t('ui.platform.plans.prices', { currency: form.currency }) }}</legend>
                    <div class="grid gap-3 sm:grid-cols-4">
                        <SbInput v-for="m in PERIODS" :key="m" v-model="form.prices[String(m)]" inputmode="decimal" :label="periodLabel(m)" ltr />
                    </div>
                </fieldset>
                <fieldset class="flex flex-col gap-2">
                    <legend class="text-label">{{ kind === 'plan' ? t('ui.platform.plans.limits') : t('ui.platform.plans.addon_limits') }}</legend>
                    <p class="text-caption text-text-secondary">{{ kind === 'plan' ? t('ui.platform.plans.limits_hint') : t('ui.platform.plans.addon_limits_hint') }}</p>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <SbInput v-for="k in limitKeys" :key="k" v-model="form.limits[k]" inputmode="numeric" :label="t(`ui.billing.limits.${k}`)" ltr />
                    </div>
                </fieldset>
                <fieldset v-if="kind === 'plan'" class="flex flex-col gap-2">
                    <legend class="text-label">{{ t('ui.platform.plans.features') }}</legend>
                    <div class="grid gap-2 sm:grid-cols-3">
                        <SbCheckbox v-for="k in featureKeys" :key="k" :model-value="form.features.includes(k)" :label="t(`ui.platform.features.${k}`)" @update:model-value="(v) => toggleFeature(k, !!v)" />
                    </div>
                </fieldset>
                <div v-if="kind === 'plan'" class="grid gap-3 sm:grid-cols-3">
                    <SbInput v-model="form.trial_days" inputmode="numeric" :label="t('ui.platform.plans.trial_days')" ltr />
                    <SbInput v-model="form.sort_order" inputmode="numeric" :label="t('ui.platform.plans.sort')" ltr />
                    <SbCheckbox v-model="form.is_public" :label="t('ui.platform.plans.public')" />
                </div>
                <SbCheckbox v-model="form.is_active" :label="t('ui.platform.plans.active')" />
                <SbButton type="submit" :loading="busy">{{ t('ui.common.save') }}</SbButton>
            </form>
        </SbDrawer>
    </PlatformLayout>
</template>
