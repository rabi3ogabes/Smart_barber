<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

type Factor = 'specialty' | 'history' | 'preferred' | 'rating' | 'availability' | 'load';
const props = defineProps<{
    rebooking: { offset_days: number; cap_days: number; late_days: number; quiet_start: string; quiet_end: string; snooze_days: number };
    weights: Record<Factor, number>;
    queueMax: number;
    stats: { predicted: number; sent: number; booked: number; snoozed: number };
    can: { update: boolean };
}>();
const { t } = useI18n();
const factors: Factor[] = ['specialty', 'history', 'preferred', 'rating', 'availability', 'load'];
const form = useForm({
    rebooking: {
        offset_days: String(props.rebooking.offset_days),
        cap_days: String(props.rebooking.cap_days),
        late_days: String(props.rebooking.late_days),
        quiet_start: props.rebooking.quiet_start,
        quiet_end: props.rebooking.quiet_end,
        snooze_days: String(props.rebooking.snooze_days),
    },
    weights: Object.fromEntries(factors.map((f) => [f, String(props.weights[f])])) as Record<Factor, string>,
    queue_max: String(props.queueMax),
});
const save = (): void => {
    form.transform((d) => ({
        rebooking: {
            ...d.rebooking,
            offset_days: Number(d.rebooking.offset_days),
            cap_days: Number(d.rebooking.cap_days),
            late_days: Number(d.rebooking.late_days),
            snooze_days: Number(d.rebooking.snooze_days),
        },
        weights: Object.fromEntries(factors.map((f) => [f, Number(d.weights[f])])),
        queue_max: Number(d.queue_max),
    })).put('/settings/smart', { preserveScroll: true });
};
const err = (key: string): string | undefined => (form.errors as Record<string, string | undefined>)[key];
const section = 'rounded-card border border-border bg-surface p-5 shadow-sm';
</script>

<template>
    <AppLayout :title="t('nav.smart_settings')">
        <form class="mx-auto flex max-w-3xl flex-col gap-5" @submit.prevent="save">
            <header class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-h2">{{ t('nav.smart_settings') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.smart_settings.subtitle') }}</p>
                </div>
                <SbButton type="submit" :loading="form.processing" :disabled="!can.update">{{ t('ui.common.save') }}</SbButton>
            </header>

            <section :class="section">
                <h3 class="text-h4">{{ t('ui.smart_settings.rebooking') }}</h3>
                <p class="mt-1 text-label text-text-secondary">{{ t('ui.smart_settings.rebooking_hint') }}</p>
                <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div
                        v-for="k in ['predicted', 'sent', 'booked', 'snoozed'] as const"
                        :key="k"
                        class="rounded-input bg-surface-muted p-3"
                    >
                        <dt class="text-caption text-text-secondary">{{ t(`ui.smart_settings.stats.${k}`) }}</dt>
                        <dd class="text-h3 tabular">{{ stats[k] }}</dd>
                    </div>
                </dl>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <SbInput
                        v-model="form.rebooking.offset_days"
                        inputmode="numeric"
                        :label="t('ui.smart_settings.offset')"
                        :hint="t('ui.smart_settings.offset_hint')"
                        :error="err('rebooking.offset_days')"
                        :disabled="!can.update"
                        ltr
                    />
                    <SbInput
                        v-model="form.rebooking.cap_days"
                        inputmode="numeric"
                        :label="t('ui.smart_settings.cap')"
                        :hint="t('ui.smart_settings.cap_hint')"
                        :error="err('rebooking.cap_days')"
                        :disabled="!can.update"
                        ltr
                    />
                    <SbInput
                        v-model="form.rebooking.quiet_start"
                        :label="t('ui.smart_settings.quiet_start')"
                        placeholder="21:00"
                        :error="err('rebooking.quiet_start')"
                        :disabled="!can.update"
                        ltr
                    />
                    <SbInput
                        v-model="form.rebooking.quiet_end"
                        :label="t('ui.smart_settings.quiet_end')"
                        placeholder="10:00"
                        :error="err('rebooking.quiet_end')"
                        :disabled="!can.update"
                        ltr
                    />
                    <SbInput
                        v-model="form.rebooking.late_days"
                        inputmode="numeric"
                        :label="t('ui.smart_settings.late')"
                        :hint="t('ui.smart_settings.late_hint')"
                        :error="err('rebooking.late_days')"
                        :disabled="!can.update"
                        ltr
                    />
                    <SbSelect
                        v-model="form.rebooking.snooze_days"
                        :label="t('ui.smart_settings.snooze')"
                        :options="['3', '7', '14', '30'].map((d) => ({ value: d, label: t('ui.smart_settings.days', { count: d }) }))"
                        :disabled="!can.update"
                    />
                </div>
            </section>

            <section :class="section">
                <h3 class="text-h4">{{ t('ui.smart_settings.matching') }}</h3>
                <p class="mt-1 text-label text-text-secondary">{{ t('ui.smart_settings.matching_hint') }}</p>
                <div class="mt-4 grid gap-5 sm:grid-cols-3">
                    <SbInput
                        v-for="f in factors"
                        :key="f"
                        v-model="form.weights[f]"
                        inputmode="numeric"
                        :label="t(`ui.smart_settings.factors.${f}`)"
                        :error="err(`weights.${f}`)"
                        :disabled="!can.update"
                        ltr
                    />
                </div>
                <p v-if="err('weights')" class="mt-2 text-caption text-error">{{ err('weights') }}</p>
            </section>

            <section :class="section">
                <h3 class="text-h4">{{ t('ui.smart_settings.queue') }}</h3>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <SbInput
                        v-model="form.queue_max"
                        inputmode="numeric"
                        :label="t('ui.smart_settings.queue_max')"
                        :hint="t('ui.smart_settings.queue_max_hint')"
                        :error="err('queue_max')"
                        :disabled="!can.update"
                        ltr
                    />
                </div>
            </section>
        </form>
    </AppLayout>
</template>
