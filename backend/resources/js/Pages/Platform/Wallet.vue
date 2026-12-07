<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Apple, CheckCircle2, Copy, KeyRound, MapPin, PlugZap, Settings2, Smartphone, XCircle } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbCheckbox from '@/Components/Ui/SbCheckbox.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbTextarea from '@/Components/Ui/SbTextarea.vue';
import { json } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useConsoleUrl } from '@/Composables/useConsoleUrl';

const cu = useConsoleUrl();
/**
 * Super Admin → Wallet & nearby (ADR-021). Secrets are write-only: the page only knows whether each
 * one is stored. Leaving a secret field empty keeps the stored value.
 */
interface Check {
    ok: boolean;
    message: string;
    details: Record<string, string | null>;
    at: string;
}
const props = defineProps<{
    apple: {
        enabled: boolean;
        pass_type_id: string | null;
        team_id: string | null;
        has_certificate: boolean;
        has_password: boolean;
        has_wwdr: boolean;
    };
    google: { enabled: boolean; issuer_id: string | null; client_email: string | null; has_key: boolean };
    lastCheck: { apple?: Check; google?: Check };
    nearby: { max_radius_m: number; max_per_day: number; max_per_week: number; min_gap_hours: number; ceiling_radius_m: number };
    stats: { cards: number; apple: number; google: number; salons: number };
    webServiceUrl: string;
}>();
const { t, locale } = useI18n();
const toast = useToast();
const fmt = (n: number): string => new Intl.NumberFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB').format(n);
const when = (iso: string): string =>
    new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(iso));
const checks = ref<{ apple?: Check; google?: Check }>({ ...props.lastCheck });
const testing = ref<'apple' | 'google' | null>(null);

async function test(provider: 'apple' | 'google'): Promise<void> {
    testing.value = provider;
    const res = await json<Omit<Check, 'at'>>('POST', cu(`/wallet/test/${provider}`));
    testing.value = null;
    if (!res.ok) return void toast.push(res.message ?? t('ui.platform.wallet.test_failed'), 'error');
    checks.value = { ...checks.value, [provider]: { ...res.data, at: new Date().toISOString() } };
    toast.push(
        res.data.ok ? t('ui.platform.wallet.test_ok') : t(`ui.platform.wallet.check.${res.data.message}`),
        res.data.ok ? 'success' : 'error',
    );
}
async function copyUrl(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.webServiceUrl);
        toast.push(t('ui.platform.wallet.copied'), 'success');
    } catch {
        toast.push(t('ui.platform.wallet.copy_failed'), 'error');
    }
}

/* Apple */
const appleOpen = ref(false);
const appleForm = ref({
    enabled: props.apple.enabled,
    pass_type_id: props.apple.pass_type_id ?? '',
    team_id: props.apple.team_id ?? '',
    certificate_password: '',
});
const certificate = ref<File | null>(null);
const wwdr = ref<File | null>(null);
const appleErrors = ref<Record<string, string>>({});
const savingApple = ref(false);
function openApple(): void {
    appleForm.value = {
        enabled: props.apple.enabled || !props.apple.has_certificate,
        pass_type_id: props.apple.pass_type_id ?? '',
        team_id: props.apple.team_id ?? '',
        certificate_password: '',
    };
    certificate.value = null;
    wwdr.value = null;
    appleErrors.value = {};
    appleOpen.value = true;
}
const pick = (e: Event): File | null => (e.target as HTMLInputElement).files?.[0] ?? null;
function saveApple(): void {
    savingApple.value = true;
    const data: Record<string, unknown> = {
        enabled: appleForm.value.enabled,
        pass_type_id: appleForm.value.pass_type_id || null,
        team_id: appleForm.value.team_id || null,
    };
    if (appleForm.value.certificate_password) data.certificate_password = appleForm.value.certificate_password;
    if (certificate.value) data.certificate = certificate.value;
    if (wwdr.value) data.wwdr = wwdr.value;
    router.post(
        cu('/wallet/apple'),
        { ...data, _method: 'put' },
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                appleOpen.value = false;
                toast.push(t('ui.platform.saved'), 'success');
            },
            onError: (e) => (appleErrors.value = e),
            onFinish: () => (savingApple.value = false),
        },
    );
}

