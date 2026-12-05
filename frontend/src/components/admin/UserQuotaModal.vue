<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useAdminUserStore } from '@/stores/adminUsers'
import { useForm } from '@/composables/useForm'
import { formatBytes } from '@/utils/formatters'
import BaseModal from '@/components/common/BaseModal.vue'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseButton from '@/components/common/BaseButton.vue'

const props = defineProps({
  user: { type: Object, required: true },
})
const emit = defineEmits(['close', 'saved'])

const MB = 1024 * 1024
const PRESETS = [50, 100, 250, 500, 1024]

const adminUserStore = useAdminUserStore()
const { t } = useI18n()

const form = useForm({ storage_quota_mb: Math.round(props.user.storage_quota / MB) })
const { fields, errors, message, processing } = form

const belowUsage = computed(() => Number(fields.storage_quota_mb) * MB < props.user.storage_used)

const handleSubmit = async () => {
  try {
    const user = await form.submit((values) => adminUserStore.setQuota(props.user.id, Number(values.storage_quota_mb)))
    emit('saved', user)
  } catch {
    // field errors and messages are rendered from useForm state
  }
}
</script>

<template>
  <BaseModal
    :title="t('admin.users.quotaTitle', { name: user.name })"
    :description="t('admin.users.quotaDescription', { used: formatBytes(user.storage_used), quota: formatBytes(user.storage_quota) })"
    size="sm"
    @close="emit('close')"
  >
    <form id="quota-form" class="space-y-4" novalidate @submit.prevent="handleSubmit">
      <p v-if="message" class="text-sm text-rose-600 dark:text-rose-400" role="alert">{{ message }}</p>
      <BaseInput
        id="quota-mb"
        v-model="fields.storage_quota_mb"
        type="number"
        min="1"
        max="102400"
        step="1"
        :label="t('admin.users.quotaLabel')"
        :hint="belowUsage ? t('admin.users.quotaBelowUsage') : ''"
        :error="errors.storage_quota_mb"
      />
      <div class="flex flex-wrap gap-2">
        <button
          v-for="preset in PRESETS"
          :key="preset"
          type="button"
          class="rounded-full px-3 py-1 text-xs font-medium ring-1 ring-inset transition-colors"
          :class="Number(fields.storage_quota_mb) === preset ? 'bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300 ring-brand-300 dark:ring-brand-400/40' : 'text-slate-600 dark:text-slate-300 ring-slate-300 dark:ring-white/15 hover:bg-slate-50 dark:hover:bg-white/5'"
          @click="fields.storage_quota_mb = preset"
        >
          {{ formatBytes(preset * MB) }}
        </button>
      </div>
    </form>
    <template #footer>
      <BaseButton variant="secondary" @click="emit('close')">{{ t('common.cancel') }}</BaseButton>
      <BaseButton type="submit" form="quota-form" :loading="processing">{{ t('common.saveChanges') }}</BaseButton>
    </template>
  </BaseModal>
</template>
