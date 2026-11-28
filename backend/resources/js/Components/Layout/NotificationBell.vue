<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Bell, CheckCheck } from 'lucide-vue-next';
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import SbEmptyState from '@/Components/Ui/SbEmptyState.vue';
import SbErrorState from '@/Components/Ui/SbErrorState.vue';
import SbSkeleton from '@/Components/Ui/SbSkeleton.vue';
import { json } from '@/Composables/useJson';
import { usePageProps } from '@/Composables/usePageProps';

interface Item {
    id: string;
    event: string;
    title: string;
    body: string;
    link: string | null;
    read: boolean;
    created_at: string;
}

const { props } = usePageProps();
const { t } = useI18n();
const items = ref<Item[] | null>(null);
const failed = ref(false);
const unread = ref<number>(Number(props.value.unreadNotifications ?? 0));
const badge = computed(() => (unread.value > 99 ? '99+' : String(unread.value)));

const load = async (): Promise<void> => {
    failed.value = false;
    const res = await json<Item[]>('GET', '/notifications/feed');
    if (!res.ok) {
        failed.value = true;
        return;
    }
    items.value = res.data;
    unread.value = res.data.filter((i) => !i.read).length;
};
const open = (value: boolean): void => {
    if (value) void load();
};

/** Staff-app paths map to the dashboard page that shows the same thing. */
const target = (link: string | null): string | null => {
    if (!link) return null;
    if (link.startsWith('/booking/')) return '/bookings';
    if (link === '/time-off') return '/time-off';
    return null;
};
const select = async (item: Item): Promise<void> => {
    if (!item.read) {
        item.read = true;
        unread.value = Math.max(0, unread.value - 1);
        void json('POST', `/notifications/${item.id}/read`);
    }
    const to = target(item.link);
    if (to) router.visit(to);
};
const readAll = async (): Promise<void> => {
    await json('POST', '/notifications/read-all');
    items.value?.forEach((i) => (i.read = true));
    unread.value = 0;
};
const when = (iso: string): string => new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(iso));
</script>

<template>
    <PopoverRoot @update:open="open">
        <PopoverTrigger
            class="relative inline-flex h-11 w-11 items-center justify-center rounded-input text-text-secondary hover:bg-surface-muted"
            :aria-label="unread > 0 ? t('ui.shell.notifications_unread', { count: unread }) : t('ui.shell.notifications')"
        >
            <Bell class="h-5 w-5" aria-hidden="true" />
            <span
                v-if="unread > 0"
                class="absolute end-1.5 top-1.5 min-w-4 rounded-pill bg-error px-1 text-center text-[10px] font-semibold leading-4 text-surface tabular"
                aria-hidden="true"
            >{{ badge }}</span>
        </PopoverTrigger>
        <PopoverPortal>
            <PopoverContent
                :side-offset="6"
                align="end"
                class="z-50 w-88 max-w-[calc(100vw-1rem)] rounded-card border border-border bg-surface-elevated shadow-md"
            >
                <div class="flex items-center justify-between border-b border-border px-4 py-3">
                    <p class="text-label font-semibold">{{ t('ui.shell.notifications') }}</p>
                    <button
                        v-if="unread > 0"
                        type="button"
                        class="inline-flex items-center gap-1 text-caption text-accent hover:underline"
                        @click="readAll"
                    >
                        <CheckCheck class="h-3.5 w-3.5" aria-hidden="true" />{{ t('ui.shell.notifications_read_all') }}
                    </button>
                </div>
                <SbErrorState v-if="failed" @retry="load" />
                <div v-else-if="items === null" class="flex flex-col gap-2 p-4"><SbSkeleton :lines="3" /></div>
                <SbEmptyState
                    v-else-if="items.length === 0"
                    :icon="Bell"
                    :title="t('ui.shell.notifications_empty')"
                    :description="t('ui.shell.notifications_empty_hint')"
                />
                <ul v-else class="max-h-96 divide-y divide-border overflow-y-auto">
                    <li v-for="item in items" :key="item.id">
                        <button type="button" class="flex w-full gap-3 px-4 py-3 text-start hover:bg-surface-muted" @click="select(item)">
                            <span
                                class="mt-1.5 h-2 w-2 shrink-0 rounded-pill"
                                :class="item.read ? 'bg-transparent' : 'bg-accent'"
                                aria-hidden="true"
                            ></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-label" :class="item.read ? '' : 'font-semibold'">{{ item.title }}</span>
                                <span class="block text-caption text-text-secondary">{{ item.body }}</span>
                                <span class="mt-0.5 block text-caption text-text-secondary tabular">{{ when(item.created_at) }}</span>
                            </span>
                        </button>
                    </li>
                </ul>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
