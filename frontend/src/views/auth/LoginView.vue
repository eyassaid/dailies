<script setup>
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { CircleAlert, Lock, Mail } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useForm } from '@/composables/useForm'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseButton from '@/components/common/BaseButton.vue'

const props = defineProps({
  redirect: { type: String, default: null },
})

const router = useRouter()
const { t } = useI18n()
const authStore = useAuthStore()
const form = useForm({ email: '', password: '' })
const { fields, errors, message, processing } = form

const handleSubmit = async () => {
  try {
    await form.submit(authStore.login)
    router.push(props.redirect ?? { name: 'dashboard' })
  } catch {
    // 422 field errors and other messages are rendered from useForm state
  }
}
</script>

<template>
  <div>
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ t('auth.login.title') }}</h1>
    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ t('auth.login.subtitle') }}</p>

    <form class="mt-8 space-y-5" novalidate @submit.prevent="handleSubmit">
      <div v-if="message" class="flex gap-2 rounded-lg bg-rose-50 dark:bg-rose-500/10 p-3 text-sm text-rose-700 dark:text-rose-300 ring-1 ring-rose-200 dark:ring-rose-400/30" role="alert">
        <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> {{ message }}
      </div>
      <BaseInput
        id="email"
        v-model="fields.email"
:label="t('auth.email')"
        type="email"
        dir="ltr"
        autocomplete="email"
        placeholder="you@example.com"
        :icon="Mail"
        :error="errors.email"
      />
      <BaseInput
        id="password"
        v-model="fields.password"
:label="t('auth.password')"
        type="password"
        dir="ltr"
        autocomplete="current-password"
        placeholder="••••••••"
        :icon="Lock"
        :error="errors.password"
      />
      <BaseButton type="submit" size="lg" block :loading="processing">{{ t('auth.login.submit') }}</BaseButton>
    </form>

    <p class="mt-8 text-center text-sm text-slate-500 dark:text-slate-400">
      {{ t('auth.login.newHere') }}
      <RouterLink :to="{ name: 'register' }" class="font-semibold text-brand-600 dark:text-brand-400 hover:text-brand-500 dark:hover:text-brand-300">{{ t('auth.login.createAccount') }}</RouterLink>
    </p>
  </div>
</template>
