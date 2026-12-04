<script setup>
import { useI18n } from 'vue-i18n'
import { NotebookPen } from 'lucide-vue-next'

defineProps({
  inverted: { type: Boolean, default: false }, // light text for dark backgrounds
})

const { t } = useI18n()
</script>

<template>
  <span class="inline-flex items-center gap-2.5">
    <span
      class="flex size-8 items-center justify-center rounded-lg bg-gradient-to-br from-brand-500 to-violet-600 text-white shadow-sm shadow-brand-600/30"
    >
      <NotebookPen class="size-4" aria-hidden="true" />
    </span>
    <span class="text-base font-semibold tracking-tight" :class="inverted ? 'text-white' : 'text-slate-900 dark:text-white'">{{ t('app.name') }}</span>
  </span>
</template>
