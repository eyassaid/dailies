<script setup>
defineProps({
  flush: { type: Boolean, default: false }, // no inner padding (tables, lists)
  as: { type: String, default: 'div' },
})
</script>

<template>
  <component :is="as" class="rounded-xl bg-white dark:bg-slate-900 shadow-sm ring-1 ring-slate-200/80 dark:ring-white/10" :class="{ 'p-5 sm:p-6': !flush }">
    <slot />
  </component>
</template>
