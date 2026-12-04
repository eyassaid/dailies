<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

const props = defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], default: '' },
  hint: { type: String, default: '' },
  icon: { type: [Object, Function], required: true },
  tone: { type: String, default: 'brand' }, // brand | green | amber | rose
  to: { type: [String, Object], default: null },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
})

const tones = {
  brand: 'bg-brand-50 dark:bg-brand-500/10 text-brand-600 dark:text-brand-400',
  green: 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
  amber: 'bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400',
  rose: 'bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400',
}
const iconClass = computed(() => tones[props.tone] ?? tones.brand)
</script>

<template>
  <component
    :is="to ? RouterLink : 'div'"
    :to="to ?? undefined"
    class="group block rounded-xl bg-white dark:bg-slate-900 p-5 shadow-sm ring-1 ring-slate-200/80 dark:ring-white/10 transition"
    :class="{ 'hover:-translate-y-0.5 hover:shadow-md hover:ring-slate-300 dark:hover:ring-white/15': to }"
  >
    <div class="flex items-start justify-between gap-4">
      <div class="min-w-0">
        <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ label }}</p>
        <div v-if="loading" class="mt-2 h-8 w-20 animate-pulse rounded bg-slate-200 dark:bg-slate-700" />
        <p v-else-if="error" class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ error }}</p>
        <p v-else class="tabular mt-1 truncate text-3xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ value }}</p>
      </div>
      <div class="flex size-10 shrink-0 items-center justify-center rounded-lg" :class="iconClass">
        <component :is="icon" class="size-5" aria-hidden="true" />
      </div>
    </div>
    <p v-if="hint && !loading && !error" class="mt-3 text-xs text-slate-500 dark:text-slate-400">{{ hint }}</p>
  </component>
</template>
