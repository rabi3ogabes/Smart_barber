<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Check, Send, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import MarketingTabs from '@/Components/Marketing/MarketingTabs.vue';
import { type CampaignDto, type Report, statusTone } from '@/Components/Marketing/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbCheckbox from '@/Components/Ui/SbCheckbox.vue';
import SbDialog from '@/Components/Ui/SbDialog.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbTextarea from '@/Components/Ui/SbTextarea.vue';
import { json } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps<{
    campaign: CampaignDto;
    report: { total: Report; variants: Record<string, Report>; reasons: Record<string, number>; attribution_days: number } | null;
    segments: { id: string; name: string; count: number }[];
    offerCodes: { id: string; code: string }[];
    whatsappTemplates: { name: string; language: string; params: number }[];
    can: { create: boolean; approve: boolean; approve_this: boolean };
}>();
const { t } = useI18n();
const toast = useToast();
const c = props.campaign;
const editable = computed(() => c.status === 'draft' && props.can.create);

const form = ref({
    name: c.name,
    channel: c.channel,
    content: structuredClone(c.content),
    abTest: c.variant_b !== null,
    variant_b: structuredClone(c.variant_b ?? { ar: { title: '', body: '' }, en: { title: '', body: '' } }),
    whatsapp_template: c.whatsapp_template ?? '',
    whatsapp_params: c.whatsapp_params.join(','),
    segment: c.segment ?? '',
    offer_code: c.offer_code ?? '',
    scheduled_at: c.scheduled_at ? c.scheduled_at.slice(0, 16) : '',
    frequency_cap_days: String(c.frequency_cap_days),
    attribution_days: String(c.attribution_days),
});
const errors = ref<Record<string, string[]>>({});
const busy = ref<string | null>(null);

const payload = () => ({
    name: form.value.name,
    channel: form.value.channel,
    content: form.value.content,
    variant_b: form.value.abTest ? form.value.variant_b : null,
    whatsapp_template: form.value.channel === 'whatsapp' ? form.value.whatsapp_template || null : null,
    whatsapp_params:
        form.value.channel === 'whatsapp' && form.value.whatsapp_params
            ? form.value.whatsapp_params
                  .split(',')
                  .map((p) => p.trim())
                  .filter(Boolean)
            : null,
    segment: form.value.segment || null,
    offer_code: form.value.offer_code || null,
    scheduled_at: form.value.scheduled_at ? new Date(form.value.scheduled_at).toISOString() : null,
    frequency_cap_days: Number(form.value.frequency_cap_days),
    attribution_days: Number(form.value.attribution_days),
});
const save = async (): Promise<boolean> => {
    busy.value = 'save';
    const res = await json<CampaignDto>('PUT', `/marketing/campaigns/${c.id}`, payload());
    busy.value = null;
    errors.value = res.errors ?? {};
    if (!res.ok) {
        if (!res.errors) toast.push(res.message ?? t('ui.marketing.failed'), 'error');
        return false;
    }
    toast.push(t('ui.marketing.saved'), 'success');
    return true;
};
const act = async (action: string, body: Record<string, unknown> = {}): Promise<void> => {
    if (action === 'submit' && !(await save())) return;
    busy.value = action;
    const res = await json<CampaignDto>('POST', `/marketing/campaigns/${c.id}/${action}`, body);
    busy.value = null;
    if (!res.ok) {
        errors.value = res.errors ?? {};
        toast.push(res.message ?? t('ui.marketing.failed'), 'error');
        return;
    }
    router.reload();
};
const rejecting = ref(false);
const reason = ref('');

const channelOptions = ['push', 'in_app', 'whatsapp', 'sms', 'email'].map((v) => ({ value: v, label: t(`ui.marketing.channels.${v}`) }));
const templateOptions = computed(() => [...new Set(props.whatsappTemplates.map((x) => x.name))].map((n) => ({ value: n, label: n })));
const reportKeys = ['recipients', 'sent', 'delivered', 'read', 'clicked', 'bookings'] as const;
const pct = (n: number, of: number): string => (of > 0 ? `${Math.round((n / of) * 100)}%` : '—');
const section = 'rounded-card border border-border bg-surface p-5 shadow-sm';
</script>

