<script setup lang="ts">
import { computed } from 'vue';

/**
 * Ranked horizontal bars: a label, a thin bar (accent, or a status tone with its label beside it)
 * and the exact value as text. Bars grow from the start edge, so they mirror in Arabic.
 */
export interface BarItem {
    key: string;
    label: string;
    value: number;
    display: string;
    tone?: 'accent' | 'success' | 'warning' | 'error' | 'info' | 'neutral';
}
const props = defineProps<{ items: BarItem[]; label: string }>();
const max = computed(() => Math.max(1, ...props.items.map((i) => i.value)));
const fill: Record<NonNullable<BarItem['tone']>, string> = {
    accent: 'bg-accent',
    success: 'bg-success',
    warning: 'bg-warning',
    error: 'bg-error',
    info: 'bg-info',
    neutral: 'bg-text-secondary',
};
</script>

<template>
    <ul class="flex flex-col gap-3" :aria-label="label">
        <li v-for="item in items" :key="item.key" class="flex flex-col gap-1.5">
            <div class="flex items-baseline justify-between gap-3 text-label">
                <span class="truncate">{{ item.label }}</span>
                <span class="shrink-0 tabular text-text-secondary" dir="ltr">{{ item.display }}</span>
            </div>
            <div class="h-2 rounded-pill bg-surface-muted">
                <div
                    class="h-2 rounded-pill"
                    :class="fill[item.tone ?? 'accent']"
                    :style="{ width: item.value === 0 ? '0' : `max(4px, ${(item.value / max) * 100}%)` }"
                ></div>
            </div>
        </li>
    </ul>
</template>
