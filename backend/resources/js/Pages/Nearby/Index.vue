<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { BellRing, Clock, Crosshair, ExternalLink, MapPin, Navigation, Power, Settings2, Store } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import BarList, { type BarItem } from '@/Components/Analytics/BarList.vue';
import DailyBars from '@/Components/Analytics/DailyBars.vue';
import KpiTile from '@/Components/Analytics/KpiTile.vue';
import AddonUnlock, { type AddonOfferDto } from '@/Components/Billing/AddonUnlock.vue';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbCheckbox from '@/Components/Ui/SbCheckbox.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbTabs from '@/Components/Ui/SbTabs.vue';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

/**
 * Dashboard → Nearby alerts (Phase 16, ADR-021). One zone per branch; the salon's rules always stay
 * inside the platform ceilings, and the server re-checks them for every alert.
 */
type L = { ar?: string | null; en?: string | null };
interface Zone {
    id: string;
    is_active: boolean;
    lat: number;
    lng: number;
    radius_m: number;
    title: L;
    body: L;
    active_from: string;
    active_until: string;
}
interface BranchRow {
    id: string;
    name: L;
    address: string | null;
    lat: number | null;
    lng: number | null;
    timezone: string;
    zone: Zone | null;
}
interface Settings {
    enabled: boolean;
    max_per_day: number;
    max_per_week: number;
    min_gap_hours: number;
    skip_if_booked_today: boolean;
    skip_if_visited_days: number;
}
interface Report {
    entries: number;
    sent: number;
    opened: number;
    bookings: number;
    skipped: Record<string, number>;
    opted_in: number;
    daily: { date: string; sent: number; entries: number }[];
}
const props = defineProps<{
    locked: boolean;
    offer: AddonOfferDto | null;
    caps: { max_radius_m: number; max_per_day: number; max_per_week: number; min_gap_hours: number; min_radius_m: number };
    settings: Settings;
    branches: BranchRow[];
    report: Report | null;
    days: number;
    can: { manage: boolean };
}>();

const { t, locale } = useI18n();
const tr = useTr();
const toast = useToast();
const fmt = (n: number): string => new Intl.NumberFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB').format(n);
const pct = (part: number, whole: number): string => (whole > 0 ? `${fmt(Math.round((part / whole) * 100))}%` : '—');
const distance = (m: number): string =>
    m >= 1000 ? t('ui.nearby.km', { n: fmt(Math.round(m / 100) / 10) }) : t('ui.nearby.m', { n: fmt(m) });

/* ── Report ─────────────────────────────────────────────────────────────── */
const range = ref(String(props.days));
function changeRange(v: string | undefined): void {
    if (!v) return;
    router.get('/nearby', { days: v }, { preserveScroll: true, preserveState: true, only: ['report', 'days'] });
}
const skipped = computed<BarItem[]>(() => {
    const entries = Object.entries(props.report?.skipped ?? {}).sort((a, b) => b[1] - a[1]);
    return entries.map(([key, value]) => ({
        key,
        label: t(`ui.nearby.reason.${key}`),
        value,
        display: fmt(value),
        tone: 'neutral' as const,
    }));
});
const daily = computed(() => (props.report?.daily ?? []).map((d) => ({ date: d.date, value: d.sent })));

