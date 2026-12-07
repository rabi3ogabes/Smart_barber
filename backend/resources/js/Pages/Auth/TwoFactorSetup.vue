<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ShieldCheck, ShieldOff } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import { useConsoleUrl } from '@/Composables/useConsoleUrl';

/*
 * Two-factor for the signed-in user (salon dashboard and Super Admin console). When it is off:
 * enrol. When it is on: turn it off with password + code, unless the platform requires it (ADR-023).
 */
withDefaults(defineProps<{ qr?: string; secret?: string; required: boolean; enabled?: boolean }>(), { qr: '', secret: '', enabled: false });
const { t } = useI18n();
const cu = useConsoleUrl();
const form = useForm({ code: '' });
const off = useForm({ password: '', code: '' });
const submit = (): void => {
    form.post(cu('/two-factor/setup'), { onError: () => form.reset('code') });
};
const disable = (): void => {
    off.delete(cu('/two-factor'), { onError: () => off.reset('code') });
};
</script>

<template>
    <AuthLayout v-if="enabled" :title="t('ui.auth.two_factor_on_title')" :subtitle="required ? t('ui.auth.two_factor_locked') : t('ui.auth.two_factor_on_hint')">
        <form v-if="!required" class="flex flex-col gap-4" novalidate @submit.prevent="disable">
            <SbInput v-model="off.password" type="password" :label="t('ui.auth.password')" autocomplete="current-password" :error="off.errors.password" required />
            <SbInput v-model="off.code" :label="t('ui.auth.code')" inputmode="numeric" autocomplete="one-time-code" ltr :error="off.errors.code" required />
            <SbButton type="submit" variant="danger" block :loading="off.processing">
                <template #icon><ShieldOff class="h-4 w-4" aria-hidden="true" /></template>
                {{ t('ui.auth.disable_2fa') }}
            </SbButton>
        </form>
        <Link :href="cu('/')" class="mt-4 block text-center text-label text-text-secondary underline-offset-4 hover:underline">{{ t('ui.auth.back_home') }}</Link>
    </AuthLayout>
    <AuthLayout v-else :title="t('ui.auth.setup_title')" :subtitle="required ? t('ui.auth.setup_required') : t('ui.auth.setup_optional')">
        <ol class="flex flex-col gap-6">
            <li class="flex flex-col gap-3">
                <p class="text-label font-semibold">{{ t('ui.auth.setup_step1') }}</p>
                <!-- eslint-disable-next-line vue/no-v-html -- server-generated QR SVG -->
                <div class="w-fit rounded-card border border-border bg-white p-3" v-html="qr"></div>
                <p class="text-caption text-text-secondary">{{ t('ui.auth.setup_manual') }}</p>
                <code class="w-fit select-all break-all rounded-input bg-surface-muted px-3 py-2 text-label tabular" dir="ltr">{{ secret }}</code>
            </li>
            <li>
                <form class="flex flex-col gap-4" novalidate @submit.prevent="submit">
                    <SbInput v-model="form.code" :label="t('ui.auth.setup_step2')" inputmode="numeric" autocomplete="one-time-code" ltr :error="form.errors.code" required />
                    <SbButton type="submit" block :loading="form.processing">
                        <template #icon><ShieldCheck class="h-4 w-4" aria-hidden="true" /></template>
                        {{ t('ui.auth.enable_2fa') }}
                    </SbButton>
                </form>
                <Link v-if="!required" :href="cu('/')" class="mt-4 block text-center text-label text-text-secondary underline-offset-4 hover:underline">{{ t('ui.auth.setup_skip') }}</Link>
            </li>
        </ol>
    </AuthLayout>
</template>
