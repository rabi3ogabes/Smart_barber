<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { BadgePercent, Plus } from 'lucide-vue-next';
import { ref } from 'vue';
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
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useConsoleUrl } from '@/Composables/useConsoleUrl';

const cu = useConsoleUrl();
/** Super Admin → Coupons (ADR-019). Issued coupons can only be switched on or off. */
interface Coupon { id: string; code: string; calc: 'percent' | 'fixed'; value: number; currency: string | null; duration: string; duration_months: number | null; max_redemptions: number | null; plan_codes: string[] | null; expires_at: string | null; is_active: boolean; redemptions: number }
defineProps<{ coupons: Coupon[]; planCodes: string[] }>();
const { t, locale } = useI18n();
const toast = useToast();
const value = (c: Coupon): string => (c.calc === 'percent' ? `${c.value / 100}%` : `${c.currency ?? ''} ${(c.value / 100).toFixed(2)}`);
const durationLine = (c: Coupon): string => (c.duration === 'repeating' ? t('ui.platform.coupons.repeating_n', { n: c.duration_months ?? 0 }) : t(`ui.platform.coupons.${c.duration}`));
const day = (iso: string | null): string => (iso ? new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'medium' }).format(new Date(iso)) : '');
const open = ref(false);
const busy = ref(false);
const blank = () => ({ code: '', calc: 'percent', value: '', currency: 'QAR', duration: 'once', duration_months: '3', max_redemptions: '', plan_codes: [] as string[], expires_at: '' });
const form = ref(blank());
async function create(): Promise<void> {
    const f = form.value;
    busy.value = true;
    const res = await json('POST', cu('/coupons'), {
        code: f.code, calc: f.calc, value: Math.round((parseFloat(f.value) || 0) * 100), currency: f.calc === 'fixed' ? f.currency : null,
        duration: f.duration, duration_months: f.duration === 'repeating' ? Number(f.duration_months) : null,
        max_redemptions: f.max_redemptions ? Number(f.max_redemptions) : null, plan_codes: f.plan_codes, expires_at: f.expires_at || null,
    });
    busy.value = false;
    if (!res.ok) return void toast.push(res.message ?? t('ui.billing.failed'), 'error');
    open.value = false;
    form.value = blank();
    toast.push(t('ui.platform.saved'), 'success');
    router.reload();
}
async function toggle(c: Coupon): Promise<void> {
    const res = await json('PUT', cu(`/coupons/${c.id}`), { is_active: !c.is_active });
    if (!res.ok) return void toast.push(res.message ?? t('ui.billing.failed'), 'error');
    router.reload();
}
const togglePlan = (code: string, on: boolean): void => {
    form.value.plan_codes = on ? [...new Set([...form.value.plan_codes, code])] : form.value.plan_codes.filter((x) => x !== code);
};
</script>

<template>
    <PlatformLayout :title="t('ui.platform.nav.coupons')">
        <div><SbButton @click="open = true"><Plus class="h-4 w-4" aria-hidden="true" />{{ t('ui.platform.coupons.new') }}</SbButton></div>
        <section class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
            <SbEmptyState v-if="coupons.length === 0" :icon="BadgePercent" :title="t('ui.platform.coupons.empty')" />
            <ul v-else class="divide-y divide-border">
                <li v-for="c in coupons" :key="c.id" class="flex flex-wrap items-center gap-3 p-4">
                    <span class="me-auto text-label tabular" dir="ltr">{{ c.code }}</span>
                    <span class="text-label tabular" dir="ltr">{{ value(c) }}</span>
                    <span class="text-caption text-text-secondary">{{ durationLine(c) }}</span>
                    <span class="text-caption text-text-secondary">{{ t('ui.platform.coupons.used', { n: c.redemptions, max: c.max_redemptions ?? '∞' }) }}</span>
                    <span v-if="c.expires_at" class="text-caption text-text-secondary">{{ t('ui.platform.coupons.expires', { date: day(c.expires_at) }) }}</span>
                    <SbBadge :tone="c.is_active ? 'success' : 'neutral'">{{ c.is_active ? t('ui.platform.plans.active') : t('ui.platform.plans.inactive') }}</SbBadge>
                    <SbButton size="sm" variant="ghost" @click="toggle(c)">{{ c.is_active ? t('ui.platform.coupons.disable') : t('ui.platform.coupons.enable') }}</SbButton>
                </li>
            </ul>
        </section>
        <SbDrawer v-model:open="open" :title="t('ui.platform.coupons.new')" size="md">
            <form class="flex flex-col gap-4" @submit.prevent="create">
                <SbInput v-model="form.code" :label="t('ui.platform.coupons.code')" ltr required />
                <div class="grid grid-cols-2 gap-3">
                    <SbSelect v-model="form.calc" :label="t('ui.platform.coupons.calc')" :options="[{ value: 'percent', label: t('ui.platform.coupons.percent') }, { value: 'fixed', label: t('ui.platform.coupons.fixed') }]" />
                    <SbInput v-model="form.value" inputmode="decimal" :label="form.calc === 'percent' ? t('ui.platform.coupons.percent_value') : t('ui.platform.coupons.fixed_value', { currency: form.currency })" ltr required />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <SbSelect v-model="form.duration" :label="t('ui.platform.coupons.duration')" :options="['once', 'repeating', 'forever'].map((d) => ({ value: d, label: t(`ui.platform.coupons.${d}`) }))" />
                    <SbInput v-if="form.duration === 'repeating'" v-model="form.duration_months" inputmode="numeric" :label="t('ui.platform.coupons.months')" ltr />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <SbInput v-model="form.max_redemptions" inputmode="numeric" :label="t('ui.platform.coupons.max')" ltr />
                    <SbInput v-model="form.expires_at" type="date" :label="t('ui.platform.coupons.expires_at')" ltr />
                </div>
                <fieldset class="flex flex-col gap-2">
                    <legend class="text-label">{{ t('ui.platform.coupons.plans') }}</legend>
                    <SbCheckbox v-for="code in planCodes" :key="code" :model-value="form.plan_codes.includes(code)" :label="code" @update:model-value="(v) => togglePlan(code, !!v)" />
                </fieldset>
                <SbButton type="submit" :loading="busy">{{ t('ui.common.save') }}</SbButton>
            </form>
        </SbDrawer>
    </PlatformLayout>
</template>
