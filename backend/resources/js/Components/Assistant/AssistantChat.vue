<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarRange, RefreshCw, Send, Sparkles } from 'lucide-vue-next';
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbSkeleton from '@/Components/Ui/SbSkeleton.vue';
import { json } from '@/Composables/useJson';

/**
 * The business assistant's conversation (ADR-017), used by the side drawer and the full page.
 * Questions are answered by a queued job; the reply is polled until it is ready. Each answer shows
 * the metrics and date ranges it came from, and any suggested actions as links.
 */
export interface ChatMessage {
    id: string;
    role: 'user' | 'assistant';
    status: 'pending' | 'done' | 'failed';
    content: string;
    sources: { metric: string; from: string | null; to: string | null; branch: string | null }[];
    suggestions: { label: string; action: string; url: string }[];
    error: string | null;
    created_at: string;
}
export interface ConversationDto {
    id: string;
    title: string;
    locale: string;
    updated_at: string;
}

const conversation = defineModel<string | null>('conversation', { default: null });
const props = withDefaults(defineProps<{ compact?: boolean }>(), { compact: false });
const emit = defineEmits<{ changed: [conversation: ConversationDto] }>();
const { t, locale } = useI18n();

const messages = ref<ChatMessage[]>([]);
const loading = ref(false);
const loadError = ref(false);
const question = ref('');
const sending = ref(false);
const notice = ref<string | null>(null);
const list = ref<HTMLElement | null>(null);
let timer: ReturnType<typeof setTimeout> | null = null;
let alive = true;

const starters = ['revenue_month', 'busiest', 'inactive', 'top_services'] as const;

const scroll = async (): Promise<void> => {
    await nextTick();
    list.value?.scrollTo({ top: list.value.scrollHeight, behavior: 'smooth' });
};

async function load(id: string | null): Promise<void> {
    stopPolling();
    notice.value = null;
    if (!id) {
        messages.value = [];
        return;
    }
    loading.value = true;
    loadError.value = false;
    const res = await json<{ messages: ChatMessage[] }>('GET', `/assistant/conversations/${id}`);
    loading.value = false;
    if (!res.ok) {
        loadError.value = true;
        return;
    }
    messages.value = res.data.messages;
    const pending = messages.value.find((m) => m.status === 'pending');
    if (pending) poll(pending.id, 0);
    void scroll();
}

function stopPolling(): void {
    if (timer) clearTimeout(timer);
    timer = null;
}

function poll(id: string, tries: number): void {
    stopPolling();
    timer = setTimeout(async () => {
        const res = await json<ChatMessage>('GET', `/assistant/messages/${id}`);
        if (!alive) return;
        if (res.ok) {
            const i = messages.value.findIndex((m) => m.id === id);
            if (i >= 0) messages.value[i] = res.data;
            if (res.data.status !== 'pending') {
                void scroll();
                return;
            }
        }
        if (tries < 120) poll(id, tries + 1);
        else notice.value = t('ui.assistant.slow');
    }, 1500);
}

async function ask(text?: string): Promise<void> {
    const q = (text ?? question.value).trim();
    if (q.length < 2 || sending.value) return;
    sending.value = true;
    notice.value = null;
    const res = await json<{ conversation: ConversationDto; question: ChatMessage; reply: ChatMessage }>('POST', '/assistant/messages', {
        question: q,
        conversation: conversation.value ?? undefined,
        locale: locale.value,
    });
    sending.value = false;
    if (!res.ok) {
        notice.value = res.message ?? t('ui.assistant.failed');
        return;
    }
    question.value = '';
    if (conversation.value !== res.data.conversation.id) {
        conversation.value = res.data.conversation.id;
    }
    messages.value.push(res.data.question, res.data.reply);
    emit('changed', res.data.conversation);
    if (res.data.reply.status === 'pending') poll(res.data.reply.id, 0);
    void scroll();
}

const lastQuestion = (replyIndex: number): string =>
    [...messages.value.slice(0, replyIndex)].reverse().find((m) => m.role === 'user')?.content ?? '';
const lines = (text: string): { bullet: boolean; text: string }[] =>
    text
        .split('\n')
        .map((l) => l.trim())
        .filter(Boolean)
        .map((l) => (/^[-•]\s+/.test(l) ? { bullet: true, text: l.replace(/^[-•]\s+/, '') } : { bullet: false, text: l }));
const dateLabel = (from: string | null, to: string | null): string => (from && to ? (from === to ? from : `${from} → ${to}`) : '');

