<script setup>
import { computed } from 'vue'
import { CircleAlert, TriangleAlert } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { useGoalStore } from '@/stores/goals'
import { useForm } from '@/composables/useForm'
import { today } from '@/utils/formatters'
import { frequencies } from '@/utils/periods'
import BaseModal from '@/components/common/BaseModal.vue'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseTextarea from '@/components/common/BaseTextarea.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseSegmentedControl from '@/components/common/BaseSegmentedControl.vue'

const props = defineProps({
  goal: { type: Object, default: null }, // null = create
  frequency: { type: String, default: 'daily' }, // preselected when creating
})
const emit = defineEmits(['close', 'saved'])

const goalStore = useGoalStore()
const { t } = useI18n()
const isEdit = computed(() => !!props.goal)

const form = useForm({
  title: props.goal?.title ?? '',
  frequency: props.goal?.frequency ?? props.frequency,
  unit: props.goal?.unit ?? '',
  min_target: props.goal?.min_target ?? 1,
  max_target: props.goal?.max_target ?? '', // empty = no maximum
  description: props.goal?.description ?? '',
})
const { fields, errors, message, processing } = form

const frequencyOptions = computed(() => frequencies().map(({ value, label }) => ({ value, label })))
const frequencyChanged = computed(() => isEdit.value && fields.frequency !== props.goal.frequency)

const save = (values) => {
  const payload = {
    ...values,
    unit: values.unit || null,
    max_target: values.max_target === '' || values.max_target === null ? null : values.max_target,
    description: values.description || null,
    date: today(), // so the response reports progress for the user's local day
  }
  return isEdit.value ? goalStore.update(props.goal.id, payload) : goalStore.create(payload)
}

const handleSubmit = async () => {
  try {
    const goal = await form.submit(save)
    emit('saved', goal)
  } catch {
    // 422 field errors and other messages are rendered from useForm state
  }
}
</script>

<template>
  <BaseModal
    :title="isEdit ? t('goals.form.editTitle') : t('goals.form.newTitle')"
    :description="t('goals.form.description')"
    @close="emit('close')"
  >
    <form id="goal-form" class="space-y-5" novalidate @submit.prevent="handleSubmit">
      <div v-if="message" class="flex gap-2 rounded-lg bg-rose-50 dark:bg-rose-500/10 p-3 text-sm text-rose-700 dark:text-rose-300 ring-1 ring-rose-200 dark:ring-rose-400/30" role="alert">
        <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> {{ message }}
      </div>

      <BaseInput id="goal-title" v-model="fields.title" :label="t('goals.form.goal')" :placeholder="t('goals.form.goalPlaceholder')" :error="errors.title" />

      <div>
        <span class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ t('goals.form.repeats') }}</span>
        <BaseSegmentedControl v-model="fields.frequency" :options="frequencyOptions" :label="t('goals.form.repeatsLabel')" />
        <p v-if="errors.frequency" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ errors.frequency[0] }}</p>
        <p v-else-if="frequencyChanged" class="mt-2 flex items-center gap-1.5 text-xs font-medium text-amber-700 dark:text-amber-300">
          <TriangleAlert class="size-3.5" aria-hidden="true" /> {{ t('goals.form.frequencyReset') }}
        </p>
      </div>

      <div class="grid gap-5 sm:grid-cols-3">
        <BaseInput
          id="goal-min"
          v-model="fields.min_target"
          type="number"
          min="1"
:label="t('goals.form.minimum')"
          :hint="t('goals.form.minimumHint')"
          :error="errors.min_target"
        />
        <BaseInput
          id="goal-max"
          v-model="fields.max_target"
          type="number"
          :min="fields.min_target || 1"
:label="t('goals.form.maximum')"
          :placeholder="t('goals.form.noLimit')"
          :hint="t('goals.form.maximumHint')"
          :error="errors.max_target"
        />
        <BaseInput id="goal-unit" v-model="fields.unit" :label="t('goals.form.unit')" :placeholder="t('goals.form.unitPlaceholder')" :hint="t('common.optional')" maxlength="30" :error="errors.unit" />
      </div>

      <BaseTextarea id="goal-description" v-model="fields.description" :label="t('goals.form.details')" :hint="t('common.optional')" :rows="2" :error="errors.description" />
    </form>
    <template #footer>
      <BaseButton variant="secondary" @click="emit('close')">{{ t('common.cancel') }}</BaseButton>
      <BaseButton type="submit" form="goal-form" :loading="processing">{{ isEdit ? t('common.saveChanges') : t('goals.form.create') }}</BaseButton>
    </template>
  </BaseModal>
</template>
