<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ArrowUp, Megaphone, Play, Plus, RefreshCw, UserX, Users, CheckCheck } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbChip from '@/Components/Ui/SbChip.vue';
import SbDialog from '@/Components/Ui/SbDialog.vue';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbErrorState from '@/Components/Ui/SbErrorState.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbSkeleton from '@/Components/Ui/SbSkeleton.vue';
import SbTextarea from '@/Components/Ui/SbTextarea.vue';
import { json, newIdempotencyKey } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

type Named = { id: string; name: Record<string, string> };
interface Entry {
    id: string;
    status: 'waiting' | 'called' | 'in_service';
    priority: 'normal' | 'vip' | 'appointment';
    position: number | null;
    estimated_start_at: string | null;
    estimated_wait_minutes: number | null;
    services: Named[];
    preferred_barber: Named | null;
    assigned_barber: Named | null;
    likely_barber: Named | null;
    customer: { id: string; name: string; phone: string } | null;
    reorder_reason: string | null;
}
interface Board {
    entries: Entry[];
    barbers: (Named & { busy_until: string | null; in_service: boolean })[];
    can: { manage: boolean; own_barber: string | null };
}

const props = defineProps<{
    branches: { id: string; name: string }[];
    branch: string | null;
    timezone: string;
    services: (Named & { duration_minutes: number })[];
    priorities: string[];
    channel: string | null;
    broadcasting: boolean;
}>();
const { t } = useI18n();
const tr = useTr();
const toast = useToast();

const board = ref<Board | null>(null);
const failed = ref(false);
const busy = ref<string | null>(null);

const load = async (): Promise<void> => {
    if (!props.branch) return;
    const res = await json<Board>('GET', `/queue/board?branch=${props.branch}`);
    failed.value = !res.ok;
    if (res.ok) board.value = res.data;
};

const act = async (key: string, url: string, body: Record<string, unknown> = {}, idempotent = false): Promise<boolean> => {
    busy.value = key;
    const res = await json<Entry | null>('POST', url, body, idempotent ? { 'Idempotency-Key': newIdempotencyKey() } : {});
    busy.value = null;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.queue.failed'), 'error');
        return false;
    }
    await load();
    return true;
};

const time = (iso: string | null): string =>
    iso
        ? new Intl.DateTimeFormat(undefined, { hour: '2-digit', minute: '2-digit', timeZone: props.timezone, hour12: false }).format(
              new Date(iso),
          )
        : '—';
const waiting = computed(() => board.value?.entries.filter((e) => e.status === 'waiting') ?? []);
const serving = computed(() => board.value?.entries.filter((e) => e.status !== 'waiting') ?? []);
const barberOptions = computed(() => (board.value?.barbers ?? []).map((b) => ({ value: b.id, label: tr(b.name) })));
const canActFor = (barberId: string | null | undefined): boolean =>
    !!board.value && (board.value.can.manage || (!!barberId && barberId === board.value.can.own_barber));

// Add a walk-in
const addOpen = ref(false);
const form = ref({ name: '', phone: '', services: [] as string[], barber: '', priority: 'normal' });
const formErrors = ref<Record<string, string[]>>({});
const addWalkIn = async (): Promise<void> => {
    busy.value = 'add';
    const res = await json<Entry>(
        'POST',
        '/queue/walk-ins',
        { branch: props.branch, ...form.value, barber: form.value.barber || null },
        { 'Idempotency-Key': newIdempotencyKey() },
    );
    busy.value = null;
    formErrors.value = res.errors ?? {};
    if (!res.ok) {
        if (!res.errors) toast.push(res.message ?? t('ui.queue.failed'), 'error');
        return;
    }
    addOpen.value = false;
    form.value = { name: '', phone: '', services: [], barber: '', priority: 'normal' };
    toast.push(t('ui.queue.added'), 'success');
    await load();
};
const toggleService = (id: string): void => {
    form.value.services = form.value.services.includes(id) ? form.value.services.filter((s) => s !== id) : [...form.value.services, id];
};

// Call / assign to a chosen barber
const callFor = ref<Record<string, string>>({});

