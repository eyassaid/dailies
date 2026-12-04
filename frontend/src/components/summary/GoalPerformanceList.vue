<script setup>
import { Flame } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { frequencyMeta } from '@/utils/periods'
import BaseBadge from '@/components/common/BaseBadge.vue'

/**
 * Meter list: one row per goal — name, a thin meter of its hit rate, and the figure.
 * The meter track is a lighter step of the fill's own ramp; the figure carries the value,
 * so nothing depends on reading the bar length alone.
 */
defineProps({
  goals: { type: Array, required: true },
})

const { t } = useI18n()

const percent = (rate) => (rate === null ? '—' : `${Math.round(rate * 100)}%`)
const streakLabel = (goal) => t(`summary.performance.streak.${goal.frequency}`, goal.streak)
const target = (goal) =>
  goal.max_target === null || goal.max_target === goal.min_target ? goal.min_target : `${goal.min_target}–${goal.max_target}`
</script>

<template>
  <ul class="divide-y divide-slate-100 dark:divide-white/5">
    <li v-for="goal in goals" :key="goal.id" class="grid gap-x-6 gap-y-2 py-4 sm:grid-cols-[minmax(0,1fr)_12rem_auto] sm:items-center">
      <div class="min-w-0">
        <div class="flex items-center gap-2">
          <p dir="auto" class="rtl:text-right truncate text-sm font-medium text-slate-900 dark:text-white">{{ goal.title }}</p>
          <BaseBadge>{{ frequencyMeta(goal.frequency).label }}</BaseBadge>
        </div>
        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
          {{ frequencyMeta(goal.frequency).period }}: <span dir="ltr">{{ goal.current_value }} / {{ target(goal) }}</span>{{ goal.unit ? ` ${goal.unit}` : '' }}
          <span v-if="goal.current_accomplished" class="font-medium text-emerald-700 dark:text-emerald-300">{{ t('summary.performance.done') }}</span>
        </p>
      </div>

      <!-- meter -->
      <div
        class="h-2 w-full overflow-hidden rounded-full bg-indigo-100 dark:bg-indigo-500/15"
        role="meter"
        :aria-label="t('summary.performance.hitRate', { title: goal.title })"
        aria-valuemin="0"
        aria-valuemax="100"
        :aria-valuenow="goal.hit_rate === null ? undefined : Math.round(goal.hit_rate * 100)"
        :aria-valuetext="
          goal.hit_rate === null
            ? t('summary.performance.noFinished')
            : t('summary.performance.meterText', { rate: percent(goal.hit_rate), done: goal.accomplished, total: goal.evaluated })
        "
      >
        <div
          v-if="goal.hit_rate"
          class="h-full rounded-full bg-indigo-600 dark:bg-indigo-400"
          :style="{ width: `${Math.max(goal.hit_rate * 100, 4)}%` }"
        />
      </div>

      <div class="flex items-center gap-4 sm:justify-end">
        <p class="inline-flex items-baseline gap-1.5">
          <span class="text-sm font-semibold text-slate-900 dark:text-white tabular-nums">{{ percent(goal.hit_rate) }}</span>
          <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">
            <span v-if="goal.evaluated" dir="ltr">{{ goal.accomplished }}/{{ goal.evaluated }}</span>
            <template v-else>{{ t('summary.performance.nothingFinished') }}</template>
          </span>
        </p>
        <span
          class="inline-flex min-w-16 items-center gap-1 text-xs font-medium"
          :class="goal.streak ? 'text-amber-700 dark:text-amber-300' : 'text-slate-400 dark:text-slate-500'"
          :title="streakLabel(goal)"
        >
          <Flame class="size-3.5" aria-hidden="true" />
          <span class="tabular-nums">{{ goal.streak }}</span>
          <span class="sr-only">{{ streakLabel(goal) }}</span>
        </span>
      </div>
    </li>
  </ul>
</template>
