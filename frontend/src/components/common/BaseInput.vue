<script setup>
import { computed } from 'vue'

// Extra attributes (min, max, step, placeholder…) go to the <input>, not the wrapper
defineOptions({ inheritAttrs: false })

const model = defineModel({ type: [String, Number], default: '' })

const props = defineProps({
  id: { type: String, required: true },
  label: { type: String, required: true },
  type: { type: String, default: 'text' },
  error: { type: Array, default: null },
  hint: { type: String, default: '' },
  autocomplete: { type: String, default: 'off' },
  icon: { type: [Object, Function], default: null }, // leading icon
  hideLabel: { type: Boolean, default: false }, // keeps the label for screen readers only
  dir: { type: String, default: null }, // force a direction for the whole field (e.g. 'ltr' for emails)
})

// Free text follows what is typed (English in the Arabic UI and vice versa); fields with a
// leading icon keep the page direction so the icon and its padding stay on the same side.
const inputDir = computed(() => (!props.dir && !props.icon && ['text', 'search'].includes(props.type) ? 'auto' : undefined))

const describedBy = computed(() => (props.error || props.hint ? `${props.id}-description` : undefined))
</script>

<template>
  <div>
    <label :for="id" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200" :class="{ 'sr-only': hideLabel }">
      {{ label }}
    </label>
    <div class="relative" :dir="dir ?? undefined">
      <component
        :is="icon"
        v-if="icon"
        class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-slate-400 dark:text-slate-500"
        aria-hidden="true"
      />
      <input
        :id="id"
        v-model="model"
        v-bind="$attrs"
        :type="type"
        :autocomplete="autocomplete"
        :aria-invalid="!!error"
        :aria-describedby="describedBy"
        class="block h-10 w-full rounded-lg border-0 bg-white dark:bg-white/5 px-3 text-sm text-slate-900 dark:text-white shadow-sm ring-1 ring-inset transition-shadow placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:ring-2 focus:outline-none focus:ring-inset"
        :dir="inputDir"
        :class="[icon ? 'ps-9' : '', error ? 'ring-rose-300 dark:ring-rose-400/50 focus:ring-rose-500' : 'ring-slate-300 dark:ring-white/15 focus:ring-brand-600']"
      />
    </div>
    <p v-if="error" :id="describedBy" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ error[0] }}</p>
    <p v-else-if="hint" :id="describedBy" class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">{{ hint }}</p>
  </div>
</template>
