<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { CalendarCheck, CalendarDays, CalendarRange, LoaderCircle, Plus, Target, Trophy } from 'lucide-vue-next'
import { useGoalStore } from '@/stores/goals'
import { useToastStore } from '@/stores/toasts'
import { useConfirm } from '@/composables/useConfirm'
import { today } from '@/utils/formatters'
import { FREQUENCY_VALUES, frequencies, frequencyMeta, periodBounds, periodRangeLabel } from '@/utils/periods'
import GoalCard from '@/components/goals/GoalCard.vue'
import GoalFormModal from '@/components/goals/GoalFormModal.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'
import BaseEmptyState from '@/components/common/BaseEmptyState.vue'
import BaseSegmentedControl from '@/components/common/BaseSegmentedControl.vue'

const goalStore = useGoalStore()
const toast = useToastStore()
const { confirm } = useConfirm()
const { t } = useI18n()
const { items, loading, refreshing, error } = storeToRefs(goalStore)

// Local UI state
const frequency = ref('daily')
const date = ref(today()) // the user's local day decides the current period
const modalOpen = ref(false)
const editing = ref(null)

const periodIcons = { daily: CalendarDays, weekly: CalendarRange, monthly: CalendarCheck }
const meta = computed(() => frequencyMeta(frequency.value))
const bounds = computed(() => periodBounds(frequency.value, date.value))
const periodLabel = computed(() => periodRangeLabel(frequency.value, bounds.value.start, bounds.value.end))

const done = computed(() => items.value.filter((g) => g.current.accomplished).length)
const allDone = computed(() => items.value.length > 0 && done.value === items.value.length)

// Tabs show "done/total" from the cache, so counts appear for prefetched tabs too
const tabs = computed(() =>
  frequencies().map(({ value, label }) => {
    const list = goalStore.cached({ frequency: value, date: date.value })
    const count = list?.length ? ` ${list.filter((g) => g.current.accomplished).length}/${list.length}` : ''
    return { value, label: `${label}${count}` }
  }),
)

const params = (value = frequency.value) => ({ frequency: value, date: date.value })

const load = () =>
  goalStore.fetchAll(params()).catch(() => {
    // error is exposed through the store's `error` state and rendered below
  })

watch(frequency, load)

const openCreate = () => {
  editing.value = null
  modalOpen.value = true
}

const openEdit = (goal) => {
  editing.value = goal
  modalOpen.value = true
}

const onSaved = (goal) => {
  modalOpen.value = false
  toast.success(editing.value ? t('goals.updated') : t('goals.created'))
  if (goal.frequency !== frequency.value) frequency.value = goal.frequency // jump to where it lives
}

const updateProgress = async (goal, value) => {
  const wasDone = goal.current.accomplished
  try {
    const updated = await goalStore.setProgress(goal, value, date.value)
    if (updated.current.accomplished && !wasDone) toast.success(t('goals.accomplishedToast', { title: updated.title }))
  } catch (e) {
    toast.error(e.message)
  }
}

const handleDelete = async (goal) => {
  const ok = await confirm({
    title: t('goals.deleteTitle'),
    message: t('goals.deleteMessage', { title: goal.title }),
    confirmText: t('goals.deleteConfirm'),
  })
  if (!ok) return
  try {
    await goalStore.remove(goal.id)
    toast.success(t('goals.deleted'))
  } catch (e) {
    toast.error(e.message)
  }
}

onMounted(async () => {
  await load()
  // Warm the other tabs so switching is instant
  FREQUENCY_VALUES.filter((f) => f !== frequency.value).forEach((f) => goalStore.prefetch(params(f)))
})
</script>

<template>
  <div>
    <BasePageHeader :title="t('goals.title')" :description="t('goals.description')">
      <template #actions>
        <BaseButton :icon="Plus" @click="openCreate">{{ t('goals.new') }}</BaseButton>
      </template>
    </BasePageHeader>

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <BaseSegmentedControl v-model="frequency" :options="tabs" :label="t('goals.frequencyLabel')" />
      <LoaderCircle v-if="refreshing" class="size-4 animate-spin text-slate-400 dark:text-slate-500" :aria-label="t('goals.refreshing')" />
    </div>

    <!-- Current period -->
    <BaseCard class="mb-6">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-4">
          <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 dark:bg-brand-500/10 text-brand-600 dark:text-brand-400">
            <component :is="periodIcons[frequency]" class="size-5" aria-hidden="true" />
          </div>
          <div>
            <p class="text-xs font-semibold tracking-wide text-brand-600 dark:text-brand-400 uppercase">{{ meta.period }}</p>
            <p class="text-base font-semibold text-slate-900 dark:text-white">{{ periodLabel }}</p>
          </div>
        </div>
        <p v-if="items.length" class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
          <Trophy v-if="allDone" class="size-4 text-amber-500" aria-hidden="true" />
          <span>
            <i18n-t keypath="goals.accomplishedOf" scope="global">
              <template #done><span class="tabular font-semibold text-slate-900 dark:text-white">{{ done }}</span></template>
              <template #total><span class="tabular font-semibold text-slate-900 dark:text-white">{{ items.length }}</span></template>
            </i18n-t>
          </span>
        </p>
      </div>
    </BaseCard>

    <BaseSkeleton v-if="loading && !items.length" :count="3" grid-class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" />
    <BaseCard v-else-if="error && !items.length" class="text-sm text-rose-600 dark:text-rose-400">{{ error.message }}</BaseCard>
    <BaseEmptyState
      v-else-if="!items.length"
      :icon="Target"
:title="t(`goals.empty.${frequency}.title`)"
      :description="t(`goals.empty.${frequency}.text`)"
    >
      <BaseButton :icon="Plus" @click="openCreate">{{ t(`goals.empty.${frequency}.button`) }}</BaseButton>
    </BaseEmptyState>
    <div v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      <GoalCard v-for="goal in items" :key="goal.id" :goal="goal" @progress="updateProgress" @edit="openEdit" @delete="handleDelete" />
    </div>

    <GoalFormModal v-if="modalOpen" :goal="editing" :frequency="frequency" @close="modalOpen = false" @saved="onSaved" />
  </div>
</template>
