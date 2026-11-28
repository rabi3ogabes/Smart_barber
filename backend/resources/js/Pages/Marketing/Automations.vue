<script setup lang="ts">
import { Check, Plus, RefreshCcw } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import MarketingTabs from '@/Components/Marketing/MarketingTabs.vue';
import type { Words } from '@/Components/Marketing/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbCheckbox from '@/Components/Ui/SbCheckbox.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbTextarea from '@/Components/Ui/SbTextarea.vue';
import { json } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import AppLayout from '@/Layouts/AppLayout.vue';

interface RuleDto {
    id: string;
    name: string;
    inactive_days: number;
    repeat_days: number;
    channel: string;
    content: Words;
    whatsapp_template: string | null;
    offer_code: string | null;
    is_active: boolean;
    approved: boolean;
    can_approve: boolean;
    last_run_at: string | null;
    campaigns: number;
}
const props = defineProps<{
    rules: RuleDto[];
    offerCodes: { id: string; code: string }[];
    whatsappTemplates: { name: string }[];
    can: { create: boolean; approve: boolean };
}>();
const { t } = useI18n();
const toast = useToast();

const list = ref<RuleDto[]>([...props.rules]);
const open = ref(false);
const editing = ref<RuleDto | null>(null);
const busy = ref<string | null>(null);
const errors = ref<Record<string, string[]>>({});
const blank = () => ({
    name: t('ui.automations.default_name'),
    inactive_days: '45',
    repeat_days: '90',
    channel: 'push',
    content: { ar: { title: '', body: '' }, en: { title: '', body: '' } } as Words,
    whatsapp_template: '',
    offer_code: '',
    is_active: true,
});
const form = ref(blank());
const edit = (r: RuleDto | null): void => {
    editing.value = r;
    errors.value = {};
    form.value = r
        ? {
              name: r.name,
              inactive_days: String(r.inactive_days),
              repeat_days: String(r.repeat_days),
              channel: r.channel,
              content: structuredClone(r.content),
              whatsapp_template: r.whatsapp_template ?? '',
              offer_code: r.offer_code ?? '',
              is_active: r.is_active,
          }
        : blank();
    open.value = true;
};
const save = async (): Promise<void> => {
    busy.value = 'save';
    const f = form.value;
    const body = {
        ...f,
        inactive_days: Number(f.inactive_days),
        repeat_days: Number(f.repeat_days),
        whatsapp_template: f.whatsapp_template || null,
        offer_code: f.offer_code || null,
    };
    const res = await json<RuleDto>(
        editing.value ? 'PUT' : 'POST',
        editing.value ? `/marketing/automations/${editing.value.id}` : '/marketing/automations',
        body,
    );
    busy.value = null;
    errors.value = res.errors ?? {};
    if (!res.ok) {
        if (!res.errors) toast.push(res.message ?? t('ui.marketing.failed'), 'error');
        return;
    }
    list.value = [res.data, ...list.value.filter((r) => r.id !== res.data.id)];
    open.value = false;
    toast.push(t('ui.automations.saved'), 'success');
};
const approve = async (r: RuleDto): Promise<void> => {
    busy.value = r.id;
    const res = await json<RuleDto>('POST', `/marketing/automations/${r.id}/approve`);
    busy.value = null;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.marketing.failed'), 'error');
        return;
    }
    list.value = list.value.map((x) => (x.id === r.id ? res.data : x));
};
const channelOptions = computed(() =>
    ['push', 'in_app', 'whatsapp', 'sms', 'email'].map((v) => ({ value: v, label: t(`ui.marketing.channels.${v}`) })),
);
</script>

