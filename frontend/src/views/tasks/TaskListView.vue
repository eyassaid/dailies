<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { Check, ListChecks, PartyPopper, RotateCcw, Trash2 } from 'lucide-vue-next'
import { useTaskStore } from '@/stores/tasks'
import { useToastStore } from '@/stores/toasts'
import { useConfirm } from '@/composables/useConfirm'
import { addDays, formatDate, formatDay, formatTime, today } from '@/utils/formatters'
import TaskComposer from '@/components/tasks/TaskComposer.vue'
import TaskItem from '@/components/tasks/TaskItem.vue'
import TaskFormModal from '@/components/tasks/TaskFormModal.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BaseIconButton from '@/components/common/BaseIconButton.vue'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BasePagination from '@/components/common/BasePagination.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'
import BaseEmptyState from '@/components/common/BaseEmptyState.vue'
import BaseSegmentedControl from '@/components/common/BaseSegmentedControl.vue'

const taskStore = useTaskStore()
const toast = useToastStore()
const { confirm } = useConfirm()
const { t } = useI18n()
const { items, loading, error, completed, completedMeta, completedLoading, completedError } = storeToRefs(taskStore)

// Local UI state
const date = ref(today()) // the user's local today
const view = ref('open')
const editing = ref(null)

const tomorrow = computed(() => addDays(date.value, 1))

const sectionTitle = (day) => {
  if (day === date.value) return t('tasks.today')
  if (day === tomorrow.value) return t('tasks.tomorrow')
  return formatDay(day, { weekday: 'long' })
}

// One section per due date (items are sorted soonest first). Today is always shown;
// anything due before today is treated as today (the server carries it over anyway).
const sections = computed(() => {
  const groups = new Map([[date.value, []]])
  for (const task of items.value) {
    const day = task.due_date < date.value ? date.value : task.due_date
    if (!groups.has(day)) groups.set(day, [])
    groups.get(day).push(task)
  }
  return [...groups].map(([day, tasks]) => ({
    key: day,
    title: sectionTitle(day),
    subtitle: formatDate(day),
    tasks,
    isToday: day === date.value,
    empty: t('tasks.todayEmpty'),
  }))
})

const viewOptions = computed(() => [
  { value: 'open', label: items.value.length ? t('tasks.todoCount', { n: items.value.length }) : t('tasks.todo') },
  { value: 'done', label: t('tasks.done') },
])

const loadOpen = () =>
  taskStore.fetchOpen(date.value).catch(() => {
    // error is exposed through the store's `error` state and rendered below
  })

const loadCompleted = (page = 1) =>
  taskStore.fetchCompleted(page).catch(() => {
    // error is exposed through the store's `completedError` state and rendered below
  })

watch(view, (value) => {
  if (value === 'done') loadCompleted()
})

const handleComplete = async (task) => {
  try {
    await taskStore.complete(task, date.value)
    toast.success(t('tasks.doneToast'), { label: t('tasks.undo'), handler: () => handleReopen(task, true) })
  } catch (e) {
    toast.error(e.message)
  }
}

const handleReopen = async (task, fromUndo = false) => {
  try {
    await taskStore.reopen(task, date.value)
    if (!fromUndo) toast.success(t('tasks.movedBack'))
  } catch (e) {
    toast.error(e.message)
  }
}

const handleMove = async (task, target) => {
  const due_date = target === 'tomorrow' ? tomorrow.value : date.value
  try {
    await taskStore.update(task.id, { due_date, date: date.value })
    toast.success(target === 'tomorrow' ? t('tasks.movedTomorrow') : t('tasks.movedToday'))
  } catch (e) {
    toast.error(e.message)
  }
}

const handleDelete = async (task) => {
  const ok = await confirm({ title: t('tasks.deleteTitle'), message: t('tasks.deleteMessage', { title: task.title }), confirmText: t('tasks.delete') })
  if (!ok) return
  try {
    await taskStore.remove(task.id)
    toast.success(t('tasks.deleted'))
  } catch (e) {
    toast.error(e.message)
  }
}

const onSaved = () => {
  editing.value = null
  toast.success(t('tasks.updated'))
}

onMounted(loadOpen)
</script>

