<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { MessageSquare, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AssistantChat, { type ConversationDto } from '@/Components/Assistant/AssistantChat.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbConfirmDialog from '@/Components/Ui/SbConfirmDialog.vue';
import { json } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import AppLayout from '@/Layouts/AppLayout.vue';

/** The business assistant, full page (ADR-017): my conversations on the start side, the chat beside them. */
const props = defineProps<{
    conversations: ConversationDto[];
    selected: string | null;
    usage: { daily_limit: number; daily_used: number; monthly_limit: number; monthly_used: number };
}>();
const { t, locale } = useI18n();
const toast = useToast();
const list = ref<ConversationDto[]>([...props.conversations]);
const current = ref<string | null>(props.selected && list.value.some((c) => c.id === props.selected) ? props.selected : null);
const deleting = ref<ConversationDto | null>(null);
const usedToday = ref(props.usage.daily_used);
const left = computed(() => Math.max(0, props.usage.daily_limit - usedToday.value));

const when = (iso: string): string =>
    new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-QA' : 'en-GB', { dateStyle: 'medium' }).format(new Date(iso));
const select = (id: string | null): void => {
    current.value = id;
    router.replace({ url: id ? `/assistant?c=${id}` : '/assistant', preserveState: true, preserveScroll: true });
};
const changed = (c: ConversationDto): void => {
    list.value = [c, ...list.value.filter((x) => x.id !== c.id)];
    usedToday.value += 1;
};
async function remove(): Promise<void> {
    const c = deleting.value;
    deleting.value = null;
    if (!c) return;
    const res = await json('DELETE', `/assistant/conversations/${c.id}`);
    if (!res.ok) {
        toast.push(res.message ?? t('ui.assistant.failed'), 'error');
        return;
    }
    list.value = list.value.filter((x) => x.id !== c.id);
    if (current.value === c.id) select(null);
}
</script>

<template>
    <AppLayout :title="t('ui.assistant.title')">
        <div class="mx-auto flex h-[calc(100vh-9rem)] max-w-7xl flex-col gap-4 lg:flex-row">
            <aside class="flex shrink-0 flex-col gap-3 lg:w-72">
                <SbButton block @click="select(null)"><Plus class="h-4 w-4" aria-hidden="true" />{{ t('ui.assistant.new') }}</SbButton>
                <p class="text-caption text-text-secondary">{{ t('ui.assistant.left_today', { n: left }) }}</p>
                <nav class="flex max-h-48 flex-col gap-1 overflow-y-auto lg:max-h-none" :aria-label="t('ui.assistant.history')">
                    <p v-if="list.length === 0" class="px-3 py-2 text-caption text-text-secondary">{{ t('ui.assistant.no_history') }}</p>
                    <div
                        v-for="c in list"
                        :key="c.id"
                        class="group flex items-center gap-2 rounded-input px-3 py-2"
                        :class="c.id === current ? 'bg-accent-soft' : 'hover:bg-surface-muted'"
                    >
                        <button type="button" class="flex min-w-0 flex-1 items-center gap-2 text-start" @click="select(c.id)">
                            <MessageSquare class="h-4 w-4 shrink-0 text-text-secondary" aria-hidden="true" />
                            <span class="min-w-0">
                                <span class="block truncate text-label" dir="auto">{{ c.title }}</span>
                                <span class="block text-caption text-text-secondary">{{ when(c.updated_at) }}</span>
                            </span>
                        </button>
                        <button
                            type="button"
                            class="rounded-input p-1 text-text-secondary hover:text-error"
                            :aria-label="t('ui.assistant.delete')"
                            @click="deleting = c"
                        >
                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                        </button>
                    </div>
                </nav>
            </aside>
            <section class="flex min-h-0 flex-1 flex-col rounded-card border border-border bg-surface shadow-sm">
                <header class="border-b border-border px-4 py-3 sm:px-6">
                    <h2 class="text-h4">{{ t('ui.assistant.title') }}</h2>
                    <p class="text-caption text-text-secondary">{{ t('ui.assistant.subtitle') }}</p>
                </header>
                <AssistantChat :key="current ?? 'new'" v-model:conversation="current" @changed="changed" />
            </section>
        </div>
        <SbConfirmDialog
            :open="deleting !== null"
            :title="t('ui.assistant.delete_title')"
            :description="t('ui.assistant.delete_body')"
            :confirm-label="t('ui.assistant.delete')"
            danger
            @update:open="(v: boolean) => !v && (deleting = null)"
            @confirm="remove"
        />
    </AppLayout>
</template>