<template>
    <AppLayout :title="t('ui.marketing.tabs.automations')">
        <div class="mx-auto flex max-w-5xl flex-col gap-5">
            <header class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-h2">{{ t('ui.marketing.tabs.automations') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.automations.subtitle') }}</p>
                </div>
                <SbButton v-if="can.create" @click="edit(null)">
                    <template #icon><Plus class="h-4 w-4" /></template>{{ t('ui.automations.new') }}
                </SbButton>
            </header>
            <MarketingTabs current="automations" />
            <SbEmptyState
                v-if="list.length === 0"
                :icon="RefreshCcw"
                :title="t('ui.automations.empty_title')"
                :description="t('ui.automations.empty_body')"
            />
            <ul v-else class="flex flex-col gap-3">
                <li
                    v-for="r in list"
                    :key="r.id"
                    class="flex flex-wrap items-center justify-between gap-3 rounded-card border border-border bg-surface p-4 shadow-sm"
                >
                    <button type="button" class="min-w-0 text-start" @click="edit(r)">
                        <span class="block font-medium">{{ r.name }}</span>
                        <span class="block text-label text-text-secondary">{{
                            t('ui.automations.summary', {
                                days: r.inactive_days,
                                repeat: r.repeat_days,
                                channel: t(`ui.marketing.channels.${r.channel}`),
                            })
                        }}</span>
                        <span class="block text-caption text-text-secondary tabular">{{
                            t('ui.automations.runs', { count: r.campaigns })
                        }}</span>
                    </button>
                    <div class="flex items-center gap-2">
                        <SbBadge :tone="r.is_active ? 'success' : 'neutral'">
                            {{
                                r.is_active ? t('ui.common.active') : t('ui.common.inactive')
                            }}
                        </SbBadge>
                        <SbBadge :tone="r.approved ? 'info' : 'warning'">
                            {{
                                r.approved ? t('ui.automations.approved') : t('ui.automations.needs_approval')
                            }}
                        </SbBadge>
                        <SbButton v-if="r.can_approve" size="sm" :loading="busy === r.id" @click="approve(r)">
                            <template #icon><Check class="h-4 w-4" /></template>{{ t('ui.marketing.approve') }}
                        </SbButton>
                    </div>
                </li>
            </ul>
        </div>
        <SbDrawer v-model:open="open" :title="editing?.name ?? t('ui.automations.new')" size="lg">
            <form class="flex flex-col gap-4" @submit.prevent="save">
                <SbInput v-model="form.name" :label="t('ui.marketing.name')" :error="errors.name?.[0]" />
                <div class="grid grid-cols-2 gap-3">
                    <SbInput
                        v-model="form.inactive_days"
                        inputmode="numeric"
                        :label="t('ui.automations.inactive_days')"
                        :error="errors.inactive_days?.[0]"
                        ltr
                    />
                    <SbInput
                        v-model="form.repeat_days"
                        inputmode="numeric"
                        :label="t('ui.automations.repeat_days')"
                        :hint="t('ui.automations.repeat_hint')"
                        :error="errors.repeat_days?.[0]"
                        ltr
                    />
                    <SbSelect v-model="form.channel" :label="t('ui.marketing.channel')" :options="channelOptions" />
                    <SbSelect
                        v-model="form.offer_code"
                        :label="t('ui.marketing.offer')"
                        :options="[
                            { value: '', label: t('ui.marketing.no_offer') },
                            ...offerCodes.map((o) => ({ value: o.id, label: o.code })),
                        ]"
                    />
                </div>
                <SbSelect
                    v-if="form.channel === 'whatsapp'"
                    v-model="form.whatsapp_template"
                    :label="t('ui.marketing.wa_template')"
                    :options="whatsappTemplates.map((w) => ({ value: w.name, label: w.name }))"
                    :error="errors.whatsapp_template?.[0]"
                />
                <div v-else class="grid gap-4 sm:grid-cols-2">
                    <div v-for="lang in ['ar', 'en'] as const" :key="lang" class="flex flex-col gap-3" :dir="lang === 'ar' ? 'rtl' : 'ltr'">
                        <SbInput
                            v-model="form.content[lang].title"
                            :label="t(`ui.marketing.title_${lang}`)"
                            :error="errors[`content.${lang}.title`]?.[0]"
                        />
                        <SbTextarea
                            v-model="form.content[lang].body"
                            :label="t(`ui.marketing.body_${lang}`)"
                            :error="errors[`content.${lang}.body`]?.[0]"
                            :maxlength="1000"
                        />
                    </div>
                </div>
                <SbCheckbox v-model="form.is_active" :label="t('ui.common.active')" :description="t('ui.automations.reapproval')" />
            </form>
            <template #footer>
                <SbButton block :loading="busy === 'save'" @click="save">{{ t('ui.common.save') }}</SbButton>
            </template>
        </SbDrawer>
    </AppLayout>
</template>
