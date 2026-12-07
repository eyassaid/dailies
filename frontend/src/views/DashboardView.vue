<script setup>
import { computed, onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { ArrowRight, CalendarDays, CircleCheck, NotebookPen, Plus, Receipt, Target } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useDiaryStore } from '@/stores/diary'
import { useGoalStore } from '@/stores/goals'
import { useBillStore } from '@/stores/bills'
import { firstDayOfMonth, formatDate, formatMoney, formatToday, ltr, today } from '@/utils/formatters'
import { frequencyMeta } from '@/utils/periods'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BaseStatCard from '@/components/common/BaseStatCard.vue'
import BaseBadge from '@/components/common/BaseBadge.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'

const { user, hasBillAccess } = storeToRefs(useAuthStore())
const { t } = useI18n()

const diaryStore = useDiaryStore()
const goalStore = useGoalStore()
const billStore = useBillStore()
const { items: entries, total: entryCount, loading: entriesLoading, error: entriesError } = storeToRefs(diaryStore)
const { items: goals, loading: goalsLoading, error: goalsError } = storeToRefs(goalStore)
const { summary, meta: billMeta, loading: billsLoading, error: billsError } = storeToRefs(billStore)

const greeting = computed(() => {
  const hour = new Date().getHours()
  const part = t(`dashboard.greeting.${hour < 12 ? 'morning' : hour < 18 ? 'afternoon' : 'evening'}`)
  const firstName = user.value?.name?.split(' ')[0]
  return firstName ? t('dashboard.greeting.withName', { greeting: part, name: firstName }) : part
})

const todayLong = computed(() => formatToday())

// Goals still open in their current period first, then the accomplished ones
const goalsMet = computed(() => goals.value.filter((g) => g.current.accomplished).length)
const topGoals = computed(() =>
  [...goals.value].sort((a, b) => Number(a.current.accomplished) - Number(b.current.accomplished)).slice(0, 6),
)
const billCount = computed(() => billMeta.value?.total ?? 0)

onMounted(() => {
  // Each card shows its own error state from its store; failures here are not fatal
  diaryStore.fetchAll({ per_page: 5 }).catch(() => {})
  goalStore.fetchAll({ date: today() }).catch(() => {}) // all frequencies, current period each
  // Bills stay closed until an admin approves the account
  if (hasBillAccess.value) billStore.fetchAll({ from: firstDayOfMonth(), to: today(), per_page: 1 }).catch(() => {})
})
</script>

<template>
  <div>
    <BasePageHeader :title="greeting" :description="todayLong">
      <template #actions>
        <BaseButton v-if="hasBillAccess" variant="secondary" :to="{ name: 'bills', query: { new: '1' } }" :icon="Receipt">{{ t('dashboard.addBill') }}</BaseButton>
        <BaseButton :to="{ name: 'diary-create' }" :icon="Plus">{{ t('dashboard.writeToday') }}</BaseButton>
      </template>
    </BasePageHeader>

    <div class="grid gap-4 sm:grid-cols-3">
      <BaseStatCard
:label="t('dashboard.diary')"
        :value="entryCount"
        :hint="t('dashboard.allEntries')"
        :icon="NotebookPen"
        :to="{ name: 'diary' }"
        :loading="entriesLoading && !entries.length"
        :error="entriesError?.message"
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
        v-if="!hasBillAccess"
        :label="t('dashboard.paidThisMonth')"
        :value="t('common.noValue')"
        :hint="t('bills.pending.short')"
        :icon="Receipt"
        tone="amber"
        :to="{ name: 'bills-pending' }"
      />
      <BaseStatCard
        v-else
        :label="t('dashboard.paidThisMonth')"
        :value="formatMoney(summary.total_amount)"
        :hint="t('dashboard.billsSince', { date: formatDate(firstDayOfMonth()) }, billCount)"
        :icon="Receipt"
        tone="amber"
        :to="{ name: 'bills' }"
        :loading="billsLoading && !billMeta"
        :error="billsError?.message"
      />
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-5">
      <!-- Recent entries -->
      <BaseCard flush class="lg:col-span-3">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-white/5 px-5 py-4">
          <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ t('dashboard.recentEntries') }}</h2>
          <RouterLink :to="{ name: 'diary' }" class="inline-flex items-center gap-1 text-sm font-medium text-brand-600 dark:text-brand-400 hover:text-brand-500 dark:hover:text-brand-300">
            {{ t('dashboard.viewAll') }} <ArrowRight class="size-4 rtl:-scale-x-100" aria-hidden="true" />
          </RouterLink>
        </div>
        <BaseSkeleton v-if="entriesLoading && !entries.length" variant="row" :count="4" grid-class="divide-y divide-slate-100 dark:divide-white/5" />
        <p v-else-if="entriesError" class="px-5 py-6 text-sm text-rose-600 dark:text-rose-400">{{ entriesError.message }}</p>
        <div v-else-if="!entries.length" class="px-5 py-12 text-center">
          <p class="text-sm text-slate-500 dark:text-slate-400">{{ t('dashboard.entriesEmpty') }}</p>
          <BaseButton class="mt-4" size="sm" variant="secondary" :to="{ name: 'diary-create' }" :icon="Plus">{{ t('dashboard.writeEntry') }}</BaseButton>
        </div>
        <ul v-else class="divide-y divide-slate-100 dark:divide-white/5">
          <li v-for="entry in entries" :key="entry.id">
            <RouterLink
              :to="{ name: 'diary-edit', params: { id: entry.id } }"
              class="flex items-center gap-4 px-5 py-3.5 transition-colors hover:bg-slate-50 dark:hover:bg-white/5"
            >
              <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ entry.title }}</p>
                <div v-if="entry.tags.length" class="mt-1 flex flex-wrap gap-1">
                  <bdi v-for="tag in entry.tags.slice(0, 3)" :key="tag.id" class="text-xs text-brand-600 dark:text-brand-400">#{{ tag.name }}</bdi>
                </div>
              </div>
              <span class="inline-flex shrink-0 items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                <CalendarDays class="size-3.5" aria-hidden="true" /> {{ formatDate(entry.entry_date) }}
              </span>
            </RouterLink>
          </li>
        </ul>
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
