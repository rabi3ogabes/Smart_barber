<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Receipt } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import InvoiceActionModal from '@/Components/Billing/InvoiceActionModal.vue';
import { statusTone, type Invoice } from '@/Components/Billing/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbCheckbox from '@/Components/Ui/SbCheckbox.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import { useTr } from '@/Composables/useTr';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useConsoleUrl } from '@/Composables/useConsoleUrl';

const cu = useConsoleUrl();
const props = defineProps<{ filters: { status: string; overdue: boolean }; invoices: Invoice[]; pagination: { page: number; last: number; total: number } }>();
const { t, locale } = useI18n();
const tr = useTr();
const status = ref(props.filters.status);
const overdue = ref(props.filters.overdue);
const options = [{ value: '', label: t('ui.platform.salons.any_status') }, ...['open', 'paid', 'void'].map((s) => ({ value: s, label: t(`ui.billing.invoice_status.${s}`) }))];
const day = (iso: string | null): string => (iso ? new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'medium' }).format(new Date(iso)) : '—');
const go = (page = 1): void => router.get(cu('/invoices'), { status: status.value || undefined, overdue: overdue.value ? 1 : undefined, page: page > 1 ? page : undefined }, { preserveState: true });
const action = ref<{ open: boolean; invoice: Invoice | null; kind: 'mark-paid' | 'void' }>({ open: false, invoice: null, kind: 'mark-paid' });
</script>

<template>
    <PlatformLayout :title="t('ui.platform.nav.invoices')">
        <div class="flex flex-wrap items-end gap-4">
            <div class="min-w-48"><SbSelect v-model="status" :label="t('ui.platform.salons.status')" :options="options" @update:model-value="() => go()" /></div>
            <SbCheckbox v-model="overdue" :label="t('ui.platform.invoices.overdue_only')" @update:model-value="() => go()" />
        </div>
        <section class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
            <SbEmptyState v-if="invoices.length === 0" :icon="Receipt" :title="t('ui.billing.no_invoices')" />
            <ul v-else class="divide-y divide-border">
                <li v-for="i in invoices" :key="i.id" class="flex flex-wrap items-center gap-3 p-4">
                    <span class="me-auto min-w-0">
                        <span class="block text-label tabular" dir="ltr">{{ i.number }}</span>
                        <Link v-if="i.salon" :href="cu(`/salons/${i.salon.id}`)" class="block text-caption text-accent hover:underline">{{ tr(i.salon.name) }}</Link>
                    </span>
                    <span class="text-caption text-text-secondary">{{ day(i.issued_at) }} · {{ t('ui.billing.due', { date: day(i.due_at) }) }}</span>
                    <span class="text-label tabular" dir="ltr">{{ i.total.formatted }}</span>
                    <SbBadge :tone="i.overdue ? 'error' : statusTone(i.status)">{{ i.overdue ? t('ui.billing.overdue') : t(`ui.billing.invoice_status.${i.status}`) }}</SbBadge>
                    <a :href="cu(`/invoices/${i.id}/pdf`)" target="_blank" rel="noopener" class="text-label text-accent hover:underline">{{ t('ui.billing.pdf') }}</a>
                    <template v-if="i.status === 'open'">
                        <SbButton size="sm" variant="secondary" @click="action = { open: true, invoice: i, kind: 'mark-paid' }">{{ t('ui.platform.invoices.mark_paid') }}</SbButton>
                        <SbButton size="sm" variant="ghost" @click="action = { open: true, invoice: i, kind: 'void' }">{{ t('ui.platform.invoices.void') }}</SbButton>
                    </template>
                </li>
            </ul>
        </section>
        <div v-if="pagination.last > 1" class="flex items-center justify-between text-label">
            <button type="button" :disabled="pagination.page <= 1" class="rounded-input px-3 py-2 hover:bg-surface-muted disabled:opacity-40" @click="go(pagination.page - 1)">{{ t('ui.platform.prev') }}</button>
            <span class="tabular">{{ t('ui.platform.page_of', { page: pagination.page, last: pagination.last }) }}</span>
            <button type="button" :disabled="pagination.page >= pagination.last" class="rounded-input px-3 py-2 hover:bg-surface-muted disabled:opacity-40" @click="go(pagination.page + 1)">{{ t('ui.platform.next') }}</button>
        </div>
        <InvoiceActionModal v-model:open="action.open" :invoice="action.invoice" :kind="action.kind" @done="router.reload()" />
    </PlatformLayout>
</template>