<template>
    <AppLayout :title="c.name">
        <div class="mx-auto flex max-w-5xl flex-col gap-5">
            <Link href="/marketing" class="inline-flex items-center gap-1 text-label text-text-secondary hover:text-text-primary">
                <ArrowLeft class="h-4 w-4 rtl:rotate-180" aria-hidden="true" />{{ t('ui.marketing.back') }}
            </Link>
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-h2">{{ c.name }}</h2>
                    <p class="mt-1 flex flex-wrap items-center gap-2 text-body text-text-secondary">
                        <SbBadge :tone="statusTone(c.status)">{{ t(`ui.marketing.statuses.${c.status}`) }}</SbBadge>
                        <span v-if="c.created_by">{{ t('ui.marketing.by', { name: c.created_by }) }}</span>
                        <span v-if="c.approved_by">· {{ t('ui.marketing.approved_by', { name: c.approved_by }) }}</span>
                    </p>
                    <p v-if="c.rejection_reason" class="mt-2 rounded-input bg-warning-soft px-3 py-2 text-label text-warning">
                        {{ t('ui.marketing.rejected', { reason: c.rejection_reason }) }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <template v-if="editable">
                        <SbButton variant="secondary" :loading="busy === 'save'" @click="save">{{ t('ui.common.save') }}</SbButton>
                        <SbButton :loading="busy === 'submit'" @click="act('submit')">
                            <template #icon><Send class="h-4 w-4" /></template>{{ t('ui.marketing.submit') }}
                        </SbButton>
                    </template>
                    <template v-if="c.status === 'pending_approval' && can.approve">
                        <SbButton variant="secondary" @click="rejecting = true">
                            <template #icon><X class="h-4 w-4" /></template>{{ t('ui.marketing.reject') }}
                        </SbButton>
                        <SbButton :disabled="!can.approve_this" :loading="busy === 'approve'" @click="act('approve')">
                            <template #icon><Check class="h-4 w-4" /></template>{{ t('ui.marketing.approve') }}
                        </SbButton>
                    </template>
                    <SbButton
                        v-if="['draft', 'pending_approval', 'approved', 'sending'].includes(c.status) && (can.create || can.approve)"
                        variant="ghost"
                        :loading="busy === 'cancel'"
                        @click="act('cancel')"
                    >
                        {{ t('ui.marketing.cancel') }}
                    </SbButton>
                </div>
            </header>
            <MarketingTabs current="campaigns" />
            <p v-if="c.status === 'pending_approval' && can.approve && !can.approve_this" class="text-label text-text-secondary">
                {{ t('ui.marketing.self_approval') }}
            </p>

            <section v-if="report" :class="section" :aria-label="t('ui.marketing.report.title')">
                <h3 class="text-h4">{{ t('ui.marketing.report.title') }}</h3>
                <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    <div v-for="k in reportKeys" :key="k" class="rounded-input bg-surface-muted p-3">
                        <dt class="text-caption text-text-secondary">{{ t(`ui.marketing.report.${k}`) }}</dt>
                        <dd class="text-h3 tabular">{{ report.total[k] }}</dd>
                        <dd v-if="k !== 'recipients'" class="text-caption text-text-secondary tabular">
                            {{ pct(report.total[k], report.total.sent) }}
                        </dd>
                    </div>
                </dl>
                <p class="mt-3 text-label text-text-secondary">
                    {{
                        t('ui.marketing.report.booked_amount', {
                            amount: report.total.booked_amount.formatted,
                            days: report.attribution_days,
                        })
                    }}
                    ·
                    {{
                        t('ui.marketing.report.not_sent', {
                            suppressed: report.total.suppressed,
                            capped: report.total.capped,
                            failed: report.total.failed,
                        })
                    }}
                </p>
                <ul v-if="Object.keys(report.reasons).length" class="mt-2 flex flex-wrap gap-2">
                    <li v-for="(n, why) in report.reasons" :key="why">
                        <SbBadge>{{ t(`ui.marketing.reasons.${why}`) }} · {{ n }}</SbBadge>
                    </li>
                </ul>
                <div v-if="Object.keys(report.variants).length > 1" class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div v-for="(v, key) in report.variants" :key="key" class="rounded-input border border-border p-3">
                        <p class="text-label font-semibold">{{ t('ui.marketing.variant', { key }) }}</p>
                        <p class="text-caption text-text-secondary tabular">
                            {{ t('ui.marketing.variant_line', { sent: v.sent, read: v.read, clicked: v.clicked, bookings: v.bookings }) }}
                        </p>
                    </div>
                </div>
            </section>

            <section :class="section">
                <h3 class="text-h4">{{ t('ui.marketing.message') }}</h3>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <SbInput v-model="form.name" :label="t('ui.marketing.name')" :error="errors.name?.[0]" :disabled="!editable" />
                    <SbSelect v-model="form.channel" :label="t('ui.marketing.channel')" :options="channelOptions" :disabled="!editable" />
                </div>
                <template v-if="form.channel === 'whatsapp'">
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <SbSelect
                            v-model="form.whatsapp_template"
                            :label="t('ui.marketing.wa_template')"
                            :options="templateOptions"
                            :placeholder="t('ui.marketing.wa_template_none')"
                            :error="errors.whatsapp_template?.[0]"
                            :disabled="!editable"
                        />
                        <SbInput
                            v-model="form.whatsapp_params"
                            :label="t('ui.marketing.wa_params')"
                            :hint="t('ui.marketing.wa_params_hint')"
                            :disabled="!editable"
                            ltr
                        />
                    </div>
                    <p class="mt-2 text-caption text-text-secondary">{{ t('ui.marketing.wa_note') }}</p>
                </template>
                <template v-else>
                    <p class="mt-3 text-caption text-text-secondary">{{ t('ui.marketing.variables') }}</p>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div
                            v-for="lang in ['ar', 'en'] as const"
                            :key="lang"
                            class="flex flex-col gap-3"
                            :dir="lang === 'ar' ? 'rtl' : 'ltr'"
                        >
                            <SbInput
                                v-model="form.content[lang].title"
                                :label="t(`ui.marketing.title_${lang}`)"
                                :error="errors[`content.${lang}`]?.[0]"
                                :disabled="!editable"
                            />
                            <SbTextarea
                                v-model="form.content[lang].body"
                                :label="t(`ui.marketing.body_${lang}`)"
                                :maxlength="1000"
                                :disabled="!editable"
                            />
                        </div>
                    </div>
                    <div class="mt-4">
                        <SbCheckbox
                            v-model="form.abTest"
                            :label="t('ui.marketing.ab')"
                            :description="t('ui.marketing.ab_hint')"
                            :disabled="!editable"
                        />
                    </div>
                    <div v-if="form.abTest" class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div
                            v-for="lang in ['ar', 'en'] as const"
                            :key="lang"
                            class="flex flex-col gap-3"
                            :dir="lang === 'ar' ? 'rtl' : 'ltr'"
                        >
                            <SbInput
                                v-model="form.variant_b[lang].title"
                                :label="t(`ui.marketing.title_${lang}`) + ' · B'"
                                :disabled="!editable"
                            />
                            <SbTextarea
                                v-model="form.variant_b[lang].body"
                                :label="t(`ui.marketing.body_${lang}`) + ' · B'"
                                :maxlength="1000"
                                :disabled="!editable"
                            />
                        </div>
                    </div>
                </template>
            </section>

            <section :class="section">
                <h3 class="text-h4">{{ t('ui.marketing.audience') }}</h3>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <SbSelect
                        v-model="form.segment"
                        :label="t('ui.marketing.segment')"
                        :options="[
                            { value: '', label: t('ui.marketing.everyone') },
                            ...segments.map((s) => ({ value: s.id, label: `${s.name} (${s.count})` })),
                        ]"
                        :disabled="!editable"
                    />
                    <SbSelect
                        v-model="form.offer_code"
                        :label="t('ui.marketing.offer')"
                        :options="[
                            { value: '', label: t('ui.marketing.no_offer') },
                            ...offerCodes.map((o) => ({ value: o.id, label: o.code })),
                        ]"
                        :disabled="!editable"
                    />
                    <SbInput
                        v-model="form.scheduled_at"
                        type="datetime-local"
                        :label="t('ui.marketing.schedule')"
                        :hint="t('ui.marketing.schedule_hint')"
                        :error="errors.scheduled_at?.[0]"
                        :disabled="!editable"
                        ltr
                    />
                    <SbInput
                        v-model="form.frequency_cap_days"
                        inputmode="numeric"
                        :label="t('ui.marketing.cap')"
                        :hint="t('ui.marketing.cap_hint')"
                        :disabled="!editable"
                        ltr
                    />
                    <SbInput
                        v-model="form.attribution_days"
                        inputmode="numeric"
                        :label="t('ui.marketing.attribution')"
                        :hint="t('ui.marketing.attribution_hint')"
                        :disabled="!editable"
                        ltr
                    />
                </div>
                <p class="mt-3 text-caption text-text-secondary">{{ t('ui.marketing.consent_note') }}</p>
            </section>
        </div>

        <SbDialog v-model:open="rejecting" :title="t('ui.marketing.reject')" size="sm">
            <SbTextarea v-model="reason" :label="t('ui.marketing.reject_reason')" :maxlength="190" :rows="2" />
            <template #footer>
                <SbButton block :disabled="reason.trim().length < 3" :loading="busy === 'reject'" @click="act('reject', { reason })">
                    {{
                        t('ui.marketing.reject')
                    }}
                </SbButton>
            </template>
        </SbDialog>
    </AppLayout>
</template>
