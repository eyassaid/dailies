<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { CircleAlert, KeyRound } from 'lucide-vue-next'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseButton from '@/components/common/BaseButton.vue'

// Entering a 6-digit code sent by email (admin sign-in and the admin Users page)
const props = defineProps({
  description: { type: String, required: true },
  errors: { type: Object, default: () => ({}) }, // Laravel field errors
  message: { type: String, default: '' }, // non-field error
  processing: { type: Boolean, default: false },
  resending: { type: Boolean, default: false },
  sentAt: { type: Number, required: true }, // ms timestamp the current code was sent
  resendIn: { type: Number, default: 60 }, // seconds before another code may be requested
  cancelLabel: { type: String, default: '' }, // shows a secondary "back" action when set
})
const emit = defineEmits(['verify', 'resend', 'cancel'])
const code = defineModel({ type: String, default: '' })

const { t } = useI18n()

// Only digits, at most six (pasted codes often carry spaces)
watch(code, (value) => {
  const digits = (value ?? '').replace(/\D/g, '').slice(0, 6)
  if (digits !== value) code.value = digits
})

// Resend countdown
const now = ref(Date.now())
const timer = setInterval(() => (now.value = Date.now()), 1000)
onBeforeUnmount(() => clearInterval(timer))

const secondsLeft = computed(() => Math.max(0, Math.ceil((props.sentAt + props.resendIn * 1000 - now.value) / 1000)))
const canSubmit = computed(() => code.value.length === 6)

const handleSubmit = () => {
  if (canSubmit.value) emit('verify')
}
</script>

<template>
  <form class="space-y-5" novalidate @submit.prevent="handleSubmit">
    <p class="text-sm text-slate-600 dark:text-slate-300">{{ description }}</p>

    <div v-if="message" class="flex gap-2 rounded-lg bg-rose-50 dark:bg-rose-500/10 p-3 text-sm text-rose-700 dark:text-rose-300 ring-1 ring-rose-200 dark:ring-rose-400/30" role="alert">
      <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> {{ message }}
    </div>

    <BaseInput
      id="verification-code"
      v-model="code"
      :label="t('auth.twoFactor.code')"
      dir="ltr"
      inputmode="numeric"
      maxlength="6"
      autocomplete="one-time-code"
      placeholder="123456"
      class="tracking-[0.4em]"
      :icon="KeyRound"
      :error="errors.code"
      :hint="t('auth.twoFactor.expires')"
      autofocus
    />

    <BaseButton type="submit" size="lg" block :loading="processing" :disabled="!canSubmit">{{ t('auth.twoFactor.submit') }}</BaseButton>

    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
      <button
        type="button"
        class="font-semibold text-brand-600 dark:text-brand-400 hover:text-brand-500 dark:hover:text-brand-300 disabled:cursor-not-allowed disabled:text-slate-400 dark:disabled:text-slate-500"
        :disabled="secondsLeft > 0 || resending"
        @click="emit('resend')"
      >
        {{ secondsLeft > 0 ? t('auth.twoFactor.resendIn', { seconds: secondsLeft }) : t('auth.twoFactor.resend') }}
      </button>
      <button
        v-if="cancelLabel"
        type="button"
        class="text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200"
        @click="emit('cancel')"
      >
        {{ cancelLabel }}
      </button>
    </div>
  </form>
</template>