/* Google */
const googleOpen = ref(false);
const googleForm = ref({ enabled: props.google.enabled, issuer_id: props.google.issuer_id ?? '', service_account: '' });
const googleErrors = ref<Record<string, string>>({});
const savingGoogle = ref(false);
function openGoogle(): void {
    googleForm.value = {
        enabled: props.google.enabled || !props.google.has_key,
        issuer_id: props.google.issuer_id ?? '',
        service_account: '',
    };
    googleErrors.value = {};
    googleOpen.value = true;
}
async function readKeyFile(e: Event): Promise<void> {
    const file = pick(e);
    if (!file) return;
    if (file.size > 10000) return void toast.push(t('ui.platform.wallet.google.file_too_big'), 'error');
    googleForm.value.service_account = await file.text();
}
function saveGoogle(): void {
    savingGoogle.value = true;
    router.put(
        cu('/wallet/google'),
        { ...googleForm.value, service_account: googleForm.value.service_account || null },
        {
            preserveScroll: true,
            onSuccess: () => {
                googleOpen.value = false;
                toast.push(t('ui.platform.saved'), 'success');
            },
            onError: (e) => (googleErrors.value = e),
            onFinish: () => (savingGoogle.value = false),
        },
    );
}

/* Nearby ceilings */
const nearbyOpen = ref(false);
const capsFrom = () => ({
    max_radius_m: String(props.nearby.max_radius_m),
    max_per_day: String(props.nearby.max_per_day),
    max_per_week: String(props.nearby.max_per_week),
    min_gap_hours: String(props.nearby.min_gap_hours),
});
const caps = ref(capsFrom());
const capErrors = ref<Record<string, string>>({});
const savingCaps = ref(false);
function openNearby(): void {
    caps.value = capsFrom();
    capErrors.value = {};
    nearbyOpen.value = true;
}
function saveCaps(): void {
    savingCaps.value = true;
    const c = caps.value;
    router.put(
        cu('/wallet/nearby'),
        {
            max_radius_m: Number(c.max_radius_m),
            max_per_day: Number(c.max_per_day),
            max_per_week: Number(c.max_per_week),
            min_gap_hours: Number(c.min_gap_hours),
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                nearbyOpen.value = false;
                toast.push(t('ui.platform.saved'), 'success');
            },
            onError: (e) => (capErrors.value = e),
            onFinish: () => (savingCaps.value = false),
        },
    );
}
const kpis = computed(() => [
    { label: t('ui.platform.wallet.stats.cards'), value: props.stats.cards },
    { label: t('ui.platform.wallet.stats.apple'), value: props.stats.apple },
    { label: t('ui.platform.wallet.stats.google'), value: props.stats.google },
    { label: t('ui.platform.wallet.stats.salons'), value: props.stats.salons },
]);
const secret = (set: boolean): string => (set ? t('ui.platform.wallet.stored') : t('ui.platform.wallet.missing'));
</script>

