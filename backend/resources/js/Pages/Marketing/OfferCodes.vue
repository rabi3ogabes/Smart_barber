<script setup lang="ts">
import { Plus, Ticket } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import MarketingTabs from '@/Components/Marketing/MarketingTabs.vue';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbCheckbox from '@/Components/Ui/SbCheckbox.vue';
import SbChip from '@/Components/Ui/SbChip.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import { json } from '@/Composables/useJson';
import { usePageProps } from '@/Composables/usePageProps';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

interface Code {
    id: string;
    code: string;
    calc: 'fixed' | 'percent';
    value: number;
    max_uses: number | null;
    per_customer_limit: number;
    service_ids: string[] | null;
    starts_at: string | null;
    ends_at: string | null;
    is_active: boolean;
    uses: number;
}
const props = defineProps<{ codes: Code[]; services: { id: string; name: Record<string, string> }[] }>();
const { t } = useI18n();
const tr = useTr();
const toast = useToast();
const { props: page } = usePageProps();
const currency = page.value.salon?.currency ?? 'QAR';

const list = ref<Code[]>([...props.codes]);
const open = ref(false);
const editing = ref<Code | null>(null);
const busy = ref(false);
const errors = ref<Record<string, string[]>>({});
const blank = () => ({
    code: '',
    calc: 'percent',
    value: '10',
    max_uses: '',
    per_customer_limit: '1',
    services: [] as string[],
    starts_at: '',
    ends_at: '',
    is_active: true,
});
const form = ref(blank());

const edit = (c: Code | null): void => {
    editing.value = c;
    errors.value = {};
    form.value = c
        ? {
              code: c.code,
              calc: c.calc,
              value: String(c.calc === 'percent' ? c.value / 100 : c.value / 100),
              max_uses: c.max_uses === null ? '' : String(c.max_uses),
              per_customer_limit: String(c.per_customer_limit),
              services: c.service_ids ?? [],
              starts_at: c.starts_at?.slice(0, 10) ?? '',
              ends_at: c.ends_at?.slice(0, 10) ?? '',
              is_active: c.is_active,
          }
        : blank();
    open.value = true;
};
const save = async (): Promise<void> => {
    busy.value = true;
    const f = form.value;
    const body = {
        code: f.code,
        calc: f.calc,
        value: Math.round(Number(f.value) * 100), // percent → basis points; money → minor units
        max_uses: f.max_uses === '' ? null : Number(f.max_uses),
        per_customer_limit: Number(f.per_customer_limit),
        services: f.services,
        starts_at: f.starts_at || null,
        ends_at: f.ends_at || null,
        is_active: f.is_active,
    };
    const res = await json<Code>(
        editing.value ? 'PUT' : 'POST',
        editing.value ? `/marketing/offer-codes/${editing.value.id}` : '/marketing/offer-codes',
        body,
    );
    busy.value = false;
    errors.value = res.errors ?? {};
    if (!res.ok) {
        if (!res.errors) toast.push(res.message ?? t('ui.marketing.failed'), 'error');
        return;
    }
    list.value = [res.data, ...list.value.filter((c) => c.id !== res.data.id)];
    open.value = false;
    toast.push(t('ui.marketing.saved'), 'success');
};
const label = (c: Code): string =>
    c.calc === 'percent' ? `${c.value / 100}%` : new Intl.NumberFormat(undefined, { style: 'currency', currency }).format(c.value / 100);
const toggle = (id: string): void => {
    form.value.services = form.value.services.includes(id) ? form.value.services.filter((s) => s !== id) : [...form.value.services, id];
};
</script>

<template>
    <AppLayout :title="t('ui.marketing.tabs.offers')">
        <div class="mx-auto flex max-w-5xl flex-col gap-5">
            <header class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-h2">{{ t('ui.marketing.tabs.offers') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.offers.subtitle') }}</p>
                </div>
                <SbButton @click="edit(null)">
                    <template #icon><Plus class="h-4 w-4" /></template>{{ t('ui.offers.new') }}
                </SbButton>
            </header>
            <MarketingTabs current="offers" />
            <SbEmptyState
                v-if="list.length === 0"
                :icon="Ticket"
                :title="t('ui.offers.empty_title')"
                :description="t('ui.offers.empty_body')"
            />
            <ul v-else class="grid gap-3 sm:grid-cols-2">
                <li v-for="c in list" :key="c.id">
                    <button
                        type="button"
                        class="w-full rounded-card border border-border bg-surface p-4 text-start shadow-sm hover:border-accent"
                        @click="edit(c)"
                    >
                        <span class="flex items-center justify-between gap-2">
                            <span class="font-mono text-h4" dir="ltr">{{ c.code }}</span>
                            <SbBadge :tone="c.is_active ? 'success' : 'neutral'">{{
                                c.is_active ? t('ui.common.active') : t('ui.common.inactive')
                            }}</SbBadge>
                        </span>
                        <span class="mt-1 block text-body">{{ t('ui.offers.off', { value: label(c) }) }}</span>
                        <span class="block text-caption text-text-secondary tabular">{{
                            t('ui.offers.uses', { uses: c.uses, max: c.max_uses ?? '∞' })
                        }}</span>
                    </button>
                </li>
            </ul>
        </div>
        <SbDrawer v-model:open="open" :title="editing ? editing.code : t('ui.offers.new')">
            <form class="flex flex-col gap-4" @submit.prevent="save">
                <SbInput v-model="form.code" :label="t('ui.offers.code')" :hint="t('ui.offers.code_hint')" :error="errors.code?.[0]" ltr />
                <div class="grid grid-cols-2 gap-3">
                    <SbSelect
                        v-model="form.calc"
                        :label="t('ui.offers.type')"
                        :options="[
                            { value: 'percent', label: t('ui.offers.percent') },
                            { value: 'fixed', label: t('ui.offers.fixed', { currency }) },
                        ]"
                    />
                    <SbInput v-model="form.value" inputmode="decimal" :label="t('ui.offers.value')" :error="errors.value?.[0]" ltr />
                    <SbInput
                        v-model="form.max_uses"
                        inputmode="numeric"
                        :label="t('ui.offers.max_uses')"
                        :hint="t('ui.offers.max_uses_hint')"
                        ltr
                    />
                    <SbInput v-model="form.per_customer_limit" inputmode="numeric" :label="t('ui.offers.per_customer')" ltr />
                    <SbInput v-model="form.starts_at" type="date" :label="t('ui.offers.starts')" ltr />
                    <SbInput v-model="form.ends_at" type="date" :label="t('ui.offers.ends')" :error="errors.ends_at?.[0]" ltr />
                </div>
                <div>
                    <p class="text-label">{{ t('ui.offers.services') }}</p>
                    <p class="text-caption text-text-secondary">{{ t('ui.offers.services_hint') }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <SbChip v-for="s in services" :key="s.id" :selected="form.services.includes(s.id)" @click="toggle(s.id)">
                            {{
                                tr(s.name)
                            }}
                        </SbChip>
                    </div>
                </div>
                <SbCheckbox v-model="form.is_active" :label="t('ui.common.active')" />
            </form>
            <template #footer>
                <SbButton block :loading="busy" :disabled="!form.code || !form.value" @click="save">
                    {{
                        t('ui.common.save')
                    }}
                </SbButton>
            </template>
        </SbDrawer>
    </AppLayout>
</template>
