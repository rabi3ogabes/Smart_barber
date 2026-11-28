<script setup lang="ts">
import { FileText, Mail, MessageCircle, Printer } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import { json } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';

/** Print the 80 mm receipt, open the A4 PDF, or send a signed link by email / WhatsApp. */
const props = withDefaults(defineProps<{ invoiceId: string; canSend?: boolean }>(), { canSend: true });
const { t } = useI18n();
const toast = useToast();
const email = ref('');
const showEmail = ref(false);
const busy = ref(false);
const linkClass =
    'inline-flex h-9 items-center gap-2 rounded-input border border-border bg-surface px-3 text-label font-medium hover:bg-surface-muted';

const send = async (channel: 'email' | 'whatsapp'): Promise<void> => {
    busy.value = true;
    const res = await json<{ whatsapp_url?: string }>('POST', `/invoices/${props.invoiceId}/send`, {
        channel,
        to: channel === 'email' ? email.value : null,
    });
    busy.value = false;
    if (!res.ok) {
        toast.push(t('ui.pos.send_failed'), 'error', res.errors?.to?.[0] ?? res.message);
        return;
    }
    if (channel === 'whatsapp' && res.data.whatsapp_url) {
        window.open(res.data.whatsapp_url, '_blank', 'noopener');
    } else {
        toast.push(t('ui.invoices.sent'), 'success');
        showEmail.value = false;
    }
};
</script>

<template>
    <div class="flex flex-col gap-3">
        <div class="flex flex-wrap gap-2">
            <!-- Plain links: the receipt and PDF are documents, not Inertia pages. -->
            <a :class="linkClass" :href="`/invoices/${invoiceId}/receipt`" target="_blank" rel="noopener"><Printer class="h-4 w-4" aria-hidden="true" />{{ t('ui.pos.print_receipt') }}</a>
            <a :class="linkClass" :href="`/invoices/${invoiceId}/pdf`" target="_blank" rel="noopener"><FileText class="h-4 w-4" aria-hidden="true" />{{ t('ui.pos.pdf') }}</a>
            <template v-if="canSend">
                <SbButton variant="secondary" size="sm" @click="showEmail = !showEmail">
                    <Mail class="h-4 w-4" aria-hidden="true" />{{ t('ui.pos.email') }}
                </SbButton>
                <SbButton variant="secondary" size="sm" :loading="busy" @click="send('whatsapp')">
                    <MessageCircle class="h-4 w-4" aria-hidden="true" />{{ t('ui.pos.whatsapp') }}
                </SbButton>
            </template>
        </div>
        <form v-if="showEmail" class="flex items-end gap-2" @submit.prevent="send('email')">
            <div class="flex-1"><SbInput v-model="email" type="email" :label="t('ui.auth.email')" required /></div>
            <SbButton type="submit" size="sm" :loading="busy">{{ t('ui.pos.send') }}</SbButton>
        </form>
    </div>
</template>
