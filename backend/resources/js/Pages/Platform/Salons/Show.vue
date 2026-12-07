<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ExternalLink, LifeBuoy } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import InvoiceActionModal from '@/Components/Billing/InvoiceActionModal.vue';
import UsageMeters from '@/Components/Billing/UsageMeters.vue';
import { PERIODS, statusTone, type Addon, type Invoice, type L, type Meter, type Money, type Plan, type Subscription } from '@/Components/Billing/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbModal from '@/Components/Ui/SbModal.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbTextarea from '@/Components/Ui/SbTextarea.vue';
import { json } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useConsoleUrl } from '@/Composables/useConsoleUrl';

const cu = useConsoleUrl();
/**
 * Super Admin → a salon (ADR-019): subscription and usage, overrides, invoices, credit, support
 * notes, support access (with a reason — logged and shown to the owner) and recent audit.
 */
const props = defineProps<{
    salon: { id: string; slug: string; name: L; status: string; currency: string; timezone: string; contact_email: string | null; contact_phone: string | null; created_at: string | null; branches: number; url: string };
    subscription: Subscription | null;
    limitOverrides: Record<string, number | null>;
    meters: Meter[];
    features: { key: string; enabled: boolean; source: string | null }[];
    invoices: Invoice[];
    credit: Money;
    notes: { id: number; body: string; admin: string | null; at: string | null }[];
    impersonations: { id: string; admin: string | null; as: string | null; reason: string; requested_at: string; started_at: string | null; ended_at: string | null }[];
    audit: { event: string; actor: string | null; impersonated: boolean; at: string | null }[];
    plans: Plan[];
    addons: Addon[];
}>();
const { t, locale } = useI18n();
const tr = useTr();
const toast = useToast();
const base = cu(`/salons/${props.salon.id}`);
const when = (iso: string | null): string => (iso ? new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(iso)) : '—');
const span = (s: { started_at: string | null; requested_at: string; ended_at: string | null }): string => `${when(s.started_at ?? s.requested_at)} → ${when(s.ended_at)}`;
const busy = ref(false);
async function send(method: 'POST' | 'PUT', path: string, body: unknown, done = 'ui.platform.saved'): Promise<boolean> {
    busy.value = true;
    const res = await json(method, path, body);
    busy.value = false;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.billing.failed'), 'error');
        return false;
    }
    toast.push(t(done), 'success');
    router.reload();
    return true;
}

const plan = ref({ plan: props.subscription?.plan?.id ?? props.plans[0]?.id ?? '', months: String(props.subscription?.period_months ?? 1), trial: 'yes' });
const planOptions = props.plans.map((p) => ({ value: p.id, label: tr(p.name) }));
const periodOptions = PERIODS.map((m) => ({ value: String(m), label: t('ui.billing.period_n', { n: m }) }));
const savePlan = (): Promise<boolean> =>
    props.subscription && props.subscription.status !== 'cancelled'
        ? send('POST', `${base}/subscription/change`, { plan: plan.value.plan, months: Number(plan.value.months) })
        : send('POST', `${base}/subscription`, { plan: plan.value.plan, months: Number(plan.value.months), trial: plan.value.trial === 'yes' });

const statusReason = ref('');
const setStatus = (status: 'active' | 'suspended'): Promise<boolean> => send('POST', `${base}/subscription/status`, { status, reason: statusReason.value });
const hasAddon = (a: Addon): boolean => !!props.subscription?.addons.some((x) => x.id === a.id);

const featureModes = ref<Record<string, string>>(Object.fromEntries(props.features.map((f) => [f.key, f.source === 'override' ? (f.enabled ? 'on' : 'off') : 'plan'])));
const modeOptions = ['plan', 'on', 'off'].map((m) => ({ value: m, label: t(`ui.platform.override.${m}`) }));
const limits = ref<Record<string, string>>(Object.fromEntries(props.meters.map((m) => [m.key, m.key in props.limitOverrides ? (props.limitOverrides[m.key] === null ? 'unlimited' : String(props.limitOverrides[m.key])) : ''])));
const saveOverrides = (): Promise<boolean> =>
    send('PUT', `${base}/overrides`, {
        features: featureModes.value,
        limits: Object.fromEntries(Object.entries(limits.value).map(([k, v]) => [k, v === '' ? 'plan' : v === 'unlimited' ? null : Number(v)])),
    });

