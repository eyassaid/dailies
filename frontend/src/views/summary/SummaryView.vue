<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { ChartColumn, CircleCheckBig, Flame, ListTodo, Target } from 'lucide-vue-next'
import { useSummaryStore } from '@/stores/summary'
import { formatDay } from '@/utils/formatters'
import { frequencies, periodRangeLabel } from '@/utils/periods'
import ColumnChart from '@/components/summary/ColumnChart.vue'
import GoalPerformanceList from '@/components/summary/GoalPerformanceList.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BaseStatCard from '@/components/common/BaseStatCard.vue'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'
import BaseEmptyState from '@/components/common/BaseEmptyState.vue'
import BaseSegmentedControl from '@/components/common/BaseSegmentedControl.vue'

const summaryStore = useSummaryStore()
const { data, loading, refreshing, error } = storeToRefs(summaryStore)
const { t } = useI18n()

const ranges = computed(() => ['week', 'month', '30d'].map((value) => ({ value, label: t(`summary.ranges.${value}`) })))
const range = ref('week')

const load = () =>
  summaryStore.fetch(range.value).catch(() => {
    // error is exposed through the store's `error` state and rendered below
  })

watch(range, load)
onMounted(load)

// ----- labels -----
const rangeLabel = computed(() => {
  if (!data.value) return ''
  const { key, start, end } = data.value.range
  return key === 'month' ? periodRangeLabel('monthly', start, end) : periodRangeLabel('weekly', start, end)
})

const short = (iso, opts) => formatDay(iso, opts)
const isWeek = computed(() => data.value?.range.key === 'week')

const toPoints = (rows, value, total) =>
  rows.map((row) => ({
    key: row.date,
    label: isWeek.value ? short(row.date, { weekday: 'short' }) : short(row.date, { day: 'numeric' }),
    tooltipLabel: short(row.date, { weekday: 'short', month: 'short', day: 'numeric' }),
    value: value(row),
    total: total?.(row),
    future: row.future,
  }))

const taskPoints = computed(() => (data.value ? toPoints(data.value.tasks.daily, (r) => r.completed) : []))
const goalPoints = computed(() => (data.value ? toPoints(data.value.goals.daily_met, (r) => r.met, (r) => r.total) : []))
const hasDailyGoals = computed(() => !!data.value?.goals.by_frequency.daily.goals)

const describeTasks = (p) => t('summary.charts.tasksValue', p.value)
const describeGoals = (p) => (p.total ? t('summary.charts.goalsValue', { met: p.value, total: p.total }) : t('summary.charts.noGoalsThatDay'))

// ----- KPI tiles -----
const percent = (rate) => (rate === null || rate === undefined ? '—' : `${Math.round(rate * 100)}%`)

const tasks = computed(() => data.value?.tasks)
const goals = computed(() => data.value?.goals)

const taskHint = computed(() => {
  const data = tasks.value
  if (!data) return ''
  const perDay = t('summary.kpi.perDay', { avg: data.per_day_average })
  if (!data.best_day) return perDay
  return t('summary.kpi.bestDay', { hint: perDay, day: short(data.best_day.date, { weekday: 'short' }), n: data.best_day.completed })
})
const openHint = computed(() => {
  const data = tasks.value
  if (!data) return ''
  const tomorrow = t('summary.kpi.tomorrow', { n: data.open_tomorrow })
  return data.carried_over ? t('summary.kpi.carriedOver', { hint: tomorrow, n: data.carried_over }) : tomorrow
})
const goalHint = computed(() => {
  const g = goals.value
  if (!g) return ''
  return g.evaluated ? t('summary.kpi.periodsHit', { done: g.accomplished, total: g.evaluated }) : t('summary.kpi.noFinished')
})
const streakHint = computed(() => {
  const g = goals.value
  if (!g?.best_streak) return t('summary.kpi.streakStart')
  const leader = g.items.find((i) => i.streak === g.best_streak)
  return t(`summary.kpi.streakLeader.${leader.frequency}`, { title: leader.title })
})

const frequencyRates = computed(() =>
  frequencies().map((f) => ({ ...f, ...goals.value?.by_frequency[f.value] })).filter((f) => f.goals),
)

const isEmpty = computed(() => data.value && !goals.value.goals && !tasks.value.completed && !tasks.value.open_today && !tasks.value.open_tomorrow)
</script>

