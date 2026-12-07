<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Apple, CheckCircle2, ImagePlus, Palette, QrCode, ScanLine, Smartphone, Stamp, Trash2, WalletCards } from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AddonUnlock, { type AddonOfferDto } from '@/Components/Billing/AddonUnlock.vue';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbCheckbox from '@/Components/Ui/SbCheckbox.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbTabs from '@/Components/Ui/SbTabs.vue';
import SbTextarea from '@/Components/Ui/SbTextarea.vue';
import WalletCardPreview from '@/Components/Wallet/WalletCardPreview.vue';
import type { CardDesign, L, ScannedCard, StampIcon } from '@/Components/Wallet/types';
import { json, newIdempotencyKey } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

/** Dashboard → Wallet cards (Phase 16, ADR-021): the card designer, the desk scan and adoption. */
interface Program {
    id: string;
    name: L;
    is_active: boolean;
    required: number;
    reward_label: { en: string; ar: string };
    design: CardDesign;
    terms: { en?: string; ar?: string };
    card_active: boolean;
    saved: boolean;
}
type Preset = Pick<CardDesign, 'background' | 'text' | 'accent' | 'stamp' | 'empty' | 'icon' | 'frame' | 'empty_style' | 'layout'>;
const props = defineProps<{
    locked: boolean;
    offer: AddonOfferDto | null;
    loyaltyOn: boolean;
    programs: Program[];
    presets: Record<string, Preset>;
    icons: StampIcon[];
    logoUrl: string;
    salonName: L | null;
    providers: { apple: boolean; google: boolean };
    stats: { cards: number; apple: number; google: number; desk_stamps_30d: number; new_30d: number } | null;
    can: { manage: boolean; stamp: boolean };
}>();

const { t, locale } = useI18n();
const tr = useTr();
const toast = useToast();
const salon = computed(() => tr(props.salonName));
const fmt = (n: number): string => new Intl.NumberFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB').format(n);
const logoSrc = (path: string | null): string | null => (path ? `${props.logoUrl}?path=${encodeURIComponent(path)}` : null);
const uiLocale = computed<'ar' | 'en'>(() => (locale.value === 'ar' ? 'ar' : 'en'));

const kpis = computed(() =>
    props.stats
        ? [
              {
                  label: t('ui.wallet.stats.cards'),
                  value: props.stats.cards,
                  hint: t('ui.wallet.stats.new_30d', { n: fmt(props.stats.new_30d) }),
              },
              { label: t('ui.wallet.stats.apple'), value: props.stats.apple, hint: t('ui.wallet.stats.installed') },
              { label: t('ui.wallet.stats.google'), value: props.stats.google, hint: t('ui.wallet.stats.installed') },
              { label: t('ui.wallet.stats.desk'), value: props.stats.desk_stamps_30d, hint: t('ui.wallet.stats.last_30') },
          ]
        : [],
);

/* ── Designer (side panel) ─────────────────────────────────────────────── */
const designing = ref<Program | null>(null);
const designerOpen = ref(false);
const draft = ref<CardDesign | null>(null);
const terms = ref({ en: '', ar: '' });
const live = ref(true);
const previewLocale = ref<'ar' | 'en'>('en');
const section = ref('style');
const saving = ref(false);
const errors = ref<Record<string, string>>({});
const uploading = ref(false);

function openDesigner(p: Program): void {
    designing.value = p;
    draft.value = JSON.parse(JSON.stringify(p.design)) as CardDesign;
    terms.value = { en: p.terms.en ?? '', ar: p.terms.ar ?? '' };
    live.value = p.saved ? p.card_active : true;
    previewLocale.value = uiLocale.value;
    section.value = 'style';
    errors.value = {};
    designerOpen.value = true;
}
function applyPreset(key: string): void {
    if (!draft.value) return;
    Object.assign(draft.value, props.presets[key], { preset: key });
}
function touch(): void {
    if (draft.value) draft.value.preset = 'custom';
}
const colorFields = computed(() => [
    { key: 'background' as const, label: t('ui.wallet.design.background') },
    { key: 'text' as const, label: t('ui.wallet.design.text') },
    { key: 'accent' as const, label: t('ui.wallet.design.accent') },
    { key: 'stamp' as const, label: t('ui.wallet.design.stamp') },
    { key: 'empty' as const, label: t('ui.wallet.design.empty') },
]);
const layoutOptions = computed(() =>
    ['rows_5', 'rows_4', 'two_rows', 'one_row'].map((v) => ({ value: v, label: t(`ui.wallet.design.layout_${v}`) })),
);
const frameOptions = computed(() => ['circle', 'square', 'none'].map((v) => ({ value: v, label: t(`ui.wallet.design.frame_${v}`) })));
const emptyOptions = computed(() => ['outline', 'faded', 'solid'].map((v) => ({ value: v, label: t(`ui.wallet.design.empty_${v}`) })));

