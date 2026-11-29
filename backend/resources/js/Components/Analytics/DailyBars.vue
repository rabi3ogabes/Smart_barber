<script setup lang="ts">
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

/**
 * One series per day as thin vertical bars (one hue: the accent token), rounded at the data end and
 * anchored to the baseline, with 2px gaps. Hover or focus a bar for its exact value; a table holds
 * the same numbers for screen readers. Time runs start→end in the reading direction of dates
 * (left to right in both languages, like the date inputs).
 */
const props = defineProps<{ points: { date: string; value: number }[]; format: (v: number) => string; label: string }>();
const { locale } = useI18n();
const active = ref<number | null>(null);

const point = computed(() => (active.value === null ? undefined : props.points[active.value]));
const max = computed(() => Math.max(1, ...props.points.map((p) => p.value)));
const day = (d: string, style: 'short' | 'long' = 'short'): string =>
    new Intl.DateTimeFormat(
        locale.value === 'ar' ? 'ar-QA' : 'en-GB',
        style === 'short' ? { day: 'numeric', month: 'short', timeZone: 'UTC' } : { dateStyle: 'full', timeZone: 'UTC' },
    ).format(new Date(`${d}T00:00:00Z`));
const ticks = computed(() => {
    const n = props.points.length;
    return n <= 1 ? [0] : [0, Math.floor((n - 1) / 2), n - 1];
});
</script>

<template>
    <figure class="flex flex-col gap-2">
        <div class="relative" dir="ltr">
            <div class="flex h-44 items-end gap-[2px] border-b border-border" role="img" :aria-label="label">
                <button
                    v-for="(p, i) in points"
                    :key="p.date"
                    type="button"
                    class="group relative flex h-full min-w-0 flex-1 items-end outline-none"
                    :aria-label="`${day(p.date, 'long')}: ${format(p.value)}`"
                    @mouseenter="active = i"
                    @mouseleave="active = null"
                    @focus="active = i"
                    @blur="active = null"
                >
                    <span
                        class="block w-full rounded-t-[4px] transition-colors duration-fast"
                        :class="active === i ? 'bg-primary' : 'bg-accent'"
                        :style="{ height: p.value === 0 ? '0' : `max(2px, ${(p.value / max) * 100}%)` }"
                    ></span>
                </button>
            </div>
            <div
                v-if="active !== null && point"
                class="pointer-events-none absolute -top-2 z-10 -translate-x-1/2 -translate-y-full whitespace-nowrap rounded-input border border-border bg-surface-elevated px-3 py-2 text-caption shadow-md"
                :style="{ left: `${((active + 0.5) / points.length) * 100}%` }"
            >
                <p class="text-text-secondary">{{ day(point.date, 'long') }}</p>
                <p class="text-label tabular text-text-primary">{{ format(point.value) }}</p>
            </div>
            <div class="relative mt-1 h-4 text-caption text-text-secondary">
                <span
                    v-for="i in ticks"
                    :key="i"
                    class="absolute -translate-x-1/2 whitespace-nowrap tabular"
                    :style="{ left: `${((i + 0.5) / Math.max(1, points.length)) * 100}%` }"
                >{{ day(points[i]?.date ?? '') }}</span>
            </div>
        </div>
        <table class="sr-only">
            <caption>
                {{
                    label
                }}
            </caption>
            <tbody>
                <tr v-for="p in points" :key="p.date">
                    <th scope="row">{{ day(p.date, 'long') }}</th>
                    <td>{{ format(p.value) }}</td>
                </tr>
            </tbody>
        </table>
    </figure>
</template>
