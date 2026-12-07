<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ScrollText } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbCheckbox from '@/Components/Ui/SbCheckbox.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useConsoleUrl } from '@/Composables/useConsoleUrl';

const cu = useConsoleUrl();
/** Super Admin → the audit log across every salon (ADR-019); support sessions are marked. */
const props = defineProps<{
    filters: { event: string; salon: string; impersonated: boolean };
    entries: { id: number; event: string; salon: string | null; actor_type: string | null; actor_id: number | null; impersonator_id: number | null; old: unknown; new: unknown; ip: string | null; at: string | null }[];
    next: string | null;
}>();
const { t, locale } = useI18n();
const f = ref({ ...props.filters });
const when = (iso: string | null): string => (iso ? new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'short', timeStyle: 'medium' }).format(new Date(iso)) : '');
const go = (cursor?: string): void => router.get(cu('/audit-log'), { event: f.value.event || undefined, salon: f.value.salon || undefined, impersonated: f.value.impersonated ? 1 : undefined, cursor }, { preserveState: true });
const detail = (v: unknown): string => (v ? JSON.stringify(v) : '');
const change = (e: { old: unknown; new: unknown }): string => `${detail(e.old)} → ${detail(e.new)}`;
const actor = (e: { actor_type: string | null; actor_id: number | null }): string => (e.actor_type ? `${e.actor_type}#${e.actor_id ?? ''}` : '');
</script>

<template>
    <PlatformLayout :title="t('ui.platform.nav.audit')">
        <form class="flex flex-wrap items-end gap-3" @submit.prevent="go()">
            <div class="min-w-56"><SbInput v-model="f.event" :label="t('ui.platform.audit.event')" ltr /></div>
            <div class="min-w-56"><SbInput v-model="f.salon" :label="t('ui.platform.audit.salon')" ltr /></div>
            <SbCheckbox v-model="f.impersonated" :label="t('ui.platform.audit.support_only')" @update:model-value="() => go()" />
            <button type="submit" class="h-11 rounded-input border border-border px-4 text-label hover:bg-surface-muted">{{ t('ui.platform.salons.go') }}</button>
        </form>
        <section class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
            <SbEmptyState v-if="entries.length === 0" :icon="ScrollText" :title="t('ui.platform.audit.empty')" />
            <ul v-else class="divide-y divide-border">
                <li v-for="e in entries" :key="e.id" class="flex flex-col gap-1 p-3">
                    <div class="flex flex-wrap items-center gap-2 text-caption">
                        <span class="tabular text-text-secondary">{{ when(e.at) }}</span>
                        <span class="text-label" dir="ltr">{{ e.event }}</span>
                        <span v-if="e.salon" class="text-text-secondary" dir="ltr">{{ e.salon }}</span>
                        <span class="text-text-secondary" dir="ltr">{{ actor(e) }}</span>
                        <SbBadge v-if="e.impersonator_id" tone="warning">{{ t('ui.platform.audit.support') }}</SbBadge>
                    </div>
                    <p v-if="e.new || e.old" class="break-all text-caption text-text-secondary" dir="ltr">{{ change(e) }}</p>
                </li>
            </ul>
        </section>
        <button v-if="next" type="button" class="self-center rounded-input border border-border px-4 py-2 text-label hover:bg-surface-muted" @click="go(next)">{{ t('ui.platform.next') }}</button>
    </PlatformLayout>
</template>
