<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Check, Lock } from 'lucide-vue-next';
import type { Component } from 'vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useTr } from '@/Composables/useTr';

/**
 * The "unlock this add-on" panel shown in place of a paid feature (ADR-021). The price comes from
 * the platform catalog (AddonOffer); the button goes to Billing, where the purchase is made.
 */
export interface AddonOfferDto {
    addon: {
        id: string;
        code: string;
        name: { ar?: string | null; en?: string | null };
        prices: { months: number; price: { formatted: string } | null }[];
    } | null;
    can_buy: boolean;
    billing_url: string;
}
const props = defineProps<{ offer: AddonOfferDto | null; icon: Component; title: string; description: string; benefits: string[] }>();
const { t } = useI18n();
const tr = useTr();
const monthly = computed(() => props.offer?.addon?.prices.find((p) => p.months === 1)?.price?.formatted ?? null);
</script>

<template>
    <section class="relative overflow-hidden rounded-card border border-border bg-surface shadow-sm">
        <div
            class="pointer-events-none absolute inset-0 bg-gradient-to-br from-accent-soft via-transparent to-transparent"
            aria-hidden="true"
        ></div>
        <div class="relative grid gap-8 p-6 md:grid-cols-[1.2fr_1fr] md:p-10">
            <div class="flex flex-col gap-5">
                <span
                    class="inline-flex w-fit items-center gap-2 rounded-full border border-border bg-surface px-3 py-1 text-caption text-text-secondary"
                >
                    <Lock class="h-3.5 w-3.5" aria-hidden="true" />{{ t('ui.addon_unlock.badge') }}
                </span>
                <div class="flex items-start gap-4">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-card bg-accent-soft text-accent"><component :is="icon" class="h-6 w-6" aria-hidden="true" /></span>
                    <div>
                        <h2 class="font-display text-h2">{{ title }}</h2>
                        <p class="mt-1 max-w-prose text-body text-text-secondary">{{ description }}</p>
                    </div>
                </div>
                <ul class="grid gap-2.5 sm:grid-cols-2">
                    <li v-for="b in benefits" :key="b" class="flex items-start gap-2 text-label">
                        <Check class="mt-0.5 h-4 w-4 shrink-0 text-accent" aria-hidden="true" />{{ b }}
                    </li>
                </ul>
            </div>
            <div class="flex flex-col justify-center gap-4 rounded-card border border-border bg-background p-6">
                <p class="text-caption uppercase tracking-wider text-text-secondary">
                    {{ offer?.addon ? tr(offer.addon.name) : t('ui.addon_unlock.addon') }}
                </p>
                <p v-if="monthly" class="text-h1 tabular" dir="ltr">
                    {{ monthly }}<span class="ms-1 text-label font-normal text-text-secondary">/ {{ t('ui.addon_unlock.month') }}</span>
                </p>
                <p v-else class="text-label text-text-secondary">{{ t('ui.addon_unlock.contact') }}</p>
                <Link
                    v-if="offer?.can_buy"
                    :href="offer.billing_url"
                    class="inline-flex h-11 items-center justify-center rounded-input bg-primary px-5 text-label font-semibold text-on-primary shadow-sm hover:opacity-90"
                >
                    {{ t('ui.addon_unlock.unlock') }}
                </Link>
                <p v-else class="text-caption text-text-secondary">{{ t('ui.addon_unlock.ask_owner') }}</p>
            </div>
        </div>
    </section>
</template>
