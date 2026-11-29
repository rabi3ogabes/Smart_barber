<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import { reactive } from 'vue';
import { useI18n } from 'vue-i18n';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbChip from '@/Components/Ui/SbChip.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import { query } from '@/Composables/useJson';
import { useTr } from '@/Composables/useTr';
import type { AnalyticsFilters } from './types';

/** Date range presets, a custom range, the branch, and (if allowed) the CSV export — one row above the charts. */
const props = defineProps<{ filters: AnalyticsFilters; path: string; canExport?: boolean }>();
const { t } = useI18n();
const tr = useTr();
const presets = ['today', '7d', '30d', 'month', 'year'] as const;
const f = reactive({ from: props.filters.from, to: props.filters.to, branch: props.filters.branch ?? '' });

const go = (params: Record<string, string>): void => {
    router.get(props.path, Object.fromEntries(Object.entries({ ...params, branch: f.branch }).filter(([, v]) => v)), {
        preserveState: true,
        preserveScroll: true,
    });
};
const preset = (p: string): void => go({ range: p });
const custom = (): void => go({ range: 'custom', from: f.from, to: f.to });
const rangeLabel = `${props.filters.from} – ${props.filters.to}`;
const exportUrl = (): string =>
    `/reports/export.csv?${query({ range: 'custom', from: props.filters.from, to: props.filters.to, branch: props.filters.branch })}`;
</script>

<template>
    <section class="flex flex-col gap-3 rounded-card border border-border bg-surface p-4 shadow-sm" :aria-label="t('ui.analytics.filters')">
        <div class="flex flex-wrap items-center gap-2">
            <SbChip v-for="p in presets" :key="p" :selected="filters.range === p" @click="preset(p)">
                {{ t(`ui.analytics.range.${p}`) }}
            </SbChip>
            <span class="ms-auto text-caption text-text-secondary tabular" dir="ltr">{{ rangeLabel }}</span>
        </div>
        <form class="grid gap-3 sm:grid-cols-[1fr_1fr_1fr_auto_auto]" @submit.prevent="custom">
            <SbInput v-model="f.from" type="date" :label="t('ui.common.from')" ltr />
            <SbInput v-model="f.to" type="date" :label="t('ui.common.to')" ltr />
            <SbSelect
                v-if="filters.branches.length > 1 || !filters.all_branches_allowed"
                v-model="f.branch"
                :label="t('ui.reports.branch')"
                :options="[
                    ...(filters.all_branches_allowed
                        ? [{ value: '', label: t('ui.reports.all_branches') }]
                        : [{ value: '', label: t('ui.analytics.my_branches') }]),
                    ...filters.branches.map((b) => ({ value: b.id, label: tr(b.name) })),
                ]"
            />
            <div v-else></div>
            <div class="flex items-end">
                <SbButton type="submit" variant="secondary" block>{{ t('ui.bookings.apply') }}</SbButton>
            </div>
            <div v-if="canExport" class="flex items-end">
                <a
                    :href="exportUrl()"
                    class="inline-flex h-11 items-center gap-2 rounded-input border border-border px-4 text-label hover:bg-surface-muted"
                    download
                >
                    <Download class="h-4 w-4" aria-hidden="true" />{{ t('ui.analytics.export') }}
                </a>
            </div>
        </form>
    </section>
</template>
