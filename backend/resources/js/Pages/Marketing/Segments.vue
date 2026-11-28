<script setup lang="ts">
import { Plus, Trash2, Users } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import MarketingTabs from '@/Components/Marketing/MarketingTabs.vue';
import SbButton from '@/Components/Ui/SbButton.vue';
import SbInput from '@/Components/Ui/SbInput.vue';
import SbSelect from '@/Components/Ui/SbSelect.vue';
import SbSkeleton from '@/Components/Ui/SbSkeleton.vue';
import { json } from '@/Composables/useJson';
import { useToast } from '@/Composables/useToast';
import { useTr } from '@/Composables/useTr';
import AppLayout from '@/Layouts/AppLayout.vue';

type Rule = { field: string; op: string; value: string };
interface Saved {
    id: string;
    name: string;
    rules: { match: 'all' | 'any'; rules: { field: string; op: string; value: string | number }[] };
    count: number;
}
const props = defineProps<{
    list: Saved[];
    fields: Record<string, string[]>;
    services: { id: string; name: Record<string, string> }[];
    branches: { id: string; name: string }[];
    barbers: { id: string; name: string }[];
    plans: { id: string; name: string }[];
    can: { segments: boolean };
}>();
const { t } = useI18n();
const tr = useTr();
const toast = useToast();

const saved = ref<Saved[]>([...props.list]);
const editing = ref<string | null>(null);
const name = ref('');
const match = ref<'all' | 'any'>('all');
const rules = ref<Rule[]>([{ field: 'inactive_days', op: 'gte', value: '45' }]);
const counts = ref<{ count: number; reachable: Record<string, number> } | null>(null);
const counting = ref(false);
const countError = ref<string | null>(null);
const busy = ref(false);

const money = new Set(['total_spent']);
const numeric = new Set(['last_visit_days', 'inactive_days', 'visit_count', 'total_spent', 'loyalty_points', 'birthday_within_days']);
const choices = (field: string): { value: string; label: string }[] | null =>
    ({
        favourite_service: props.services.map((s) => ({ value: s.id, label: tr(s.name) })),
        branch: props.branches.map((b) => ({ value: b.id, label: b.name })),
        barber: props.barbers.map((b) => ({ value: b.id, label: b.name })),
        membership: [
            { value: 'active', label: t('ui.segments.membership_any') },
            { value: 'none', label: t('ui.segments.membership_none') },
            ...props.plans.map((p) => ({ value: p.id, label: p.name })),
        ],
        locale: [
            { value: 'ar', label: 'العربية' },
            { value: 'en', label: 'English' },
        ],
    })[field] ?? null;

const tree = computed(() => ({
    match: match.value,
    rules: rules.value.map((r) => ({
        field: r.field,
        op: r.op,
        value: numeric.has(r.field) ? Math.round(Number(r.value) * (money.has(r.field) ? 100 : 1)) : r.value,
    })),
}));

let timer: ReturnType<typeof setTimeout> | undefined;
const preview = (): void => {
    clearTimeout(timer);
    timer = setTimeout(async () => {
        counting.value = true;
        const res = await json<{ count: number; reachable: Record<string, number> }>('POST', '/marketing/segments/preview', {
            rules: tree.value,
        });
        counting.value = false;
        countError.value = res.ok ? null : (res.errors?.rules?.[0] ?? res.message ?? t('ui.marketing.failed'));
        if (res.ok) counts.value = res.data;
    }, 400);
};
watch(tree, preview, { deep: true });
onMounted(preview);

const addRule = (): void => {
    rules.value.push({ field: 'visit_count', op: 'gte', value: '3' });
};
const setField = (r: Rule, field: string): void => {
    r.field = field;
    r.op = props.fields[field]?.[0] ?? 'eq';
    r.value = choices(field)?.[0]?.value ?? '';
};
const edit = (s: Saved): void => {
    editing.value = s.id;
    name.value = s.name;
    match.value = s.rules.match;
    rules.value = s.rules.rules.map((r) => ({
        field: r.field,
        op: r.op,
        value: money.has(r.field) ? String(Number(r.value) / 100) : String(r.value),
    }));
};
const reset = (): void => {
    editing.value = null;
    name.value = '';
    match.value = 'all';
    rules.value = [{ field: 'inactive_days', op: 'gte', value: '45' }];
};
const save = async (): Promise<void> => {
    busy.value = true;
    const res = await json<Saved>(
        editing.value ? 'PUT' : 'POST',
        editing.value ? `/marketing/segments/${editing.value}` : '/marketing/segments',
        { name: name.value, rules: tree.value },
    );
    busy.value = false;
    if (!res.ok) {
        toast.push(res.errors?.name?.[0] ?? res.errors?.rules?.[0] ?? res.message ?? t('ui.marketing.failed'), 'error');
        return;
    }
    saved.value = [...saved.value.filter((s) => s.id !== res.data.id), res.data].sort((a, b) => a.name.localeCompare(b.name));
    editing.value = res.data.id;
    toast.push(t('ui.marketing.saved'), 'success');
};
const remove = async (id: string): Promise<void> => {
    await json('DELETE', `/marketing/segments/${id}`);
    saved.value = saved.value.filter((s) => s.id !== id);
    if (editing.value === id) reset();
};
const fieldOptions = computed(() => Object.keys(props.fields).map((f) => ({ value: f, label: t(`ui.segments.fields.${f}`) })));
const section = 'rounded-card border border-border bg-surface p-5 shadow-sm';
</script>