watch(
    () => conversation.value,
    (id, old) => {
        if (id !== old && !messages.value.some((m) => id && m.status === 'pending')) void load(id);
    },
);
void load(conversation.value);
onBeforeUnmount(() => {
    alive = false;
    stopPolling();
});
defineExpose({ reset: () => load(null) });
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col">
        <div
            ref="list"
            class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto"
            :class="props.compact ? 'py-2' : 'p-4 sm:p-6'"
            aria-live="polite"
        >
            <div v-if="loading" class="flex flex-col gap-3"><SbSkeleton v-for="i in 3" :key="i" class="h-16 w-full" /></div>
            <div v-else-if="loadError" class="flex flex-col items-center gap-3 py-8 text-center">
                <p class="text-body text-text-secondary">{{ t('ui.assistant.load_failed') }}</p>
                <SbButton variant="secondary" @click="load(conversation)">
                    <RefreshCw class="h-4 w-4" aria-hidden="true" />{{ t('ui.common.retry') }}
                </SbButton>
            </div>

            <!-- Empty: what it can do, and a few questions to start with. -->
            <div v-else-if="messages.length === 0" class="flex flex-col gap-4 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-pill bg-accent-soft text-accent"><Sparkles class="h-5 w-5" aria-hidden="true" /></span>
                    <div>
                        <p class="text-h4">{{ t('ui.assistant.hello') }}</p>
                        <p class="text-caption text-text-secondary">{{ t('ui.assistant.intro') }}</p>
                    </div>
                </div>
                <div class="flex flex-col gap-2">
                    <button
                        v-for="s in starters"
                        :key="s"
                        type="button"
                        class="rounded-card border border-border bg-surface px-4 py-3 text-start text-body hover:bg-surface-muted"
                        :disabled="sending"
                        @click="ask(t(`ui.assistant.starters.${s}`))"
                    >
                        {{ t(`ui.assistant.starters.${s}`) }}
                    </button>
                </div>
            </div>

            <template v-else>
                <div v-for="(m, i) in messages" :key="m.id" class="flex" :class="m.role === 'user' ? 'justify-end' : 'justify-start'">
                    <p
                        v-if="m.role === 'user'"
                        class="max-w-[85%] whitespace-pre-wrap rounded-card bg-primary px-4 py-2.5 text-body text-on-primary"
                        dir="auto"
                    >
                        {{ m.content }}
                    </p>

                    <div v-else class="flex max-w-[92%] flex-col gap-2 rounded-card border border-border bg-surface px-4 py-3">
                        <div v-if="m.status === 'pending'" class="flex items-center gap-2 text-body text-text-secondary">
                            <span class="h-2 w-2 animate-pulse rounded-pill bg-accent" aria-hidden="true"></span>{{ t('ui.assistant.thinking') }}
                        </div>
                        <div v-else-if="m.status === 'failed'" class="flex flex-col items-start gap-2">
                            <p class="text-body text-text-secondary">{{ t('ui.assistant.failed') }}</p>
                            <SbButton size="sm" variant="secondary" :disabled="sending" @click="ask(lastQuestion(i))">
                                <RefreshCw class="h-4 w-4" aria-hidden="true" />{{ t('ui.common.retry') }}
                            </SbButton>
                        </div>
                        <template v-else>
                            <div class="flex flex-col gap-1.5 text-body" dir="auto">
                                <template v-for="(l, j) in lines(m.content)" :key="j">
                                    <p v-if="!l.bullet">{{ l.text }}</p>
                                    <p v-else class="flex gap-2">
                                        <span class="text-accent" aria-hidden="true">•</span><span>{{ l.text }}</span>
                                    </p>
                                </template>
                            </div>
                            <ul v-if="m.sources.length" class="flex flex-wrap gap-1.5" :aria-label="t('ui.assistant.sources')">
                                <li
                                    v-for="(s, k) in m.sources"
                                    :key="k"
                                    class="inline-flex items-center gap-1 rounded-pill bg-surface-muted px-2.5 py-1 text-caption text-text-secondary"
                                >
                                    <CalendarRange class="h-3.5 w-3.5" aria-hidden="true" />{{ t(`ui.assistant.metric.${s.metric}`) }}
                                    <span class="tabular" dir="ltr">{{ dateLabel(s.from, s.to) }}</span>
                                </li>
                            </ul>
                            <div v-if="m.suggestions.length" class="flex flex-wrap gap-2 pt-1">
                                <Link
                                    v-for="s in m.suggestions"
                                    :key="s.action"
                                    :href="s.url"
                                    class="inline-flex h-9 items-center rounded-pill border border-accent px-3.5 text-label text-accent hover:bg-accent-soft"
                                >
                                    {{ s.label }}
                                </Link>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        <form class="flex flex-col gap-2 border-t border-border pt-3" :class="props.compact ? '' : 'p-4'" @submit.prevent="ask()">
            <p v-if="notice" class="rounded-input bg-warning-soft px-3 py-2 text-caption text-warning" role="alert">{{ notice }}</p>
            <div class="flex items-end gap-2">
                <label class="sr-only" for="assistant-q">{{ t('ui.assistant.placeholder') }}</label>
                <textarea
                    id="assistant-q"
                    v-model="question"
                    rows="2"
                    maxlength="500"
                    dir="auto"
                    class="min-h-11 flex-1 resize-none rounded-input border border-border bg-surface px-3 py-2.5 text-body outline-none focus:border-accent"
                    :placeholder="t('ui.assistant.placeholder')"
                    @keydown.enter.exact.prevent="ask()"
                ></textarea>
                <SbButton type="submit" :loading="sending" :disabled="question.trim().length < 2" :aria-label="t('ui.assistant.send')">
                    <Send class="h-4 w-4 rtl:-scale-x-100" aria-hidden="true" />
                </SbButton>
            </div>
            <p class="text-caption text-text-secondary">{{ t('ui.assistant.disclaimer') }}</p>
        </form>
    </div>
</template>
