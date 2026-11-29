<script setup lang="ts">
import { LifeBuoy } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

/** Settings → Support access (ADR-019): every time Smart Barber support signed in, and why. */
defineProps<{
    sessions: { id: string; admin: string | null; as: string | null; reason: string; requested_at: string; started_at: string | null; ended_at: string | null }[];
}>();
const { t, locale } = useI18n();
const when = (iso: string | null): string =>
    iso ? new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(iso)) : '—';
</script>

<template>
    <AppLayout :title="t('nav.support_access')">
        <div class="mx-auto flex max-w-4xl flex-col gap-5">
            <header>
                <h2 class="text-h2">{{ t('nav.support_access') }}</h2>
                <p class="mt-1 text-body text-text-secondary">{{ t('ui.support_access.subtitle') }}</p>
            </header>
            <section class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
                <SbEmptyState v-if="sessions.length === 0" :icon="LifeBuoy" :title="t('ui.support_access.empty')" :description="t('ui.support_access.empty_hint')" />
                <ul v-else class="divide-y divide-border">
                    <li v-for="s in sessions" :key="s.id" class="flex flex-col gap-1 p-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="me-auto text-label">{{ t('ui.support_access.who', { admin: s.admin ?? '—', as: s.as ?? '—' }) }}</span>
                            <SbBadge :tone="s.started_at === null ? 'neutral' : s.ended_at === null ? 'warning' : 'success'">
                                {{ s.started_at === null ? t('ui.support_access.not_used') : s.ended_at === null ? t('ui.support_access.active') : t('ui.support_access.ended') }}
                            </SbBadge>
                        </div>
                        <p class="text-body">{{ s.reason }}</p>
                        <p class="text-caption text-text-secondary">{{ t('ui.support_access.times', { start: when(s.started_at ?? s.requested_at), end: when(s.ended_at) }) }}</p>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