<template>
    <AppLayout :title="t('ui.marketing.tabs.segments')">
        <div class="mx-auto flex max-w-6xl flex-col gap-5">
            <header>
                <h2 class="text-h2">{{ t('ui.marketing.tabs.segments') }}</h2>
                <p class="mt-1 text-body text-text-secondary">{{ t('ui.segments.subtitle') }}</p>
            </header>
            <MarketingTabs current="segments" />
            <div class="grid gap-5 lg:grid-cols-3">
                <aside :class="section">
                    <div class="flex items-center justify-between">
                        <h3 class="text-h4">{{ t('ui.segments.saved') }}</h3>
                        <SbButton size="sm" variant="ghost" @click="reset">
                            <template #icon><Plus class="h-4 w-4" /></template>{{ t('ui.segments.new') }}
                        </SbButton>
                    </div>
                    <p v-if="saved.length === 0" class="mt-3 text-label text-text-secondary">{{ t('ui.segments.none') }}</p>
                    <ul class="mt-3 flex flex-col gap-1">
                        <li v-for="s in saved" :key="s.id" class="flex items-center gap-2">
                            <button
                                type="button"
                                class="flex flex-1 justify-between rounded-input px-3 py-2 text-start hover:bg-surface-muted"
                                :class="editing === s.id ? 'bg-surface-muted' : ''"
                                @click="edit(s)"
                            >
                                <span class="truncate">{{ s.name }}</span><span class="text-text-secondary tabular">{{ s.count }}</span>
                            </button>
                            <SbButton
                                v-if="can.segments"
                                size="sm"
                                variant="ghost"
                                icon-only
                                :label="t('ui.common.remove')"
                                @click="remove(s.id)"
                            >
                                <template #icon><Trash2 class="h-4 w-4" /></template>
                            </SbButton>
                        </li>
                    </ul>
                </aside>
                <section :class="[section, 'lg:col-span-2']">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <SbInput v-model="name" :label="t('ui.segments.name')" />
                        <SbSelect
                            v-model="match"
                            :label="t('ui.segments.match')"
                            :options="[
                                { value: 'all', label: t('ui.segments.match_all') },
                                { value: 'any', label: t('ui.segments.match_any') },
                            ]"
                        />
                    </div>
                    <ul class="mt-4 flex flex-col gap-3">
                        <li v-for="(r, i) in rules" :key="i" class="grid items-end gap-2 sm:grid-cols-[2fr_1fr_2fr_auto]">
                            <SbSelect
                                :model-value="r.field"
                                :options="fieldOptions"
                                :label="i === 0 ? t('ui.segments.field') : undefined"
                                @update:model-value="(v) => setField(r, v ?? r.field)"
                            />
                            <SbSelect
                                v-model="r.op"
                                :options="(fields[r.field] ?? []).map((o) => ({ value: o, label: t(`ui.segments.ops.${o}`) }))"
                                :label="i === 0 ? t('ui.segments.op') : undefined"
                            />
                            <SbSelect
                                v-if="choices(r.field)"
                                v-model="r.value"
                                :options="choices(r.field)!"
                                :label="i === 0 ? t('ui.segments.value') : undefined"
                            />
                            <SbInput
                                v-else
                                v-model="r.value"
                                :inputmode="numeric.has(r.field) ? 'decimal' : 'text'"
                                :label="i === 0 ? t('ui.segments.value') : undefined"
                                :hint="t(`ui.segments.hints.${r.field}`)"
                                ltr
                            />
                            <SbButton
                                variant="ghost"
                                icon-only
                                :label="t('ui.common.remove')"
                                :disabled="rules.length === 1"
                                @click="rules.splice(i, 1)"
                            >
                                <template #icon><Trash2 class="h-4 w-4" /></template>
                            </SbButton>
                        </li>
                    </ul>
                    <SbButton class="mt-3" variant="secondary" size="sm" @click="addRule">
                        <template #icon><Plus class="h-4 w-4" /></template>{{ t('ui.segments.add_rule') }}
                    </SbButton>

                    <div class="mt-5 rounded-input bg-surface-muted p-4" aria-live="polite">
                        <p v-if="countError" class="text-label text-error">{{ countError }}</p>
                        <SbSkeleton v-else-if="!counts" class="h-10 w-full" />
                        <template v-else>
                            <p class="flex items-center gap-2 text-h3 tabular" :class="counting ? 'opacity-60' : ''">
                                <Users class="h-5 w-5 text-accent" aria-hidden="true" />{{
                                    t('ui.segments.count', { count: counts.count })
                                }}
                            </p>
                            <p class="mt-1 text-caption text-text-secondary">{{ t('ui.segments.reachable') }}</p>
                            <ul class="mt-2 flex flex-wrap gap-3 text-label">
                                <li v-for="(n, ch) in counts.reachable" :key="ch">
                                    {{ t(`ui.marketing.channels.${ch}`) }}: <span class="tabular">{{ n }}</span>
                                </li>
                            </ul>
                        </template>
                    </div>
                    <div class="mt-4 flex justify-end">
                        <SbButton v-if="can.segments" :loading="busy" :disabled="!name.trim()" @click="save">
                            {{
                                editing ? t('ui.common.save_changes') : t('ui.segments.save')
                            }}
                        </SbButton>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