// Move with a reason
const moving = ref<Entry | null>(null);
const moveTo = ref('1');
const reason = ref('');
const moveError = ref<string | undefined>();
const move = async (): Promise<void> => {
    if (!moving.value) return;
    busy.value = 'move';
    const res = await json<Entry>('POST', `/queue/${moving.value.id}/reorder`, { position: Number(moveTo.value), reason: reason.value });
    busy.value = null;
    if (!res.ok) {
        moveError.value = res.errors?.reason?.[0] ?? res.message;
        return;
    }
    moving.value = null;
    reason.value = '';
    moveError.value = undefined;
    await load();
};

let poll: ReturnType<typeof setInterval> | undefined;
let leave: (() => void) | undefined;
onMounted(async () => {
    void load();
    poll = setInterval(() => !document.hidden && void load(), 30_000);
    const key = import.meta.env.VITE_REVERB_APP_KEY as string | undefined;
    if (props.broadcasting && props.channel && key) {
        const [{ default: Echo }, { default: Pusher }] = await Promise.all([import('laravel-echo'), import('pusher-js')]);
        (window as unknown as { Pusher: unknown }).Pusher = Pusher;
        const echo = new Echo({
            broadcaster: 'reverb',
            key,
            wsHost: import.meta.env.VITE_REVERB_HOST as string,
            wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 80),
            wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),
            forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
            enabledTransports: ['ws', 'wss'],
        });
        const channel = props.channel;
        echo.private(channel)
            .listen('.queue.changed', () => void load())
            .listen('.booking.changed', () => void load());
        leave = () => echo.leave(channel);
    }
});
onBeforeUnmount(() => {
    clearInterval(poll);
    leave?.();
});

const priorityTone = (p: string): 'accent' | 'info' | 'neutral' => (p === 'vip' ? 'accent' : p === 'appointment' ? 'info' : 'neutral');
const card = 'rounded-card border border-border bg-surface p-4 shadow-sm';
</script>

