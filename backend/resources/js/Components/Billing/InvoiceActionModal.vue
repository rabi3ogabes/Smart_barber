<script setup lang="ts">
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import type { Invoice } from './types';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbModal from '@/Components/Ui/SbModal.vue';
import { json } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';

/** Super Admin: record a bank transfer on an invoice, or void it — both need a note (ADR-019). */
const props = defineProps<{ invoice: Invoice | null; kind: 'mark-paid' | 'void' }>();
const emit = defineEmits<{ done: [] }>();
const open = defineModel<boolean>('open', { default: false });
const { t } = useI18n();
const toast = useToast();
const text = ref('');
const busy = ref(false);
watch(open, (o) => o && (text.value = ''));
async function submit(): Promise<void> {
    if (!props.invoice) return;
    busy.value = true;
    const res = await json('POST', `/invoices/${props.invoice.id}/${props.kind}`, props.kind === 'void' ? { reason: text.value } : { note: text.value });
    busy.value = false;
    if (!res.ok) {
        toast.push(res.message ?? t('ui.billing.failed'), 'error');
        return;
    }
    toast.push(t('ui.platform.saved'), 'success');
    open.value = false;
    emit('done');
}
</script>

<template>
    <SbModal v-model:open="open" :title="kind === 'void' ? t('ui.platform.invoices.void') : t('ui.platform.invoices.mark_paid')" :description="invoice?.number">
        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <SbInput v-model="text" :label="kind === 'void' ? t('ui.platform.invoices.void_reason') : t('ui.platform.invoices.paid_note')" required />
            <SbButton type="submit" :variant="kind === 'void' ? 'danger' : 'primary'" :disabled="text.length < 3" :loading="busy">{{ t('ui.common.save') }}</SbButton>
        </form>
    </SbModal>
</template>
