<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { CreditCard, FileText, Receipt, Sparkles } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import UsageMeters from '@/Components/Billing/UsageMeters.vue';
import { PERIODS, statusTone, type Addon, type Invoice, type Meter, type Money, type Plan, type Subscription } from '@/Components/Billing/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbConfirmDialog from '@/Components/Ui/SbConfirmDialog.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import { json, query } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

/**
 * Settings → Billing (ADR-019). The plan, usage against its limits, add-ons and invoices. Owners
 * (canManage) choose or change a plan (with the server's proration preview), add-ons, a coupon,
 * cancel, and pay invoices through the gateway. Every amount comes from the server.
 */
const props = defineProps<{
    subscription: Subscription | null;
    plans: Plan[];
    addons: Addon[];
    meters: Meter[];
    invoices: Invoice[];
    credit: Money;
    canManage: boolean;
    everSubscribed: boolean;
}>();
const { t, locale } = useI18n();
const tr = useTr();
const toast = useToast();
const sub = computed(() => props.subscription);
const live = computed(() => !!sub.value && ['trialing', 'active'].includes(sub.value.status));
const day = (iso: string | null | undefined): string =>
    iso ? new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'medium' }).format(new Date(iso)) : '';
const periodLabel = (m: number): string => t('ui.billing.period_n', { n: m });
const periodOptions = PERIODS.map((m) => ({ value: String(m), label: periodLabel(m) }));
const priceFor = (item: Plan | Addon, months: number): Money | null => item.prices.find((p) => p.months === months)?.price ?? null;
const limitLine = (k: string, v: number | null): string =>
    v === null ? t('ui.billing.limit_unlimited', { what: t(`ui.billing.limits.${k}`) }) : t('ui.billing.limit_n', { n: v.toLocaleString('en'), what: t(`ui.billing.limits.${k}`) });
const reload = (): void => router.reload();
const fail = (message?: string): void => toast.push(message ?? t('ui.billing.failed'), 'error');

// Choose / change plan, with the server's preview.
const open = ref(false);
const choice = ref({ plan: props.subscription?.plan?.id ?? props.plans[0]?.id ?? '', months: String(props.subscription?.period_months ?? 1), coupon: '' });
const preview = ref<{ lines: { description: Record<string, string>; amount: Money }[]; net: Money; period_restarts: boolean; blocked: string[] } | null>(null);
const previewing = ref(false);
const busy = ref(false);
async function loadPreview(): Promise<void> {
    if (!sub.value || !choice.value.plan) return;
    previewing.value = true;
    const res = await json<NonNullable<typeof preview.value>>('GET', `/settings/billing/preview?${query({ plan: choice.value.plan, months: choice.value.months })}`);
    previewing.value = false;
    preview.value = res.ok ? res.data : null;
    if (!res.ok) fail(res.message);
}
watch(() => [choice.value.plan, choice.value.months, open.value], () => { if (open.value && sub.value) void loadPreview(); });
const samePlan = computed(() => sub.value?.plan?.id === choice.value.plan && String(sub.value?.period_months) === choice.value.months);
async function submitPlan(): Promise<void> {
    busy.value = true;
    const body = { plan: choice.value.plan, months: Number(choice.value.months), coupon: choice.value.coupon || null };
    const res = sub.value && live.value ? await json('POST', '/settings/billing/change', body) : await json('POST', '/settings/billing/start', body);
    busy.value = false;
    if (!res.ok) return fail(res.message);
    open.value = false;
    toast.push(t('ui.billing.plan_saved'), 'success');
    reload();
}
const startWith = (plan: Plan): void => {
    choice.value = { plan: plan.id, months: '1', coupon: '' };
    open.value = true;
};

