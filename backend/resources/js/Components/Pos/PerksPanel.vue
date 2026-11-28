<script setup lang="ts">
import { BadgeCheck, Gift, Stamp } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import type { MoneyDto } from '@/Components/Catalog/types';
import type { L, OrderDto } from '@/Components/Pos/types';
import SbBadge from '@/Components/Ui/SbBadge.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbSkeleton from '@/Components/Ui/SbSkeleton.vue';
import { json, newIdempotencyKey } from '@/Composables/useJson';
import { usePageProps } from '@/Composables/usePageProps';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';

/**
 * The sale customer's loyalty and memberships at the till: balance and card progress, a ready
 * reward, points to spend, a membership to apply, a plan to sell. Every number comes from the server;
 * each spend sends an Idempotency-Key and returns the re-priced order.
 */
interface Program {
    id: string;
    type: 'punch_card' | 'points';
    name: L;
    points?: number;
    points_value?: MoneyDto;
    rules: Record<string, unknown>;
    can_redeem?: boolean;
    punches?: number;
    required?: number;
    rewards?: { id: string; expires_at: string | null }[];
}
interface Membership {
    id: string;
    plan: { name: L };
    status: 'active' | 'paused' | 'cancelled' | 'expired';
    services: { name: L; used: number; allowance: number }[];
}
const props = defineProps<{ order: OrderDto }>();
const emit = defineEmits<{ updated: [order: OrderDto] }>();
const { t } = useI18n();
const tr = useTr();
const toast = useToast();
const { staff } = usePageProps();
const features = computed(() => staff.value?.features ?? []);
const loyaltyOn = computed(() => features.value.includes('loyalty'));
const membershipOn = computed(() => features.value.includes('membership'));

const state = ref<'idle' | 'loading' | 'error' | 'ready'>('idle');
const programs = ref<Program[]>([]);
const memberships = ref<Membership[]>([]);
const plans = ref<{ id: string; name: L; price: MoneyDto }[]>([]);
const points = ref('');
const plan = ref('');
const busy = ref(false);
const draft = computed(() => props.order.status === 'draft');
const hasLoyaltyDiscount = computed(() => props.order.discounts.some((d) => d.source === 'loyalty'));
const hasMembershipDiscount = computed(() => props.order.discounts.some((d) => d.source === 'membership'));
const hasMembershipLine = computed(() => props.order.items.some((i) => i.type === 'membership'));

const load = async (): Promise<void> => {
    if (!props.order.customer || (!loyaltyOn.value && !membershipOn.value)) {
        state.value = 'idle';
        return;
    }
    state.value = 'loading';
    const [l, m] = await Promise.all([
        loyaltyOn.value ? json<Program[]>('GET', `/pos/orders/${props.order.id}/loyalty`) : Promise.resolve(null),
        membershipOn.value ? json<{ memberships: Membership[]; plans: { id: string; name: L; price: MoneyDto }[] }>('GET', `/pos/orders/${props.order.id}/membership`) : Promise.resolve(null),
    ]);
    if ((l && !l.ok) || (m && !m.ok)) {
        state.value = 'error';
        return;
    }
    programs.value = l?.data ?? [];
    memberships.value = (m?.data.memberships ?? []).filter((x) => x.status === 'active' || x.status === 'paused');
    plans.value = m?.data.plans ?? [];
    state.value = 'ready';
};
watch(() => [props.order.id, props.order.customer?.id, props.order.discounts.length, props.order.status], load, { immediate: true });

const send = async (path: string, body: Record<string, unknown>, done: string): Promise<void> => {
    busy.value = true;
    const res = await json<OrderDto & { membership?: { covered: number; limited: string | null; limited_message: string | null } }>(
        'POST',
        `/pos/orders/${props.order.id}/${path}`,
        body,
        { 'Idempotency-Key': newIdempotencyKey() },
    );
    busy.value = false;
    if (!res.ok) {
        toast.push(t('ui.pos.action_failed'), 'error', Object.values(res.errors ?? {})[0]?.[0] ?? res.message);
        return;
    }
    if (res.data.membership?.limited_message) toast.push(t('ui.pos.perks.membership_limited'), 'warning', res.data.membership.limited_message);
    else toast.push(t(done), 'success');
    points.value = '';
    emit('updated', res.data);
};
const redeemPoints = (): void => {
    const n = Number(points.value.replace(/[٠-٩]/g, (d) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d))));
    if (!Number.isInteger(n) || n <= 0) {
        toast.push(t('ui.pos.perks.points_invalid'), 'error');
        return;
    }
    void send('loyalty/points', { points: n }, 'ui.pos.perks.points_applied');
};
</script>

