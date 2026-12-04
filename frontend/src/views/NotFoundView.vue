<script setup>
import { ArrowLeft } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/common/BaseButton.vue'

const { t } = useI18n()
</script>

<template>
  <div class="text-center">
    <p class="text-sm font-semibold text-brand-600 dark:text-brand-400">404</p>
    <h1 class="mt-3 text-3xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ t('notFound.title') }}</h1>
    <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">{{ t('notFound.text') }}</p>
    <BaseButton class="mt-8" :to="{ name: 'dashboard' }" :icon="ArrowLeft" flip-icon>{{ t('notFound.back') }}</BaseButton>
  </div>
</template>