<template>
  <div>
    <BasePageHeader :title="t('summary.title')" :description="t('summary.description')" />

    <!-- Filters: one row, above everything they scope -->
    <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-2">
      <BaseSegmentedControl v-model="range" :options="ranges" :label="t('summary.dateRange')" />
      <p v-if="rangeLabel" class="text-sm text-slate-500 dark:text-slate-400">{{ rangeLabel }}</p>
    </div>

    <template v-if="loading && !data">
      <BaseSkeleton :count="4" grid-class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" />
    </template>
    <BaseCard v-else-if="error && !data" class="text-sm text-rose-600 dark:text-rose-400">{{ error.message }}</BaseCard>
    <BaseEmptyState
      v-else-if="isEmpty"
      :icon="ChartColumn"
:title="t('summary.emptyTitle')"
      :description="t('summary.emptyText')"
    >
      <BaseButton :to="{ name: 'tasks' }" :icon="ListTodo">{{ t('summary.goTasks') }}</BaseButton>
      <BaseButton variant="secondary" :to="{ name: 'goals' }" :icon="Target">{{ t('summary.goGoals') }}</BaseButton>
    </BaseEmptyState>

    <!-- Refetch keeps the frame: previous render stays, faded -->
    <div v-else-if="data" class="space-y-6 transition-opacity" :class="{ 'opacity-60': refreshing }" :aria-busy="refreshing">
      <!-- KPI row -->
      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <BaseStatCard :label="t('summary.kpi.tasksCompleted')" :value="tasks.completed" :hint="taskHint" :icon="CircleCheckBig" :to="{ name: 'tasks' }" />
        <BaseStatCard :label="t('summary.kpi.openToday')" :value="tasks.open_today" :hint="openHint" :icon="ListTodo" tone="amber" :to="{ name: 'tasks' }" />
        <BaseStatCard :label="t('summary.kpi.hitRate')" :value="percent(goals.hit_rate)" :hint="goalHint" :icon="Target" tone="green" :to="{ name: 'goals' }" />
        <BaseStatCard :label="t('summary.kpi.bestStreak')" :value="goals.best_streak" :hint="streakHint" :icon="Flame" tone="rose" />
      </div>

      <!-- Charts -->
      <div class="grid gap-6 lg:grid-cols-2">
        <BaseCard>
          <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ t('summary.charts.tasks') }}</h2>
          <p class="mt-0.5 mb-4 text-xs text-slate-500 dark:text-slate-400">{{ t('summary.charts.inTotal', { n: tasks.completed }) }}</p>
          <ColumnChart :points="taskPoints" tone="brand" :label="t('summary.charts.tasks')" :value-name="t('summary.charts.completed')" :describe="describeTasks" />
        </BaseCard>

        <BaseCard>
          <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ t('summary.charts.goals') }}</h2>
          <p class="mt-0.5 mb-4 text-xs text-slate-500 dark:text-slate-400">{{ t('summary.charts.goalsHint') }}</p>
          <ColumnChart
            v-if="hasDailyGoals"
            :points="goalPoints"
            tone="green"
:label="t('summary.charts.goalsLabel')"
            :value-name="t('summary.charts.met')"
            :describe="describeGoals"
          />
          <p v-else class="py-16 text-center text-sm text-slate-500 dark:text-slate-400">{{ t('summary.charts.noDailyGoals') }}</p>
        </BaseCard>
      </div>

      <!-- Goals -->
      <BaseCard>
        <div class="flex flex-wrap items-baseline justify-between gap-3">
          <div>
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ t('summary.performance.title') }}</h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ t('summary.performance.hint') }}</p>
          </div>
          <dl v-if="frequencyRates.length" class="flex flex-wrap gap-x-5 gap-y-1 text-xs">
            <div v-for="f in frequencyRates" :key="f.value" class="flex gap-1.5">
              <dt class="text-slate-500 dark:text-slate-400">{{ f.label }}</dt>
              <dd class="font-semibold text-slate-900 dark:text-white tabular-nums">{{ percent(f.hit_rate) }}</dd>
            </div>
          </dl>
        </div>
        <GoalPerformanceList v-if="goals.items.length" :goals="goals.items" class="mt-2" />
        <p v-else class="py-10 text-center text-sm text-slate-500 dark:text-slate-400">
          <i18n-t keypath="summary.performance.empty" scope="global">
            <template #link>
              <RouterLink :to="{ name: 'goals' }" class="font-medium text-brand-600 dark:text-brand-400 hover:text-brand-500 dark:hover:text-brand-300">{{ t('summary.performance.createOne') }}</RouterLink>
            </template>
          </i18n-t>
        </p>
      </BaseCard>
    </div>
  </div>
</template>
