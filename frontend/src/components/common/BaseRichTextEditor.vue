<script setup>
import { computed, onBeforeUnmount, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { EditorContent, useEditor } from '@tiptap/vue-3'
import StarterKit from '@tiptap/starter-kit'
import { Color, TextStyle } from '@tiptap/extension-text-style'
import { Placeholder } from '@tiptap/extensions'
import { Bold, Heading2, Italic, List, ListOrdered, Palette, Redo2, RemoveFormatting, TextQuote, Underline, Undo2 } from 'lucide-vue-next'
import { toHtml } from '@/utils/richText'

// Rich-text replacement for BaseTextarea: bold/italic/underline, headings, lists and text colour.
// v-model is HTML ('' when the editor is empty, so `required` validation still works).
const model = defineModel({ type: String, default: '' })

const props = defineProps({
  id: { type: String, required: true },
  label: { type: String, required: true },
  placeholder: { type: String, default: '' },
  minHeight: { type: String, default: '16rem' },
  error: { type: Array, default: null },
  hint: { type: String, default: '' },
})

const { t } = useI18n()

// Black is the default text colour (no colour mark), so it turns white in dark mode instead of
// disappearing. The rest are mid-tones that stay readable on both light and dark backgrounds.
const COLORS = [
  { value: null, swatch: '#000000', key: 'black' },
  { value: '#ef4444', key: 'red' },
  { value: '#f97316', key: 'orange' },
  { value: '#eab308', key: 'yellow' },
  { value: '#22c55e', key: 'green' },
  { value: '#3b82f6', key: 'blue' },
  { value: '#8b5cf6', key: 'purple' },
  { value: '#ec4899', key: 'pink' },
]

const describedBy = computed(() => (props.error || props.hint ? `${props.id}-description` : undefined))

const editor = useEditor({
  content: toHtml(model.value),
  extensions: [
    StarterKit.configure({ heading: { levels: [2, 3] }, code: false, codeBlock: false, link: false }),
    TextStyle,
    Color,
    Placeholder.configure({ placeholder: () => props.placeholder }),
  ],
  editorProps: {
    attributes: {
      id: props.id,
      role: 'textbox',
      'aria-multiline': 'true',
      'aria-labelledby': `${props.id}-label`,
      dir: 'auto',
      class: 'rich-text px-3 py-2.5 text-sm leading-6 text-slate-900 dark:text-white focus:outline-none',
      style: `min-height: ${props.minHeight}`,
    },
  },
  onUpdate: ({ editor: e }) => {
    model.value = e.isEmpty ? '' : e.getHTML()
  },
})

// Content loaded after mount (edit page) or reset from outside
watch(model, (value) => {
  const e = editor.value
  if (!e) return
  const current = e.isEmpty ? '' : e.getHTML()
  if (value !== current) e.commands.setContent(toHtml(value), { emitUpdate: false })
})

watch(
  () => props.error,
  (error) => editor.value?.view.dom.setAttribute('aria-invalid', String(!!error)),
)
watch(describedBy, (value) => {
  const dom = editor.value?.view.dom
  if (!dom) return
  if (value) dom.setAttribute('aria-describedby', value)
  else dom.removeAttribute('aria-describedby')
})

onBeforeUnmount(() => editor.value?.destroy())

const chain = () => editor.value.chain().focus()

const tools = computed(() => [
  { icon: Bold, label: t('editor.bold'), active: 'bold', run: () => chain().toggleBold().run() },
  { icon: Italic, label: t('editor.italic'), active: 'italic', run: () => chain().toggleItalic().run() },
  { icon: Underline, label: t('editor.underline'), active: 'underline', run: () => chain().toggleUnderline().run() },
  { icon: Heading2, label: t('editor.heading'), active: ['heading', { level: 2 }], run: () => chain().toggleHeading({ level: 2 }).run() },
  { icon: List, label: t('editor.bulletList'), active: 'bulletList', run: () => chain().toggleBulletList().run() },
  { icon: ListOrdered, label: t('editor.orderedList'), active: 'orderedList', run: () => chain().toggleOrderedList().run() },
  { icon: TextQuote, label: t('editor.quote'), active: 'blockquote', run: () => chain().toggleBlockquote().run() },
])

const isActive = (active) => (Array.isArray(active) ? editor.value?.isActive(...active) : editor.value?.isActive(active))

const currentColor = computed(() => editor.value?.getAttributes('textStyle').color ?? null)
const setColor = (color) => (color ? chain().setColor(color).run() : chain().unsetColor().run())
const clearFormatting = () => chain().unsetAllMarks().run()
</script>

<template>
  <div>
    <label :id="`${id}-label`" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200" @click="editor?.commands.focus()">{{ label }}</label>
    <div
      class="overflow-hidden rounded-lg bg-white dark:bg-white/5 shadow-sm ring-1 ring-inset transition-shadow focus-within:ring-2"
      :class="error ? 'ring-rose-300 dark:ring-rose-400/50 focus-within:ring-rose-500' : 'ring-slate-300 dark:ring-white/15 focus-within:ring-brand-600'"
    >
      <!-- Toolbar -->
      <div v-if="editor" role="toolbar" :aria-label="t('editor.toolbar')" class="flex flex-wrap items-center gap-0.5 border-b border-slate-200 dark:border-white/10 bg-slate-50/70 dark:bg-white/5 p-1.5">
        <button
          v-for="tool in tools"
          :key="tool.label"
          type="button"
          class="inline-flex size-8 items-center justify-center rounded-md transition-colors"
          :class="isActive(tool.active) ? 'bg-brand-100 dark:bg-brand-500/20 text-brand-700 dark:text-brand-300' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-200/70 dark:hover:bg-white/10 hover:text-slate-800 dark:hover:text-slate-100'"
          :aria-label="tool.label"
          :aria-pressed="!!isActive(tool.active)"
          :title="tool.label"
          @click="tool.run"
        >
          <component :is="tool.icon" class="size-4" aria-hidden="true" />
        </button>

        <span class="mx-1 h-5 w-px bg-slate-200 dark:bg-white/10" aria-hidden="true" />

        <div class="flex items-center gap-1" role="group" :aria-label="t('editor.textColor')">
          <button
            v-for="color in COLORS"
            :key="color.key"
            type="button"
            class="size-5 rounded-full dark:outline dark:outline-white/25 ring-offset-1 ring-offset-white dark:ring-offset-slate-900 transition hover:scale-110"
            :class="currentColor === color.value ? 'ring-2 ring-slate-500 dark:ring-slate-300' : ''"
            :style="{ backgroundColor: color.swatch ?? color.value }"
            :aria-label="t(`editor.colors.${color.key}`)"
            :aria-pressed="currentColor === color.value"
            :title="t(`editor.colors.${color.key}`)"
            @click="setColor(color.value)"
          />
          <label
            class="relative inline-flex size-8 cursor-pointer items-center justify-center rounded-md text-slate-500 dark:text-slate-400 hover:bg-slate-200/70 dark:hover:bg-white/10 hover:text-slate-800 dark:hover:text-slate-100"
            :title="t('editor.customColor')"
          >
            <Palette class="size-4" aria-hidden="true" />
            <span class="sr-only">{{ t('editor.customColor') }}</span>
            <input type="color" class="absolute inset-0 cursor-pointer opacity-0" :value="currentColor ?? '#000000'" @input="setColor($event.target.value)" />
          </label>
        </div>

        <span class="mx-1 h-5 w-px bg-slate-200 dark:bg-white/10" aria-hidden="true" />

        <button
          type="button"
          class="inline-flex size-8 items-center justify-center rounded-md text-slate-500 dark:text-slate-400 hover:bg-slate-200/70 dark:hover:bg-white/10 hover:text-slate-800 dark:hover:text-slate-100"
          :aria-label="t('editor.clearFormatting')"
          :title="t('editor.clearFormatting')"
          @click="clearFormatting"
        >
          <RemoveFormatting class="size-4" aria-hidden="true" />
        </button>
        <div class="ms-auto flex">
          <button
            type="button"
            class="inline-flex size-8 items-center justify-center rounded-md text-slate-500 dark:text-slate-400 enabled:hover:bg-slate-200/70 dark:enabled:hover:bg-white/10 disabled:opacity-40"
            :aria-label="t('editor.undo')"
            :title="t('editor.undo')"
            :disabled="!editor.can().undo()"
            @click="chain().undo().run()"
          >
            <Undo2 class="size-4 rtl:-scale-x-100" aria-hidden="true" />
          </button>
          <button
            type="button"
            class="inline-flex size-8 items-center justify-center rounded-md text-slate-500 dark:text-slate-400 enabled:hover:bg-slate-200/70 dark:enabled:hover:bg-white/10 disabled:opacity-40"
            :aria-label="t('editor.redo')"
            :title="t('editor.redo')"
            :disabled="!editor.can().redo()"
            @click="chain().redo().run()"
          >
            <Redo2 class="size-4 rtl:-scale-x-100" aria-hidden="true" />
          </button>
        </div>
      </div>

      <EditorContent :editor="editor" class="max-h-[70vh] overflow-y-auto" />
    </div>
    <p v-if="error" :id="describedBy" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ error[0] }}</p>
    <p v-else-if="hint" :id="describedBy" class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">{{ hint }}</p>
  </div>
</template>