function xsrf(): string {
    const cookie = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='));
    return cookie ? decodeURIComponent(cookie.split('=')[1] ?? '') : '';
}
async function uploadLogo(e: Event): Promise<void> {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';
    if (!file || !draft.value) return;
    if (file.size > 2 * 1024 * 1024) return void toast.push(t('ui.wallet.design.logo_too_big'), 'error');
    uploading.value = true;
    const body = new FormData();
    body.append('logo', file);
    try {
        const res = await fetch('/wallet/logo', {
            method: 'POST',
            body,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrf(), 'X-Requested-With': 'XMLHttpRequest' },
        });
        const payload = (await res.json().catch(() => ({}))) as { data?: { path: string }; message?: string };
        if (!res.ok || !payload.data) throw new Error(payload.message ?? t('ui.wallet.design.logo_failed'));
        draft.value.logo = payload.data.path;
    } catch (err) {
        toast.push(err instanceof Error ? err.message : t('ui.wallet.design.logo_failed'), 'error');
    } finally {
        uploading.value = false;
    }
}
function save(): void {
    if (!designing.value || !draft.value) return;
    saving.value = true;
    router.put(
        `/wallet/programs/${designing.value.id}/design`,
        { design: draft.value, terms: terms.value, is_active: live.value },
        {
            preserveScroll: true,
            onSuccess: () => (designerOpen.value = false),
            onError: (e) => {
                errors.value = e;
                toast.push(t('ui.wallet.design.save_failed'), 'error');
            },
            onFinish: () => (saving.value = false),
        },
    );
}
const programStatus = (p: Program): { tone: 'success' | 'neutral' | 'warning'; label: string } =>
    !p.saved
        ? { tone: 'warning', label: t('ui.wallet.status.not_designed') }
        : p.card_active && p.is_active
          ? { tone: 'success', label: t('ui.wallet.status.live') }
          : { tone: 'neutral', label: t('ui.wallet.status.off') };

/* ── Desk scan (side panel) ────────────────────────────────────────────── */
const scanOpen = ref(false);
const code = ref('');
const scanning = ref(false);
const scanError = ref<string | null>(null);
const found = ref<ScannedCard | null>(null);
const stamping = ref(false);
const stamped = ref(false);
let stampKey = newIdempotencyKey();
const codeInput = ref<HTMLElement | null>(null);

async function openScan(): Promise<void> {
    scanOpen.value = true;
    resetScan();
    await nextTick();
    codeInput.value?.querySelector('input')?.focus();
}
function resetScan(): void {
    code.value = '';
    found.value = null;
    scanError.value = null;
    stamped.value = false;
    stampKey = newIdempotencyKey();
}
async function lookup(): Promise<void> {
    if (code.value.trim() === '') return;
    scanning.value = true;
    scanError.value = null;
    found.value = null;
    stamped.value = false;
    const res = await json<ScannedCard>('POST', '/wallet/scan', { code: code.value.trim() });
    scanning.value = false;
    if (res.ok) {
        found.value = res.data;
        stampKey = newIdempotencyKey();
        return;
    }
    scanError.value = res.code === 'NOT_FOUND' ? t('ui.wallet.scan.not_found') : (res.message ?? t('ui.wallet.scan.failed'));
}
async function stamp(): Promise<void> {
    if (!found.value) return;
    stamping.value = true;
    const res = await json<ScannedCard>('POST', `/wallet/passes/${found.value.id}/stamp`, {}, { 'Idempotency-Key': stampKey });
    stamping.value = false;
    if (res.ok) {
        found.value = res.data;
        stamped.value = true;
        toast.push(res.data.reward_ready ? t('ui.wallet.scan.reward_unlocked') : t('ui.wallet.scan.stamped'), 'success');
        return;
    }
    if (res.code === 'NETWORK') return void toast.push(t('ui.wallet.scan.offline'), 'error');
    scanError.value = res.message ?? t('ui.wallet.scan.failed');
}
</script>

