<script setup>
import { computed } from 'vue'

// Renders `text` with every case-insensitive occurrence of `query` wrapped in <mark>.
// Mirrors the backend search, which matches the whole phrase as a substring.
const props = defineProps({
  text: { type: String, default: '' },
  query: { type: String, default: '' },
  // When > 0 and the first match sits further in than this many characters,
  // the text is cut to start shortly before the match (so clamped previews still show it).
  excerpt: { type: Number, default: 0 },
})

const escapeRegExp = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')

const needle = computed(() => props.query.trim())

const display = computed(() => {
  const text = props.text ?? ''
  const q = needle.value
  if (!q || !props.excerpt) return text

  const idx = text.toLowerCase().indexOf(q.toLowerCase())
  if (idx <= props.excerpt) return text

  // Start at the match's own line, or `excerpt` chars before the match, whichever is later
  const lineStart = text.lastIndexOf('\n', idx - 1) + 1
  let start = Math.max(lineStart, idx - props.excerpt)
  if (start > lineStart) {
    // Avoid starting mid-word
    const space = text.slice(start, idx).search(/\s/)
    if (space !== -1) start += space + 1
  }
  return start > 0 ? '…' + text.slice(start) : text
})

const parts = computed(() => {
  const q = needle.value
  if (!q) return [{ text: display.value, match: false }]
  // Splitting on a capture group puts the matches at the odd indices
  return display.value
    .split(new RegExp(`(${escapeRegExp(q)})`, 'gi'))
    .map((text, i) => ({ text, match: i % 2 === 1 }))
    .filter((part) => part.text)
})
</script>

<template><template v-for="(part, i) in parts" :key="i"><mark v-if="part.match" class="rounded-sm bg-amber-200 px-px text-inherit dark:bg-amber-400/30 dark:text-amber-100">{{ part.text }}</mark><template v-else>{{ part.text }}</template></template></template>
