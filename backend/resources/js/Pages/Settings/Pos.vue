<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbCheckbox from '@/Components/Ui/SbCheckbox.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps<{
    methods: { code: string; name: Record<string, string>; type: string; is_active: boolean }[];
    gateway: string | null;
    discountThreshold: number;
    barberCheckout: boolean;
    can: { methods: boolean; settings: boolean };
}>();
const { t } = useI18n();
const tr = useTr();
const form = useForm({
    methods: Object.fromEntries(props.methods.map((m) => [m.code, m.is_active])) as Record<string, boolean>,
    discount_threshold: String(props.discountThreshold),
    barber_checkout: props.barberCheckout,
});
const save = (): void => {
    form.transform((d) => ({
        ...(props.can.methods ? { methods: d.methods } : {}),
        ...(props.can.settings ? { discount_threshold: Number(d.discount_threshold), barber_checkout: d.barber_checkout } : {}),
    })).put('/settings/pos', { preserveScroll: true });
};
const section = 'rounded-card border border-border bg-surface p-5 shadow-sm';
</script>

<template>
    <AppLayout :title="t('nav.pos_settings')">
        <form class="mx-auto flex max-w-3xl flex-col gap-5" @submit.prevent="save">
            <header class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-h2">{{ t('nav.pos_settings') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.pos_settings.subtitle') }}</p>
                </div>
                <SbButton type="submit" :loading="form.processing" :disabled="!can.methods && !can.settings">
                    {{
                        t('ui.common.save')
                    }}
                </SbButton>
            </header>
            <section :class="section">
                <h3 class="text-h4">{{ t('ui.pos_settings.methods') }}</h3>
                <p class="mt-1 text-label text-text-secondary">{{ t('ui.pos_settings.methods_hint') }}</p>
                <div class="mt-4 flex flex-col gap-3">
                    <SbCheckbox
                        v-for="m in methods"
                        :key="m.code"
                        v-model="form.methods[m.code]"
                        :label="tr(m.name)"
                        :description="
                            m.type === 'online'
                                ? gateway
                                    ? t('ui.pos_settings.online_on', { gateway })
                                    : t('ui.pos_settings.online_off')
                                : t(`ui.pos_settings.type.${m.type}`)
                        "
                        :disabled="!can.methods || (m.type === 'online' && !gateway)"
                    />
                </div>
            </section>
            <section :class="section">
                <h3 class="text-h4">{{ t('ui.pos_settings.rules') }}</h3>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <SbInput
                        v-model="form.discount_threshold"
                        inputmode="decimal"
                        :label="t('ui.pos_settings.threshold')"
                        :hint="t('ui.pos_settings.threshold_hint')"
                        :error="form.errors.discount_threshold"
                        :disabled="!can.settings"
                        ltr
                    />
                </div>
                <div class="mt-4">
                    <SbCheckbox
                        v-model="form.barber_checkout"
                        :label="t('ui.pos_settings.barber_checkout')"
                        :description="t('ui.pos_settings.barber_checkout_hint')"
                        :disabled="!can.settings"
                    />
                </div>
            </section>
        </form>
    </AppLayout>
</template>
