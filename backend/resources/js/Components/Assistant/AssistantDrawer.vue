<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Maximize2 } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import SbDrawer from '@/Components/Ui/SbDrawer.vue';
import AssistantChat from './AssistantChat.vue';

/** The assistant in a side drawer (from the header or the dashboard); a new conversation each time it opens. */
const open = defineModel<boolean>('open', { default: false });
const { t } = useI18n();
const conversation = ref<string | null>(null);
</script>

<template>
    <SbDrawer v-model:open="open" :title="t('ui.assistant.title')" :description="t('ui.assistant.subtitle')" size="lg">
        <div class="flex h-full min-h-[60vh] flex-col">
            <Link
                :href="conversation ? `/assistant?c=${conversation}` : '/assistant'"
                class="mb-2 inline-flex items-center gap-1.5 self-end text-label text-accent hover:underline"
                @click="open = false"
            >
                <Maximize2 class="h-4 w-4" aria-hidden="true" />{{ t('ui.assistant.full_page') }}
            </Link>
            <AssistantChat v-model:conversation="conversation" compact />
        </div>
    </SbDrawer>
</template>
