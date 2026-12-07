<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { CalendarDays, Plus } from 'lucide-vue-next'
import { useTaskStore } from '@/stores/tasks'
import { useForm } from '@/composables/useForm'
import BaseButton from '@/components/common/BaseButton.vue'

const props = defineProps({
  date: { type: String, required: true }, // the user's local today
})
const emit = defineEmits(['created'])

const taskStore = useTaskStore()
const { t } = useI18n()
const form = useForm({ title: '', due_date: props.date })
const { fields, errors, message, processing } = form

const titleInput = ref(null)

const handleSubmit = async () => {
  if (!fields.title.trim() || !fields.due_date) return
  try {
    const task = await form.submit((values) =>
      taskStore.create({ ...values, title: values.title.trim(), date: props.date }),
    )
    // Keep the chosen due date so several tasks can be added in a row
    fields.title = ''
    titleInput.value?.focus()
    emit('created', task)
  } catch {
    // 422 field errors and other messages are rendered from useForm state
  }
}
</script>

<template>
  <form class="rounded-xl bg-white dark:bg-slate-900 p-4 shadow-sm ring-1 ring-slate-200/80 dark:ring-white/10 sm:p-5" novalidate @submit.prevent="handleSubmit">
    <label for="task-title" class="sr-only">{{ t('tasks.newTask') }}</label>
    <div class="flex items-center gap-3">
      <span class="flex size-6 shrink-0 items-center justify-center rounded-full border-2 border-dashed border-slate-300 dark:border-white/15 text-slate-400 dark:text-slate-500">
        <Plus class="size-3.5" aria-hidden="true" />
      </span>
      <input
        id="task-title"
        ref="titleInput"
        v-model="fields.title"
        type="text"
        maxlength="255"
        autocomplete="off"
        dir="auto"
        :placeholder="t('tasks.addPlaceholder')"
        class="min-w-0 flex-1 border-0 bg-transparent py-1 text-base text-slate-900 dark:text-white placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:outline-none"
        :aria-invalid="!!errors.title"
      />
    </div>


    <p v-if="errors.title || errors.due_date || message" class="mt-2 ps-9 text-xs font-medium text-rose-600 dark:text-rose-400">
      {{ errors.title?.[0] || errors.due_date?.[0] || message }}
    </p>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 dark:border-white/5 pt-4">
      <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
        <CalendarDays class="size-4 text-slate-400 dark:text-slate-500" aria-hidden="true" />
        <span>{{ t('tasks.dueDate') }}</span>
        <input
          v-model="fields.due_date"
          type="date"
          required
          :min="date"
          :aria-invalid="!!errors.due_date"
          class="h-9 rounded-lg border-0 bg-white dark:bg-white/5 px-2.5 text-sm text-slate-900 dark:text-white shadow-sm ring-1 ring-inset ring-slate-300 dark:ring-white/15 focus:ring-2 focus:ring-inset focus:ring-brand-600 focus:outline-none"
        />
      </label>
      <BaseButton type="submit" :icon="Plus" :loading="processing" :disabled="!fields.title.trim() || !fields.due_date">{{ t('tasks.add') }}</BaseButton>
    </div>
  </form>
</template>
