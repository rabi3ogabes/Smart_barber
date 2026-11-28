<script setup lang="ts">
import { ChevronDown } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbTextarea from '@/Components/Ui/SbTextarea.vue';
import { json } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import AppLayout from '@/Layouts/AppLayout.vue';

interface EventDto {
    key: string;
    audience: 'customer' | 'staff';
    channels: string[];
    defaults: Record<'ar' | 'en', { title: string; body: string }>;
}
interface Template {
    event_key: string;
    channel: string;
    locale: 'ar' | 'en';
    subject: string | null;
    body: string;
    whatsapp_template: string | null;
}
const props = defineProps<{
    events: EventDto[];
    channels: string[];
    templates: Template[];
    stats: Record<string, Record<string, number>>;
}>();
const { t } = useI18n();
const toast = useToast();

const events = ref<EventDto[]>(props.events.map((e) => ({ ...e, channels: [...e.channels] })));
const templates = ref<Template[]>([...props.templates]);
const openKey = ref<string | null>(null);
const editor = ref({ channel: 'push', locale: 'ar' as 'ar' | 'en', subject: '', body: '', whatsapp_template: '' });
const busy = ref<string | null>(null);

const toggle = async (e: EventDto, channel: string): Promise<void> => {
    const next = e.channels.includes(channel) ? e.channels.filter((c) => c !== channel) : [...e.channels, channel];
    busy.value = `${e.key}:${channel}`;
    const res = await json<{ channels: string[] }>('PUT', '/settings/notifications/channels', { event: e.key, channels: next });
    busy.value = null;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.notif_settings.failed'), 'error');
        return;
    }
    e.channels = res.data.channels;
};
const load = (e: EventDto): void => {
    const own = templates.value.find(
        (x) => x.event_key === e.key && x.channel === editor.value.channel && x.locale === editor.value.locale,
    );
    editor.value.subject = own?.subject ?? '';
    editor.value.body = own?.body ?? '';
    editor.value.whatsapp_template = own?.whatsapp_template ?? '';
};
const expand = (e: EventDto): void => {
    openKey.value = openKey.value === e.key ? null : e.key;
    if (openKey.value) load(e);
};
const saveTemplate = async (e: EventDto): Promise<void> => {
    busy.value = 'template';
    const ed = editor.value;
    const res = await json<Template | null>('PUT', '/settings/notifications/templates', {
        event: e.key,
        channel: ed.channel,
        locale: ed.locale,
        subject: ed.subject || null,
        body: ed.body,
        whatsapp_template: ed.whatsapp_template || null,
    });
    busy.value = null;
    if (!res.ok) {
        toast.push(res.errors ? (Object.values(res.errors)[0]?.[0] ?? '') : (res.message ?? t('ui.notif_settings.failed')), 'error');
        return;
    }
    templates.value = templates.value.filter((x) => !(x.event_key === e.key && x.channel === ed.channel && x.locale === ed.locale));
    if (res.data) templates.value.push(res.data);
    toast.push(res.data ? t('ui.notif_settings.template_saved') : t('ui.notif_settings.template_reset'), 'success');
};
const hasOwn = (key: string): boolean => templates.value.some((x) => x.event_key === key);
const delivered = computed(() =>
    props.channels.map((c) => {
        const s = props.stats[c] ?? {};
        const total = Object.values(s).reduce((a, b) => a + b, 0);
        return {
            channel: c,
            total,
            ok: (s.sent ?? 0) + (s.delivered ?? 0) + (s.read ?? 0),
            suppressed: s.suppressed ?? 0,
            failed: s.failed ?? 0,
        };
    }),
);
const section = 'rounded-card border border-border bg-surface p-5 shadow-sm';
</script>

