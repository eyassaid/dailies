<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { LoaderCircle } from 'lucide-vue-next'

const props = defineProps({
  type: { type: String, default: 'button' },
  variant: { type: String, default: 'primary' }, // primary | secondary | ghost | danger
  size: { type: String, default: 'md' }, // sm | md | lg
  loading: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  block: { type: Boolean, default: false },
  to: { type: [String, Object], default: null }, // renders a RouterLink styled as a button
  icon: { type: [Object, Function], default: null },
  flipIcon: { type: Boolean, default: false }, // mirror directional icons (arrows) in RTL
})

const variants = {
  primary: 'bg-brand-600 text-white shadow-sm hover:bg-brand-500 active:bg-brand-700',
  secondary: 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 shadow-sm ring-1 ring-inset ring-slate-300 dark:ring-white/15 hover:bg-slate-50 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white',
  ghost: 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white',
  danger: 'bg-rose-600 text-white shadow-sm hover:bg-rose-500 active:bg-rose-700',
}

const sizes = {
  sm: 'h-8 gap-1.5 px-3 text-xs',
  md: 'h-10 gap-2 px-4 text-sm',
  lg: 'h-11 gap-2 px-5 text-sm',
}

const iconClass = computed(() => ['size-4', { 'rtl:-scale-x-100': props.flipIcon }])

const classes = computed(() => [
  'inline-flex shrink-0 items-center justify-center rounded-lg font-semibold whitespace-nowrap transition-colors disabled:pointer-events-none disabled:opacity-60',
  variants[props.variant] ?? variants.primary,
  sizes[props.size] ?? sizes.md,
  { 'w-full': props.block },
])
</script>

<template>
  <RouterLink v-if="to" :to="to" :class="classes">
    <component :is="icon" v-if="icon" :class="iconClass" aria-hidden="true" />
    <slot />
  </RouterLink>
  <button v-else :type="type" :disabled="disabled || loading" :aria-busy="loading" :class="classes">
    <LoaderCircle v-if="loading" class="size-4 animate-spin" aria-hidden="true" />
    <component :is="icon" v-else-if="icon" :class="iconClass" aria-hidden="true" />
    <slot />
  </button>
</template>
