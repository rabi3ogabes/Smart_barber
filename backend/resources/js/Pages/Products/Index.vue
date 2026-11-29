<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Package, Plus } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { MoneyDto } from '@/Components/Catalog/types';
import { currencyScale, toDecimal } from '@/Components/Pos/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbCheckbox from '@/Components/Ui/SbCheckbox.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbModal from '@/Components/Ui/SbModal.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

interface Product {
    id: string;
    name: { ar?: string; en?: string };
    sku: string;
    barcode: string | null;
    category: string | null;
    price: MoneyDto;
    cost: MoneyDto;
    usage: 'retail' | 'professional' | 'both';
    tax_class: string;
    is_active: boolean;
}
const props = defineProps<{
    products: Product[];
    categories: { id: string; name: { ar?: string; en?: string } }[];
    currency: string;
    canManage: boolean;
}>();
const { t } = useI18n();
const tr = useTr();
const scale = currencyScale(props.currency);

const editing = ref<Product | null>(null);
const drawer = ref(false);
const form = useForm({
    name: { ar: '', en: '' },
    sku: '',
    barcode: '',
    category: '',
    price: '',
    cost: '',
    usage: 'retail',
    tax_class: 'standard',
    is_active: true,
});
const edit = (p: Product | null): void => {
    editing.value = p;
    form.clearErrors();
    form.defaults({
        name: { ar: p?.name.ar ?? '', en: p?.name.en ?? '' },
        sku: p?.sku ?? '',
        barcode: p?.barcode ?? '',
        category: p?.category ?? '',
        price: p ? toDecimal(p.price, scale) : '',
        cost: p ? toDecimal(p.cost, scale) : '',
        usage: p?.usage ?? 'retail',
        tax_class: p?.tax_class ?? 'standard',
        is_active: p?.is_active ?? true,
    });
    form.reset();
    drawer.value = true;
};
const save = (): void => {
    const opts = { preserveScroll: true, onSuccess: () => (drawer.value = false) };
    form.transform((d) => ({ ...d, barcode: d.barcode || null, category: d.category || null, cost: d.cost || null }));
    if (editing.value) form.put(`/products/${editing.value.id}`, opts);
    else form.post('/products', opts);
};
const catOpen = ref(false);
const catForm = useForm({ name: { ar: '', en: '' } });
const saveCat = (): void =>
    catForm.post('/product-categories', { preserveScroll: true, onSuccess: () => ((catOpen.value = false), catForm.reset()) });
const catName = (id: string | null): string => tr(props.categories.find((c) => c.id === id)?.name);
</script>

<template>
    <AppLayout :title="t('nav.products')">
        <div class="mx-auto flex max-w-5xl flex-col gap-5">
            <header class="flex flex-wrap items-end gap-3">
                <div class="me-auto">
                    <h2 class="text-h2">{{ t('nav.products') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.products.subtitle') }}</p>
                </div>
                <template v-if="canManage">
                    <SbButton variant="secondary" @click="catOpen = true">{{ t('ui.products.new_category') }}</SbButton>
                    <SbButton @click="edit(null)"><Plus class="h-4 w-4" aria-hidden="true" />{{ t('ui.products.new') }}</SbButton>
                </template>
            </header>
            <section class="overflow-hidden rounded-card border border-border bg-surface shadow-sm">
                <SbEmptyState
                    v-if="products.length === 0"
                    :icon="Package"
                    :title="t('ui.products.empty')"
                    :description="t('ui.products.empty_hint')"
                />
                <ul v-else class="divide-y divide-border">
                    <li v-for="p in products" :key="p.id">
                        <button
                            type="button"
                            class="flex w-full items-center gap-3 p-4 text-start hover:bg-surface-muted disabled:cursor-default"
                            :disabled="!canManage"
                            @click="edit(p)"
                        >
                            <span class="min-w-0 flex-1">
                                <span class="block text-label font-medium">{{ tr(p.name) }}</span>
                                <span class="block text-caption text-text-secondary" dir="ltr">{{ p.sku }}<template v-if="p.barcode"> · {{ p.barcode }}</template></span>
                            </span>
                            <span v-if="p.category" class="hidden text-caption text-text-secondary sm:inline">{{
                                catName(p.category)
                            }}</span>
                            <SbBadge v-if="p.usage !== 'retail'" tone="info">{{ t(`ui.products.usages.${p.usage}`) }}</SbBadge>
                            <SbBadge v-if="!p.is_active" tone="neutral">{{ t('ui.products.inactive') }}</SbBadge>
                            <span class="text-label font-semibold tabular" dir="ltr">{{ p.price.formatted }}</span>
                        </button>
                    </li>
                </ul>
            </section>
            <p class="text-caption text-text-secondary">{{ t('ui.products.stock_hint') }}</p>
        </div>

        <SbDrawer v-model:open="drawer" :title="editing ? t('ui.products.edit') : t('ui.products.new')" size="md">
            <form class="flex flex-col gap-4" @submit.prevent="save">
                <SbInput v-model="form.name.ar" :label="t('ui.settings.name_ar')" :error="form.errors['name.ar']" required />
                <SbInput v-model="form.name.en" :label="t('ui.settings.name_en')" :error="form.errors['name.en']" required ltr />
                <div class="grid gap-4 sm:grid-cols-2">
                    <SbInput v-model="form.sku" :label="t('ui.products.sku')" :error="form.errors.sku" required ltr />
                    <SbInput v-model="form.barcode" :label="t('ui.products.barcode')" :error="form.errors.barcode" ltr />
                    <SbInput
                        v-model="form.price"
                        inputmode="decimal"
                        :label="t('ui.products.price', { currency })"
                        :error="form.errors.price"
                        required
                        ltr
                    />
                    <SbInput
                        v-model="form.cost"
                        inputmode="decimal"
                        :label="t('ui.products.cost', { currency })"
                        :error="form.errors.cost"
                        ltr
                    />
                    <SbSelect
                        v-model="form.usage"
                        :label="t('ui.products.usage')"
                        :options="['retail', 'professional', 'both'].map((v) => ({ value: v, label: t(`ui.products.usages.${v}`) }))"
                    />
                    <SbSelect
                        v-model="form.category"
                        :label="t('ui.products.category')"
                        :options="[
                            { value: '', label: t('ui.products.no_category') },
                            ...categories.map((c) => ({ value: c.id, label: tr(c.name) })),
                        ]"
                    />
                    <SbSelect
                        v-model="form.tax_class"
                        :label="t('ui.catalog.tax_class')"
                        :options="['standard', 'zero', 'exempt'].map((v) => ({ value: v, label: t(`ui.catalog.tax.${v}`) }))"
                    />
                </div>
                <SbCheckbox v-model="form.is_active" :label="t('ui.products.active')" />
                <SbButton type="submit" :loading="form.processing">{{ t('ui.common.save') }}</SbButton>
            </form>
        </SbDrawer>
        <SbModal v-model:open="catOpen" :title="t('ui.products.new_category')" size="sm">
            <form class="flex flex-col gap-3" @submit.prevent="saveCat">
                <SbInput v-model="catForm.name.ar" :label="t('ui.settings.name_ar')" :error="catForm.errors['name.ar']" required />
                <SbInput v-model="catForm.name.en" :label="t('ui.settings.name_en')" :error="catForm.errors['name.en']" required ltr />
                <SbButton type="submit" :loading="catForm.processing">{{ t('ui.common.save') }}</SbButton>
            </form>
        </SbModal>
    </AppLayout>
</template>