<template>
    <AppLayout :title="t('nav.wallet')">
        <div class="flex flex-col gap-6">
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="font-display text-h2">{{ t('nav.wallet') }}</h1>
                    <p class="mt-1 max-w-2xl text-body text-text-secondary">{{ t('ui.wallet.subtitle') }}</p>
                </div>
                <SbButton v-if="!locked && loyaltyOn && can.stamp" @click="openScan">
                    <ScanLine class="h-4 w-4" aria-hidden="true" />{{ t('ui.wallet.scan.open') }}
                </SbButton>
            </header>

            <AddonUnlock
                v-if="locked"
                :offer="offer"
                :icon="WalletCards"
                :title="t('ui.wallet.unlock.title')"
                :description="t('ui.wallet.unlock.body')"
                :benefits="[t('ui.wallet.unlock.b1'), t('ui.wallet.unlock.b2'), t('ui.wallet.unlock.b3'), t('ui.wallet.unlock.b4')]"
            />

            <SbEmptyState
                v-else-if="!loyaltyOn"
                :icon="Stamp"
                :title="t('ui.wallet.no_loyalty.title')"
                :description="t('ui.wallet.no_loyalty.body')"
            >
                <Link href="/loyalty" class="text-label font-semibold text-accent underline-offset-4 hover:underline">
                    {{
                        t('ui.wallet.no_loyalty.cta')
                    }}
                </Link>
            </SbEmptyState>

            <template v-else>
                <section class="grid grid-cols-2 gap-3 lg:grid-cols-4" :aria-label="t('ui.wallet.stats.title')">
                    <div v-for="k in kpis" :key="k.label" class="rounded-card border border-border bg-surface p-5 shadow-sm">
                        <p class="text-caption text-text-secondary">{{ k.label }}</p>
                        <p class="mt-2 text-h2 tabular">{{ fmt(k.value) }}</p>
                        <p class="mt-1 text-caption text-text-secondary">{{ k.hint }}</p>
                    </div>
                </section>

                <section class="flex flex-wrap items-center gap-2 rounded-card border border-border bg-surface px-4 py-3 text-label">
                    <span class="me-2 text-text-secondary">{{ t('ui.wallet.providers.title') }}</span>
                    <SbBadge :tone="providers.apple ? 'success' : 'neutral'" dot>
                        <Apple class="h-3.5 w-3.5" aria-hidden="true" />{{ t('ui.wallet.apple_wallet') }} ·
                        {{ providers.apple ? t('ui.wallet.providers.on') : t('ui.wallet.providers.soon') }}
                    </SbBadge>
                    <SbBadge :tone="providers.google ? 'success' : 'neutral'" dot>
                        <Smartphone class="h-3.5 w-3.5" aria-hidden="true" />{{ t('ui.wallet.google_wallet') }} ·
                        {{ providers.google ? t('ui.wallet.providers.on') : t('ui.wallet.providers.soon') }}
                    </SbBadge>
                    <SbBadge tone="success" dot>
                        <QrCode class="h-3.5 w-3.5" aria-hidden="true" />{{ t('ui.wallet.providers.web') }}
                    </SbBadge>
                </section>

                <SbEmptyState
                    v-if="programs.length === 0"
                    :icon="Stamp"
                    :title="t('ui.wallet.no_cards.title')"
                    :description="t('ui.wallet.no_cards.body')"
                >
                    <Link href="/loyalty" class="text-label font-semibold text-accent underline-offset-4 hover:underline">
                        {{
                            t('ui.wallet.no_cards.cta')
                        }}
                    </Link>
                </SbEmptyState>

                <section v-else class="grid gap-5 lg:grid-cols-2">
                    <article
                        v-for="p in programs"
                        :key="p.id"
                        class="flex flex-col gap-5 rounded-card border border-border bg-surface p-5 shadow-sm"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="truncate text-h4">{{ tr(p.name) }}</h2>
                                <p class="text-caption text-text-secondary">
                                    {{ t('ui.wallet.program_line', { n: p.required, reward: p.reward_label[uiLocale] }) }}
                                </p>
                            </div>
                            <SbBadge :tone="programStatus(p).tone" dot>{{ programStatus(p).label }}</SbBadge>
                        </div>
                        <div class="mx-auto w-full max-w-sm">
                            <WalletCardPreview
                                :design="p.design"
                                :icons="icons"
                                :required="p.required"
                                :stamps="Math.min(3, p.required - 1)"
                                :salon="salon"
                                :program="tr(p.name)"
                                :member="t('ui.wallet.preview.member')"
                                :reward="p.reward_label[uiLocale]"
                                :logo-url="logoSrc(p.design.logo)"
                                :locale="uiLocale"
                            />
                        </div>
                        <p v-if="!p.is_active" class="rounded-input bg-warning-soft px-3 py-2 text-caption text-warning">
                            {{ t('ui.wallet.program_off') }}
                        </p>
                        <div v-if="can.manage" class="flex justify-end">
                            <SbButton variant="secondary" @click="openDesigner(p)">
                                <Palette class="h-4 w-4" aria-hidden="true" />{{
                                    p.saved ? t('ui.wallet.design.edit') : t('ui.wallet.design.create')
                                }}
                            </SbButton>
                        </div>
                    </article>
                </section>
            </template>
        </div>

        <!-- Designer -->
        <SbDrawer
            v-model:open="designerOpen"
            :title="designing ? t('ui.wallet.design.title', { name: tr(designing.name) }) : ''"
            :description="t('ui.wallet.design.hint')"
            size="lg"
        >
            <div v-if="designing && draft" class="flex flex-col gap-6">
                <div class="sticky top-0 z-10 -mx-1 flex flex-col gap-3 bg-surface px-1 pb-3">
                    <div class="mx-auto w-full max-w-sm">
                        <WalletCardPreview
                            :design="draft"
                            :icons="icons"
                            :required="designing.required"
                            :stamps="Math.min(3, designing.required - 1)"
                            :salon="salon"
                            :program="tr(designing.name)"
                            :member="t('ui.wallet.preview.member')"
                            :reward="designing.reward_label[previewLocale]"
                            :logo-url="logoSrc(draft.logo)"
                            :locale="previewLocale"
                        />
                    </div>
                    <div class="flex justify-center gap-2" role="group" :aria-label="t('ui.wallet.design.preview_language')">
                        <button
                            v-for="l in ['en', 'ar'] as const"
                            :key="l"
                            type="button"
                            :aria-pressed="previewLocale === l"
                            :class="[
                                'h-8 rounded-full px-3 text-caption',
                                previewLocale === l ? 'bg-primary text-on-primary' : 'bg-surface-muted text-text-secondary',
                            ]"
                            @click="previewLocale = l"
                        >
                            {{ t(`ui.wallet.design.lang_${l}`) }}
                        </button>
                    </div>
                </div>

                <SbTabs
                    v-model="section"
                    :tabs="[
                        { value: 'style', label: t('ui.wallet.design.tab_style') },
                        { value: 'brand', label: t('ui.wallet.design.tab_brand') },
                        { value: 'text', label: t('ui.wallet.design.tab_text') },
                    ]"
                />

                <div v-show="section === 'style'" class="flex flex-col gap-6">
                    <fieldset class="flex flex-col gap-3">
                        <legend class="mb-2 text-label font-semibold">{{ t('ui.wallet.design.presets') }}</legend>
                        <div class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                            <button
                                v-for="(p, key) in presets"
                                :key="key"
                                type="button"
                                :aria-pressed="draft.preset === key"
                                :class="[
                                    'flex flex-col items-center gap-1.5 rounded-input border p-2 text-caption',
                                    draft.preset === key ? 'border-accent ring-2 ring-accent' : 'border-border hover:border-text-secondary',
                                ]"
                                @click="applyPreset(String(key))"
                            >
                                <span class="flex h-9 w-full items-center justify-center rounded-md" :style="{ background: p.background }">
                                    <span class="h-3.5 w-3.5 rounded-full" :style="{ background: p.accent }"></span>
                                </span>
                                {{ t(`ui.wallet.preset.${key}`) }}
                            </button>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend class="mb-2 text-label font-semibold">{{ t('ui.wallet.design.icon') }}</legend>
                        <div class="grid grid-cols-5 gap-2">
                            <!-- eslint-disable vue/no-v-html -- icon SVGs come from the server\'s fixed StampIcons catalog, never from input -->
                            <button
                                v-for="i in icons"
                                :key="i.key"
                                type="button"
                                :title="i.label[uiLocale]"
                                :aria-label="i.label[uiLocale]"
                                :aria-pressed="draft.icon === i.key"
                                :class="[
                                    'icon-btn grid aspect-square place-items-center rounded-input border',
                                    draft.icon === i.key
                                        ? 'border-accent bg-accent-soft text-accent'
                                        : 'border-border text-text-secondary hover:text-text-primary',
                                ]"
                                @click="((draft.icon = i.key), touch())"
                                v-html="i.svg"
                            ></button>
                            <!-- eslint-enable vue/no-v-html -->
                        </div>
                    </fieldset>

                    <div class="grid gap-3 sm:grid-cols-3">
                        <SbSelect v-model="draft.layout" :label="t('ui.wallet.design.layout')" :options="layoutOptions" />
                        <SbSelect
                            v-model="draft.frame"
                            :label="t('ui.wallet.design.frame')"
                            :options="frameOptions"
                            @update:model-value="touch"
                        />
                        <SbSelect
                            v-model="draft.empty_style"
                            :label="t('ui.wallet.design.empty_style')"
                            :options="emptyOptions"
                            @update:model-value="touch"
                        />
                    </div>

                    <fieldset>
                        <legend class="mb-2 text-label font-semibold">{{ t('ui.wallet.design.colours') }}</legend>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                            <label v-for="c in colorFields" :key="c.key" class="flex flex-col gap-1.5 text-caption text-text-secondary">
                                {{ c.label }}
                                <span class="flex h-10 items-center gap-2 rounded-input border border-border px-2">
                                    <input
                                        v-model="draft[c.key]"
                                        type="color"
                                        class="h-6 w-6 cursor-pointer rounded border-0 bg-transparent p-0"
                                        @input="touch"
                                    />
                                    <span class="text-caption tabular uppercase text-text-primary" dir="ltr">{{ draft[c.key] }}</span>
                                </span>
                            </label>
                        </div>
                    </fieldset>
                </div>

                <div v-show="section === 'brand'" class="flex flex-col gap-5">
                    <div class="flex items-center gap-4 rounded-card border border-dashed border-border p-4">
                        <span class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-full bg-surface-muted">
                            <img v-if="draft.logo" :src="logoSrc(draft.logo) ?? ''" alt="" class="h-full w-full object-cover" />
                            <ImagePlus v-else class="h-5 w-5 text-text-secondary" aria-hidden="true" />
                        </span>
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <p class="text-label font-semibold">{{ t('ui.wallet.design.logo') }}</p>
                            <p class="text-caption text-text-secondary">{{ t('ui.wallet.design.logo_hint') }}</p>
                        </div>
                        <label
                            class="inline-flex h-9 cursor-pointer items-center rounded-input border border-border px-3 text-label hover:bg-surface-muted"
                        >
                            {{ uploading ? t('ui.wallet.design.uploading') : t('ui.wallet.design.upload') }}
                            <input
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                class="sr-only"
                                :disabled="uploading"
                                @change="uploadLogo"
                            />
                        </label>
                        <SbButton
                            v-if="draft.logo"
                            variant="ghost"
                            size="sm"
                            icon-only
                            :label="t('ui.wallet.design.remove_logo')"
                            @click="draft.logo = null"
                        >
                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                        </SbButton>
                    </div>
                    <SbInput
                        v-model="(draft as { wordmark: string }).wordmark"
                        :label="t('ui.wallet.design.wordmark')"
                        :hint="t('ui.wallet.design.wordmark_hint')"
                        :placeholder="salon"
                    />
                    <SbCheckbox
                        v-model="draft.show_visits"
                        :label="t('ui.wallet.design.show_visits')"
                        :description="t('ui.wallet.design.show_visits_hint')"
                    />
                    <SbCheckbox v-model="draft.show_reward" :label="t('ui.wallet.design.show_reward')" />
                </div>

                <div v-show="section === 'text'" class="flex flex-col gap-5">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <SbInput v-model="draft.label_stamps.en" :label="t('ui.wallet.design.label_stamps_en')" ltr />
                        <SbInput v-model="draft.label_stamps.ar" :label="t('ui.wallet.design.label_stamps_ar')" />
                        <SbInput v-model="draft.label_name.en" :label="t('ui.wallet.design.label_name_en')" ltr />
                        <SbInput v-model="draft.label_name.ar" :label="t('ui.wallet.design.label_name_ar')" />
                    </div>
                    <SbTextarea
                        v-model="terms.en"
                        :label="t('ui.wallet.design.terms_en')"
                        :maxlength="600"
                        :rows="4"
                        :error="errors['terms.en']"
                    />
                    <SbTextarea
                        v-model="terms.ar"
                        :label="t('ui.wallet.design.terms_ar')"
                        :maxlength="600"
                        :rows="4"
                        :error="errors['terms.ar']"
                    />
                </div>
            </div>
            <template #footer>
                <div class="flex w-full flex-wrap items-center justify-between gap-3">
                    <SbCheckbox v-model="live" :label="t('ui.wallet.design.live')" :description="t('ui.wallet.design.live_hint')" />
                    <div class="flex gap-2">
                        <SbButton variant="ghost" @click="designerOpen = false">{{ t('ui.common.cancel') }}</SbButton>
                        <SbButton :loading="saving" @click="save">{{ t('ui.common.save') }}</SbButton>
                    </div>
                </div>
            </template>
        </SbDrawer>

        <!-- Desk scan -->
        <SbDrawer v-model:open="scanOpen" :title="t('ui.wallet.scan.title')" :description="t('ui.wallet.scan.hint')" size="md">
            <div class="flex flex-col gap-5">
                <form ref="codeInput" class="flex items-end gap-2" @submit.prevent="lookup">
                    <div class="flex-1">
                        <SbInput
                            v-model="code"
                            :label="t('ui.wallet.scan.code')"
                            :placeholder="t('ui.wallet.scan.placeholder')"
                            autocomplete="off"
                            ltr
                        />
                    </div>
                    <SbButton type="submit" :loading="scanning" :disabled="code.trim() === ''">{{ t('ui.wallet.scan.find') }}</SbButton>
                </form>
                <p class="-mt-3 text-caption text-text-secondary">{{ t('ui.wallet.scan.scanner_hint') }}</p>

                <div v-if="scanError" role="alert" class="rounded-input border border-error bg-error-soft px-4 py-3 text-label text-error">
                    {{ scanError }}
                </div>

                <div
                    v-if="!found && !scanError && !scanning"
                    class="flex flex-col items-center gap-2 rounded-card border border-dashed border-border px-6 py-10 text-center"
                >
                    <QrCode class="h-8 w-8 text-text-secondary" aria-hidden="true" />
                    <p class="text-label">{{ t('ui.wallet.scan.empty') }}</p>
                </div>

                <template v-if="found">
                    <WalletCardPreview
                        :design="found.design"
                        :icons="icons"
                        :required="found.required"
                        :stamps="found.stamps"
                        :salon="found.salon"
                        :program="found.program.name"
                        :member="found.customer.name"
                        :visits="found.visits"
                        :reward="found.reward_label"
                        :logo-url="logoSrc(found.design.logo)"
                        :locale="uiLocale"
                    />
                    <dl class="grid grid-cols-3 gap-3 text-center">
                        <div class="rounded-input bg-surface-muted p-3">
                            <dt class="text-caption text-text-secondary">{{ t('ui.wallet.scan.stamps') }}</dt>
                            <dd class="text-h4 tabular" dir="ltr">{{ found.stamps }}/{{ found.required }}</dd>
                        </div>
                        <div class="rounded-input bg-surface-muted p-3">
                            <dt class="text-caption text-text-secondary">{{ t('ui.wallet.scan.visits') }}</dt>
                            <dd class="text-h4 tabular">{{ fmt(found.visits) }}</dd>
                        </div>
                        <div class="rounded-input bg-surface-muted p-3">
                            <dt class="text-caption text-text-secondary">{{ t('ui.wallet.scan.rewards') }}</dt>
                            <dd class="text-h4 tabular">{{ fmt(found.rewards.length) }}</dd>
                        </div>
                    </dl>
                    <div
                        v-if="found.reward_ready"
                        class="flex items-center gap-2 rounded-input bg-success-soft px-4 py-3 text-label text-success"
                    >
                        <CheckCircle2 class="h-4 w-4" aria-hidden="true" />{{
                            t('ui.wallet.scan.reward_ready', { reward: found.reward_label })
                        }}
                    </div>
                    <p v-if="!found.active" class="rounded-input bg-warning-soft px-4 py-3 text-label text-warning">
                        {{ t('ui.wallet.scan.inactive') }}
                    </p>
                </template>
            </div>
            <template #footer>
                <div class="flex w-full justify-between gap-2">
                    <SbButton variant="ghost" @click="resetScan">{{ t('ui.wallet.scan.next') }}</SbButton>
                    <SbButton v-if="found" :loading="stamping" :disabled="stamped || !found.active" @click="stamp">
                        <Stamp class="h-4 w-4" aria-hidden="true" />{{ stamped ? t('ui.wallet.scan.done') : t('ui.wallet.scan.stamp') }}
                    </SbButton>
                </div>
            </template>
        </SbDrawer>
    </AppLayout>
</template>

<style scoped>
.icon-btn :deep(svg) {
    width: 55%;
    height: 55%;
}
</style>
