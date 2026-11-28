<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { FileText } from 'lucide-vue-next';
import { reactive, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { MoneyDto } from '@/Components/Catalog/types';
import SaleDrawer from '@/Components/Pos/SaleDrawer.vue';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

interface Row {
    id: string;
    number: string;
    kind: 'invoice' | 'credit_note';
    issued_at: string;
    customer: string | null;
    total: MoneyDto;
    order: string | null;
    order_status: string | null;
}
const props = defineProps<{
    invoices: Row[];
    pagination: { current: number; last: number; total: number; prev: string | null; next: string | null };
    filters: { q: string | null; kind: string | null; from: string; to: string };
    timezone: string;
}>();
const { t, locale } = useI18n();
const f = reactive({ q: props.filters.q ?? '', kind: props.filters.kind ?? '', from: props.filters.from, to: props.filters.to });
const apply = (): void =>
    router.get('/invoices', Object.fromEntries(Object.entries(f).filter(([, v]) => v)), { preserveState: true, preserveScroll: true });
const fmt = (iso: string): string =>
    new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', {
        timeZone: props.timezone,
        dateStyle: 'medium',
        timeStyle: 'short',
        numberingSystem: 'latn',
    }).format(new Date(iso));
const drawer = ref(false);
const orderId = ref<string | null>(null);
const open = (r: Row): void => {
    orderId.value = r.order;
    drawer.value = true;
};
</script>

<template>
    <AppLayout :title="t('nav.invoices')">
        <div class="mx-auto flex max-w-6xl flex-col gap-5">
            <header>
                <h2 class="text-h2">{{ t('nav.invoices') }}</h2>
                <p class="mt-1 text-body text-text-secondary">{{ t('ui.invoices.subtitle', { n: pagination.total }) }}</p>
            </header>
            <form
                class="grid gap-3 rounded-card border border-border bg-surface p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-5"
                @submit.prevent="apply"
            >
                <SbInput v-model="f.q" type="search" :label="t('ui.invoices.search')" :placeholder="t('ui.invoices.search_hint')" />
                <SbSelect
                    v-model="f.kind"
                    :label="t('ui.invoices.kind')"
                    :options="[
                        { value: '', label: t('ui.invoices.all_kinds') },
                        { value: 'invoice', label: t('ui.invoices.kinds.invoice') },
                        { value: 'credit_note', label: t('ui.invoices.kinds.credit_note') },
                    ]"
                />
                <SbInput v-model="f.from" type="date" :label="t('ui.common.from')" ltr />
                <SbInput v-model="f.to" type="date" :label="t('ui.common.to')" ltr />
                <div class="flex items-end">
                    <SbButton type="submit" block>{{ t('ui.bookings.apply') }}</SbButton>
                </div>
            </form>
            <section class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
                <SbEmptyState
                    v-if="invoices.length === 0"
                    :icon="FileText"
                    :title="t('ui.invoices.empty')"
                    :description="t('ui.invoices.empty_hint')"
                />
                <table v-else class="w-full text-start text-label">
                    <thead class="hidden border-b border-border bg-surface-muted text-caption text-text-secondary md:table-header-group">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-start font-medium">{{ t('ui.invoices.number') }}</th>
                            <th scope="col" class="px-4 py-3 text-start font-medium">{{ t('ui.invoices.date') }}</th>
                            <th scope="col" class="px-4 py-3 text-start font-medium">{{ t('ui.bookings.customer') }}</th>
                            <th scope="col" class="px-4 py-3 text-end font-medium">{{ t('ui.pos.total') }}</th>
                            <th scope="col" class="px-4 py-3 text-start font-medium">{{ t('ui.staff.col_status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="r in invoices"
                            :key="r.id"
                            class="flex cursor-pointer flex-col gap-1 p-4 hover:bg-surface-muted md:table-row md:p-0"
                            tabindex="0"
                            @click="open(r)"
                            @keydown.enter="open(r)"
                        >
                            <td class="font-medium md:px-4 md:py-3" dir="ltr">{{ r.number }}</td>
                            <td class="text-text-secondary md:px-4 md:py-3">{{ fmt(r.issued_at) }}</td>
                            <td class="md:px-4 md:py-3">{{ r.customer ?? t('ui.pos.walk_in') }}</td>
                            <td class="tabular md:px-4 md:py-3 md:text-end" :class="r.total.amount < 0 ? 'text-error' : ''" dir="ltr">
                                {{ r.total.formatted }}
                            </td>
                            <td class="md:px-4 md:py-3">
                                <SbBadge :tone="r.kind === 'credit_note' ? 'warning' : 'success'">
                                    {{
                                        t(`ui.invoices.kinds.${r.kind}`)
                                    }}
                                </SbBadge>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
            <nav v-if="pagination.last > 1" class="flex items-center justify-between" :aria-label="t('ui.audit.pagination')">
                <SbButton v-if="pagination.prev" size="sm" variant="secondary" :href="pagination.prev">
                    {{
                        t('ui.bookings.prev_page')
                    }}
                </SbButton>
                <span v-else></span>
                <span class="text-caption text-text-secondary">{{
                    t('ui.bookings.page', { current: pagination.current, last: pagination.last })
                }}</span>
                <SbButton v-if="pagination.next" size="sm" variant="secondary" :href="pagination.next">
                    {{
                        t('ui.bookings.next_page')
                    }}
                </SbButton>
                <span v-else></span>
            </nav>
        </div>
        <SaleDrawer v-model:open="drawer" :order-id="orderId" :timezone="timezone" @changed="router.reload({ only: ['invoices'] })" />
    </AppLayout>
</template>
