<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';

/** Super Admin → Provider health: what is configured and the last 24 hours (ADR-019). */
defineProps<{ providers: { key: string; provider: string; state: 'configured' | 'fake' | 'missing_key' | 'down'; stats: Record<string, number> }[] }>();
const { t } = useI18n();
const tone = (s: string): 'success' | 'warning' | 'error' | 'neutral' => (({ configured: 'success', fake: 'warning', missing_key: 'error', down: 'error' }) as Record<string, 'success' | 'warning' | 'error'>)[s] ?? 'neutral';
</script>

<template>
    <PlatformLayout :title="t('ui.platform.nav.health')">
        <p class="text-caption text-text-secondary">{{ t('ui.platform.health.hint') }}</p>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <article v-for="p in providers" :key="p.key" class="flex flex-col gap-2 rounded-card border border-border bg-surface p-4 shadow-sm">
                <div class="flex items-center gap-2">
                    <h2 class="me-auto text-h4">{{ t(`ui.platform.health.${p.key}`) }}</h2>
                    <SbBadge :tone="tone(p.state)">{{ t(`ui.platform.health.state.${p.state}`) }}</SbBadge>
                </div>
                <p class="text-caption text-text-secondary" dir="ltr">{{ p.provider }}</p>
                <ul class="flex flex-col gap-0.5 text-caption">
                    <li v-for="(v, k) in p.stats" :key="k" class="flex justify-between"><span>{{ t(`ui.platform.health.stat.${k}`) }}</span><span class="tabular">{{ v }}</span></li>
                </ul>
            </article>
        </div>
    </PlatformLayout>
</template>
