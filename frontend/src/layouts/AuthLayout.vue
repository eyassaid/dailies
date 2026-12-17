<script setup>
import { ListTodo, NotebookPen, Receipt, ShieldCheck, Target } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { APP_VERSION } from '@/utils/constants'
import AppLogo from '@/components/common/AppLogo.vue'
import ThemeToggle from '@/components/layout/ThemeToggle.vue'
import LanguageToggle from '@/components/layout/LanguageToggle.vue'

const { t } = useI18n()

const features = [
  { key: 'tasks', icon: ListTodo },
  { key: 'goals', icon: Target },
  { key: 'diary', icon: NotebookPen },
  { key: 'bills', icon: Receipt },
]
</script>

<template>
  <div class="min-h-screen bg-white dark:bg-slate-900 lg:grid lg:grid-cols-2">
    <div class="flex min-h-screen flex-col px-6 py-10 sm:px-12 lg:px-20">
      <div class="flex items-center justify-between gap-4">
        <RouterLink :to="{ name: 'dashboard' }"><AppLogo /></RouterLink>
        <div class="flex flex-wrap items-center justify-end gap-2">
          <LanguageToggle />
          <ThemeToggle />
        </div>
      </div>
      <div class="flex flex-1 items-center">
        <div class="mx-auto w-full max-w-sm py-12">
          <slot />
        </div>
      </div>
      <p class="text-xs text-slate-400 dark:text-slate-500">© {{ new Date().getFullYear() }} {{ t('app.name') }} · {{ t('app.version') }} <span dir="ltr">{{ APP_VERSION }}</span></p>
    </div>

    <div class="relative hidden overflow-hidden bg-gradient-to-br from-brand-600 via-brand-700 to-violet-800 dark:from-brand-800 dark:via-brand-900 dark:to-violet-950 lg:flex lg:flex-col lg:justify-center lg:px-16 xl:px-24">
      <!-- decorative glows -->
      <div class="absolute -end-24 -top-24 size-96 rounded-full bg-white/10 blur-3xl" aria-hidden="true" />
      <div class="absolute -start-16 -bottom-32 size-96 rounded-full bg-violet-400/20 blur-3xl" aria-hidden="true" />

      <div class="relative max-w-md">
        <h2 class="text-3xl font-semibold tracking-tight text-white xl:text-4xl">{{ t('auth.tagline') }}</h2>
        <p class="mt-4 text-base text-brand-100">{{ t('auth.subtitle') }}</p>

        <ul class="mt-10 space-y-6">
          <li v-for="feature in features" :key="feature.key" class="flex gap-4">
            <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-white/10 ring-1 ring-white/20">
              <component :is="feature.icon" class="size-5 text-white" aria-hidden="true" />
            </div>
            <div>
              <p class="font-medium text-white">{{ t(`auth.features.${feature.key}.title`) }}</p>
              <p class="mt-0.5 text-sm text-brand-100">{{ t(`auth.features.${feature.key}.text`) }}</p>
            </div>
          </li>
        </ul>

        <p class="mt-12 inline-flex items-center gap-2 text-sm text-brand-100">
          <ShieldCheck class="size-4" aria-hidden="true" /> {{ t('auth.private') }}
        </p>
      </div>
    </div>
  </div>
</template>
