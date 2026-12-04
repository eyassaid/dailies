<script setup>
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { Plus } from 'lucide-vue-next'
import { useTaskStore } from '@/stores/tasks'
import { useForm } from '@/composables/useForm'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseSegmentedControl from '@/components/common/BaseSegmentedControl.vue'

const props = defineProps({
  date: { type: String, required: true }, // the user's local today
})
const emit = defineEmits(['created'])

const taskStore = useTaskStore()
const { t } = useI18n()
const form = useForm({ title: '', due: 'today' })
const { fields, errors, message, processing } = form

const titleInput = ref(null)

const dueOptions = computed(() => [
  { value: 'today', label: t('tasks.today') },
  { value: 'tomorrow', label: t('tasks.tomorrow') },
])

const handleSubmit = async () => {
  if (!fields.title.trim()) return
  try {
    const task = await form.submit((values) =>
      taskStore.create({ ...values, title: values.title.trim(), date: props.date }),
    )
    // Keep the chosen day so several tasks can be added in a row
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


    <p v-if="errors.title || errors.due || message" class="mt-2 ps-9 text-xs font-medium text-rose-600 dark:text-rose-400">
      {{ errors.title?.[0] || errors.due?.[0] || message }}
    </p>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 dark:border-white/5 pt-4">
      <div class="flex items-center gap-3">
        <BaseSegmentedControl v-model="fields.due" :options="dueOptions" :label="t('tasks.when')" />
      </div>
      <BaseButton type="submit" :icon="Plus" :loading="processing" :disabled="!fields.title.trim()">{{ t('tasks.add') }}</BaseButton>
    </div>
  </form>
</template>
