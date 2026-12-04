<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

const props = defineProps({
  icon: { type: [Object, Function], required: true },
  label: { type: String, required: true }, // accessible name + tooltip
  variant: { type: String, default: 'default' }, // default | danger
  to: { type: [String, Object], default: null },
  flip: { type: Boolean, default: false }, // mirror directional icons (arrows) in RTL
})

const classes = computed(() => [
  'inline-flex size-8 items-center justify-center rounded-lg text-slate-400 dark:text-slate-500 transition-colors',
  props.variant === 'danger' ? 'hover:bg-rose-50 dark:hover:bg-rose-500/10 hover:text-rose-600 dark:hover:text-rose-400' : 'hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200',
])
</script>

<template>
  <RouterLink v-if="to" :to="to" :class="classes" :aria-label="label" :title="label">
    <component :is="icon" class="size-4" :class="{ 'rtl:-scale-x-100': flip }" aria-hidden="true" />
  </RouterLink>
  <button v-else type="button" :class="classes" :aria-label="label" :title="label">
    <component :is="icon" class="size-4" :class="{ 'rtl:-scale-x-100': flip }" aria-hidden="true" />
  </button>
</template>
