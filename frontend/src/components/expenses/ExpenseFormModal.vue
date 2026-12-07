<script setup>
import { computed } from 'vue'
import { CircleAlert } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { useExpenseStore } from '@/stores/expenses'
import { useForm } from '@/composables/useForm'
import { EXPENSE_CATEGORIES } from '@/utils/expenseCategories'
import BaseModal from '@/components/common/BaseModal.vue'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseTextarea from '@/components/common/BaseTextarea.vue'
import BaseButton from '@/components/common/BaseButton.vue'

const props = defineProps({
  expense: { type: Object, default: null }, // null = create
  defaultDate: { type: String, required: true }, // "YYYY-MM-DD" for new expenses
})
const emit = defineEmits(['close', 'saved'])

const expenseStore = useExpenseStore()
const { t } = useI18n()
const isEdit = computed(() => !!props.expense)

const form = useForm({
  title: props.expense?.title ?? '',
  amount: props.expense?.amount ?? '',
  category: props.expense?.category ?? '',
  spent_on: props.expense?.spent_on ?? props.defaultDate,
  notes: props.expense?.notes ?? '',
})
const { fields, errors, message, processing } = form

const save = (values) => {
  const payload = { ...values, notes: values.notes || null }
  return isEdit.value ? expenseStore.update(props.expense.id, payload) : expenseStore.create(payload)
}

const handleSubmit = async () => {
  try {
    const expense = await form.submit(save)
    emit('saved', expense)
  } catch {
    // 422 field errors and other messages are rendered from useForm state
  }
}
</script>

<template>
  <BaseModal
    :title="isEdit ? t('expenses.form.editTitle') : t('expenses.form.addTitle')"
    :description="t('expenses.form.description')"
    @close="emit('close')"
  >
    <form id="expense-form" class="space-y-5" novalidate @submit.prevent="handleSubmit">
      <div v-if="message" class="flex gap-2 rounded-lg bg-rose-50 dark:bg-rose-500/10 p-3 text-sm text-rose-700 dark:text-rose-300 ring-1 ring-rose-200 dark:ring-rose-400/30" role="alert">
        <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> {{ message }}
      </div>

      <BaseInput id="expense-title" v-model="fields.title" :label="t('expenses.form.title')" :placeholder="t('expenses.form.titlePlaceholder')" :error="errors.title" />
      <div class="grid gap-5 sm:grid-cols-2">
        <BaseInput
          id="expense-amount"
          v-model="fields.amount"
          type="number"
          min="0.01"
          step="0.01"
          inputmode="decimal"
          :label="t('expenses.form.amount')"
          placeholder="0.00"
          :error="errors.amount"
        />
        <BaseInput id="expense-date" v-model="fields.spent_on" type="date" :label="t('expenses.form.date')" :error="errors.spent_on" />
      </div>

      <!-- Category: one choice from a fixed set -->
      <fieldset>
        <legend class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ t('expenses.form.category') }}</legend>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3" role="radiogroup" aria-describedby="expense-category-error">
          <label
            v-for="category in EXPENSE_CATEGORIES"
            :key="category.value"
            class="flex cursor-pointer items-center gap-2 rounded-lg px-2.5 py-2 text-sm ring-1 transition-colors ring-inset has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-600"
            :class="
              fields.category === category.value
                ? 'bg-brand-50 dark:bg-brand-500/10 font-medium text-brand-800 dark:text-brand-200 ring-brand-500'
                : 'bg-white dark:bg-white/5 text-slate-700 dark:text-slate-200 ring-slate-300 dark:ring-white/15 hover:bg-slate-50 dark:hover:bg-white/10'
            "
          >
            <input v-model="fields.category" type="radio" name="expense-category" :value="category.value" class="sr-only" />
            <span class="flex size-6 shrink-0 items-center justify-center rounded-md" :class="category.chip">
              <component :is="category.icon" class="size-3.5" aria-hidden="true" />
            </span>
            <span class="truncate">{{ t(`expenses.categories.${category.value}`) }}</span>
          </label>
        </div>
        <p v-if="errors.category" id="expense-category-error" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ errors.category[0] }}</p>
      </fieldset>

      <BaseTextarea id="expense-notes" v-model="fields.notes" :label="t('expenses.form.notes')" :hint="t('common.optional')" :rows="2" :error="errors.notes" />
    </form>
    <template #footer>
      <BaseButton variant="secondary" @click="emit('close')">{{ t('common.cancel') }}</BaseButton>
      <BaseButton type="submit" form="expense-form" :loading="processing">{{ isEdit ? t('common.saveChanges') : t('expenses.form.save') }}</BaseButton>
    </template>
  </BaseModal>
</template>