/* ── Rules (side panel) ────────────────────────────────────────────────── */
const rulesOpen = ref(false);
const rules = ref<Settings>({ ...props.settings });
const rulesErrors = ref<Record<string, string>>({});
const savingRules = ref(false);
function openRules(enable = false): void {
    rules.value = { ...props.settings, enabled: enable ? true : props.settings.enabled };
    rulesErrors.value = {};
    rulesOpen.value = true;
}
const num = (v: string | number): number => (Number.isFinite(Number(v)) ? Math.round(Number(v)) : 0);
function saveRules(): void {
    const r = rules.value;
    const payload = {
        ...r,
        max_per_day: num(r.max_per_day),
        max_per_week: num(r.max_per_week),
        min_gap_hours: num(r.min_gap_hours),
        skip_if_visited_days: num(r.skip_if_visited_days),
    };
    const errors: Record<string, string> = {};
    if (payload.max_per_day < 1 || payload.max_per_day > props.caps.max_per_day)
        errors.max_per_day = t('ui.nearby.rules.between', { min: 1, max: props.caps.max_per_day });
    if (payload.max_per_week < payload.max_per_day || payload.max_per_week > props.caps.max_per_week)
        errors.max_per_week = t('ui.nearby.rules.between', { min: payload.max_per_day, max: props.caps.max_per_week });
    if (payload.min_gap_hours < props.caps.min_gap_hours || payload.min_gap_hours > 168)
        errors.min_gap_hours = t('ui.nearby.rules.between', { min: props.caps.min_gap_hours, max: 168 });
    rulesErrors.value = errors;
    if (Object.keys(errors).length > 0) return;
    savingRules.value = true;
    router.put('/nearby/settings', payload, {
        preserveScroll: true,
        onSuccess: () => (rulesOpen.value = false),
        onError: (e) => {
            rulesErrors.value = e;
            toast.push(t('ui.nearby.save_failed'), 'error');
        },
        onFinish: () => (savingRules.value = false),
    });
}

/* ── Zone (side panel) ─────────────────────────────────────────────────── */
const zoneOpen = ref(false);
const editing = ref<BranchRow | null>(null);
const zone = ref({
    lat: '',
    lng: '',
    radius_m: 500,
    title: { en: '', ar: '' },
    body: { en: '', ar: '' },
    active_from: '10:00',
    active_until: '21:00',
    is_active: true,
});
const zoneErrors = ref<Record<string, string>>({});
const savingZone = ref(false);
const locating = ref(false);
const messageLang = ref('en');

function openZone(b: BranchRow): void {
    editing.value = b;
    const z = b.zone;
    zone.value = {
        lat: z ? String(z.lat) : b.lat !== null ? String(b.lat) : '',
        lng: z ? String(z.lng) : b.lng !== null ? String(b.lng) : '',
        radius_m: z?.radius_m ?? Math.min(500, props.caps.max_radius_m),
        title: {
            en: z?.title.en ?? t('ui.nearby.zone.default_title', {}, { locale: 'en' }),
            ar: z?.title.ar ?? t('ui.nearby.zone.default_title', {}, { locale: 'ar' }),
        },
        body: {
            en: z?.body.en ?? t('ui.nearby.zone.default_body', {}, { locale: 'en' }),
            ar: z?.body.ar ?? t('ui.nearby.zone.default_body', {}, { locale: 'ar' }),
        },
        active_from: z?.active_from ?? '10:00',
        active_until: z?.active_until ?? '21:00',
        is_active: z?.is_active ?? true,
    };
    zoneErrors.value = {};
    messageLang.value = locale.value === 'ar' ? 'ar' : 'en';
    zoneOpen.value = true;
}
function useBranchLocation(): void {
    if (!editing.value || editing.value.lat === null || editing.value.lng === null) return;
    zone.value.lat = String(editing.value.lat);
    zone.value.lng = String(editing.value.lng);
}
function useMyLocation(): void {
    if (!('geolocation' in navigator)) return void toast.push(t('ui.nearby.zone.no_geolocation'), 'error');
    locating.value = true;
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            zone.value.lat = pos.coords.latitude.toFixed(6);
            zone.value.lng = pos.coords.longitude.toFixed(6);
            locating.value = false;
        },
        () => {
            locating.value = false;
            toast.push(t('ui.nearby.zone.location_denied'), 'error');
        },
        { enableHighAccuracy: true, timeout: 10000 },
    );
}
const coordsValid = computed(() => {
    const lat = Number(zone.value.lat);
    const lng = Number(zone.value.lng);
    return zone.value.lat !== '' && zone.value.lng !== '' && Math.abs(lat) <= 90 && Math.abs(lng) <= 180;
});
const mapUrl = computed(() =>
    coordsValid.value ? `https://www.google.com/maps/search/?api=1&query=${Number(zone.value.lat)},${Number(zone.value.lng)}` : null,
);
/** The ring scales with the radius against the platform ceiling, so owners see how wide it is. */
const ring = computed(() => 18 + Math.round((zone.value.radius_m / props.caps.max_radius_m) * 72));

