<script setup>
import { computed, ref, watch } from 'vue'
import { Minus, Pencil, Plus, Trash2, Trophy } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { useDebouncedFn } from '@/composables/useDebouncedFn'
import { COUNT_LIMIT } from '@/stores/goals'
import { historySlotLabel } from '@/utils/periods'
import BaseBadge from '@/components/common/BaseBadge.vue'
import BaseIconButton from '@/components/common/BaseIconButton.vue'

const props = defineProps({
  goal: { type: Object, required: true },
})
const emit = defineEmits(['progress', 'edit', 'delete'])
const { t } = useI18n()

// Local counter: updates instantly; the API call is debounced so rapid clicks send one request
const value = ref(props.goal.current.value)
watch(
  () => props.goal.current.value,
  (next) => (value.value = next),
)

const commit = useDebouncedFn(() => {
  if (value.value !== props.goal.current.value) emit('progress', props.goal, value.value)
}, 450)

const hasMax = computed(() => props.goal.max_target !== null)
const limit = computed(() => props.goal.max_target ?? COUNT_LIMIT)
const clamp = (n) => Math.max(0, Math.min(Number.isFinite(n) ? Math.round(n) : 0, limit.value))

const step = (delta) => {
  value.value = clamp(value.value + delta)
  commit()
}

const onInput = (event) => {
  value.value = clamp(Number(event.target.value))
  event.target.value = value.value
  commit()
}

const accomplished = computed(() => value.value >= props.goal.min_target)
const maxReached = computed(() => hasMax.value && value.value >= props.goal.max_target)
const remaining = computed(() => Math.max(0, props.goal.min_target - value.value))
const unit = computed(() => props.goal.unit || '')
const targetLabel = computed(() =>
  !hasMax.value || props.goal.min_target === props.goal.max_target
    ? `${props.goal.min_target}`
    : `${props.goal.min_target}–${props.goal.max_target}`,
)

const status = computed(() => {
  if (maxReached.value) return { color: 'green', text: t('goals.card.status.maxReached') }
  if (accomplished.value) return { color: 'green', text: t('goals.card.status.accomplished') }
  if (value.value > 0) return { color: 'amber', text: t('goals.card.status.inProgress') }
  return { color: 'slate', text: t('goals.card.status.notStarted') }
})

const remainingText = computed(() =>
  unit.value
    ? t('goals.card.remainingUnit', { n: remaining.value, unit: unit.value })
    : t('goals.card.remaining', { n: remaining.value }),
)

const slotTitle = (slot) =>
  `${historySlotLabel(props.goal.frequency, slot.period_start)}: ` +
  (slot.tracked ? `${slot.value} / ${props.goal.min_target}${slot.accomplished ? ' ✓' : ''}` : t('goals.card.notTracked'))
</script>

<template>
  <article
    class="flex flex-col rounded-xl p-5 shadow-sm ring-1 transition"
    :class="
      accomplished
        ? 'bg-emerald-50/50 ring-emerald-200 dark:ring-emerald-400/25 dark:bg-emerald-500/5'
        : 'bg-white dark:bg-slate-900 ring-slate-200/80 dark:ring-white/10 hover:shadow-md'
    "
  >
    <div class="flex items-start justify-between gap-3">
      <BaseBadge :color="status.color">
        <Trophy v-if="maxReached" class="size-3" aria-hidden="true" />
        {{ status.text }}
      </BaseBadge>
      <div class="-me-2 -mt-1 flex">
        <BaseIconButton :icon="Pencil" :label="t('goals.card.edit')" @click="emit('edit', goal)" />
        <BaseIconButton :icon="Trash2" :label="t('goals.card.delete')" variant="danger" @click="emit('delete', goal)" />
      </div>
    </div>

    <h3 dir="auto" class="mt-2 text-base font-semibold rtl:text-right text-slate-900 dark:text-white">{{ goal.title }}</h3>
    <p v-if="goal.description" class="mt-1 line-clamp-2 text-sm text-slate-600 dark:text-slate-300">{{ goal.description }}</p>

    <!-- Counter -->
    <div class="mt-auto pt-5">
      <div class="flex items-end justify-between gap-3">
        <p class="leading-none">
          <span class="tabular text-4xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ value }}</span>
          <span class="ms-1.5 text-sm text-slate-500 dark:text-slate-400"><span dir="ltr">/ {{ targetLabel }}</span> {{ unit }}</span>
        </p>
        <div class="flex items-center rounded-lg bg-white dark:bg-slate-900 shadow-sm ring-1 ring-slate-300 dark:ring-white/15 ring-inset">
          <button
            type="button"
            class="flex size-9 items-center justify-center rounded-s-lg text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 disabled:opacity-40"
            :disabled="value <= 0"
            :aria-label="t('goals.card.decrease', { title: goal.title })"
            @click="step(-1)"
          >
            <Minus class="size-4" aria-hidden="true" />
          </button>
          <input
            :value="value"
            type="number"
            min="0"
            :max="limit"
            inputmode="numeric"
            class="tabular h-9 w-12 border-x border-slate-200 dark:border-white/10 bg-transparent text-center text-sm font-semibold text-slate-900 dark:text-white [appearance:textfield] focus:outline-none [&::-webkit-inner-spin-button]:appearance-none"
            :aria-label="t('goals.card.count', { title: goal.title })"
            @change="onInput"
          />
          <button
            type="button"
            class="flex size-9 items-center justify-center rounded-e-lg text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 disabled:opacity-40"
            :disabled="maxReached"
            :aria-label="t('goals.card.increase', { title: goal.title })"
            @click="step(1)"
          >
            <Plus class="size-4" aria-hidden="true" />
          </button>
        </div>
      </div>
      <p class="mt-2 text-xs" :class="accomplished ? 'font-medium text-emerald-700 dark:text-emerald-300' : 'text-slate-500 dark:text-slate-400'">
        <template v-if="maxReached">{{ t('goals.card.maxHit') }}</template>
        <template v-else-if="accomplished && hasMax">{{ t('goals.card.minReached', { max: goal.max_target }) }}</template>
        <template v-else-if="accomplished">{{ t('goals.card.reached') }}</template>
        <template v-else>{{ remainingText }}</template>
      </p>
    </div>

    <!-- History -->
    <div class="mt-4 flex items-center justify-between border-t border-slate-100 dark:border-white/5 pt-3">
      <span class="text-xs text-slate-500 dark:text-slate-400">{{ t(`goals.card.history.${goal.frequency}`) }}</span>
      <ol class="flex gap-1.5" :aria-label="t('goals.card.historyFor', { title: goal.title })">
        <li
          v-for="(slot, i) in goal.history"
          :key="slot.period_start"
          class="size-3 rounded-full"
          :class="[
            !slot.tracked
              ? 'ring-1 ring-slate-300 dark:ring-white/15 ring-inset'
              : slot.accomplished
                ? 'bg-emerald-500'
                : 'bg-slate-300 dark:bg-slate-600',
            i === goal.history.length - 1 ? 'ring-2 ring-brand-500/40 ring-offset-1 ring-offset-white dark:ring-offset-slate-900' : '',
          ]"
          :title="slotTitle(slot)"
        >
          <span class="sr-only">{{ slotTitle(slot) }}</span>
        </li>
      </ol>
    </div>
  </article>
</template>