<template>
  <div class="mx-auto max-w-3xl">
    <BasePageHeader :title="t('tasks.title')" :description="t('tasks.description')">
      <template #actions>
        <BaseSegmentedControl v-model="view" :options="viewOptions" :label="t('tasks.show')" />
      </template>
    </BasePageHeader>

    <!-- To do -->
    <template v-if="view === 'open'">
      <TaskComposer :date="date" class="mb-6" />

      <BaseSkeleton v-if="loading && !items.length" variant="row" :count="3" grid-class="divide-y divide-slate-100 dark:divide-white/5 rounded-xl bg-white dark:bg-slate-900 ring-1 ring-slate-200/80 dark:ring-white/10" />
      <BaseCard v-else-if="error" class="text-sm text-rose-600 dark:text-rose-400">{{ error.message }}</BaseCard>
      <BaseEmptyState
        v-else-if="!items.length"
        :icon="PartyPopper"
:title="t('tasks.allClearTitle')"
        :description="t('tasks.allClearText')"
      />
      <div v-else class="space-y-6">
        <section v-for="section in sections" :key="section.key" :aria-labelledby="`tasks-${section.key}`">
          <div class="mb-2 flex items-baseline justify-between px-1">
            <h2 :id="`tasks-${section.key}`" class="text-sm font-semibold text-slate-900 dark:text-white">
              {{ section.title }}
              <span class="tabular ms-1 font-normal text-slate-400 dark:text-slate-500">{{ section.tasks.length }}</span>
            </h2>
            <span class="text-xs text-slate-500 dark:text-slate-400">{{ section.subtitle }}</span>
          </div>
          <div class="overflow-hidden rounded-xl bg-white dark:bg-slate-900 shadow-sm ring-1 ring-slate-200/80 dark:ring-white/10">
            <TransitionGroup
              v-if="section.tasks.length"
              tag="ul"
              class="divide-y divide-slate-100 dark:divide-white/5"
              enter-active-class="transition duration-200 ease-out"
              enter-from-class="opacity-0 -translate-y-1"
              leave-active-class="transition duration-200 ease-in"
              leave-to-class="opacity-0 translate-x-4 rtl:-translate-x-4"
            >
              <TaskItem
                v-for="task in section.tasks"
                :key="task.id"
                :task="task"
                :is-today="section.isToday"
                @complete="handleComplete"
                @move="handleMove"
                @edit="editing = $event"
                @delete="handleDelete"
              />
            </TransitionGroup>
            <p v-else class="px-5 py-6 text-center text-sm text-slate-500 dark:text-slate-400">{{ section.empty }}</p>
          </div>
        </section>
      </div>
    </template>

    <!-- Done -->
    <template v-else>
      <BaseSkeleton v-if="completedLoading && !completed.length" variant="row" :count="4" grid-class="divide-y divide-slate-100 dark:divide-white/5 rounded-xl bg-white dark:bg-slate-900 ring-1 ring-slate-200/80 dark:ring-white/10" />
      <BaseCard v-else-if="completedError" class="text-sm text-rose-600 dark:text-rose-400">{{ completedError.message }}</BaseCard>
      <BaseEmptyState v-else-if="!completed.length" :icon="ListChecks" :title="t('tasks.doneEmptyTitle')" :description="t('tasks.doneEmptyText')" />
      <div v-else>
        <p class="mb-2 px-1 text-sm text-slate-500 dark:text-slate-400">
          {{ t('tasks.completedCount', completedMeta?.total ?? completed.length) }}
        </p>
        <ul class="divide-y divide-slate-100 dark:divide-white/5 overflow-hidden rounded-xl bg-white dark:bg-slate-900 shadow-sm ring-1 ring-slate-200/80 dark:ring-white/10">
          <li v-for="task in completed" :key="task.id" class="flex items-start gap-3 px-4 py-3.5 sm:px-5">
            <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white" aria-hidden="true">
              <Check class="size-3.5" stroke-width="3" />
            </span>
            <div class="min-w-0 flex-1">
              <p dir="auto" class="rtl:text-right text-sm font-medium text-slate-500 dark:text-slate-400 line-through decoration-slate-300">{{ task.title }}</p>
              <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">{{ t('tasks.completedAt', { time: formatTime(task.completed_at) }) }}</p>
            </div>
            <div class="-me-2 flex shrink-0">
              <BaseIconButton :icon="RotateCcw" :label="t('tasks.reopen')" @click="handleReopen(task)" />
              <BaseIconButton :icon="Trash2" :label="t('tasks.delete')" variant="danger" @click="handleDelete(task)" />
            </div>
          </li>
        </ul>
        <BasePagination :meta="completedMeta" @change="loadCompleted" />
      </div>
    </template>

    <TaskFormModal v-if="editing" :task="editing" :date="date" @close="editing = null" @saved="onSaved" />
  </div>
</template>
