<script setup>
import { useI18n } from 'vue-i18n'
import { TriangleAlert } from 'lucide-vue-next'
import { useConfirm } from '@/composables/useConfirm'
import BaseModal from '@/components/common/BaseModal.vue'
import BaseButton from '@/components/common/BaseButton.vue'

const { state, settle } = useConfirm()
const { t } = useI18n()
</script>

<template>
  <BaseModal v-if="state.open" :title="state.title" size="sm" @close="settle(false)">
    <div class="flex gap-4">
      <div
        v-if="state.tone === 'danger'"
        class="flex size-10 shrink-0 items-center justify-center rounded-full bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400"
      >
        <TriangleAlert class="size-5" aria-hidden="true" />
      </div>
      <p class="pt-2 text-sm text-slate-600 dark:text-slate-300">{{ state.message }}</p>
    </div>
    <template #footer>
      <BaseButton variant="secondary" @click="settle(false)">{{ t('common.cancel') }}</BaseButton>
      <BaseButton :variant="state.tone === 'danger' ? 'danger' : 'primary'" @click="settle(true)">
        {{ state.confirmText || t('common.confirm') }}
      </BaseButton>
    </template>
  </BaseModal>
</template>
