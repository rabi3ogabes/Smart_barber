<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Search, Store } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { statusTone, type L } from '@/Components/Billing/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import { useTr } from '@/Composables/useTr';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useConsoleUrl } from '@/Composables/useConsoleUrl';

const cu = useConsoleUrl();
const props = defineProps<{
    filters: { q: string; status: string };
    salons: { id: string; slug: string; name: L; status: string; created_at: string | null; plan: L; subscription_status: string | null }[];
    pagination: { page: number; last: number; total: number };
}>();
const { t } = useI18n();
const tr = useTr();
const q = ref(props.filters.q);
const status = ref(props.filters.status);
const search = (page = 1): void => router.get(cu('/salons'), { q: q.value || undefined, status: status.value || undefined, page: page > 1 ? page : undefined }, { preserveState: true });
const statusOptions = [
    { value: '', label: t('ui.platform.salons.any_status') },
    ...['active', 'suspended', 'closed'].map((s) => ({ value: s, label: t(`ui.platform.salon_status.${s}`) })),
];
</script>

<template>
    <PlatformLayout :title="t('ui.platform.nav.salons')">
        <form class="flex flex-wrap items-end gap-3" @submit.prevent="search()">
            <div class="min-w-64 flex-1"><SbInput v-model="q" :label="t('ui.platform.salons.search')" /></div>
            <div class="min-w-48"><SbSelect v-model="status" :label="t('ui.platform.salons.status')" :options="statusOptions" @update:model-value="() => search()" /></div>
            <button type="submit" class="inline-flex h-11 items-center gap-2 rounded-input border border-border px-4 text-label hover:bg-surface-muted"><Search class="h-4 w-4" aria-hidden="true" />{{ t('ui.platform.salons.go') }}</button>
        </form>
        <section class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
            <SbEmptyState v-if="salons.length === 0" :icon="Store" :title="t('ui.platform.salons.empty')" :description="t('ui.platform.salons.empty_hint')" />
            <ul v-else class="divide-y divide-border">
                <li v-for="s in salons" :key="s.id">
                    <Link :href="cu(`/salons/${s.id}`)" class="flex flex-wrap items-center gap-3 p-4 hover:bg-surface-muted">
                        <span class="me-auto min-w-0">
                            <span class="block text-label">{{ tr(s.name) }}</span>
                            <span class="block text-caption text-text-secondary" dir="ltr">{{ s.slug }}</span>
                        </span>
                        <span class="text-caption text-text-secondary">{{ s.plan ? tr(s.plan) : t('ui.platform.salons.unbilled') }}</span>
                        <SbBadge v-if="s.subscription_status" :tone="statusTone(s.subscription_status)">{{ t(`ui.billing.status.${s.subscription_status}`) }}</SbBadge>
                        <SbBadge :tone="s.status === 'active' ? 'success' : 'error'">{{ t(`ui.platform.salon_status.${s.status}`) }}</SbBadge>
                    </Link>
                </li>
            </ul>
        </section>
        <div v-if="pagination.last > 1" class="flex items-center justify-between text-label">
            <button type="button" :disabled="pagination.page <= 1" class="rounded-input px-3 py-2 hover:bg-surface-muted disabled:opacity-40" @click="search(pagination.page - 1)">{{ t('ui.platform.prev') }}</button>
            <span class="tabular">{{ t('ui.platform.page_of', { page: pagination.page, last: pagination.last }) }}</span>
            <button type="button" :disabled="pagination.page >= pagination.last" class="rounded-input px-3 py-2 hover:bg-surface-muted disabled:opacity-40" @click="search(pagination.page + 1)">{{ t('ui.platform.next') }}</button>
        </div>
    </PlatformLayout>
</template>
