<script setup>
import { Check } from 'lucide-vue-next'

// v-model: array of selected tag ids
const model = defineModel({ type: Array, default: () => [] })

defineProps({
  tags: { type: Array, default: () => [] },
  countKey: { type: String, default: 'diary_entries_count' }, // usage count shown on each chip
})

const isSelected = (id) => model.value.includes(id)

const toggle = (id) => {
  model.value = isSelected(id) ? model.value.filter((t) => t !== id) : [...model.value, id]
}
</script>

<template>
  <div v-if="tags.length" class="flex flex-wrap items-center gap-2">
    <button
      v-for="tag in tags"
      :key="tag.id"
      type="button"
      class="inline-flex items-center gap-1.5 rounded-full py-1 ps-3 pe-1.5 text-xs font-medium ring-1 transition-colors ring-inset"
      :class="
        isSelected(tag.id)
          ? 'bg-brand-600 text-white ring-brand-600 hover:bg-brand-500'
          : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 ring-slate-300 dark:ring-white/15 hover:bg-slate-50 dark:hover:bg-white/5 hover:ring-slate-400 dark:hover:ring-white/25'
      "
      :aria-pressed="isSelected(tag.id)"
      @click="toggle(tag.id)"
    >
      <Check v-if="isSelected(tag.id)" class="-ms-1 size-3.5" aria-hidden="true" />
      <bdi>#{{ tag.name }}</bdi>
      <span
        class="tabular rounded-full px-1.5 py-px text-[11px]"
        :class="isSelected(tag.id) ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'"
      >
        {{ tag[countKey] }}
      </span>
    </button>
  </div>
</template>
