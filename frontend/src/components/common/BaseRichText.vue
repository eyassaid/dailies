<script setup>
import { computed } from 'vue'
import { sanitizeHtml } from '@/utils/richText'

// Read-only display of a body written with BaseRichTextEditor (or an older plain-text one).
const props = defineProps({
  html: { type: String, default: '' },
})

const safeHtml = computed(() => sanitizeHtml(props.html))
</script>

<template>
  <!-- eslint-disable-next-line vue/no-v-html -- sanitized by DOMPurify above -->
  <div dir="auto" class="rich-text text-base leading-7 text-slate-700 dark:text-slate-200" v-html="safeHtml" />
</template>

