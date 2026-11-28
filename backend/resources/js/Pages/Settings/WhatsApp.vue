<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { RefreshCw } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps<{
    enabled: boolean;
    account: {
        waba_id: string;
        phone_number_id: string;
        display_number: string;
        status: string;
        templates_synced_at: string | null;
        has_token: boolean;
    } | null;
    templates: { name: string; language: string; category: string; status: string; body_params: number }[];
    webhookUrl: string;
}>();
const { t } = useI18n();
const form = useForm({
    waba_id: props.account?.waba_id ?? '',
    phone_number_id: props.account?.phone_number_id ?? '',
    display_number: props.account?.display_number ?? '',
    access_token: '',
});
const save = (): void => {
    form.put('/settings/whatsapp', { preserveScroll: true, onSuccess: () => form.reset('access_token') });
};
const sync = (): void => router.post('/settings/whatsapp/sync', {}, { preserveScroll: true });
const tone = (s: string): 'success' | 'warning' | 'error' | 'neutral' =>
    s === 'approved' || s === 'active'
        ? 'success'
        : s === 'pending'
          ? 'warning'
          : s === 'rejected' || s === 'disabled'
            ? 'error'
            : 'neutral';
const section = 'rounded-card border border-border bg-surface p-5 shadow-sm';
</script>

<template>
    <AppLayout :title="t('nav.whatsapp_settings')">
        <div class="mx-auto flex max-w-4xl flex-col gap-5">
            <header>
                <h2 class="text-h2">{{ t('nav.whatsapp_settings') }}</h2>
                <p class="mt-1 text-body text-text-secondary">{{ t('ui.whatsapp.subtitle') }}</p>
            </header>
            <form :class="section" @submit.prevent="save">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="text-h4">{{ t('ui.whatsapp.account') }}</h3>
                    <SbBadge v-if="account" :tone="tone(account.status)" dot>{{ t(`ui.whatsapp.status.${account.status}`) }}</SbBadge>
                </div>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <SbInput v-model="form.waba_id" :label="t('ui.whatsapp.waba_id')" :error="form.errors.waba_id" ltr />
                    <SbInput
                        v-model="form.phone_number_id"
                        :label="t('ui.whatsapp.phone_number_id')"
                        :error="form.errors.phone_number_id"
                        ltr
                    />
                    <SbInput
                        v-model="form.display_number"
                        :label="t('ui.whatsapp.display_number')"
                        inputmode="tel"
                        :error="form.errors.display_number"
                        ltr
                    />
                    <SbInput
                        v-model="form.access_token"
                        type="password"
                        autocomplete="off"
                        :label="t('ui.whatsapp.token')"
                        :hint="account?.has_token ? t('ui.whatsapp.token_kept') : t('ui.whatsapp.token_hint')"
                        :error="form.errors.access_token"
                        ltr
                    />
                </div>
                <p class="mt-3 text-caption text-text-secondary">{{ t('ui.whatsapp.webhook', { url: webhookUrl }) }}</p>
                <div class="mt-4 flex justify-end">
                    <SbButton type="submit" :loading="form.processing">{{ t('ui.common.save') }}</SbButton>
                </div>
            </form>
            <section :class="section">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-h4">{{ t('ui.whatsapp.templates') }}</h3>
                        <p class="text-label text-text-secondary">{{ t('ui.whatsapp.templates_hint') }}</p>
                    </div>
                    <SbButton v-if="account" variant="secondary" size="sm" @click="sync">
                        <template #icon><RefreshCw class="h-4 w-4" /></template>{{ t('ui.whatsapp.sync') }}
                    </SbButton>
                </div>
                <SbEmptyState
                    v-if="templates.length === 0"
                    :title="t('ui.whatsapp.no_templates')"
                    :description="t('ui.whatsapp.no_templates_hint')"
                />
                <table v-else class="mt-4 w-full text-body">
                    <thead class="text-label text-text-secondary">
                        <tr>
                            <th class="py-2 text-start font-medium">{{ t('ui.whatsapp.name') }}</th>
                            <th class="py-2 text-start font-medium">{{ t('ui.whatsapp.language') }}</th>
                            <th class="py-2 text-start font-medium">{{ t('ui.whatsapp.category') }}</th>
                            <th class="py-2 text-start font-medium">{{ t('ui.whatsapp.state') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="tpl in templates" :key="tpl.name + tpl.language">
                            <td class="py-2 font-mono" dir="ltr">{{ tpl.name }}</td>
                            <td class="py-2">{{ tpl.language }}</td>
                            <td class="py-2">{{ t(`ui.whatsapp.categories.${tpl.category}`) }}</td>
                            <td class="py-2">
                                <SbBadge :tone="tone(tpl.status)">{{ t(`ui.whatsapp.status.${tpl.status}`) }}</SbBadge>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>
    </AppLayout>
</template>