function saveZone(): void {
    if (!editing.value) return;
    const errors: Record<string, string> = {};
    if (!coordsValid.value) errors.lat = t('ui.nearby.zone.coords_required');
    if (zone.value.active_from >= zone.value.active_until) errors.active_until = t('ui.nearby.zone.hours_order');
    if (!zone.value.title.en.trim() && !zone.value.title.ar.trim()) errors['title.en'] = t('ui.nearby.zone.title_required');
    if (!zone.value.body.en.trim() && !zone.value.body.ar.trim()) errors['body.en'] = t('ui.nearby.zone.body_required');
    zoneErrors.value = errors;
    if (Object.keys(errors).length > 0) return;
    savingZone.value = true;
    router.put(
        `/nearby/branches/${editing.value.id}/zone`,
        { ...zone.value, lat: Number(zone.value.lat), lng: Number(zone.value.lng), radius_m: Number(zone.value.radius_m) },
        {
            preserveScroll: true,
            onSuccess: () => (zoneOpen.value = false),
            onError: (e) => {
                zoneErrors.value = e;
                toast.push(t('ui.nearby.save_failed'), 'error');
            },
            onFinish: () => (savingZone.value = false),
        },
    );
}
const previewTitle = computed(() =>
    messageLang.value === 'ar' ? zone.value.title.ar || zone.value.title.en : zone.value.title.en || zone.value.title.ar,
);
const previewBody = computed(() =>
    messageLang.value === 'ar' ? zone.value.body.ar || zone.value.body.en : zone.value.body.en || zone.value.body.ar,
);
const liveZones = computed(() => props.branches.filter((b) => b.zone?.is_active).length);
</script>

