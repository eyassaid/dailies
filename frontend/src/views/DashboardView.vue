<script setup>
import { computed, onMounted, ref } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { ArrowRight, Check, CircleCheck, History, ListTodo, Plus, Receipt, Target, Wallet } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useTaskStore } from '@/stores/tasks'
import { useToastStore } from '@/stores/toasts'
import { useGoalStore } from '@/stores/goals'
import { useExpenseStore } from '@/stores/expenses'
import { currentMonth, formatDate, formatMonth, formatMoney, formatToday, ltr, today } from '@/utils/formatters'
import { frequencyMeta } from '@/utils/periods'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BaseStatCard from '@/components/common/BaseStatCard.vue'
import BaseBadge from '@/components/common/BaseBadge.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'

const { user, hasBillAccess } = storeToRefs(useAuthStore())
const { t } = useI18n()

const taskStore = useTaskStore()
const toast = useToastStore()
const goalStore = useGoalStore()
const expenseStore = useExpenseStore()
const { items: tasks, loading: tasksLoading, error: tasksError } = storeToRefs(taskStore)
const { items: goals, loading: goalsLoading, error: goalsError } = storeToRefs(goalStore)
const { items: expenses, summary: expenseSummary, loading: expensesLoading, error: expensesError } = storeToRefs(expenseStore)

const greeting = computed(() => {
  const hour = new Date().getHours()
  const part = t(`dashboard.greeting.${hour < 12 ? 'morning' : hour < 18 ? 'afternoon' : 'evening'}`)
  const firstName = user.value?.name?.split(' ')[0]
  return firstName ? t('dashboard.greeting.withName', { greeting: part, name: firstName }) : part
})

const todayLong = computed(() => formatToday())

// Open tasks for today (unfinished ones from earlier days are carried over by the server)
const date = today()
const todayTasks = computed(() => tasks.value.filter((task) => task.due_date <= date))
const tomorrowCount = computed(() => tasks.value.length - todayTasks.value.length)

// Brief "ticked" state so the check is visible before the row leaves the list
const ticking = ref([])

const completeTask = (task) => {
  if (ticking.value.includes(task.id)) return
  ticking.value = [...ticking.value, task.id]
  setTimeout(async () => {
    try {
      await taskStore.complete(task, date)
      toast.success(t('tasks.doneToast'), { label: t('tasks.undo'), handler: () => reopenTask(task) })
    } catch (e) {
      toast.error(e.message)
    } finally {
      ticking.value = ticking.value.filter((id) => id !== task.id)
    }
  }, 220)
}

const reopenTask = async (task) => {
  try {
    await taskStore.reopen(task, date)
  } catch (e) {
    toast.error(e.message)
  }
}

// Goals still open in their current period first, then the accomplished ones
const goalsMet = computed(() => goals.value.filter((g) => g.current.accomplished).length)
const topGoals = computed(() =>
  [...goals.value].sort((a, b) => Number(a.current.accomplished) - Number(b.current.accomplished)).slice(0, 6),
)

onMounted(() => {
  // Each card shows its own error state from its store; failures here are not fatal
  taskStore.fetchOpen(date).catch(() => {})
  goalStore.fetchAll({ date: today() }).catch(() => {}) // all frequencies, current period each
  expenseStore.fetchMonth(currentMonth()).catch(() => {})
})
</script>

<template>
  <div>
    <BasePageHeader :title="greeting" :description="todayLong">
      <template #actions>
        <BaseButton v-if="hasBillAccess" variant="secondary" :to="{ name: 'bills', query: { new: '1' } }" :icon="Receipt">{{ t('dashboard.addBill') }}</BaseButton>
        <BaseButton :to="{ name: 'tasks' }" :icon="Plus">{{ t('dashboard.addTask') }}</BaseButton>
      </template>
    </BasePageHeader>

    <div class="grid gap-4 sm:grid-cols-3">
      <BaseStatCard
        :label="t('dashboard.tasksToday')"
        :value="todayTasks.length"
        :hint="t('dashboard.tasksTomorrow', tomorrowCount)"
        :icon="ListTodo"
        :to="{ name: 'tasks' }"
        :loading="tasksLoading && !tasks.length"
        :error="tasksError?.message"
      />
      <BaseStatCard