const grant = ref({ amount: '', note: '' });
const note = ref('');
const impersonate = ref({ open: false, reason: '' });
async function startSupport(): Promise<void> {
    busy.value = true;
    const res = await json<{ redirect_url: string }>('POST', `${base}/impersonate`, { reason: impersonate.value.reason });
    busy.value = false;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.billing.failed'), 'error');
        return;
    }
    window.open(res.data.redirect_url, '_blank', 'noopener');
    impersonate.value = { open: false, reason: '' };
    router.reload();
}
const action = ref<{ open: boolean; invoice: Invoice | null; kind: 'mark-paid' | 'void' }>({ open: false, invoice: null, kind: 'mark-paid' });
const invoiceAction = (i: Invoice, kind: 'mark-paid' | 'void'): void => {
    action.value = { open: true, invoice: i, kind };
};
</script>

<template>
    <PlatformLayout :title="tr(salon.name)">
        <section class="flex flex-wrap items-center gap-3 rounded-card border border-border bg-surface p-4 shadow-sm">
            <span class="me-auto text-caption text-text-secondary" dir="ltr">{{ salon.slug }} · {{ salon.timezone }} · {{ salon.contact_email ?? '—' }}</span>
            <SbBadge :tone="salon.status === 'active' ? 'success' : 'error'">{{ t(`ui.platform.salon_status.${salon.status}`) }}</SbBadge>
            <a :href="salon.url" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-label text-accent hover:underline"><ExternalLink class="h-4 w-4" aria-hidden="true" />{{ t('ui.platform.salons.open') }}</a>
            <SbButton variant="secondary" @click="impersonate.open = true"><LifeBuoy class="h-4 w-4" aria-hidden="true" />{{ t('ui.platform.support.start') }}</SbButton>
        </section>

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="flex flex-col gap-3 rounded-card border border-border bg-surface p-4 shadow-sm">
                <h2 class="text-h4">{{ t('ui.platform.salons.subscription') }}</h2>
                <div v-if="subscription" class="flex flex-wrap items-center gap-2">
                    <span class="text-label">{{ tr(subscription.plan?.name) }}</span>
                    <SbBadge :tone="statusTone(subscription.status)">{{ t(`ui.billing.status.${subscription.status}`) }}</SbBadge>
                    <span class="text-caption tabular text-text-secondary" dir="ltr">{{ subscription.recurring.formatted }}</span>
                    <span class="text-caption text-text-secondary">{{ t('ui.platform.salons.period_end', { date: when(subscription.current_period_end) }) }}</span>
                </div>
                <p v-else class="text-caption text-text-secondary">{{ t('ui.platform.salons.unbilled') }}</p>
                <p class="text-caption">{{ t('ui.billing.credit', { amount: credit.formatted }) }}</p>
                <div class="grid gap-3 sm:grid-cols-3">
                    <SbSelect v-model="plan.plan" :label="t('ui.billing.plan')" :options="planOptions" />
                    <SbSelect v-model="plan.months" :label="t('ui.billing.period')" :options="periodOptions" />
                    <SbSelect
                        v-if="!subscription || subscription.status === 'cancelled'"
                        v-model="plan.trial"
                        :label="t('ui.platform.salons.trial')"
                        :options="[{ value: 'yes', label: t('ui.platform.yes') }, { value: 'no', label: t('ui.platform.no') }]"
                    />
                </div>
                <SbButton :loading="busy" @click="savePlan">{{ subscription && subscription.status !== 'cancelled' ? t('ui.billing.change_plan') : t('ui.platform.salons.subscribe') }}</SbButton>
                <div v-if="subscription" class="flex flex-wrap items-end gap-2 border-t border-border pt-3">
                    <div class="min-w-48 flex-1"><SbInput v-model="statusReason" :label="t('ui.platform.salons.reason')" /></div>
                    <SbButton v-if="salon.status !== 'suspended'" variant="danger" :disabled="statusReason.length < 5" :loading="busy" @click="setStatus('suspended')">{{ t('ui.platform.salons.suspend') }}</SbButton>
                    <SbButton v-else variant="secondary" :disabled="statusReason.length < 5" :loading="busy" @click="setStatus('active')">{{ t('ui.platform.salons.reactivate') }}</SbButton>
                </div>
                <ul v-if="subscription" class="flex flex-col gap-2 border-t border-border pt-3">
                    <li v-for="a in addons" :key="a.id" class="flex items-center gap-2">
                        <span class="me-auto text-label">{{ tr(a.name) }}</span>
                        <SbButton size="sm" :variant="hasAddon(a) ? 'ghost' : 'secondary'" :loading="busy" @click="send('POST', `${base}/subscription/addons`, { addon: a.id, action: hasAddon(a) ? 'remove' : 'add' })">
                            {{ hasAddon(a) ? t('ui.billing.addon_remove') : t('ui.billing.addon_add') }}
                        </SbButton>
                    </li>
                </ul>
            </section>

            <section class="flex flex-col gap-3 rounded-card border border-border bg-surface p-4 shadow-sm">
                <h2 class="text-h4">{{ t('ui.billing.usage') }}</h2>
                <UsageMeters :meters="meters" />
            </section>
        </div>

        <section class="flex flex-col gap-3 rounded-card border border-border bg-surface p-4 shadow-sm">
            <h2 class="text-h4">{{ t('ui.platform.salons.overrides') }}</h2>
            <p class="text-caption text-text-secondary">{{ t('ui.platform.salons.overrides_hint') }}</p>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <SbSelect v-for="f in features" :key="f.key" v-model="featureModes[f.key]" :label="t(`ui.platform.features.${f.key}`)" :options="modeOptions" />
            </div>
            <div class="grid gap-3 sm:grid-cols-3">
                <SbInput v-for="m in meters" :key="m.key" v-model="limits[m.key]" :label="tr(m.label)" :placeholder="t('ui.platform.salons.limit_placeholder')" ltr />
            </div>
            <SbButton class="self-start" :loading="busy" @click="saveOverrides">{{ t('ui.common.save') }}</SbButton>
        </section>

        <section class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
            <h2 class="p-4 pb-0 text-h4">{{ t('ui.billing.invoices') }}</h2>
            <p v-if="invoices.length === 0" class="p-4 text-caption text-text-secondary">{{ t('ui.billing.no_invoices') }}</p>
            <ul v-else class="mt-2 divide-y divide-border">
                <li v-for="i in invoices" :key="i.id" class="flex flex-wrap items-center gap-3 px-4 py-3">
                    <span class="me-auto text-label tabular" dir="ltr">{{ i.number }}</span>
                    <span class="text-label tabular" dir="ltr">{{ i.total.formatted }}</span>
                    <SbBadge :tone="i.overdue ? 'error' : statusTone(i.status)">{{ i.overdue ? t('ui.billing.overdue') : t(`ui.billing.invoice_status.${i.status}`) }}</SbBadge>
                    <a :href="cu(`/invoices/${i.id}/pdf`)" target="_blank" rel="noopener" class="text-label text-accent hover:underline">{{ t('ui.billing.pdf') }}</a>
                    <template v-if="i.status === 'open'">
                        <SbButton size="sm" variant="secondary" @click="invoiceAction(i, 'mark-paid')">{{ t('ui.platform.invoices.mark_paid') }}</SbButton>
                        <SbButton size="sm" variant="ghost" @click="invoiceAction(i, 'void')">{{ t('ui.platform.invoices.void') }}</SbButton>
                    </template>
                </li>
            </ul>
        </section>

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="flex flex-col gap-3 rounded-card border border-border bg-surface p-4 shadow-sm">
                <h2 class="text-h4">{{ t('ui.platform.salons.credit') }}</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <SbInput v-model="grant.amount" inputmode="decimal" :label="t('ui.platform.salons.credit_amount', { currency: salon.currency })" ltr />
                    <SbInput v-model="grant.note" :label="t('ui.platform.salons.reason')" />
                </div>
                <SbButton
                    class="self-start" variant="secondary" :disabled="!grant.amount || grant.note.length < 3" :loading="busy"
                    @click="send('POST', `${base}/credits`, { amount: Math.round(parseFloat(grant.amount) * 100), note: grant.note }).then((ok) => ok && (grant = { amount: '', note: '' }))"
                >
                    {{ t('ui.platform.salons.grant') }}
                </SbButton>
            </section>
            <section class="flex flex-col gap-3 rounded-card border border-border bg-surface p-4 shadow-sm">
                <h2 class="text-h4">{{ t('ui.platform.salons.notes') }}</h2>
                <SbTextarea v-model="note" :label="t('ui.platform.salons.note')" />
                <SbButton class="self-start" variant="secondary" :disabled="note.length < 2" :loading="busy" @click="send('POST', `${base}/notes`, { body: note }).then((ok) => ok && (note = ''))">{{ t('ui.platform.salons.add_note') }}</SbButton>
                <ul class="flex flex-col gap-2">
                    <li v-for="n in notes" :key="n.id" class="rounded-input bg-surface-muted p-3">
                        <p class="whitespace-pre-line text-body">{{ n.body }}</p>
                        <p class="mt-1 text-caption text-text-secondary">{{ n.admin }} · {{ when(n.at) }}</p>
                    </li>
                </ul>
            </section>
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="rounded-card border border-border bg-surface p-4 shadow-sm">
                <h2 class="text-h4">{{ t('ui.platform.support.sessions') }}</h2>
                <p v-if="impersonations.length === 0" class="mt-2 text-caption text-text-secondary">{{ t('ui.support_access.empty') }}</p>
                <ul class="mt-2 flex flex-col gap-2">
                    <li v-for="s in impersonations" :key="s.id" class="text-caption">
                        <span class="text-label">{{ s.admin }}</span> · {{ s.reason }}<br />
                        <span class="text-text-secondary">{{ span(s) }}</span>
                    </li>
                </ul>
            </section>
            <section class="rounded-card border border-border bg-surface p-4 shadow-sm">
                <h2 class="text-h4">{{ t('ui.platform.salons.recent_audit') }}</h2>
                <ul class="mt-2 flex flex-col gap-1 text-caption">
                    <li v-for="(a, n) in audit" :key="n" class="flex flex-wrap gap-2">
                        <span class="tabular text-text-secondary">{{ when(a.at) }}</span><span dir="ltr">{{ a.event }}</span>
                        <SbBadge v-if="a.impersonated" tone="warning">{{ t('ui.platform.audit.support') }}</SbBadge>
                    </li>
                </ul>
            </section>
        </div>

        <InvoiceActionModal v-model:open="action.open" :invoice="action.invoice" :kind="action.kind" @done="router.reload()" />
        <SbModal v-model:open="impersonate.open" :title="t('ui.platform.support.start')">
            <form class="flex flex-col gap-4" @submit.prevent="startSupport">
                <p class="text-body text-text-secondary">{{ t('ui.platform.support.explain') }}</p>
                <SbTextarea v-model="impersonate.reason" :label="t('ui.platform.support.reason')" required />
                <SbButton type="submit" :disabled="impersonate.reason.length < 10" :loading="busy">{{ t('ui.platform.support.go') }}</SbButton>
            </form>
        </SbModal>
    </PlatformLayout>
</template>