<template>
    <AppLayout :title="t('nav.notification_settings')">
        <div class="mx-auto flex max-w-5xl flex-col gap-5">
            <header>
                <h2 class="text-h2">{{ t('nav.notification_settings') }}</h2>
                <p class="mt-1 text-body text-text-secondary">{{ t('ui.notif_settings.subtitle') }}</p>
            </header>
            <section :class="section">
                <h3 class="text-h4">{{ t('ui.notif_settings.last_30') }}</h3>
                <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
                    <div v-for="d in delivered" :key="d.channel" class="rounded-input bg-surface-muted p-3">
                        <dt class="text-caption text-text-secondary">{{ t(`ui.marketing.channels.${d.channel}`) }}</dt>
                        <dd class="text-h3 tabular">{{ d.ok }}</dd>
                        <dd class="text-caption text-text-secondary tabular">
                            {{ t('ui.notif_settings.not_sent', { suppressed: d.suppressed, failed: d.failed }) }}
                        </dd>
                    </div>
                </dl>
            </section>
            <section :class="section">
                <h3 class="text-h4">{{ t('ui.notif_settings.events') }}</h3>
                <p class="mt-1 text-label text-text-secondary">{{ t('ui.notif_settings.events_hint') }}</p>
                <ul class="mt-4 divide-y divide-border">
                    <li v-for="e in events" :key="e.key" class="py-3">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <button
                                type="button"
                                class="flex min-w-0 items-center gap-2 text-start"
                                :aria-expanded="openKey === e.key"
                                @click="expand(e)"
                            >
                                <ChevronDown
                                    class="h-4 w-4 shrink-0 transition-transform"
                                    :class="openKey === e.key ? 'rotate-180' : ''"
                                    aria-hidden="true"
                                />
                                <span>
                                    <span class="block font-medium">{{ t(`ui.notif_settings.event.${e.key.replace('.', '_')}`) }}</span>
                                    <span class="block text-caption text-text-secondary">
                                        {{ e.audience === 'staff' ? t('ui.notif_settings.to_staff') : t('ui.notif_settings.to_customer') }}
                                        <template v-if="hasOwn(e.key)"> · {{ t('ui.notif_settings.own_wording') }}</template>
                                    </span>
                                </span>
                            </button>
                            <div class="flex flex-wrap gap-1.5" role="group" :aria-label="t('ui.notif_settings.channels')">
                                <button
                                    v-for="c in channels"
                                    :key="c"
                                    type="button"
                                    class="h-8 rounded-pill border px-3 text-caption"
                                    :class="
                                        e.channels.includes(c)
                                            ? 'border-accent bg-accent-soft text-accent'
                                            : 'border-border text-text-secondary'
                                    "
                                    :aria-pressed="e.channels.includes(c)"
                                    :disabled="busy === `${e.key}:${c}` || (e.audience === 'staff' && ['whatsapp', 'sms'].includes(c))"
                                    @click="toggle(e, c)"
                                >
                                    {{ t(`ui.marketing.channels.${c}`) }}
                                </button>
                            </div>
                        </div>
                        <div v-if="openKey === e.key" class="mt-4 grid gap-4 rounded-input bg-surface-muted p-4">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <SbSelect
                                    v-model="editor.channel"
                                    :label="t('ui.marketing.channel')"
                                    :options="channels.map((c) => ({ value: c, label: t(`ui.marketing.channels.${c}`) }))"
                                    @update:model-value="load(e)"
                                />
                                <SbSelect
                                    v-model="editor.locale"
                                    :label="t('ui.notif_settings.language')"
                                    :options="[
                                        { value: 'ar', label: 'العربية' },
                                        { value: 'en', label: 'English' },
                                    ]"
                                    @update:model-value="load(e)"
                                />
                            </div>
                            <template v-if="editor.channel === 'whatsapp'">
                                <SbInput
                                    v-model="editor.whatsapp_template"
                                    :label="t('ui.marketing.wa_template')"
                                    :hint="t('ui.notif_settings.wa_template_hint')"
                                    ltr
                                />
                                <SbInput
                                    v-model="editor.body"
                                    :label="t('ui.marketing.wa_params')"
                                    :hint="t('ui.notif_settings.wa_params_hint')"
                                    ltr
                                />
                            </template>
                            <template v-else>
                                <div :dir="editor.locale === 'ar' ? 'rtl' : 'ltr'" class="grid gap-3">
                                    <SbInput
                                        v-model="editor.subject"
                                        :label="t('ui.notif_settings.title')"
                                        :placeholder="e.defaults[editor.locale].title"
                                    />
                                    <SbTextarea
                                        v-model="editor.body"
                                        :label="t('ui.notif_settings.body')"
                                        :placeholder="e.defaults[editor.locale].body"
                                        :maxlength="2000"
                                    />
                                </div>
                                <p class="text-caption text-text-secondary">{{ t('ui.notif_settings.variables') }}</p>
                            </template>
                            <div class="flex justify-end">
                                <SbButton size="sm" :loading="busy === 'template'" @click="saveTemplate(e)">
                                    {{
                                        t('ui.common.save')
                                    }}
                                </SbButton>
                            </div>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
