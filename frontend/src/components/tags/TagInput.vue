<script setup>
import { computed, ref } from 'vue'
import { Hash, Plus, X } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'

// v-model: array of tag names. Pick existing tags or type new ones (Enter / comma to add).
const model = defineModel({ type: Array, default: () => [] })

const props = defineProps({
  id: { type: String, required: true },
  label: { type: String, default: '' }, // defaults to the translated "Tags"
  suggestions: { type: Array, default: () => [] }, // existing tag names
  error: { type: Array, default: null },
})

const { t } = useI18n()

// State
const query = ref('')
const open = ref(false)
const highlighted = ref(0)
const listboxId = `${props.id}-listbox`

// Same rule as the backend: lower-case, single spaces
const normalize = (value) => value.trim().replace(/\s+/g, ' ').toLowerCase()

const normalizedQuery = computed(() => normalize(query.value))

const options = computed(() => {
  const q = normalizedQuery.value
  const existing = props.suggestions
    .filter((name) => !model.value.includes(name) && (!q || name.includes(q)))
    .slice(0, 8)
    .map((name) => ({ name, isNew: false }))

  const canCreate = q && !props.suggestions.includes(q) && !model.value.includes(q)
  return canCreate ? [...existing, { name: q, isNew: true }] : existing
})

const showOptions = computed(() => open.value && options.value.length > 0)

// Methods
const add = (name) => {
  const tag = normalize(name)
  if (tag && !model.value.includes(tag)) model.value = [...model.value, tag]
  query.value = ''
  highlighted.value = 0
  open.value = false // don't leave the list covering the form; typing or ↓ reopens it
}

const remove = (name) => {
  model.value = model.value.filter((t) => t !== name)
}

const onKeydown = (event) => {
  switch (event.key) {
    case 'Enter':
      event.preventDefault()
      if (showOptions.value) add(options.value[highlighted.value].name)
      else if (normalizedQuery.value) add(normalizedQuery.value)
      break
    case ',':
      event.preventDefault()
      if (normalizedQuery.value) add(normalizedQuery.value)
      break
    case 'Backspace':
      if (!query.value && model.value.length) remove(model.value[model.value.length - 1])
      break
    case 'ArrowDown':
      event.preventDefault()
      open.value = true
      highlighted.value = Math.min(highlighted.value + 1, options.value.length - 1)
      break
    case 'ArrowUp':
      event.preventDefault()
      highlighted.value = Math.max(highlighted.value - 1, 0)
      break
    case 'Escape':
      open.value = false
      break
  }
}

const onInput = () => {
  open.value = true
  highlighted.value = 0
}
</script>

<template>
  <div class="relative">
    <label :for="id" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ label || t('tagInput.label') }}</label>
    <div
      class="flex min-h-10 flex-wrap items-center gap-1.5 rounded-lg bg-white dark:bg-white/5 px-2 py-1.5 shadow-sm ring-1 transition-shadow ring-inset focus-within:ring-2"
      :class="error ? 'ring-rose-300 dark:ring-rose-400/50 focus-within:ring-rose-500' : 'ring-slate-300 dark:ring-white/15 focus-within:ring-brand-600'"
    >
      <span
        v-for="tag in model"
        :key="tag"
        class="inline-flex items-center gap-1 rounded-md bg-brand-50 dark:bg-brand-500/10 py-0.5 ps-2 pe-1 text-xs font-medium text-brand-700 dark:text-brand-300 ring-1 ring-brand-200 dark:ring-brand-400/30 ring-inset"
      >
        <bdi>#{{ tag }}</bdi>
        <button
          type="button"
          class="rounded p-0.5 text-brand-400 hover:bg-brand-100 dark:hover:bg-brand-500/20 hover:text-brand-700 dark:hover:text-brand-300"
          :aria-label="t('tagInput.remove', { name: tag })"
          @click="remove(tag)"
        >
          <X class="size-3" aria-hidden="true" />
        </button>
      </span>
      <input
        :id="id"
        v-model="query"
        type="text"
        role="combobox"
        autocomplete="off"
        maxlength="50"
        dir="auto"
        :aria-expanded="showOptions"
        :aria-controls="listboxId"
        :aria-activedescendant="showOptions ? `${listboxId}-${highlighted}` : undefined"
        class="min-w-40 flex-1 border-0 bg-transparent px-1 py-0.5 text-sm text-slate-900 dark:text-white placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:outline-none"
        :placeholder="model.length ? t('tagInput.placeholderMore') : t('tagInput.placeholder')"
        @input="onInput"
        @focus="open = true"
        @blur="open = false"
        @keydown="onKeydown"
      />
    </div>

    <ul
      v-if="showOptions"
      :id="listboxId"
      role="listbox"
      class="animate-fade-in absolute z-20 mt-1.5 max-h-64 w-full overflow-auto rounded-lg bg-white dark:bg-slate-900 p-1 text-sm shadow-lg ring-1 ring-slate-900/10 dark:ring-white/10"
    >
      <!-- mousedown.prevent keeps focus in the input so blur doesn't close the list first -->
      <li
        v-for="(option, index) in options"
        :id="`${listboxId}-${index}`"
        :key="option.name"
        role="option"
        :aria-selected="index === highlighted"
        class="flex cursor-pointer items-center gap-2 rounded-md px-2.5 py-2"
        :class="index === highlighted ? 'bg-brand-50 dark:bg-brand-500/10 text-brand-800 dark:text-brand-200' : 'text-slate-700 dark:text-slate-200'"
        @mousedown.prevent="add(option.name)"
        @mouseenter="highlighted = index"
      >
        <template v-if="option.isNew">
          <Plus class="size-4 text-brand-600 dark:text-brand-400" aria-hidden="true" />
          <i18n-t keypath="tagInput.create" tag="span" scope="global">
            <template #name><strong class="font-semibold"><bdi>#{{ option.name }}</bdi></strong></template>
          </i18n-t>
        </template>
        <template v-else>
          <Hash class="size-4 text-slate-400 dark:text-slate-500" aria-hidden="true" />
          <bdi>{{ option.name }}</bdi>
        </template>
      </li>
    </ul>

    <p v-if="error" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ error[0] }}</p>
    <p v-else class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
      <i18n-t keypath="tagInput.hint" scope="global">
        <template #key>
          <kbd class="rounded border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/5 px-1 font-sans text-[11px]">{{ t('tagInput.enter') }}</kbd>
        </template>
      </i18n-t>
    </p>
  </div>
</template>
