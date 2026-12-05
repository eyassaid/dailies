<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { Hourglass, RefreshCw } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toasts'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BaseEmptyState from '@/components/common/BaseEmptyState.vue'
import BaseButton from '@/components/common/BaseButton.vue'

const router = useRouter()
const authStore = useAuthStore()
const toast = useToastStore()
const { t } = useI18n()

const checking = ref(false)

const checkAgain = async () => {
  checking.value = true
  try {
    await authStore.refreshUser()
    if (authStore.hasBillAccess) {
      toast.success(t('bills.pending.approved'))
      router.replace({ name: 'bills' })
    } else {
      toast.info(t('bills.pending.stillWaiting'))
    }
  } catch (e) {
    toast.error(e.message)
  } finally {
    checking.value = false
  }
}
</script>

<template>
  <div>
    <BasePageHeader :title="t('bills.title')" :description="t('bills.description')" />
    <BaseEmptyState :icon="Hourglass" :title="t('bills.pending.title')" :description="t('bills.pending.text')">
      <BaseButton variant="secondary" :icon="RefreshCw" :loading="checking" @click="checkAgain">{{ t('bills.pending.checkAgain') }}</BaseButton>
    </BaseEmptyState>
  </div>
</template>
