<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { CreditCard } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { statusTone, type L, type Subscription } from '@/Components/Billing/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import { useTr } from '@/Composables/useTr';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useConsoleUrl } from '@/Composables/useConsoleUrl';

const cu = useConsoleUrl();
const props = defineProps<{
    filters: { status: string };
    subscriptions: (Subscription & { salon: { id: string; name: L; slug: string } })[];
    pagination: { page: number; last: number; total: number };
}>();
const { t, locale } = useI18n();
const tr = useTr();
const status = ref(props.filters.status);
const statuses = ['trialing', 'active', 'past_due', 'grace', 'suspended', 'cancelled'];
const options = [{ value: '', label: t('ui.platform.salons.any_status') }, ...statuses.map((s) => ({ value: s, label: t(`ui.billing.status.${s}`) }))];
const day = (iso: string | null): string => (iso ? new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'medium' }).format(new Date(iso)) : '—');
const go = (page = 1): void => router.get(cu('/subscriptions'), { status: status.value || undefined, page: page > 1 ? page : undefined }, { preserveState: true });
</script>

<template>
    <PlatformLayout :title="t('ui.platform.nav.subscriptions')">
        <div class="max-w-xs"><SbSelect v-model="status" :label="t('ui.platform.salons.status')" :options="options" @update:model-value="() => go()" /></div>
        <section class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
            <SbEmptyState v-if="subscriptions.length === 0" :icon="CreditCard" :title="t('ui.platform.subscriptions.empty')" />
            <ul v-else class="divide-y divide-border">
                <li v-for="s in subscriptions" :key="s.id">
                    <Link :href="cu(`/salons/${s.salon.id}`)" class="flex flex-wrap items-center gap-3 p-4 hover:bg-surface-muted">
                        <span class="me-auto text-label">{{ tr(s.salon.name) }}</span>
                        <span class="text-caption">{{ tr(s.plan?.name) }} · {{ t('ui.billing.period_n', { n: s.period_months }) }}</span>
                        <span class="text-caption tabular" dir="ltr">{{ s.recurring.formatted }}</span>
                        <span class="text-caption text-text-secondary">{{ t('ui.platform.salons.period_end', { date: day(s.current_period_end) }) }}</span>
                        <SbBadge :tone="statusTone(s.status)">{{ t(`ui.billing.status.${s.status}`) }}</SbBadge>
                    </Link>
                </li>
            </ul>
        </section>
        <div v-if="pagination.last > 1" class="flex items-center justify-between text-label">
            <button type="button" :disabled="pagination.page <= 1" class="rounded-input px-3 py-2 hover:bg-surface-muted disabled:opacity-40" @click="go(pagination.page - 1)">{{ t('ui.platform.prev') }}</button>
            <span class="tabular">{{ t('ui.platform.page_of', { page: pagination.page, last: pagination.last }) }}</span>
            <button type="button" :disabled="pagination.page >= pagination.last" class="rounded-input px-3 py-2 hover:bg-surface-muted disabled:opacity-40" @click="go(pagination.page + 1)">{{ t('ui.platform.next') }}</button>
        </div>
    </PlatformLayout>
</template>
