<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Megaphone, Plus } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import MarketingTabs from '@/Components/Marketing/MarketingTabs.vue';
import { type CampaignDto, emptyWords, statusTone } from '@/Components/Marketing/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import { json } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps<{ campaigns: CampaignDto[]; can: { create: boolean; approve: boolean } }>();
const { t } = useI18n();
const toast = useToast();
const creating = ref(false);

const create = async (): Promise<void> => {
    creating.value = true;
    const res = await json<CampaignDto>('POST', '/marketing/campaigns', {
        name: t('ui.marketing.new_name'),
        channel: 'push',
        content: emptyWords(),
    });
    creating.value = false;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.marketing.failed'), 'error');
        return;
    }
    router.visit(`/marketing/campaigns/${res.data.id}`);
};
const when = (iso: string): string => new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' }).format(new Date(iso));
</script>

<template>
    <AppLayout :title="t('nav.marketing')">
        <div class="mx-auto flex max-w-6xl flex-col gap-5">
            <header class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-h2">{{ t('nav.marketing') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.marketing.subtitle') }}</p>
                </div>
                <SbButton v-if="can.create" :loading="creating" @click="create">
                    <template #icon><Plus class="h-4 w-4" /></template>{{ t('ui.marketing.new') }}
                </SbButton>
            </header>
            <MarketingTabs current="campaigns" />
            <SbEmptyState
                v-if="campaigns.length === 0"
                :icon="Megaphone"
                :title="t('ui.marketing.empty_title')"
                :description="t('ui.marketing.empty_body')"
            />
            <div v-else class="overflow-x-auto rounded-card border border-border bg-surface shadow-sm">
                <table class="w-full text-body">
                    <thead class="border-b border-border text-label text-text-secondary">
                        <tr>
                            <th class="px-4 py-3 text-start font-medium">{{ t('ui.marketing.name') }}</th>
                            <th class="px-4 py-3 text-start font-medium">{{ t('ui.marketing.channel') }}</th>
                            <th class="px-4 py-3 text-start font-medium">{{ t('ui.marketing.status') }}</th>
                            <th class="px-4 py-3 text-end font-medium">{{ t('ui.marketing.report.sent') }}</th>
                            <th class="px-4 py-3 text-end font-medium">{{ t('ui.marketing.report.bookings') }}</th>
                            <th class="px-4 py-3 text-start font-medium">{{ t('ui.marketing.created') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="c in campaigns" :key="c.id" class="hover:bg-surface-muted">
                            <td class="px-4 py-3">
                                <Link :href="`/marketing/campaigns/${c.id}`" class="font-medium hover:underline">{{ c.name }}</Link>
                                <span v-if="c.automated" class="ms-2 text-caption text-text-secondary">{{
                                    t('ui.marketing.automated')
                                }}</span>
                            </td>
                            <td class="px-4 py-3">{{ t(`ui.marketing.channels.${c.channel}`) }}</td>
                            <td class="px-4 py-3">
                                <SbBadge :tone="statusTone(c.status)">{{ t(`ui.marketing.statuses.${c.status}`) }}</SbBadge>
                            </td>
                            <td class="px-4 py-3 text-end tabular">{{ c.report?.sent ?? '—' }}</td>
                            <td class="px-4 py-3 text-end tabular">{{ c.report?.bookings ?? '—' }}</td>
                            <td class="px-4 py-3 tabular">{{ when(c.created_at) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
