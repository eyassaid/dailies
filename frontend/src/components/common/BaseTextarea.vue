<script setup>
import { computed } from 'vue'

defineOptions({ inheritAttrs: false })

const model = defineModel({ type: String, default: '' })

const props = defineProps({
  id: { type: String, required: true },
  label: { type: String, required: true },
  rows: { type: Number, default: 4 },
  error: { type: Array, default: null },
  hint: { type: String, default: '' },
})

const describedBy = computed(() => (props.error || props.hint ? `${props.id}-description` : undefined))
</script>

<template>
  <div>
    <label :for="id" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ label }}</label>
    <textarea
      :id="id"
      v-model="model"
      v-bind="$attrs"
      :rows="rows"
      dir="auto"
      :aria-invalid="!!error"
      :aria-describedby="describedBy"
      class="block w-full rounded-lg border-0 bg-white dark:bg-white/5 px-3 py-2.5 text-sm leading-6 text-slate-900 dark:text-white shadow-sm ring-1 ring-inset transition-shadow placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:ring-2 focus:outline-none focus:ring-inset"
      :class="error ? 'ring-rose-300 dark:ring-rose-400/50 focus:ring-rose-500' : 'ring-slate-300 dark:ring-white/15 focus:ring-brand-600'"
    />
    <p v-if="error" :id="describedBy" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ error[0] }}</p>
    <p v-else-if="hint" :id="describedBy" class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">{{ hint }}</p>
  </div>
</template>