async function act(path: string, body?: unknown, ok = 'ui.billing.saved'): Promise<void> {
    busy.value = true;
    const res = await json('POST', path, body);
    busy.value = false;
    if (!res.ok) return fail(res.message);
    toast.push(t(ok), 'success');
    reload();
}
const confirmCancel = ref(false);
const coupon = ref('');
async function toggleAddon(a: Addon, on: boolean): Promise<void> {
    busy.value = true;
    const res = on ? await json('POST', '/settings/billing/addons', { addon: a.id }) : await json('DELETE', `/settings/billing/addons/${a.id}`);
    busy.value = false;
    if (!res.ok) return fail(res.message);
    toast.push(t('ui.billing.saved'), 'success');
    reload();
}
const hasAddon = (a: Addon): boolean => !!sub.value?.addons.some((x) => x.id === a.id);
async function pay(i: Invoice): Promise<void> {
    busy.value = true;
    const res = await json<{ redirect_url: string }>('POST', `/settings/billing/invoices/${i.id}/pay`);
    busy.value = false;
    if (!res.ok) return fail(res.message);
    window.location.href = res.data.redirect_url;
}
const statusLabel = (s: string): string => t(`ui.billing.status.${s}`);
</script>

<template>
    <AppLayout :title="t('nav.billing')">
        <div class="mx-auto flex max-w-5xl flex-col gap-5">
            <header>
                <h2 class="text-h2">{{ t('nav.billing') }}</h2>
                <p class="mt-1 text-body text-text-secondary">{{ t('ui.billing.subtitle') }}</p>
            </header>

            <!-- Current plan -->
            <section v-if="sub" class="rounded-card border border-border bg-surface p-5 shadow-sm">
                <div class="flex flex-wrap items-start gap-4">
                    <div class="me-auto min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-h3">{{ tr(sub.plan?.name) }}</h3>
                            <SbBadge :tone="statusTone(sub.status)">{{ statusLabel(sub.status) }}</SbBadge>
                        </div>
                        <p class="mt-1 text-body text-text-secondary">
                            <span class="tabular" dir="ltr">{{ sub.recurring.formatted }}</span> · {{ periodLabel(sub.period_months) }}
                        </p>
                        <p class="mt-2 text-label">
                            <template v-if="sub.status === 'trialing'">{{ t('ui.billing.trial_until', { date: day(sub.trial_ends_at) }) }}</template>
                            <template v-else-if="sub.cancel_at_period_end">{{ t('ui.billing.ends_on', { date: day(sub.current_period_end) }) }}</template>
                            <template v-else-if="sub.status === 'cancelled'">{{ t('ui.billing.ended_on', { date: day(sub.cancelled_at) }) }}</template>
                            <template v-else>{{ t('ui.billing.renews_on', { date: day(sub.current_period_end) }) }}</template>
                        </p>
                        <p v-if="sub.coupon" class="mt-1 text-caption text-text-secondary">{{ t('ui.billing.coupon_active', { code: sub.coupon }) }}</p>
                        <p v-if="credit.amount > 0" class="mt-1 text-caption text-success">{{ t('ui.billing.credit', { amount: credit.formatted }) }}</p>
                    </div>
                    <div v-if="canManage" class="flex flex-wrap gap-2">
                        <SbButton v-if="sub.status === 'trialing'" :loading="busy" @click="act('/settings/billing/convert', undefined, 'ui.billing.converted')">
                            <CreditCard class="h-4 w-4" aria-hidden="true" />{{ t('ui.billing.start_paying') }}
                        </SbButton>
                        <SbButton v-if="live || sub.status === 'cancelled'" variant="secondary" @click="open = true">{{ t('ui.billing.change_plan') }}</SbButton>
                        <SbButton v-if="live && !sub.cancel_at_period_end" variant="ghost" @click="confirmCancel = true">{{ t('ui.billing.cancel') }}</SbButton>
                        <SbButton v-if="sub.cancel_at_period_end && live" variant="ghost" :loading="busy" @click="act('/settings/billing/resume')">{{ t('ui.billing.resume') }}</SbButton>
                    </div>
                </div>
                <form v-if="canManage && live && !sub.coupon" class="mt-4 flex flex-wrap items-end gap-2 border-t border-border pt-4" @submit.prevent="act('/settings/billing/coupon', { code: coupon })">
                    <div class="min-w-48"><SbInput v-model="coupon" :label="t('ui.billing.coupon')" ltr /></div>
                    <SbButton type="submit" variant="secondary" :disabled="!coupon" :loading="busy">{{ t('ui.billing.apply') }}</SbButton>
                </form>
            </section>

            <!-- No plan yet -->
            <section v-else class="flex flex-col gap-4">
                <div class="rounded-card border border-border bg-surface p-5 shadow-sm">
                    <h3 class="text-h3">{{ t('ui.billing.choose_title') }}</h3>
                    <p class="mt-1 text-body text-text-secondary">{{ canManage ? t('ui.billing.choose_body') : t('ui.billing.owner_only') }}</p>
                </div>
                <div class="grid gap-4 md:grid-cols-3">
                    <article v-for="p in plans" :key="p.id" class="flex flex-col gap-3 rounded-card border border-border bg-surface p-5 shadow-sm">
                        <h4 class="text-h4">{{ tr(p.name) }}</h4>
                        <p class="text-h3 tabular" dir="ltr">{{ priceFor(p, 1)?.formatted }}</p>
                        <p class="text-caption text-text-secondary">{{ t('ui.billing.per_month') }}</p>
                        <p class="text-body text-text-secondary">{{ tr(p.description) }}</p>
                        <ul class="flex flex-col gap-1 text-caption">
                            <li v-for="(v, k) in p.limits" :key="k">{{ limitLine(String(k), v) }}</li>
                        </ul>
                        <SbButton v-if="canManage" class="mt-auto" @click="startWith(p)"><Sparkles class="h-4 w-4" aria-hidden="true" />{{ t('ui.billing.start_trial', { n: p.trial_days }) }}</SbButton>
                    </article>
                </div>
            </section>

            <section class="rounded-card border border-border bg-surface p-5 shadow-sm">
                <h3 class="text-h4">{{ t('ui.billing.usage') }}</h3>
                <p class="mt-1 text-caption text-text-secondary">{{ t('ui.billing.usage_hint') }}</p>
                <div class="mt-4"><UsageMeters :meters="meters" /></div>
            </section>

            <section v-if="sub" class="rounded-card border border-border bg-surface p-5 shadow-sm">
                <h3 class="text-h4">{{ t('ui.billing.addons') }}</h3>
                <ul class="mt-3 divide-y divide-border">
                    <li v-for="a in addons" :key="a.id" class="flex flex-wrap items-center gap-3 py-3">
                        <span class="me-auto text-label">{{ tr(a.name) }}</span>
                        <span class="text-caption tabular text-text-secondary" dir="ltr">{{ priceFor(a, sub.period_months)?.formatted ?? '—' }}</span>
                        <SbBadge v-if="hasAddon(a)" tone="success">{{ t('ui.billing.addon_on') }}</SbBadge>
                        <SbButton v-if="canManage && live" size="sm" :variant="hasAddon(a) ? 'ghost' : 'secondary'" :loading="busy" @click="toggleAddon(a, !hasAddon(a))">
                            {{ hasAddon(a) ? t('ui.billing.addon_remove') : t('ui.billing.addon_add') }}
                        </SbButton>
                    </li>
                </ul>
            </section>

            <section class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
                <h3 class="p-5 pb-0 text-h4">{{ t('ui.billing.invoices') }}</h3>
                <SbEmptyState v-if="invoices.length === 0" :icon="Receipt" :title="t('ui.billing.no_invoices')" :description="t('ui.billing.no_invoices_hint')" />
                <ul v-else class="mt-3 divide-y divide-border">
                    <li v-for="i in invoices" :key="i.id" class="flex flex-wrap items-center gap-3 px-5 py-3">
                        <span class="min-w-0 me-auto">
                            <span class="block text-label tabular" dir="ltr">{{ i.number }}</span>
                            <span class="block text-caption text-text-secondary">{{ day(i.issued_at) }} · {{ t('ui.billing.due', { date: day(i.due_at) }) }}</span>
                        </span>
                        <span class="text-label tabular" dir="ltr">{{ i.total.formatted }}</span>
                        <SbBadge :tone="i.overdue ? 'error' : statusTone(i.status)">{{ i.overdue ? t('ui.billing.overdue') : t(`ui.billing.invoice_status.${i.status}`) }}</SbBadge>
                        <a :href="`/settings/billing/invoices/${i.id}/pdf`" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-label text-accent hover:underline">
                            <FileText class="h-4 w-4" aria-hidden="true" />{{ t('ui.billing.pdf') }}
                        </a>
                        <SbButton v-if="canManage && i.status === 'open' && i.total.amount > 0" size="sm" :loading="busy" @click="pay(i)">{{ t('ui.billing.pay') }}</SbButton>
                    </li>
                </ul>
            </section>
        </div>

        <SbDrawer v-model:open="open" :title="sub ? t('ui.billing.change_plan') : t('ui.billing.choose_title')" size="md">
            <form class="flex flex-col gap-4" @submit.prevent="submitPlan">
                <SbSelect v-model="choice.plan" :label="t('ui.billing.plan')" :options="plans.map((p) => ({ value: p.id, label: tr(p.name) }))" />
                <SbSelect v-model="choice.months" :label="t('ui.billing.period')" :options="periodOptions" />
                <SbInput v-if="!sub || !live" v-model="choice.coupon" :label="t('ui.billing.coupon')" ltr />
                <div v-if="sub && live" class="rounded-card border border-border bg-surface-muted p-4">
                    <p class="text-label">{{ t('ui.billing.preview') }}</p>
                    <p v-if="previewing" class="mt-2 text-caption text-text-secondary">{{ t('ui.billing.calculating') }}</p>
                    <template v-else-if="preview">
                        <p v-if="sub.status === 'trialing'" class="mt-2 text-caption">{{ t('ui.billing.preview_trial') }}</p>
                        <ul v-else class="mt-2 flex flex-col gap-1 text-caption">
                            <li v-for="(l, n) in preview.lines" :key="n" class="flex justify-between gap-3">
                                <span>{{ tr(l.description) }}</span><span class="tabular" dir="ltr">{{ l.amount.formatted }}</span>
                            </li>
                        </ul>
                        <p class="mt-3 flex justify-between text-label">
                            <span>{{ preview.net.amount >= 0 ? t('ui.billing.due_now') : t('ui.billing.credit_back') }}</span>
                            <span class="tabular" dir="ltr">{{ preview.net.formatted }}</span>
                        </p>
                        <p v-if="preview.period_restarts" class="mt-1 text-caption text-text-secondary">{{ t('ui.billing.period_restarts') }}</p>
                        <p v-if="preview.blocked.length" class="mt-2 text-caption text-error">
                            {{ t('ui.billing.blocked', { what: preview.blocked.map((k) => t(`ui.billing.limits.${k}`)).join(', ') }) }}
                        </p>
                    </template>
                </div>
                <SbButton type="submit" :loading="busy" :disabled="!choice.plan || (!!sub && live && (samePlan || !!preview?.blocked.length))">
                    {{ sub && live ? t('ui.billing.confirm_change') : t('ui.billing.confirm_start') }}
                </SbButton>
            </form>
        </SbDrawer>

        <SbConfirmDialog
            v-model:open="confirmCancel"
            :title="t('ui.billing.cancel_title')"
            :description="t('ui.billing.cancel_body', { date: day(sub?.current_period_end) })"
            :confirm-label="t('ui.billing.cancel')"
            danger
            :loading="busy"
            @confirm="act('/settings/billing/cancel').then(() => (confirmCancel = false))"
        />
    </AppLayout>
</template>
