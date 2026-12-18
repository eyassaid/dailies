<script setup>
import { ref } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { CircleAlert, Mail, ShieldCheck } from 'lucide-vue-next'
import { useAdminVerificationStore } from '@/stores/adminVerification'
import { useToastStore } from '@/stores/toasts'
import { useForm } from '@/composables/useForm'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import VerificationCodeForm from '@/components/auth/VerificationCodeForm.vue'

// Lock screen for the admin Users page. Nothing is emailed until the admin presses "Send code",
// so opening the page by accident costs nothing.
const verification = useAdminVerificationStore()
const { codeSentAt, resendIn } = storeToRefs(verification)
const toast = useToastStore()
const { t } = useI18n()

const form = useForm({ code: '' })
const sending = ref(false)
const sendError = ref('')

const sendCode = async () => {
  sending.value = true
  sendError.value = ''
  form.errors.value = {}
  form.message.value = ''
  try {
    const firstCode = !codeSentAt.value
    await verification.sendCode()
    form.reset()
    if (!firstCode) toast.success(t('auth.twoFactor.resent'))
  } catch (e) {
    const text = e.errors?.code?.[0] ?? e.message
    if (codeSentAt.value) form.message.value = text
    else sendError.value = text
  } finally {
    sending.value = false
  }
}

const verify = async () => {
  try {
    await form.submit(verification.verify)
    toast.success(t('admin.verification.unlocked'))
  } catch {
    // rendered from form state
  }
}
</script>

<template>
  <BaseCard class="mx-auto max-w-md">
    <div class="flex flex-col items-center text-center">
      <span class="flex size-12 items-center justify-center rounded-full bg-brand-50 dark:bg-brand-500/10 text-brand-600 dark:text-brand-400">
        <ShieldCheck class="size-6" aria-hidden="true" />
      </span>
      <h2 class="mt-4 text-lg font-semibold text-slate-900 dark:text-white">{{ t('admin.verification.title') }}</h2>
    </div>

    <VerificationCodeForm
      v-if="codeSentAt"
      v-model="form.fields.code"
      class="mt-4"
      :description="t('admin.verification.sent')"
      :errors="form.errors.value"
      :message="form.message.value"
      :processing="form.processing.value"
      :resending="sending"
      :sent-at="codeSentAt"
      :resend-in="resendIn"
      @verify="verify"
      @resend="sendCode"
    />

    <div v-else class="mt-2 space-y-5 text-center">
      <p class="text-sm text-slate-600 dark:text-slate-300">{{ t('admin.verification.text') }}</p>
      <div v-if="sendError" class="flex gap-2 rounded-lg bg-rose-50 dark:bg-rose-500/10 p-3 text-start text-sm text-rose-700 dark:text-rose-300 ring-1 ring-rose-200 dark:ring-rose-400/30" role="alert">
        <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> {{ sendError }}
      </div>
      <BaseButton size="lg" block :icon="Mail" :loading="sending" @click="sendCode">{{ t('admin.verification.send') }}</BaseButton>
    </div>
  </BaseCard>
</template>
