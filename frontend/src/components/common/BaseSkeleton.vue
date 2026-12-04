<script setup>
import { useI18n } from 'vue-i18n'
defineProps({
  count: { type: Number, default: 3 },
  variant: { type: String, default: 'card' }, // card | row
  gridClass: { type: String, default: 'grid gap-4' },
})

const { t } = useI18n()
</script>

<template>
  <div :class="gridClass" role="status" aria-live="polite">
    <span class="sr-only">{{ t('common.loading') }}</span>
    <template v-if="variant === 'card'">
      <div v-for="n in count" :key="n" class="animate-pulse rounded-xl bg-white dark:bg-slate-900 p-5 ring-1 ring-slate-200/80 dark:ring-white/10">
        <div class="h-3 w-24 rounded bg-slate-200 dark:bg-slate-700" />
        <div class="mt-4 h-4 w-2/3 rounded bg-slate-200 dark:bg-slate-700" />
        <div class="mt-3 space-y-2">
          <div class="h-3 rounded bg-slate-100 dark:bg-slate-800" />
          <div class="h-3 w-5/6 rounded bg-slate-100 dark:bg-slate-800" />
        </div>
        <div class="mt-5 flex gap-2">
          <div class="h-5 w-14 rounded-full bg-slate-100 dark:bg-slate-800" />
          <div class="h-5 w-16 rounded-full bg-slate-100 dark:bg-slate-800" />
        </div>
      </div>
    </template>
    <template v-else>
      <div v-for="n in count" :key="n" class="flex animate-pulse items-center gap-4 px-5 py-4">
        <div class="h-4 w-1/3 rounded bg-slate-200 dark:bg-slate-700" />
        <div class="ms-auto h-3 w-16 rounded bg-slate-100 dark:bg-slate-800" />
      </div>
    </template>
  </div>
</template>