:label="t('dashboard.goalsMet')"
        :value="goals.length ? ltr(`${goalsMet} / ${goals.length}`) : 0"
        :hint="goals.length ? t('dashboard.goalsHint') : t('dashboard.noGoals')"
        :icon="Target"
        tone="green"
        :to="{ name: 'goals' }"
        :loading="goalsLoading && !goals.length"
        :error="goalsError?.message"
      />
      <BaseStatCard
        :label="t('dashboard.spentThisMonth')"
        :value="formatMoney(expenseSummary.total)"
        :hint="t('dashboard.expensesIn', { month: formatMonth(currentMonth()) }, expenses.length)"
        :icon="Wallet"
        tone="amber"
        :to="{ name: 'expenses' }"
        :loading="expensesLoading && !expenseSummary.month"
        :error="expensesError?.message"
      />
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-5">
      <!-- Today's tasks -->
      <BaseCard flush class="lg:col-span-3">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-white/5 px-5 py-4">
          <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ t('dashboard.todaysTasks') }}</h2>
          <RouterLink :to="{ name: 'tasks' }" class="inline-flex items-center gap-1 text-sm font-medium text-brand-600 dark:text-brand-400 hover:text-brand-500 dark:hover:text-brand-300">
            {{ t('dashboard.viewAll') }} <ArrowRight class="size-4 rtl:-scale-x-100" aria-hidden="true" />
          </RouterLink>
        </div>
        <BaseSkeleton v-if="tasksLoading && !tasks.length" variant="row" :count="4" grid-class="divide-y divide-slate-100 dark:divide-white/5" />
        <p v-else-if="tasksError" class="px-5 py-6 text-sm text-rose-600 dark:text-rose-400">{{ tasksError.message }}</p>
        <div v-else-if="!todayTasks.length" class="px-5 py-12 text-center">
          <p class="text-sm text-slate-500 dark:text-slate-400">{{ t('dashboard.tasksEmpty') }}</p>
          <BaseButton class="mt-4" size="sm" variant="secondary" :to="{ name: 'tasks' }" :icon="Plus">{{ t('dashboard.addTask') }}</BaseButton>
        </div>
        <TransitionGroup
          v-else
          tag="ul"
          class="divide-y divide-slate-100 dark:divide-white/5"
          leave-active-class="transition duration-200 ease-in"
          leave-to-class="opacity-0 translate-x-4 rtl:-translate-x-4"
        >
          <li v-for="task in todayTasks" :key="task.id" class="flex items-start gap-3 px-5 py-3.5">
            <button
              type="button"
              class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border-2 transition-colors"
              :class="ticking.includes(task.id) ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-slate-300 dark:border-white/15 text-transparent hover:border-emerald-500 hover:text-emerald-500'"
              :aria-label="t('tasks.markDone', { title: task.title })"
              @click="completeTask(task)"
            >
              <Check class="size-3" stroke-width="3" aria-hidden="true" />
            </button>
            <div class="min-w-0 flex-1">
              <p
                dir="auto"
                class="rtl:text-right truncate text-sm font-medium text-slate-900 dark:text-white transition"
                :class="{ 'text-slate-400 dark:text-slate-500 line-through': ticking.includes(task.id) }"
              >
                {{ task.title }}
              </p>
              <p v-if="task.carried_over_from" class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-amber-700 dark:text-amber-300">
                <History class="size-3.5" aria-hidden="true" /> {{ t('tasks.carriedOver', { date: formatDate(task.carried_over_from) }) }}
              </p>
            </div>
          </li>
        </TransitionGroup>
      </BaseCard>

      <!-- Goals for the current periods -->
      <BaseCard flush class="lg:col-span-2">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-white/5 px-5 py-4">
          <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ t('dashboard.goalsNow') }}</h2>
          <RouterLink :to="{ name: 'goals' }" class="inline-flex items-center gap-1 text-sm font-medium text-brand-600 dark:text-brand-400 hover:text-brand-500 dark:hover:text-brand-300">
            {{ t('dashboard.viewAll') }} <ArrowRight class="size-4 rtl:-scale-x-100" aria-hidden="true" />
          </RouterLink>
        </div>
        <BaseSkeleton v-if="goalsLoading && !goals.length" variant="row" :count="3" grid-class="divide-y divide-slate-100 dark:divide-white/5" />
        <p v-else-if="goalsError" class="px-5 py-6 text-sm text-rose-600 dark:text-rose-400">{{ goalsError.message }}</p>
        <div v-else-if="!topGoals.length" class="px-5 py-12 text-center">
          <p class="text-sm text-slate-500 dark:text-slate-400">{{ t('dashboard.noGoals') }}</p>
          <BaseButton class="mt-4" size="sm" variant="secondary" :to="{ name: 'goals' }" :icon="Plus">{{ t('dashboard.setGoal') }}</BaseButton>
        </div>
        <ul v-else class="divide-y divide-slate-100 dark:divide-white/5">
          <li v-for="goal in topGoals" :key="goal.id" class="flex items-center gap-3 px-5 py-3.5">
            <CircleCheck
              class="size-5 shrink-0"
              :class="goal.current.accomplished ? 'text-emerald-500' : 'text-slate-300 dark:text-slate-600'"
              :aria-label="goal.current.accomplished ? t('dashboard.accomplished') : t('dashboard.notAccomplished')"
            />
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ goal.title }}</p>
              <p class="tabular text-xs text-slate-500 dark:text-slate-400">
                <span dir="ltr">{{ goal.current.value }} / {{ goal.max_target === null || goal.min_target === goal.max_target ? goal.min_target : `${goal.min_target}–${goal.max_target}` }}</span>{{ goal.unit ? ` ${goal.unit}` : '' }}
              </p>
            </div>
            <BaseBadge>{{ frequencyMeta(goal.frequency).period }}</BaseBadge>
          </li>
        </ul>
      </BaseCard>
    </div>
  </div>
</template>
