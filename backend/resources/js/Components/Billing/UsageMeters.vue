<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import type { Meter } from './types';
import { useTr } from '@/Composables/useTr';

/** Plan usage against limits: ok, warning at 80%, reached at 100% (bookings only ever warn). */
defineProps<{ meters: Meter[] }>();
const { t } = useI18n();
const tr = useTr();
const bytes = (n: number): string => {
    const gb = n / 1073741824;
    return gb >= 1 ? `${gb.toFixed(gb >= 10 ? 0 : 1)} GB` : `${Math.round(n / 1048576)} MB`;
};
const value = (m: Meter, n: number): string => (m.unit === 'bytes' ? bytes(n) : n.toLocaleString('en'));
const width = (m: Meter): string => `${Math.min(100, m.percent ?? 0)}%`;
const bar = (m: Meter): string => ({ ok: 'bg-accent', warning: 'bg-warning', reached: 'bg-error', not_included: 'bg-transparent' })[m.level];
const reached = (m: Meter): string => (!m.hard ? t('ui.billing.meter_bookings') : m.monthly ? t('ui.billing.meter_stopped') : t('ui.billing.meter_full'));
const usedLine = (m: Meter): string =>
    m.level === 'not_included'
        ? t('ui.billing.meter_not_included')
        : m.limit === null ? t('ui.billing.meter_unlimited', { used: value(m, m.used) }) : t('ui.billing.meter_of', { used: value(m, m.used), limit: value(m, m.limit) });
</script>

<template>
    <ul class="grid gap-4 sm:grid-cols-2">
        <li v-for="m in meters" :key="m.key" class="flex flex-col gap-2">
            <div class="flex items-baseline justify-between gap-2">
                <span class="text-label">{{ tr(m.label) }}</span>
                <span class="text-caption tabular text-text-secondary">{{ usedLine(m) }}</span>
            </div>
            <div class="h-2 overflow-hidden rounded-pill bg-surface-muted" role="progressbar" :aria-valuenow="m.percent ?? 0" aria-valuemin="0" aria-valuemax="100" :aria-label="tr(m.label)">
                <div v-if="m.limit !== null && m.level !== 'not_included'" :class="['h-full rounded-pill transition-all', bar(m)]" :style="{ width: width(m) }"></div>
            </div>
            <p v-if="m.level === 'reached'" class="text-caption text-error">{{ reached(m) }}</p>
            <p v-else-if="m.level === 'warning'" class="text-caption text-warning">{{ t('ui.billing.meter_warning', { percent: m.percent ?? 0 }) }}</p>
        </li>
    </ul>
</template>
