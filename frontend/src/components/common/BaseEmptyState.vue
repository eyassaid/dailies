<script setup>
defineProps({
  icon: { type: [Object, Function], required: true },
  title: { type: String, required: true },
  description: { type: String, default: '' },
})
</script>

<template>
  <div class="rounded-xl border border-dashed border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-6 py-14 text-center">
    <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-brand-50 dark:bg-brand-500/10 text-brand-600 dark:text-brand-400">
      <component :is="icon" class="size-6" aria-hidden="true" />
    </div>
    <h3 class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ title }}</h3>
    <p v-if="description" class="mx-auto mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">{{ description }}</p>
    <div v-if="$slots.default" class="mt-6 flex justify-center gap-2">
      <slot />
    </div>
  </div>
</template>
