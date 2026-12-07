<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { ChevronLeft, ChevronRight, ChartPie, Plus, ReceiptText, Wallet, X } from 'lucide-vue-next'
import { useExpenseStore } from '@/stores/expenses'
import { useToastStore } from '@/stores/toasts'
import { useConfirm } from '@/composables/useConfirm'
import { addMonths, currentMonth, formatMonth, formatMoney, today } from '@/utils/formatters'
import ExpenseList from '@/components/expenses/ExpenseList.vue'
import ExpenseFormModal from '@/components/expenses/ExpenseFormModal.vue'
import ExpenseCategoryBreakdown from '@/components/expenses/ExpenseCategoryBreakdown.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BaseIconButton from '@/components/common/BaseIconButton.vue'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'
import BaseEmptyState from '@/components/common/BaseEmptyState.vue'
import BaseStatCard from '@/components/common/BaseStatCard.vue'

const expenseStore = useExpenseStore()
const toast = useToastStore()
const { confirm } = useConfirm()
const { t } = useI18n()
const { items, summary, loading, error } = storeToRefs(expenseStore)

// Local UI state
const month = ref(currentMonth())
const category = ref(null) // breakdown row the list is filtered by
const formOpen = ref(false)
const editing = ref(null)

const isCurrentMonth = computed(() => month.value === currentMonth())
const monthLabel = computed(() => formatMonth(month.value))
// New expenses default to today, or to the first day when looking at another month
const defaultDate = computed(() => (isCurrentMonth.value ? today() : `${month.value}-01`))
const firstLoad = computed(() => loading.value && summary.value.month !== month.value)
const visible = computed(() => (category.value ? items.value.filter((e) => e.category === category.value) : items.value))
const topCategory = computed(() => summary.value.by_category[0] ?? null)

const load = () =>
  expenseStore.fetchMonth(month.value).catch(() => {
    // error is exposed through the store's `error` state and rendered below
  })

watch(month, () => {
  category.value = null
  load()
})

const openCreate = () => {
  editing.value = null
  formOpen.value = true
}

const openEdit = (expense) => {
  editing.value = expense
  formOpen.value = true
}

const onSaved = (expense) => {
  toast.success(editing.value ? t('expenses.updated') : t('expenses.saved'))
  formOpen.value = false
  // Saved into another month: follow it there, otherwise refresh this month's totals
  const savedMonth = expense.spent_on.slice(0, 7)
  if (savedMonth !== month.value) month.value = savedMonth
  else load()
}

const handleDelete = async (expense) => {
  const ok = await confirm({
    title: t('expenses.deleteTitle'),
    message: t('expenses.deleteMessage', { title: expense.title, amount: formatMoney(expense.amount) }),
    confirmText: t('expenses.delete'),
  })
  if (!ok) return
  try {
    await expenseStore.remove(expense.id)
    toast.success(t('expenses.deleted'))
    load()
  } catch (e) {
    toast.error(e.message)
  }
}

onMounted(load)
</script>

<template>
  <div>
    <BasePageHeader :title="t('expenses.title')" :description="t('expenses.description')">
      <template #actions>
        <BaseButton :icon="Plus" @click="openCreate">{{ t('expenses.add') }}</BaseButton>
      </template>
    </BasePageHeader>

    <!-- Month switcher (arrows follow the reading direction) -->
    <BaseCard flush class="mb-6 flex items-center justify-between gap-3 px-2 py-2 sm:px-3">
      <BaseIconButton :icon="ChevronLeft" class="rtl:-scale-x-100" :label="t('expenses.previousMonth')" @click="month = addMonths(month, -1)" />
      <div class="flex flex-col items-center text-center sm:flex-row sm:gap-3">
        <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ monthLabel }}</h2>
        <button
          v-if="!isCurrentMonth"
          type="button"
          class="text-sm font-medium text-brand-600 dark:text-brand-400 hover:text-brand-500 dark:hover:text-brand-300"
          @click="month = currentMonth()"
        >
          {{ t('expenses.thisMonth') }}
        </button>
      </div>
      <BaseIconButton :icon="ChevronRight" class="rtl:-scale-x-100" :label="t('expenses.nextMonth')" @click="month = addMonths(month, 1)" />
    </BaseCard>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
      <BaseStatCard :label="t('expenses.totalSpent')" :value="formatMoney(summary.total)" :icon="Wallet" tone="amber" :loading="firstLoad" />
      <BaseStatCard :label="t('expenses.expenseCount')" :value="items.length" :icon="ReceiptText" :loading="firstLoad" />
      <BaseStatCard
        :label="t('expenses.topCategory')"
        :value="topCategory ? t(`expenses.categories.${topCategory.category}`) : t('common.noValue')"
        :hint="topCategory ? formatMoney(topCategory.total) : ''"
        :icon="ChartPie"
        tone="rose"
        :loading="firstLoad"
      />
    </div>

    <BaseSkeleton v-if="firstLoad" :count="3" grid-class="grid gap-4" />
    <BaseCard v-else-if="error" class="text-sm text-rose-600 dark:text-rose-400">{{ error.message }}</BaseCard>
    <BaseEmptyState v-else-if="!items.length" :icon="Wallet" :title="t('expenses.emptyTitle', { month: monthLabel })" :description="t('expenses.emptyText')">
      <BaseButton :icon="Plus" @click="openCreate">{{ t('expenses.add') }}</BaseButton>
    </BaseEmptyState>
    <div v-else class="grid items-start gap-6 transition-opacity lg:grid-cols-5" :class="{ 'pointer-events-none opacity-50': loading }">
      <BaseCard flush class="lg:col-span-2 lg:sticky lg:top-6">
        <div class="border-b border-slate-100 dark:border-white/5 px-5 py-4">
          <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ t('expenses.byCategory') }}</h2>
          <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ t('expenses.byCategoryHint') }}</p>
        </div>
        <div class="p-3">
          <ExpenseCategoryBreakdown v-model="category" :rows="summary.by_category" :total="summary.total" />
        </div>
      </BaseCard>

      <div class="lg:col-span-3">
        <div v-if="category" class="mb-3 flex items-center justify-between gap-2 text-sm">
          <span class="text-slate-600 dark:text-slate-300">
            {{ t('expenses.showingCategory', { category: t(`expenses.categories.${category}`) }) }}
          </span>
          <button
            type="button"
            class="inline-flex items-center gap-1 font-medium text-brand-600 dark:text-brand-400 hover:text-brand-500 dark:hover:text-brand-300"
            @click="category = null"
          >
            <X class="size-3.5" aria-hidden="true" /> {{ t('expenses.showAll') }}
          </button>
        </div>
        <ExpenseList :expenses="visible" @edit="openEdit" @delete="handleDelete" />
      </div>
    </div>

    <ExpenseFormModal v-if="formOpen" :expense="editing" :default-date="defaultDate" @close="formOpen = false" @saved="onSaved" />
  </div>
</template>
