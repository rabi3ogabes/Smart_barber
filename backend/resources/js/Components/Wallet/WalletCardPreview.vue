<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import type { CardDesign, StampIcon } from './types';

/**
 * Live preview of a wallet stamp card, drawn from the same design JSON the server uses for the web
 * card, Apple and Google. Colours are the salon's own design data (not UI tokens), applied through
 * CSS variables. Icon SVGs come from the server's fixed catalog (StampIcons), never from input.
 */
const props = withDefaults(
    defineProps<{
        design: CardDesign;
        icons: StampIcon[];
        required: number;
        stamps?: number;
        salon: string;
        program: string;
        member?: string;
        visits?: number;
        reward?: string;
        logoUrl?: string | null;
        locale: 'ar' | 'en';
    }>(),
    { stamps: 3, member: '—', visits: 7, reward: '', logoUrl: null },
);

const { t } = useI18n();
/** Labels in the card's own language (the preview can show the other language than the dashboard). */
const cardT = (key: string): string => t(key, {}, { locale: props.locale });
const svg = (key: string): string => props.icons.find((i) => i.key === key)?.svg ?? '';
const perRow = computed(() => {
    const n = Math.max(1, props.required);
    switch (props.design.layout) {
        case 'one_row':
            return n;
        case 'rows_5':
            return Math.min(5, n);
        case 'rows_4':
            return Math.min(4, n);
        default:
            return Math.ceil(n / 2);
    }
});
const rows = computed(() => {
    const all = Array.from({ length: Math.max(1, props.required) }, (_, i) => i + 1);
    const out: number[][] = [];
    for (let i = 0; i < all.length; i += perRow.value) out.push(all.slice(i, i + perRow.value));
    return out;
});
const vars = computed(() => ({
    '--card-bg': props.design.background,
    '--card-text': props.design.text,
    '--card-accent': props.design.accent,
    '--card-stamp': props.design.stamp,
    '--card-empty': props.design.empty,
}));
const percent = computed(() => (props.required > 0 ? Math.min(100, Math.round((props.stamps / props.required) * 100)) : 0));
</script>

<template>
    <div
        class="wallet-card relative w-full overflow-hidden rounded-[22px] p-5 shadow-md"
        :style="vars"
        :dir="locale === 'ar' ? 'rtl' : 'ltr'"
        :lang="locale"
    >
        <div class="wallet-sheen pointer-events-none absolute inset-0" aria-hidden="true"></div>
        <div class="relative flex items-start justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <img v-if="logoUrl" :src="logoUrl" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover" />
                <div class="min-w-0">
                    <p class="truncate text-h4 tracking-wide">{{ design.wordmark || salon }}</p>
                    <p class="truncate text-caption opacity-70">{{ program }}</p>
                </div>
            </div>
            <div class="shrink-0 text-end">
                <p class="wallet-accent text-[10px] uppercase tracking-[0.16em]">{{ design.label_stamps[locale] }}</p>
                <p class="text-h3 tabular" dir="ltr">{{ stamps }}/{{ required }}</p>
            </div>
        </div>

        <div class="relative my-5 flex flex-col gap-2.5" role="img" :aria-label="`${stamps} / ${required}`">
            <div v-for="(row, r) in rows" :key="r" class="flex justify-center gap-2.5">
                <!-- eslint-disable vue/no-v-html -- icon SVGs come from the server\'s fixed StampIcons catalog, never from input -->
                <span
                    v-for="n in row"
                    :key="n"
                    :class="[
                        'wallet-slot grid aspect-square w-full max-w-11 place-items-center',
                        `frame-${design.frame}`,
                        `empty-${design.empty_style}`,
                        n <= stamps ? 'on' : '',
                        n === required && n > stamps ? 'goal' : '',
                    ]"
                    v-html="svg(n === required && n > stamps ? 'star' : design.icon)"
                ></span>
                <!-- eslint-enable vue/no-v-html -->
            </div>
        </div>

        <div class="relative flex items-end justify-between gap-3 text-caption">
            <div class="min-w-0">
                <p class="wallet-accent text-[10px] uppercase tracking-[0.14em]">{{ design.label_name[locale] }}</p>
                <p class="truncate">{{ member }}</p>
            </div>
            <div v-if="design.show_visits" class="text-end">
                <p class="wallet-accent text-[10px] uppercase tracking-[0.14em]">{{ cardT('ui.wallet.preview.visits') }}</p>
                <p class="tabular" dir="ltr">{{ visits }}</p>
            </div>
        </div>
        <p v-if="design.show_reward && reward" class="relative mt-3 truncate text-caption opacity-80">{{ `★ ${reward}` }}</p>
        <div class="wallet-progress relative mt-3 h-1 overflow-hidden rounded-full" aria-hidden="true">
            <i :style="{ inlineSize: `${percent}%` }"></i>
        </div>
    </div>
</template>

<style scoped>
.wallet-card {
    background: var(--card-bg);
    color: var(--card-text);
}
.wallet-sheen {
    background: radial-gradient(120% 80% at 100% 0%, color-mix(in srgb, var(--card-text) 12%, transparent), transparent 55%);
}
.wallet-accent {
    color: var(--card-accent);
}
.wallet-slot {
    border-radius: 9999px;
    border: 2px solid color-mix(in srgb, var(--card-empty) 45%, transparent);
    color: color-mix(in srgb, var(--card-empty) 40%, transparent);
    transition: transform 0.25s ease;
}
.wallet-slot :deep(svg) {
    width: 58%;
    height: 58%;
}
.wallet-slot.frame-square {
    border-radius: 0.75rem;
}
.wallet-slot.frame-none {
    border-color: transparent;
}
.wallet-slot.empty-faded:not(.on) {
    border-color: transparent;
    color: color-mix(in srgb, var(--card-empty) 22%, transparent);
}
.wallet-slot.empty-solid:not(.on) {
    background: color-mix(in srgb, var(--card-empty) 12%, transparent);
    border-color: transparent;
}
.wallet-slot.on {
    background: var(--card-stamp);
    border-color: var(--card-stamp);
    color: var(--card-bg);
}
.wallet-slot.frame-none.on {
    background: transparent;
    color: var(--card-stamp);
}
.wallet-slot.goal:not(.on) {
    border-style: dashed;
    border-color: var(--card-accent);
    color: var(--card-accent);
}
.wallet-progress {
    background: color-mix(in srgb, var(--card-text) 15%, transparent);
}
.wallet-progress i {
    display: block;
    height: 100%;
    background: var(--card-accent);
    border-radius: inherit;
    transition: inline-size 0.4s ease;
}
@media (prefers-reduced-motion: reduce) {
    .wallet-slot,
    .wallet-progress i {
        transition: none;
    }
}
</style>
