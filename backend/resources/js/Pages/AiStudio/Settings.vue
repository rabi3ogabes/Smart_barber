<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps<{
    dailyPerCustomer: number;
    retentionDays: number;
    month: { limit: number; succeeded: number; failed: number; pending: number };
}>();
const { t } = useI18n();
const form = useForm({ daily_per_customer: String(props.dailyPerCustomer), retention_days: String(props.retentionDays) });
const save = (): void => {
    form.transform((d) => ({ daily_per_customer: Number(d.daily_per_customer), retention_days: Number(d.retention_days) })).put(
        '/ai-studio',
        {
            preserveScroll: true,
        },
    );
};
const share = computed(() => (props.month.limit > 0 ? Math.min(100, Math.round((props.month.succeeded / props.month.limit) * 100)) : 0));
const section = 'rounded-card border border-border bg-surface p-5 shadow-sm';
</script>

<template>
    <AppLayout :title="t('nav.ai_studio')">
        <form class="mx-auto flex max-w-3xl flex-col gap-5" @submit.prevent="save">
            <header class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-h2">{{ t('nav.ai_studio') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.ai_studio_settings.subtitle') }}</p>
                </div>
                <SbButton type="submit" :loading="form.processing">{{ t('ui.common.save') }}</SbButton>
            </header>
            <section :class="section">
                <h3 class="text-h4">{{ t('ui.ai_studio_settings.month') }}</h3>
                <p class="mt-2 text-body">
                    {{
                        month.limit > 0
                            ? t('ui.ai_studio_settings.month_used', { used: month.succeeded, limit: month.limit })
                            : t('ui.ai_studio_settings.month_unlimited', { used: month.succeeded })
                    }}
                </p>
                <div
                    v-if="month.limit > 0"
                    class="mt-3 h-2 overflow-hidden rounded-pill bg-surface-muted"
                    role="progressbar"
                    :aria-valuenow="share"
                    aria-valuemin="0"
                    aria-valuemax="100"
                >
                    <div
                        class="h-full rounded-pill"
                        :class="share >= 90 ? 'bg-warning' : 'bg-accent'"
                        :style="{ width: `${share}%` }"
                    ></div>
                </div>
                <p class="mt-3 text-label text-text-secondary">
                    {{ t('ui.ai_studio_settings.failed', { count: month.failed }) }}
                    <template v-if="month.pending > 0"> · {{ t('ui.ai_studio_settings.pending', { count: month.pending }) }}</template>
                </p>
            </section>
            <section :class="section">
                <h3 class="text-h4">{{ t('ui.ai_studio_settings.limits') }}</h3>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <SbInput
                        v-model="form.daily_per_customer"
                        inputmode="numeric"
                        :label="t('ui.ai_studio_settings.daily')"
                        :hint="t('ui.ai_studio_settings.daily_hint')"
                        :error="form.errors.daily_per_customer"
                        ltr
                    />
                    <SbInput
                        v-model="form.retention_days"
                        inputmode="numeric"
                        :label="t('ui.ai_studio_settings.retention')"
                        :hint="t('ui.ai_studio_settings.retention_hint')"
                        :error="form.errors.retention_days"
                        ltr
                    />
                </div>
            </section>
        </form>
    </AppLayout>
</template>
