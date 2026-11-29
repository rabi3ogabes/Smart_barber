<script setup lang="ts">
import { ArrowDownRight, ArrowUpRight, Minus } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

/**
 * One headline number with its change against the previous period. The change says up/down in
 * words and an icon, coloured by whether that direction is good for this metric (never colour alone).
 */
const props = withDefaults(
    defineProps<{ label: string; value: string; hint?: string; change?: number | null; goodWhen?: 'up' | 'down'; wide?: boolean }>(),
    {
        hint: undefined,
        change: undefined,
        goodWhen: 'up',
        wide: false,
    },
);
const { t } = useI18n();
const tone = computed(() => {
    if (props.change === null || props.change === undefined || props.change === 0) return 'neutral';
    return props.change > 0 === (props.goodWhen === 'up') ? 'good' : 'bad';
});
</script>

<template>
    <article
        class="flex min-w-[78%] snap-start flex-col gap-3 rounded-card border border-border bg-surface p-5 shadow-sm sm:min-w-0"
        :class="wide ? 'sm:col-span-2' : ''"
    >
        <div class="flex items-center justify-between gap-2">
            <span class="text-label text-text-secondary">{{ label }}</span>
            <slot name="icon" />
        </div>
        <p class="tabular" :class="wide ? 'text-h1' : 'text-h2'" dir="ltr">{{ value }}</p>
        <div class="flex flex-wrap items-center gap-2 text-caption">
            <span
                v-if="change !== undefined"
                class="inline-flex items-center gap-1 rounded-pill px-2 py-0.5"
                :class="
                    tone === 'good'
                        ? 'bg-success-soft text-success'
                        : tone === 'bad'
                            ? 'bg-error-soft text-error'
                            : 'bg-surface-muted text-text-secondary'
                "
            >
                <ArrowUpRight v-if="change !== null && change > 0" class="h-3.5 w-3.5" aria-hidden="true" />
                <ArrowDownRight v-else-if="change !== null && change < 0" class="h-3.5 w-3.5" aria-hidden="true" />
                <Minus v-else class="h-3.5 w-3.5" aria-hidden="true" />
                <span v-if="change === null">{{ t('ui.analytics.no_comparison') }}</span>
                <span v-else>{{
                    t(change > 0 ? 'ui.analytics.up' : change < 0 ? 'ui.analytics.down' : 'ui.analytics.flat', { pct: Math.abs(change) })
                }}</span>
            </span>
            <span v-if="hint" class="text-text-secondary">{{ hint }}</span>
        </div>
    </article>
</template>
