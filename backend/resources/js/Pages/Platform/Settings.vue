<script setup lang="ts">
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbCheckbox from '@/Components/Ui/SbCheckbox.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import { json } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useConsoleUrl } from '@/Composables/useConsoleUrl';

const cu = useConsoleUrl();
/** Super Admin → System settings: invoice terms, the dunning schedule (ADR-019) and sign-in security (ADR-023). */
const props = defineProps<{ settings: Record<string, unknown>; security: { require_two_factor_salon: boolean; require_two_factor_platform: boolean } }>();
const { t } = useI18n();
const toast = useToast();
const s = props.settings;
const form = ref({
    due: String(s['billing.invoice_due_days'] ?? 7), grace: String(s['billing.grace_days'] ?? 7), suspend: String(s['billing.suspend_after_grace_days'] ?? 7),
    reminders: ((s['billing.reminder_days'] as number[] | undefined) ?? [1, 3, 7]).join(', '), tax: String(((s['billing.tax_rate_bp'] as number | undefined) ?? 0) / 100),
    email: String(s['platform.support_email'] ?? ''),
});
const busy = ref(false);
async function save(): Promise<void> {
    const f = form.value;
    busy.value = true;
    const res = await json('PUT', cu('/settings'), {
        billing: { invoice_due_days: Number(f.due), grace_days: Number(f.grace), suspend_after_grace_days: Number(f.suspend),
            reminder_days: f.reminders.split(',').map((x) => Number(x.trim())).filter((x) => !Number.isNaN(x)), tax_rate_bp: Math.round((parseFloat(f.tax) || 0) * 100) },
        platform: { support_email: f.email },
    });
    busy.value = false;
    toast.push(res.ok ? t('ui.platform.saved') : (res.message ?? t('ui.billing.failed')), res.ok ? 'success' : 'error');
}

const security = ref({ ...props.security });
const securityBusy = ref(false);
async function saveSecurity(): Promise<void> {
    securityBusy.value = true;
    const res = await json('PUT', cu('/settings/security'), { ...security.value });
    securityBusy.value = false;
    toast.push(res.ok ? t('ui.platform.saved') : (res.message ?? t('ui.billing.failed')), res.ok ? 'success' : 'error');
}
</script>

<template>
    <PlatformLayout :title="t('ui.platform.nav.settings')">
        <form class="flex max-w-2xl flex-col gap-4 rounded-card border border-border bg-surface p-5 shadow-sm" @submit.prevent="save">
            <h2 class="text-h4">{{ t('ui.platform.settings.dunning') }}</h2>
            <p class="text-caption text-text-secondary">{{ t('ui.platform.settings.dunning_hint') }}</p>
            <div class="grid gap-3 sm:grid-cols-3">
                <SbInput v-model="form.due" inputmode="numeric" :label="t('ui.platform.settings.due_days')" ltr />
                <SbInput v-model="form.grace" inputmode="numeric" :label="t('ui.platform.settings.grace_days')" ltr />
                <SbInput v-model="form.suspend" inputmode="numeric" :label="t('ui.platform.settings.suspend_days')" ltr />
            </div>
            <SbInput v-model="form.reminders" :label="t('ui.platform.settings.reminders')" ltr />
            <div class="grid gap-3 sm:grid-cols-2">
                <SbInput v-model="form.tax" inputmode="decimal" :label="t('ui.platform.settings.tax')" ltr />
                <SbInput v-model="form.email" type="email" :label="t('ui.platform.settings.support_email')" ltr />
            </div>
            <SbButton type="submit" class="self-start" :loading="busy">{{ t('ui.common.save') }}</SbButton>
        </form>
        <form class="mt-6 flex max-w-2xl flex-col gap-4 rounded-card border border-border bg-surface p-5 shadow-sm" @submit.prevent="saveSecurity">
            <h2 class="text-h4">{{ t('ui.platform.settings.security') }}</h2>
            <p class="text-caption text-text-secondary">{{ t('ui.platform.settings.security_hint') }}</p>
            <SbCheckbox v-model="security.require_two_factor_salon" :label="t('ui.platform.settings.require_2fa_salon')" :description="t('ui.platform.settings.require_2fa_salon_hint')" />
            <SbCheckbox v-model="security.require_two_factor_platform" :label="t('ui.platform.settings.require_2fa_platform')" :description="t('ui.platform.settings.require_2fa_platform_hint')" />
            <SbButton type="submit" class="self-start" :loading="securityBusy">{{ t('ui.common.save') }}</SbButton>
        </form>
    </PlatformLayout>
</template>
