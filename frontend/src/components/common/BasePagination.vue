<script setup>
import { computed } from 'vue'
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'

const props = defineProps({
  meta: { type: Object, default: null },
})
const emit = defineEmits(['change'])
const { t } = useI18n()

const current = computed(() => props.meta?.current_page ?? 1)
const last = computed(() => props.meta?.last_page ?? 1)
</script>

<template>
  <nav
    v-if="meta && last > 1"
    class="mt-6 flex items-center justify-between border-t border-slate-200 dark:border-white/10 pt-4 text-sm"
    :aria-label="t('common.pagination')"
  >
    <p class="text-slate-500 dark:text-slate-400">
      <i18n-t keypath="common.showing" scope="global">
        <template #range><span class="tabular font-medium text-slate-700 dark:text-slate-200" dir="ltr">{{ meta.from }}–{{ meta.to }}</span></template>
        <template #total><span class="tabular font-medium text-slate-700 dark:text-slate-200">{{ meta.total }}</span></template>
      </i18n-t>
    </p>
    <div class="flex gap-2">
      <button
        type="button"
        class="inline-flex h-9 items-center gap-1 rounded-lg bg-white dark:bg-slate-900 px-3 font-medium text-slate-700 dark:text-slate-200 shadow-sm ring-1 ring-slate-300 dark:ring-white/15 ring-inset hover:bg-slate-50 dark:hover:bg-white/5 disabled:pointer-events-none disabled:opacity-50"
        :disabled="current <= 1"
        @click="emit('change', current - 1)"
      >
        <ChevronLeft class="size-4 rtl:-scale-x-100" aria-hidden="true" /> {{ t('common.previous') }}
      </button>
      <button
        type="button"
        class="inline-flex h-9 items-center gap-1 rounded-lg bg-white dark:bg-slate-900 px-3 font-medium text-slate-700 dark:text-slate-200 shadow-sm ring-1 ring-slate-300 dark:ring-white/15 ring-inset hover:bg-slate-50 dark:hover:bg-white/5 disabled:pointer-events-none disabled:opacity-50"
        :disabled="current >= last"
        @click="emit('change', current + 1)"
      >
        {{ t('common.next') }} <ChevronRight class="size-4 rtl:-scale-x-100" aria-hidden="true" />
      </button>
    </div>
  </nav>
</template>
