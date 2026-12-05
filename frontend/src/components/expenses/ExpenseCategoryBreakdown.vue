<script setup>
import { computed } from 'vue'
import { Check } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { formatMoney, ltr } from '@/utils/formatters'
import { expenseCategory } from '@/utils/expenseCategories'

const props = defineProps({
  rows: { type: Array, required: true }, // [{ category, total, count }], largest first
  total: { type: [String, Number], required: true },
})
// v-model: the selected category (null = all); clicking a row filters the list below
const selected = defineModel({ type: String, default: null })

const { t } = useI18n()

const items = computed(() => {
  const total = Number(props.total) || 0
  return props.rows.map((row) => ({
    ...row,
    ...expenseCategory(row.category),
    percent: total ? Math.round((Number(row.total) / total) * 100) : 0,
  }))
})

const toggle = (category) => {
  selected.value = selected.value === category ? null : category
}
</script>

<template>
  <ul class="space-y-1">
    <li v-for="item in items" :key="item.category">
      <button
        type="button"
        class="w-full rounded-lg px-2 py-2 text-start transition-colors"
        :class="selected === item.category ? 'bg-brand-50 dark:bg-brand-500/10' : 'hover:bg-slate-50 dark:hover:bg-white/5'"
        :aria-pressed="selected === item.category"
        @click="toggle(item.category)"
      >
        <span class="flex items-center gap-2.5">
          <span class="flex size-7 shrink-0 items-center justify-center rounded-md" :class="item.chip">
            <Check v-if="selected === item.category" class="size-4" aria-hidden="true" />
            <component :is="item.icon" v-else class="size-4" aria-hidden="true" />
          </span>
          <span class="min-w-0 flex-1">
            <span class="flex items-baseline justify-between gap-2 text-sm">
              <span class="truncate font-medium text-slate-800 dark:text-slate-100">{{ t(`expenses.categories.${item.category}`) }}</span>
              <span class="tabular shrink-0 font-semibold text-slate-900 dark:text-white">{{ formatMoney(item.total) }}</span>
            </span>
            <span class="mt-1.5 flex items-center gap-2">
              <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                <span class="block h-full rounded-full" :class="item.bar" :style="{ width: `${Math.max(item.percent, 2)}%` }" />
              </span>
              <span class="tabular w-20 shrink-0 text-end text-xs text-slate-500 dark:text-slate-400">
                {{ ltr(`${item.percent}%`) }} · {{ t('expenses.count', item.count) }}
              </span>
            </span>
          </span>
        </span>
      </button>
    </li>
  </ul>
</template>