<template>
    <PlatformLayout :title="t('ui.platform.nav.wallet')">
        <div class="flex flex-col gap-6">
            <header>
                <h1 class="font-display text-h2">{{ t('ui.platform.nav.wallet') }}</h1>
                <p class="mt-1 max-w-2xl text-body text-text-secondary">{{ t('ui.platform.wallet.subtitle') }}</p>
            </header>

            <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div v-for="k in kpis" :key="k.label" class="rounded-card border border-border bg-surface p-5 shadow-sm">
                    <p class="text-caption text-text-secondary">{{ k.label }}</p>
                    <p class="mt-2 text-h2 tabular">{{ fmt(k.value) }}</p>
                </div>
            </section>

            <div class="grid gap-5 xl:grid-cols-2">
                <!-- Apple -->
                <section class="flex flex-col gap-4 rounded-card border border-border bg-surface p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="grid h-10 w-10 place-items-center rounded-input bg-primary text-on-primary"><Apple class="h-5 w-5" aria-hidden="true" /></span>
                            <div>
                                <h2 class="text-h4">{{ t('ui.wallet.apple_wallet') }}</h2>
                                <p class="text-caption text-text-secondary">{{ t('ui.platform.wallet.apple.covers') }}</p>
                            </div>
                        </div>
                        <SbBadge :tone="apple.enabled ? 'success' : 'neutral'" dot>
                            {{
                                apple.enabled ? t('ui.platform.wallet.on') : t('ui.platform.wallet.off')
                            }}
                        </SbBadge>
                    </div>
                    <dl class="grid gap-2 text-label sm:grid-cols-2">
                        <div>
                            <dt class="text-caption text-text-secondary">{{ t('ui.platform.wallet.apple.pass_type') }}</dt>
                            <dd class="truncate" dir="ltr">{{ apple.pass_type_id || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-caption text-text-secondary">{{ t('ui.platform.wallet.apple.team') }}</dt>
                            <dd dir="ltr">{{ apple.team_id || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-caption text-text-secondary">{{ t('ui.platform.wallet.apple.certificate') }}</dt>
                            <dd>{{ secret(apple.has_certificate) }}</dd>
                        </div>
                        <div>
                            <dt class="text-caption text-text-secondary">{{ t('ui.platform.wallet.apple.wwdr') }}</dt>
                            <dd>{{ apple.has_wwdr ? t('ui.platform.wallet.stored') : t('ui.platform.wallet.apple.wwdr_default') }}</dd>
                        </div>
                    </dl>
                    <div class="flex flex-col gap-1 rounded-input bg-surface-muted p-3">
                        <span class="text-caption text-text-secondary">{{ t('ui.platform.wallet.apple.web_service') }}</span>
                        <div class="flex items-center gap-2">
                            <code class="min-w-0 flex-1 truncate text-caption" dir="ltr">{{ webServiceUrl }}</code>
                            <SbButton size="sm" variant="ghost" icon-only :label="t('ui.platform.wallet.copy')" @click="copyUrl">
                                <Copy class="h-4 w-4" aria-hidden="true" />
                            </SbButton>
                        </div>
                    </div>
                    <div
                        v-if="checks.apple"
                        :class="[
                            'flex items-start gap-2 rounded-input px-3 py-2 text-caption',
                            checks.apple.ok ? 'bg-success-soft text-success' : 'bg-error-soft text-error',
                        ]"
                        role="status"
                    >
                        <CheckCircle2 v-if="checks.apple.ok" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" /><XCircle
                            v-else
                            class="mt-0.5 h-4 w-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span>
                            {{ t(`ui.platform.wallet.check.${checks.apple.message}`) }} · {{ when(checks.apple.at) }}
                            <template v-if="checks.apple.details?.expires_at">
                                · {{ t('ui.platform.wallet.expires', { date: when(checks.apple.details.expires_at) }) }}</template>
                        </span>
                    </div>
                    <div class="mt-auto flex flex-wrap justify-end gap-2">
                        <SbButton variant="ghost" :loading="testing === 'apple'" :disabled="!apple.enabled" @click="test('apple')">
                            <PlugZap class="h-4 w-4" aria-hidden="true" />{{ t('ui.platform.wallet.test') }}
                        </SbButton>
                        <SbButton variant="secondary" @click="openApple">
                            <Settings2 class="h-4 w-4" aria-hidden="true" />{{ t('ui.platform.wallet.configure') }}
                        </SbButton>
                    </div>
                </section>

                <!-- Google -->
                <section class="flex flex-col gap-4 rounded-card border border-border bg-surface p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="grid h-10 w-10 place-items-center rounded-input bg-info-soft text-info"><Smartphone class="h-5 w-5" aria-hidden="true" /></span>
                            <div>
                                <h2 class="text-h4">{{ t('ui.wallet.google_wallet') }}</h2>
                                <p class="text-caption text-text-secondary">{{ t('ui.platform.wallet.google.covers') }}</p>
                            </div>
                        </div>
                        <SbBadge :tone="google.enabled ? 'success' : 'neutral'" dot>
                            {{
                                google.enabled ? t('ui.platform.wallet.on') : t('ui.platform.wallet.off')
                            }}
                        </SbBadge>
                    </div>
                    <dl class="grid gap-2 text-label sm:grid-cols-2">
                        <div>
                            <dt class="text-caption text-text-secondary">{{ t('ui.platform.wallet.google.issuer') }}</dt>
                            <dd dir="ltr">{{ google.issuer_id || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-caption text-text-secondary">{{ t('ui.platform.wallet.google.account') }}</dt>
                            <dd class="truncate" dir="ltr">{{ google.client_email || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-caption text-text-secondary">{{ t('ui.platform.wallet.google.key') }}</dt>
                            <dd>{{ secret(google.has_key) }}</dd>
                        </div>
                    </dl>
                    <div
                        v-if="checks.google"
                        :class="[
                            'flex items-start gap-2 rounded-input px-3 py-2 text-caption',
                            checks.google.ok ? 'bg-success-soft text-success' : 'bg-error-soft text-error',
                        ]"
                        role="status"
                    >
                        <CheckCircle2 v-if="checks.google.ok" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" /><XCircle
                            v-else
                            class="mt-0.5 h-4 w-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span>{{ t(`ui.platform.wallet.check.${checks.google.message}`) }} · {{ when(checks.google.at) }}</span>
                    </div>
                    <div class="mt-auto flex flex-wrap justify-end gap-2">
                        <SbButton variant="ghost" :loading="testing === 'google'" :disabled="!google.enabled" @click="test('google')">
                            <PlugZap class="h-4 w-4" aria-hidden="true" />{{ t('ui.platform.wallet.test') }}
                        </SbButton>
                        <SbButton variant="secondary" @click="openGoogle">
                            <Settings2 class="h-4 w-4" aria-hidden="true" />{{ t('ui.platform.wallet.configure') }}
                        </SbButton>
                    </div>
                </section>

                <!-- Nearby ceilings -->
                <section class="flex flex-col gap-4 rounded-card border border-border bg-surface p-5 shadow-sm xl:col-span-2">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="grid h-10 w-10 place-items-center rounded-input bg-accent-soft text-accent"><MapPin class="h-5 w-5" aria-hidden="true" /></span>
                            <div>
                                <h2 class="text-h4">{{ t('ui.platform.wallet.nearby.title') }}</h2>
                                <p class="text-caption text-text-secondary">{{ t('ui.platform.wallet.nearby.hint') }}</p>
                            </div>
                        </div>
                        <SbButton variant="secondary" @click="openNearby">
                            <Settings2 class="h-4 w-4" aria-hidden="true" />{{ t('ui.platform.wallet.configure') }}
                        </SbButton>
                    </div>
                    <dl class="grid grid-cols-2 gap-3 md:grid-cols-4">
                        <div class="rounded-input bg-surface-muted p-3">
                            <dt class="text-caption text-text-secondary">{{ t('ui.platform.wallet.nearby.radius') }}</dt>
                            <dd class="text-h4 tabular">{{ t('ui.nearby.m', { n: fmt(nearby.max_radius_m) }) }}</dd>
                        </div>
                        <div class="rounded-input bg-surface-muted p-3">
                            <dt class="text-caption text-text-secondary">{{ t('ui.platform.wallet.nearby.per_day') }}</dt>
                            <dd class="text-h4 tabular">{{ fmt(nearby.max_per_day) }}</dd>
                        </div>
                        <div class="rounded-input bg-surface-muted p-3">
                            <dt class="text-caption text-text-secondary">{{ t('ui.platform.wallet.nearby.per_week') }}</dt>
                            <dd class="text-h4 tabular">{{ fmt(nearby.max_per_week) }}</dd>
                        </div>
                        <div class="rounded-input bg-surface-muted p-3">
                            <dt class="text-caption text-text-secondary">{{ t('ui.platform.wallet.nearby.gap') }}</dt>
                            <dd class="text-h4 tabular">{{ t('ui.platform.wallet.nearby.hours', { n: fmt(nearby.min_gap_hours) }) }}</dd>
                        </div>
                    </dl>
                </section>
            </div>
        </div>

        <SbDrawer
            v-model:open="appleOpen"
            :title="t('ui.wallet.apple_wallet')"
            :description="t('ui.platform.wallet.apple.drawer_hint')"
            size="md"
        >
            <form id="apple-form" class="flex flex-col gap-4" @submit.prevent="saveApple">
                <SbInput
                    v-model="appleForm.pass_type_id"
                    :label="t('ui.platform.wallet.apple.pass_type')"
                    placeholder="pass.com.example.card"
                    :error="appleErrors.pass_type_id"
                    ltr
                />
                <SbInput v-model="appleForm.team_id" :label="t('ui.platform.wallet.apple.team')" :error="appleErrors.team_id" ltr />
                <label class="flex flex-col gap-1.5 text-label">
                    {{ t('ui.platform.wallet.apple.certificate_file') }}
                    <input
                        type="file"
                        accept=".p12,application/x-pkcs12"
                        class="text-caption file:me-3 file:rounded-input file:border-0 file:bg-surface-muted file:px-3 file:py-2"
                        @change="certificate = pick($event)"
                    />
                    <span class="text-caption text-text-secondary">{{
                        apple.has_certificate ? t('ui.platform.wallet.keep_hint') : t('ui.platform.wallet.apple.certificate_hint')
                    }}</span>
                    <span v-if="appleErrors.certificate" class="text-caption text-error">{{ appleErrors.certificate }}</span>
                </label>
                <SbInput
                    v-model="appleForm.certificate_password"
                    type="password"
                    autocomplete="new-password"
                    :label="t('ui.platform.wallet.apple.password')"
                    :hint="apple.has_password ? t('ui.platform.wallet.keep_hint') : undefined"
                    :error="appleErrors.certificate_password"
                />
                <label class="flex flex-col gap-1.5 text-label">
                    {{ t('ui.platform.wallet.apple.wwdr_file') }}
                    <input
                        type="file"
                        accept=".cer,.pem,.crt"
                        class="text-caption file:me-3 file:rounded-input file:border-0 file:bg-surface-muted file:px-3 file:py-2"
                        @change="wwdr = pick($event)"
                    />
                    <span class="text-caption text-text-secondary">{{ t('ui.platform.wallet.apple.wwdr_hint') }}</span>
                    <span v-if="appleErrors.wwdr" class="text-caption text-error">{{ appleErrors.wwdr }}</span>
                </label>
                <SbCheckbox
                    v-model="appleForm.enabled"
                    :label="t('ui.platform.wallet.enable')"
                    :description="t('ui.platform.wallet.enable_hint')"
                />
                <p class="flex items-start gap-2 rounded-input bg-surface-muted px-3 py-2 text-caption text-text-secondary">
                    <KeyRound class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />{{ t('ui.platform.wallet.encrypted') }}
                </p>
            </form>
            <template #footer>
                <SbButton variant="ghost" @click="appleOpen = false">{{ t('ui.common.cancel') }}</SbButton>
                <SbButton type="submit" form="apple-form" :loading="savingApple">{{ t('ui.common.save') }}</SbButton>
            </template>
        </SbDrawer>

        <SbDrawer
            v-model:open="googleOpen"
            :title="t('ui.wallet.google_wallet')"
            :description="t('ui.platform.wallet.google.drawer_hint')"
            size="md"
        >
            <form id="google-form" class="flex flex-col gap-4" @submit.prevent="saveGoogle">
                <SbInput
                    v-model="googleForm.issuer_id"
                    inputmode="numeric"
                    :label="t('ui.platform.wallet.google.issuer')"
                    :error="googleErrors.issuer_id"
                    ltr
                />
                <label class="flex flex-col gap-1.5 text-label">
                    {{ t('ui.platform.wallet.google.key_file') }}
                    <input
                        type="file"
                        accept=".json,application/json"
                        class="text-caption file:me-3 file:rounded-input file:border-0 file:bg-surface-muted file:px-3 file:py-2"
                        @change="readKeyFile"
                    />
                </label>
                <SbTextarea
                    v-model="googleForm.service_account"
                    :label="t('ui.platform.wallet.google.key_json')"
                    :hint="google.has_key ? t('ui.platform.wallet.keep_hint') : t('ui.platform.wallet.google.key_hint')"
                    :error="googleErrors.service_account"
                    :rows="6"
                    dir="ltr"
                />
                <SbCheckbox
                    v-model="googleForm.enabled"
                    :label="t('ui.platform.wallet.enable')"
                    :description="t('ui.platform.wallet.enable_hint')"
                />
                <p class="flex items-start gap-2 rounded-input bg-surface-muted px-3 py-2 text-caption text-text-secondary">
                    <KeyRound class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />{{ t('ui.platform.wallet.encrypted') }}
                </p>
            </form>
            <template #footer>
                <SbButton variant="ghost" @click="googleOpen = false">{{ t('ui.common.cancel') }}</SbButton>
                <SbButton type="submit" form="google-form" :loading="savingGoogle">{{ t('ui.common.save') }}</SbButton>
            </template>
        </SbDrawer>

        <SbDrawer
            v-model:open="nearbyOpen"
            :title="t('ui.platform.wallet.nearby.title')"
            :description="t('ui.platform.wallet.nearby.drawer_hint')"
            size="md"
        >
            <form id="caps-form" class="grid gap-4 sm:grid-cols-2" @submit.prevent="saveCaps">
                <SbInput
                    v-model="caps.max_radius_m"
                    type="number"
                    inputmode="numeric"
                    :label="t('ui.platform.wallet.nearby.radius')"
                    :hint="t('ui.platform.wallet.nearby.radius_hint', { max: fmt(nearby.ceiling_radius_m) })"
                    :error="capErrors.max_radius_m"
                    ltr
                />
                <SbInput
                    v-model="caps.max_per_day"
                    type="number"
                    inputmode="numeric"
                    :label="t('ui.platform.wallet.nearby.per_day')"
                    :hint="t('ui.platform.wallet.nearby.range', { min: 1, max: 5 })"
                    :error="capErrors.max_per_day"
                    ltr
                />
                <SbInput
                    v-model="caps.max_per_week"
                    type="number"
                    inputmode="numeric"
                    :label="t('ui.platform.wallet.nearby.per_week')"
                    :hint="t('ui.platform.wallet.nearby.range', { min: 1, max: 14 })"
                    :error="capErrors.max_per_week"
                    ltr
                />
                <SbInput
                    v-model="caps.min_gap_hours"
                    type="number"
                    inputmode="numeric"
                    :label="t('ui.platform.wallet.nearby.gap')"
                    :hint="t('ui.platform.wallet.nearby.range', { min: 1, max: 168 })"
                    :error="capErrors.min_gap_hours"
                    ltr
                />
                <p class="text-caption text-text-secondary sm:col-span-2">{{ t('ui.platform.wallet.nearby.immediate') }}</p>
            </form>
            <template #footer>
                <SbButton variant="ghost" @click="nearbyOpen = false">{{ t('ui.common.cancel') }}</SbButton>
                <SbButton type="submit" form="caps-form" :loading="savingCaps">{{ t('ui.common.save') }}</SbButton>
            </template>
        </SbDrawer>
    </PlatformLayout>
</template>
