<script setup>
// v-model: the selected option value
const model = defineModel({ type: [String, Number], required: true })

defineProps({
  options: { type: Array, required: true }, // [{ value, label, icon? }]
  label: { type: String, required: true }, // accessible name for the group
  iconOnly: { type: Boolean, default: false },
})
</script>

<template>
  <div class="inline-flex rounded-lg bg-slate-100 dark:bg-slate-800 p-1" role="tablist" :aria-label="label">
    <button
      v-for="option in options"
      :key="option.value"
      type="button"
      role="tab"
      :aria-selected="model === option.value"
      :aria-label="iconOnly ? option.label : undefined"
      :title="iconOnly ? option.label : undefined"
      class="inline-flex h-8 items-center gap-1.5 rounded-md text-sm font-medium transition-all"
      :class="[
        iconOnly ? 'px-2.5' : 'px-3.5',
        model === option.value ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm ring-1 ring-slate-200 dark:ring-white/10' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100',
      ]"
      @click="model = option.value"
    >
      <component :is="option.icon" v-if="option.icon" class="size-4" aria-hidden="true" />
      <span v-if="!iconOnly">{{ option.label }}</span>
    </button>
  </div>
</template>
