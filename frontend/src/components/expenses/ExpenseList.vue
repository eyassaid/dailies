<script setup>
import { computed } from 'vue'
import { Pencil, Trash2 } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { formatDay, formatMoney } from '@/utils/formatters'
import { expenseCategory } from '@/utils/expenseCategories'
import BaseIconButton from '@/components/common/BaseIconButton.vue'

const props = defineProps({
  expenses: { type: Array, required: true }, // newest first
})
const emit = defineEmits(['edit', 'delete'])
const { t } = useI18n()

// Group by day so the month reads like a ledger
const days = computed(() => {
  const groups = []
  for (const expense of props.expenses) {
    let group = groups.at(-1)
    if (group?.date !== expense.spent_on) {
      group = { date: expense.spent_on, expenses: [], total: 0 }
      groups.push(group)
    }
    group.expenses.push(expense)
    group.total += Number(expense.amount)
  }
  return groups
})
</script>

<template>
  <div class="space-y-5">
    <section v-for="day in days" :key="day.date">
      <h3 class="mb-2 flex items-baseline justify-between px-1 text-xs font-semibold tracking-wide text-slate-500 dark:text-slate-400 uppercase">
        <time :datetime="day.date">{{ formatDay(day.date, { weekday: 'long', month: 'short', day: 'numeric' }) }}</time>
        <span class="tabular normal-case">{{ formatMoney(day.total) }}</span>
      </h3>
      <ul class="divide-y divide-slate-100 dark:divide-white/5 overflow-hidden rounded-xl bg-white dark:bg-slate-900 shadow-sm ring-1 ring-slate-200/80 dark:ring-white/10">
        <li v-for="expense in day.expenses" :key="expense.id" class="flex items-center gap-3 py-3 ps-4 pe-2">
          <span
            class="flex size-9 shrink-0 items-center justify-center rounded-lg"
            :class="expenseCategory(expense.category).chip"
            :title="t(`expenses.categories.${expense.category}`)"
          >
            <component :is="expenseCategory(expense.category).icon" class="size-4" aria-hidden="true" />
          </span>
          <div class="min-w-0 flex-1">
            <p dir="auto" class="truncate text-sm font-medium text-slate-900 dark:text-white rtl:text-right">{{ expense.title }}</p>
            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
              {{ t(`expenses.categories.${expense.category}`) }}<template v-if="expense.notes"> · <bdi>{{ expense.notes }}</bdi></template>
            </p>
          </div>
          <span class="tabular shrink-0 text-sm font-semibold text-slate-900 dark:text-white">{{ formatMoney(expense.amount) }}</span>
          <div class="flex shrink-0">
            <BaseIconButton :icon="Pencil" :label="t('expenses.edit')" @click="emit('edit', expense)" />
            <BaseIconButton :icon="Trash2" :label="t('expenses.delete')" variant="danger" @click="emit('delete', expense)" />
          </div>
        </li>
      </ul>
    </section>
  </div>
</template>
