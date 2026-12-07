<script setup>
import { CircleAlert } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { useTaskStore } from '@/stores/tasks'
import { useForm } from '@/composables/useForm'
import BaseModal from '@/components/common/BaseModal.vue'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseButton from '@/components/common/BaseButton.vue'

const props = defineProps({
  task: { type: Object, required: true },
  date: { type: String, required: true }, // the user's local today
})
const emit = defineEmits(['close', 'saved'])

const taskStore = useTaskStore()
const { t } = useI18n()
const form = useForm({
  title: props.task.title,
  due_date: props.task.due_date < props.date ? props.date : props.task.due_date,
})
const { fields, errors, message, processing } = form

const handleSubmit = async () => {
  try {
    const task = await form.submit((values) =>
      taskStore.update(props.task.id, { ...values, date: props.date }),
    )
    emit('saved', task)
  } catch {
    // 422 field errors and other messages are rendered from useForm state
  }
}
</script>

<template>
  <BaseModal :title="t('tasks.form.title')" @close="emit('close')">
    <form id="task-form" class="space-y-5" novalidate @submit.prevent="handleSubmit">
      <div v-if="message" class="flex gap-2 rounded-lg bg-rose-50 dark:bg-rose-500/10 p-3 text-sm text-rose-700 dark:text-rose-300 ring-1 ring-rose-200 dark:ring-rose-400/30" role="alert">
        <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> {{ message }}
      </div>
      <BaseInput id="task-edit-title" v-model="fields.title" :label="t('tasks.form.task')" maxlength="255" :error="errors.title" />
      <BaseInput id="task-edit-due-date" v-model="fields.due_date" type="date" :label="t('tasks.dueDate')" :min="date" required :error="errors.due_date" />
    </form>
    <template #footer>
      <BaseButton variant="secondary" @click="emit('close')">{{ t('common.cancel') }}</BaseButton>
      <BaseButton type="submit" form="task-form" :loading="processing">{{ t('common.saveChanges') }}</BaseButton>
    </template>
  </BaseModal>
</template>
