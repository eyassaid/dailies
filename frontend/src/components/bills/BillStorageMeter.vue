<script setup>
import { computed } from 'vue'
import { HardDrive } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { formatBytes } from '@/utils/formatters'

const props = defineProps({
  storage: { type: Object, default: null }, // { used, quota } in bytes
  loading: { type: Boolean, default: false },
})
const emit = defineEmits(['manage'])
const { t } = useI18n()

const percent = computed(() => {
  if (!props.storage?.quota) return 0
  return Math.min(100, Math.round((props.storage.used / props.storage.quota) * 100))
})
const isFull = computed(() => !!props.storage && props.storage.used >= props.storage.quota)
const nearlyFull = computed(() => percent.value >= 80)

const barClass = computed(() => (isFull.value ? 'bg-rose-500' : nearlyFull.value ? 'bg-amber-500' : 'bg-brand-500'))
</script>

<template>
  <div class="rounded-xl bg-white dark:bg-slate-900 p-5 shadow-sm ring-1 ring-slate-200/80 dark:ring-white/10">
    <div class="flex items-start justify-between gap-4">
      <div class="min-w-0">
        <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ t('bills.storage.label') }}</p>
        <div v-if="loading || !storage" class="mt-2 h-8 w-24 animate-pulse rounded bg-slate-200 dark:bg-slate-700" />
        <p v-else class="tabular mt-1 truncate text-3xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ percent }}%</p>
      </div>
      <div
        class="flex size-10 shrink-0 items-center justify-center rounded-lg"
        :class="isFull ? 'bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400' : 'bg-brand-50 dark:bg-brand-500/10 text-brand-600 dark:text-brand-400'"
      >
        <HardDrive class="size-5" aria-hidden="true" />
      </div>
    </div>
    <template v-if="storage && !loading">
      <div
        class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
        role="progressbar"
        :aria-valuenow="percent"
        aria-valuemin="0"
        aria-valuemax="100"
        :aria-label="t('bills.storage.label')"
      >
        <div class="h-full rounded-full transition-all" :class="barClass" :style="{ width: `${percent}%` }" />
      </div>
      <div class="mt-2 flex items-center justify-between gap-2 text-xs">
        <span class="text-slate-500 dark:text-slate-400">{{ t('bills.storage.usedOf', { used: formatBytes(storage.used), quota: formatBytes(storage.quota) }) }}</span>
        <button
          v-if="nearlyFull"
          type="button"
          class="font-semibold text-brand-600 dark:text-brand-400 hover:text-brand-500 dark:hover:text-brand-300"
          @click="emit('manage')"
        >
          {{ t('bills.storage.freeUp') }}
        </button>
      </div>
    </template>
  </div>
</template>