<template>
    <AppLayout :title="t('nav.queue')">
        <div class="mx-auto flex max-w-6xl flex-col gap-5">
            <header class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-h2">{{ t('nav.queue') }}</h2>
                    <p class="mt-1 text-body text-text-secondary">{{ t('ui.queue.subtitle') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <SbSelect
                        v-if="branches.length > 1"
                        :model-value="branch ?? ''"
                        :options="branches.map((b) => ({ value: b.id, label: b.name }))"
                        compact
                        @update:model-value="(v) => router.get('/queue', { branch: v })"
                    />
                    <SbButton variant="ghost" icon-only :label="t('ui.queue.refresh')" @click="load">
                        <template #icon><RefreshCw class="h-4 w-4" /></template>
                    </SbButton>
                    <SbDrawer v-if="board?.can.manage" v-model:open="addOpen" :title="t('ui.queue.add_walk_in')">
                        <template #trigger>
                            <SbButton>
                                <template #icon><Plus class="h-4 w-4" /></template>{{ t('ui.queue.add_walk_in') }}
                            </SbButton>
                        </template>
                        <form class="flex flex-col gap-4" @submit.prevent="addWalkIn">
                            <SbInput v-model="form.name" :label="t('ui.queue.name')" :error="formErrors.name?.[0]" required />
                            <SbInput
                                v-model="form.phone"
                                :label="t('ui.queue.phone')"
                                inputmode="tel"
                                :error="formErrors.phone?.[0]"
                                ltr
                                required
                            />
                            <div>
                                <p class="text-label">{{ t('ui.queue.services') }}</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <SbChip
                                        v-for="s in services"
                                        :key="s.id"
                                        :selected="form.services.includes(s.id)"
                                        @click="toggleService(s.id)"
                                    >
                                        {{ tr(s.name) }}
                                    </SbChip>
                                </div>
                                <p v-if="formErrors.services" class="mt-1 text-caption text-error">{{ formErrors.services[0] }}</p>
                            </div>
                            <SbSelect
                                v-model="form.barber"
                                :label="t('ui.queue.barber_optional')"
                                :options="[{ value: '', label: t('ui.queue.any_barber') }, ...barberOptions]"
                            />
                            <SbSelect
                                v-model="form.priority"
                                :label="t('ui.queue.priority')"
                                :options="priorities.map((p) => ({ value: p, label: t(`ui.queue.priorities.${p}`) }))"
                            />
                        </form>
                        <template #footer>
                            <SbButton
                                block
                                :loading="busy === 'add'"
                                :disabled="!form.name || !form.phone || form.services.length === 0"
                                @click="addWalkIn"
                            >
                                {{ t('ui.queue.add') }}
                            </SbButton>
                        </template>
                    </SbDrawer>
                </div>
            </header>

            <SbErrorState v-if="failed && !board" @retry="load" />
            <div v-else-if="!board" class="grid gap-4 lg:grid-cols-3">
                <SbSkeleton class="h-48" /><SbSkeleton class="h-48 lg:col-span-2" />
            </div>
            <div v-else class="grid gap-4 lg:grid-cols-3">
                <section :class="card" :aria-label="t('ui.queue.barbers')">
                    <h3 class="text-h4">{{ t('ui.queue.barbers') }}</h3>
                    <p v-if="board.barbers.length === 0" class="mt-3 text-body text-text-secondary">{{ t('ui.queue.no_barbers') }}</p>
                    <ul class="mt-3 flex flex-col gap-3">
                        <li v-for="b in board.barbers" :key="b.id" class="flex items-center justify-between gap-2">
                            <div>
                                <p class="text-body font-medium">{{ tr(b.name) }}</p>
                                <p class="text-caption text-text-secondary">
                                    {{
                                        b.busy_until
                                            ? t(b.in_service ? 'ui.queue.in_chair_until' : 'ui.queue.booked_until', {
                                                time: time(b.busy_until),
                                            })
                                            : t('ui.queue.free_now')
                                    }}
                                </p>
                            </div>
                            <SbButton
                                v-if="canActFor(b.id)"
                                size="sm"
                                variant="secondary"
                                :loading="busy === `next-${b.id}`"
                                :disabled="waiting.length === 0"
                                @click="act(`next-${b.id}`, '/queue/call-next', { branch, barber: b.id }, true)"
                            >
                                <template #icon><Megaphone class="h-4 w-4" /></template>{{ t('ui.queue.call_next') }}
                            </SbButton>
                        </li>
                    </ul>
                </section>

                <section :class="[card, 'lg:col-span-2']" :aria-label="t('ui.queue.line')">
                    <div class="flex items-center justify-between">
                        <h3 class="text-h4">{{ t('ui.queue.line') }}</h3>
                        <SbBadge tone="accent">
                            <Users class="h-3.5 w-3.5" aria-hidden="true" />{{
                                t('ui.queue.waiting_count', { count: waiting.length })
                            }}
                        </SbBadge>
                    </div>
                    <SbEmptyState
                        v-if="board.entries.length === 0"
                        :icon="Users"
                        :title="t('ui.queue.empty_title')"
                        :description="t('ui.queue.empty_body')"
                    />
                    <ol class="mt-3 flex flex-col divide-y divide-border">
                        <li v-for="e in [...serving, ...waiting]" :key="e.id" class="flex flex-wrap items-start justify-between gap-3 py-3">
                            <div class="flex min-w-0 items-start gap-3">
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-pill bg-surface-muted text-label tabular"
                                >{{ e.position ?? '•' }}</span>
                                <div class="min-w-0">
                                    <p class="flex flex-wrap items-center gap-2 text-body font-medium">
                                        {{ e.customer?.name }}
                                        <SbBadge v-if="e.priority !== 'normal'" :tone="priorityTone(e.priority)">
                                            {{
                                                t(`ui.queue.priorities.${e.priority}`)
                                            }}
                                        </SbBadge>
                                        <SbBadge
                                            v-if="e.status !== 'waiting'"
                                            :tone="e.status === 'in_service' ? 'success' : 'warning'"
                                            dot
                                        >
                                            {{ t(`ui.queue.status.${e.status}`) }}
                                        </SbBadge>
                                    </p>
                                    <p class="text-caption text-text-secondary">{{ e.services.map((s) => tr(s.name)).join(' + ') }}</p>
                                    <p class="text-caption text-text-secondary">
                                        <template v-if="e.status === 'waiting'">
                                            {{
                                                e.estimated_start_at
                                                    ? t('ui.queue.estimate', {
                                                        time: time(e.estimated_start_at),
                                                        minutes: e.estimated_wait_minutes,
                                                    })
                                                    : t('ui.queue.no_estimate')
                                            }}
                                        </template>
                                        <template v-if="e.assigned_barber ?? e.preferred_barber ?? e.likely_barber">
                                            ·
                                            {{
                                                t(
                                                    e.assigned_barber
                                                        ? 'ui.queue.with'
                                                        : e.preferred_barber
                                                            ? 'ui.queue.asked_for'
                                                            : 'ui.queue.likely',
                                                    { name: tr((e.assigned_barber ?? e.preferred_barber ?? e.likely_barber)!.name) },
                                                )
                                            }}
                                        </template>
                                    </p>
                                    <p v-if="e.reorder_reason" class="text-caption text-text-secondary">
                                        {{ t('ui.queue.moved_because', { reason: e.reorder_reason }) }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <template v-if="e.status === 'waiting' && board.can.manage">
                                    <SbSelect
                                        v-model="callFor[e.id]"
                                        :options="barberOptions"
                                        :placeholder="t('ui.queue.choose_barber')"
                                        compact
                                    />
                                    <SbButton
                                        size="sm"
                                        variant="secondary"
                                        :disabled="!callFor[e.id]"
                                        :loading="busy === `call-${e.id}`"
                                        @click="act(`call-${e.id}`, `/queue/${e.id}/call`, { barber: callFor[e.id] })"
                                    >
                                        <template #icon><Megaphone class="h-4 w-4" /></template>{{ t('ui.queue.call') }}
                                    </SbButton>
                                    <SbButton
                                        size="sm"
                                        variant="ghost"
                                        icon-only
                                        :label="t('ui.queue.move')"
                                        @click="((moving = e), (moveTo = String(Math.max(1, (e.position ?? 1) - 1))))"
                                    >
                                        <template #icon><ArrowUp class="h-4 w-4" /></template>
                                    </SbButton>
                                </template>
                                <SbButton
                                    v-if="e.status !== 'in_service' && canActFor(e.assigned_barber?.id)"
                                    size="sm"
                                    :loading="busy === `start-${e.id}`"
                                    @click="act(`start-${e.id}`, `/queue/${e.id}/start`)"
                                >
                                    <template #icon><Play class="h-4 w-4" /></template>{{ t('ui.queue.start') }}
                                </SbButton>
                                <SbButton
                                    v-if="e.status === 'in_service' && canActFor(e.assigned_barber?.id)"
                                    size="sm"
                                    :loading="busy === `finish-${e.id}`"
                                    @click="act(`finish-${e.id}`, `/queue/${e.id}/finish`)"
                                >
                                    <template #icon><CheckCheck class="h-4 w-4" /></template>{{ t('ui.queue.finish') }}
                                </SbButton>
                                <SbButton
                                    v-if="e.status !== 'in_service' && board.can.manage"
                                    size="sm"
                                    variant="ghost"
                                    icon-only
                                    :label="t('ui.queue.left')"
                                    :loading="busy === `gone-${e.id}`"
                                    @click="act(`gone-${e.id}`, `/queue/${e.id}/left`)"
                                >
                                    <template #icon><UserX class="h-4 w-4" /></template>
                                </SbButton>
                            </div>
                        </li>
                    </ol>
                </section>
            </div>
        </div>

        <SbDialog
            :open="moving !== null"
            :title="t('ui.queue.move_title', { name: moving?.customer?.name ?? '' })"
            size="sm"
            @update:open="(v) => !v && (moving = null)"
        >
            <form class="flex flex-col gap-4" @submit.prevent="move">
                <SbSelect
                    v-model="moveTo"
                    :label="t('ui.queue.new_place')"
                    :options="waiting.map((_, i) => ({ value: String(i + 1), label: String(i + 1) }))"
                />
                <SbTextarea
                    v-model="reason"
                    :label="t('ui.queue.reason')"
                    :hint="t('ui.queue.reason_hint')"
                    :error="moveError"
                    :maxlength="190"
                    :rows="2"
                />
            </form>
            <template #footer>
                <SbButton block :loading="busy === 'move'" :disabled="reason.trim().length < 3" @click="move">
                    {{
                        t('ui.queue.move')
                    }}
                </SbButton>
            </template>
        </SbDialog>
    </AppLayout>
</template>