<template>
    <AppLayout :title="t('nav.nearby')">
        <div class="flex flex-col gap-6">
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="font-display text-h2">{{ t('nav.nearby') }}</h1>
                    <p class="mt-1 max-w-2xl text-body text-text-secondary">{{ t('ui.nearby.subtitle') }}</p>
                </div>
                <SbButton v-if="!locked && can.manage" variant="secondary" @click="openRules()">
                    <Settings2 class="h-4 w-4" aria-hidden="true" />{{ t('ui.nearby.rules.open') }}
                </SbButton>
            </header>

            <AddonUnlock
                v-if="locked"
                :offer="offer"
                :icon="MapPin"
                :title="t('ui.nearby.unlock.title')"
                :description="t('ui.nearby.unlock.body')"
                :benefits="[t('ui.nearby.unlock.b1'), t('ui.nearby.unlock.b2'), t('ui.nearby.unlock.b3'), t('ui.nearby.unlock.b4')]"
            />

            <template v-else>
                <section
                    :class="[
                        'flex flex-wrap items-center gap-4 rounded-card border p-4',
                        settings.enabled ? 'border-border bg-surface' : 'border-warning bg-warning-soft',
                    ]"
                    role="status"
                >
                    <span
                        :class="[
                            'grid h-10 w-10 place-items-center rounded-full',
                            settings.enabled ? 'bg-success-soft text-success' : 'bg-surface text-warning',
                        ]"
                    >
                        <Power class="h-5 w-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-label font-semibold">
                            {{ settings.enabled ? t('ui.nearby.state.on', { n: liveZones }) : t('ui.nearby.state.off') }}
                        </p>
                        <p class="text-caption text-text-secondary">
                            {{
                                t('ui.nearby.state.rules', {
                                    day: settings.max_per_day,
                                    week: settings.max_per_week,
                                    gap: settings.min_gap_hours,
                                })
                            }}
                        </p>
                    </div>
                    <SbButton v-if="!settings.enabled && can.manage" @click="openRules(true)">{{ t('ui.nearby.state.turn_on') }}</SbButton>
                </section>

                <section v-if="report" class="flex flex-col gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-h4">{{ t('ui.nearby.report.title') }}</h2>
                        <SbTabs
                            v-model="range"
                            :tabs="[7, 30, 90].map((d) => ({ value: String(d), label: t('ui.nearby.report.days', { n: d }) }))"
                            @update:model-value="changeRange"
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                        <KpiTile
                            :label="t('ui.nearby.report.opted_in')"
                            :value="fmt(report.opted_in)"
                            :hint="t('ui.nearby.report.opted_in_hint')"
                        />
                        <KpiTile
                            :label="t('ui.nearby.report.entries')"
                            :value="fmt(report.entries)"
                            :hint="t('ui.nearby.report.entries_hint')"
                        />
                        <KpiTile :label="t('ui.nearby.report.sent')" :value="fmt(report.sent)" :hint="pct(report.sent, report.entries)" />
                        <KpiTile
                            :label="t('ui.nearby.report.opened')"
                            :value="fmt(report.opened)"
                            :hint="pct(report.opened, report.sent)"
                        />
                        <KpiTile
                            :label="t('ui.nearby.report.bookings')"
                            :value="fmt(report.bookings)"
                            :hint="pct(report.bookings, report.sent)"
                        />
                    </div>
                    <div v-if="report.entries > 0" class="grid gap-4 lg:grid-cols-[1.4fr_1fr]">
                        <div class="rounded-card border border-border bg-surface p-5 shadow-sm">
                            <DailyBars :points="daily" :format="fmt" :label="t('ui.nearby.report.daily')" />
                        </div>
                        <div class="rounded-card border border-border bg-surface p-5 shadow-sm">
                            <BarList v-if="skipped.length" :items="skipped" :label="t('ui.nearby.report.skipped')" />
                            <p v-else class="text-label text-text-secondary">{{ t('ui.nearby.report.none_skipped') }}</p>
                            <p class="mt-4 text-caption text-text-secondary">{{ t('ui.nearby.report.skipped_hint') }}</p>
                        </div>
                    </div>
                    <SbEmptyState
                        v-else
                        :icon="BellRing"
                        :title="t('ui.nearby.report.empty')"
                        :description="t('ui.nearby.report.empty_hint')"
                    />
                </section>

                <section class="flex flex-col gap-4">
                    <h2 class="text-h4">{{ t('ui.nearby.zones.title') }}</h2>
                    <SbEmptyState v-if="branches.length === 0" :icon="Store" :title="t('ui.nearby.zones.no_branches')" />
                    <div v-else class="grid gap-4 md:grid-cols-2">
                        <article
                            v-for="b in branches"
                            :key="b.id"
                            class="flex flex-col gap-4 rounded-card border border-border bg-surface p-5 shadow-sm"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="truncate text-h4">{{ tr(b.name) }}</h3>
                                    <p v-if="b.address" class="truncate text-caption text-text-secondary">{{ b.address }}</p>
                                </div>
                                <SbBadge :tone="b.zone ? (b.zone.is_active ? 'success' : 'neutral') : 'warning'" dot>
                                    {{
                                        b.zone
                                            ? b.zone.is_active
                                                ? t('ui.nearby.zones.live')
                                                : t('ui.nearby.zones.paused')
                                            : t('ui.nearby.zones.not_set')
                                    }}
                                </SbBadge>
                            </div>
                            <div v-if="b.zone" class="flex items-center gap-4">
                                <div
                                    class="relative grid h-20 w-20 shrink-0 place-items-center rounded-full bg-accent-soft"
                                    aria-hidden="true"
                                >
                                    <span
                                        class="absolute rounded-full border-2 border-accent/60 bg-accent/10"
                                        :style="{
                                            inlineSize: `${18 + Math.round((b.zone.radius_m / caps.max_radius_m) * 62)}px`,
                                            blockSize: `${18 + Math.round((b.zone.radius_m / caps.max_radius_m) * 62)}px`,
                                        }"
                                    ></span>
                                    <MapPin class="relative h-5 w-5 text-accent" />
                                </div>
                                <dl class="grid flex-1 gap-1 text-caption">
                                    <div class="flex gap-2">
                                        <dt class="text-text-secondary">{{ t('ui.nearby.zone.radius') }}</dt>
                                        <dd class="tabular">{{ distance(b.zone.radius_m) }}</dd>
                                    </div>
                                    <div class="flex gap-2">
                                        <dt class="text-text-secondary">{{ t('ui.nearby.zone.hours') }}</dt>
                                        <dd class="tabular" dir="ltr">{{ `${b.zone.active_from}–${b.zone.active_until}` }}</dd>
                                    </div>
                                    <div class="truncate text-text-primary">{{ `“${tr(b.zone.title)}”` }}</div>
                                </dl>
                            </div>
                            <p v-else class="text-caption text-text-secondary">{{ t('ui.nearby.zones.not_set_hint') }}</p>
                            <div v-if="can.manage" class="mt-auto flex justify-end">
                                <SbButton :variant="b.zone ? 'secondary' : 'primary'" size="sm" @click="openZone(b)">
                                    <MapPin class="h-4 w-4" aria-hidden="true" />{{
                                        b.zone ? t('ui.nearby.zones.edit') : t('ui.nearby.zones.setup')
                                    }}
                                </SbButton>
                            </div>
                        </article>
                    </div>
                </section>
            </template>
        </div>

        <!-- Rules -->
        <SbDrawer v-model:open="rulesOpen" :title="t('ui.nearby.rules.title')" :description="t('ui.nearby.rules.hint')" size="md">
            <form id="nearby-rules" class="flex flex-col gap-5" @submit.prevent="saveRules">
                <SbCheckbox
                    v-model="rules.enabled"
                    :label="t('ui.nearby.rules.enabled')"
                    :description="t('ui.nearby.rules.enabled_hint')"
                />
                <div class="grid gap-3 sm:grid-cols-2">
                    <SbInput
                        :model-value="String(rules.max_per_day)"
                        type="number"
                        inputmode="numeric"
                        :label="t('ui.nearby.rules.per_day')"
                        :hint="t('ui.nearby.rules.platform_max', { n: caps.max_per_day })"
                        :error="rulesErrors.max_per_day"
                        ltr
                        @update:model-value="(v) => (rules.max_per_day = num(v))"
                    />
                    <SbInput
                        :model-value="String(rules.max_per_week)"
                        type="number"
                        inputmode="numeric"
                        :label="t('ui.nearby.rules.per_week')"
                        :hint="t('ui.nearby.rules.platform_max', { n: caps.max_per_week })"
                        :error="rulesErrors.max_per_week"
                        ltr
                        @update:model-value="(v) => (rules.max_per_week = num(v))"
                    />
                    <SbInput
                        :model-value="String(rules.min_gap_hours)"
                        type="number"
                        inputmode="numeric"
                        :label="t('ui.nearby.rules.gap')"
                        :hint="t('ui.nearby.rules.platform_min', { n: caps.min_gap_hours })"
                        :error="rulesErrors.min_gap_hours"
                        ltr
                        @update:model-value="(v) => (rules.min_gap_hours = num(v))"
                    />
                    <SbInput
                        :model-value="String(rules.skip_if_visited_days)"
                        type="number"
                        inputmode="numeric"
                        :label="t('ui.nearby.rules.visited')"
                        :hint="t('ui.nearby.rules.visited_hint')"
                        :error="rulesErrors.skip_if_visited_days"
                        ltr
                        @update:model-value="(v) => (rules.skip_if_visited_days = num(v))"
                    />
                </div>
                <SbCheckbox
                    v-model="rules.skip_if_booked_today"
                    :label="t('ui.nearby.rules.booked')"
                    :description="t('ui.nearby.rules.booked_hint')"
                />
                <p class="rounded-input bg-surface-muted px-4 py-3 text-caption text-text-secondary">{{ t('ui.nearby.rules.privacy') }}</p>
            </form>
            <template #footer>
                <SbButton variant="ghost" @click="rulesOpen = false">{{ t('ui.common.cancel') }}</SbButton>
                <SbButton type="submit" form="nearby-rules" :loading="savingRules">{{ t('ui.common.save') }}</SbButton>
            </template>
        </SbDrawer>

        <!-- Zone -->
        <SbDrawer
            v-model:open="zoneOpen"
            :title="editing ? t('ui.nearby.zone.title', { name: tr(editing.name) }) : ''"
            :description="t('ui.nearby.zone.hint')"
            size="lg"
        >
            <form id="nearby-zone" class="flex flex-col gap-6" @submit.prevent="saveZone">
                <fieldset class="flex flex-col gap-3">
                    <legend class="mb-1 text-label font-semibold">{{ t('ui.nearby.zone.location') }}</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <SbInput v-model="zone.lat" inputmode="decimal" :label="t('ui.nearby.zone.lat')" :error="zoneErrors.lat" ltr />
                        <SbInput v-model="zone.lng" inputmode="decimal" :label="t('ui.nearby.zone.lng')" :error="zoneErrors.lng" ltr />
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <SbButton
                            v-if="editing?.lat !== null && editing?.lng !== null"
                            size="sm"
                            variant="secondary"
                            @click="useBranchLocation"
                        >
                            <Store class="h-4 w-4" aria-hidden="true" />{{ t('ui.nearby.zone.use_branch') }}
                        </SbButton>
                        <SbButton size="sm" variant="secondary" :loading="locating" @click="useMyLocation">
                            <Crosshair class="h-4 w-4" aria-hidden="true" />{{ t('ui.nearby.zone.use_mine') }}
                        </SbButton>
                        <a
                            v-if="mapUrl"
                            :href="mapUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex h-8 items-center gap-1.5 rounded-input px-3 text-label text-accent hover:bg-accent-soft"
                        >
                            <ExternalLink class="h-4 w-4" aria-hidden="true" />{{ t('ui.nearby.zone.check_map') }}
                        </a>
                    </div>
                </fieldset>

                <fieldset class="flex flex-col gap-3">
                    <legend class="mb-1 text-label font-semibold">{{ t('ui.nearby.zone.radius') }}</legend>
                    <div class="flex items-center gap-5">
                        <div class="relative grid h-24 w-24 shrink-0 place-items-center rounded-full bg-surface-muted" aria-hidden="true">
                            <span
                                class="absolute rounded-full border-2 border-accent bg-accent/10 transition-all"
                                :style="{ inlineSize: `${ring}px`, blockSize: `${ring}px` }"
                            ></span>
                            <MapPin class="relative h-5 w-5 text-accent" />
                        </div>
                        <div class="flex flex-1 flex-col gap-2">
                            <div class="flex items-baseline justify-between">
                                <span class="text-h3 tabular">{{ distance(zone.radius_m) }}</span>
                                <span class="text-caption text-text-secondary">{{
                                    t('ui.nearby.zone.radius_cap', { max: distance(caps.max_radius_m) })
                                }}</span>
                            </div>
                            <input
                                v-model.number="zone.radius_m"
                                type="range"
                                :min="caps.min_radius_m"
                                :max="caps.max_radius_m"
                                step="50"
                                class="w-full accent-[var(--color-accent)]"
                                :aria-label="t('ui.nearby.zone.radius')"
                                :aria-valuetext="distance(zone.radius_m)"
                            />
                            <p class="text-caption text-text-secondary">{{ t('ui.nearby.zone.radius_hint') }}</p>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="flex flex-col gap-3">
                    <legend class="mb-1 flex items-center gap-2 text-label font-semibold">
                        <Clock class="h-4 w-4" aria-hidden="true" />{{ t('ui.nearby.zone.hours') }}
                    </legend>
                    <div class="grid grid-cols-2 gap-3">
                        <SbInput v-model="zone.active_from" type="time" :label="t('ui.nearby.zone.from')" ltr />
                        <SbInput
                            v-model="zone.active_until"
                            type="time"
                            :label="t('ui.nearby.zone.until')"
                            :error="zoneErrors.active_until"
                            ltr
                        />
                    </div>
                    <p class="text-caption text-text-secondary">{{ t('ui.nearby.zone.hours_hint', { tz: editing?.timezone ?? '' }) }}</p>
                </fieldset>

                <fieldset class="flex flex-col gap-3">
                    <legend class="mb-1 text-label font-semibold">{{ t('ui.nearby.zone.message') }}</legend>
                    <SbTabs
                        v-model="messageLang"
                        :tabs="[
                            { value: 'en', label: t('ui.wallet.design.lang_en') },
                            { value: 'ar', label: t('ui.wallet.design.lang_ar') },
                        ]"
                    />
                    <template v-if="messageLang === 'en'">
                        <SbInput
                            v-model="zone.title.en"
                            :label="t('ui.nearby.zone.msg_title')"
                            :hint="`${zone.title.en.length}/60`"
                            :error="zoneErrors['title.en']"
                            ltr
                        />
                        <SbInput
                            v-model="zone.body.en"
                            :label="t('ui.nearby.zone.msg_body')"
                            :hint="`${zone.body.en.length}/160`"
                            :error="zoneErrors['body.en']"
                            ltr
                        />
                    </template>
                    <template v-else>
                        <SbInput
                            v-model="zone.title.ar"
                            :label="t('ui.nearby.zone.msg_title')"
                            :hint="`${zone.title.ar.length}/60`"
                            :error="zoneErrors['title.ar']"
                        />
                        <SbInput
                            v-model="zone.body.ar"
                            :label="t('ui.nearby.zone.msg_body')"
                            :hint="`${zone.body.ar.length}/160`"
                            :error="zoneErrors['body.ar']"
                        />
                    </template>
                    <div class="rounded-card bg-primary p-4" aria-hidden="true">
                        <div
                            class="flex items-start gap-3 rounded-input bg-surface/95 p-3 shadow-md"
                            :dir="messageLang === 'ar' ? 'rtl' : 'ltr'"
                        >
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-input bg-primary text-on-primary"><Navigation class="h-4 w-4" /></span>
                            <div class="min-w-0">
                                <p class="truncate text-label font-semibold">{{ previewTitle || '—' }}</p>
                                <p class="line-clamp-2 text-caption text-text-secondary">{{ previewBody || '—' }}</p>
                            </div>
                        </div>
                    </div>
                </fieldset>

                <SbCheckbox v-model="zone.is_active" :label="t('ui.nearby.zone.active')" :description="t('ui.nearby.zone.active_hint')" />
            </form>
            <template #footer>
                <SbButton variant="ghost" @click="zoneOpen = false">{{ t('ui.common.cancel') }}</SbButton>
                <SbButton type="submit" form="nearby-zone" :loading="savingZone">{{ t('ui.common.save') }}</SbButton>
            </template>
        </SbDrawer>
    </AppLayout>
</template>