<template>
    <div v-if="state !== 'idle'" class="mt-3 flex flex-col gap-2" :aria-label="t('ui.pos.perks.title')">
        <SbSkeleton v-if="state === 'loading'" :lines="2" class="h-10 w-full" />
        <p v-else-if="state === 'error'" class="flex items-center justify-between gap-2 rounded-input bg-error-soft p-2 text-caption text-error" role="alert">
            {{ t('ui.pos.perks.error') }}
            <SbButton size="sm" variant="ghost" @click="load">{{ t('ui.common.retry') }}</SbButton>
        </p>
        <template v-else>
            <div v-for="p in programs" :key="p.id" class="flex flex-col gap-2 rounded-input bg-surface-muted p-3">
                <div class="flex items-center gap-2 text-caption">
                    <component :is="p.type === 'points' ? Gift : Stamp" class="h-4 w-4 text-accent" aria-hidden="true" />
                    <span class="me-auto font-medium">{{ tr(p.name) }}</span>
                    <span v-if="p.type === 'points'" class="tabular">{{ t('ui.loyalty.points_n', { n: p.points ?? 0 }) }}</span>
                    <span v-else class="tabular">{{ t('ui.loyalty.punches_of', { n: p.punches ?? 0, of: p.required }) }}</span>
                </div>
                <template v-if="draft && !hasLoyaltyDiscount">
                    <div v-if="p.type === 'points' && p.can_redeem" class="flex items-end gap-2">
                        <SbInput v-model="points" inputmode="numeric" :label="t('ui.pos.perks.points_to_use', { min: p.rules.min_redeem })" ltr />
                        <SbButton size="sm" variant="secondary" :loading="busy" @click="redeemPoints">{{ t('ui.pos.perks.use') }}</SbButton>
                    </div>
                    <div v-for="r in p.rewards ?? []" :key="r.id" class="flex items-center gap-2">
                        <SbBadge tone="accent" dot>{{ t('ui.loyalty.reward_ready') }}</SbBadge>
                        <SbButton size="sm" variant="secondary" class="ms-auto" :loading="busy" @click="send(`loyalty/rewards/${r.id}`, {}, 'ui.pos.perks.reward_applied')">
                            {{ t('ui.pos.perks.use_reward') }}
                        </SbButton>
                    </div>
                </template>
            </div>

            <div v-for="m in memberships" :key="m.id" class="flex flex-col gap-2 rounded-input bg-surface-muted p-3">
                <div class="flex items-center gap-2 text-caption">
                    <BadgeCheck class="h-4 w-4 text-accent" aria-hidden="true" />
                    <span class="me-auto font-medium">{{ tr(m.plan.name) }}</span>
                    <SbBadge :tone="m.status === 'active' ? 'success' : 'warning'">{{ t(`ui.memberships.status.${m.status}`) }}</SbBadge>
                </div>
                <p v-for="(s, i) in m.services" :key="i" class="text-caption text-text-secondary">
                    {{ tr(s.name) }} · {{ t('ui.memberships.used_of', { used: s.used, of: s.allowance }) }}
                </p>
                <SbButton
                    v-if="draft && m.status === 'active' && !hasMembershipDiscount"
                    size="sm"
                    variant="secondary"
                    :loading="busy"
                    @click="send('membership/apply', {}, 'ui.pos.perks.membership_applied')"
                >
                    {{ t('ui.pos.perks.apply_membership') }}
                </SbButton>
            </div>

            <div v-if="draft && plans.length > 0 && !hasMembershipLine" class="flex items-end gap-2">
                <div class="min-w-0 flex-1">
                    <SbSelect
                        v-model="plan"
                        compact
                        :label="t('ui.pos.perks.sell_plan')"
                        :placeholder="t('ui.pos.perks.choose_plan')"
                        :options="plans.map((p) => ({ value: p.id, label: `${tr(p.name)} · ${p.price.formatted}` }))"
                    />
                </div>
                <SbButton size="sm" variant="secondary" :disabled="!plan" :loading="busy" @click="send('membership/sell', { plan }, 'ui.pos.perks.plan_added')">{{ t('ui.pos.perks.add') }}</SbButton>
            </div>
            <p v-if="programs.length === 0 && memberships.length === 0 && plans.length === 0" class="text-caption text-text-secondary">{{ t('ui.pos.perks.none') }}</p>
        </template>
    </div>
</template>
