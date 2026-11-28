<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { usePageProps } from '@/Composables/usePageProps';

defineProps<{ current: 'campaigns' | 'segments' | 'offers' | 'automations' }>();
const { t } = useI18n();
const { can } = usePageProps();
const tabs = [
    { key: 'campaigns', href: '/marketing', label: 'ui.marketing.tabs.campaigns', show: true },
    { key: 'segments', href: '/marketing/segments', label: 'ui.marketing.tabs.segments', show: true },
    { key: 'offers', href: '/marketing/offer-codes', label: 'ui.marketing.tabs.offers', show: can('offer_code.manage') },
    { key: 'automations', href: '/marketing/automations', label: 'ui.marketing.tabs.automations', show: true },
] as const;
</script>

<template>
    <nav class="flex gap-1 overflow-x-auto border-b border-border" :aria-label="t('nav.marketing')">
        <Link
            v-for="tab in tabs.filter((x) => x.show)"
            :key="tab.key"
            :href="tab.href"
            class="-mb-px whitespace-nowrap border-b-2 px-3 py-2 text-label"
            :class="
                current === tab.key ? 'border-accent text-text-primary' : 'border-transparent text-text-secondary hover:text-text-primary'
            "
            :aria-current="current === tab.key ? 'page' : undefined"
        >
            {{ t(tab.label) }}
        </Link>
    </nav>
</template>
