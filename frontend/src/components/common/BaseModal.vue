<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { X } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'

const props = defineProps({
  title: { type: String, required: true },
  description: { type: String, default: '' },
  size: { type: String, default: 'md' }, // sm | md | lg | xl
})
const emit = defineEmits(['close'])
const { t } = useI18n()

const panel = ref(null)
const titleId = `modal-title-${Math.random().toString(36).slice(2, 8)}`

const sizes = { sm: 'sm:max-w-md', md: 'sm:max-w-lg', lg: 'sm:max-w-2xl', xl: 'sm:max-w-4xl' }
const sizeClass = computed(() => sizes[props.size] ?? sizes.md)

const onKeydown = (event) => {
  if (event.key === 'Escape') emit('close')
}

let previousOverflow = ''
let previouslyFocused = null

onMounted(async () => {
  document.addEventListener('keydown', onKeydown)
  previousOverflow = document.body.style.overflow
  document.body.style.overflow = 'hidden' // lock background scroll
  previouslyFocused = document.activeElement

  await nextTick()
  // Focus the first field (or the panel) so keyboard users land inside the dialog
  const first = panel.value?.querySelector('input:not([type=hidden]):not([type=file]), textarea, select')
  ;(first ?? panel.value)?.focus()
})

onBeforeUnmount(() => {
  document.removeEventListener('keydown', onKeydown)
  document.body.style.overflow = previousOverflow
  previouslyFocused?.focus?.()
})
</script>

<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-50 overflow-y-auto">
      <div class="animate-fade-in fixed inset-0 bg-slate-900/50 dark:bg-black/60 backdrop-blur-[2px]" aria-hidden="true" @click="emit('close')" />
      <div class="pointer-events-none relative flex min-h-full items-end justify-center p-4 sm:items-center sm:p-6">
        <div
          ref="panel"
          class="animate-pop-in pointer-events-auto relative w-full overflow-hidden rounded-2xl bg-white dark:bg-slate-900 shadow-2xl ring-1 ring-slate-900/5 dark:ring-white/10 focus:outline-none"
          :class="sizeClass"
          role="dialog"
          aria-modal="true"
          :aria-labelledby="titleId"
          tabindex="-1"
        >
          <div class="flex items-start justify-between gap-4 px-6 pt-5 pb-4">
            <div>
              <h2 :id="titleId" class="text-base font-semibold text-slate-900 dark:text-white">{{ title }}</h2>
              <p v-if="description" class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ description }}</p>
            </div>
            <button
              type="button"
              class="-me-2 -mt-1 rounded-lg p-1.5 text-slate-400 dark:text-slate-500 transition-colors hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-600 dark:hover:text-slate-300"
              :aria-label="t('common.close')"
              @click="emit('close')"
            >
              <X class="size-5" aria-hidden="true" />
            </button>
          </div>
          <div class="px-6 pb-6">
            <slot />
          </div>
          <div
            v-if="$slots.footer"
            class="flex flex-col-reverse gap-2 border-t border-slate-100 dark:border-white/5 bg-slate-50/70 dark:bg-white/5 px-6 pt-4 pb-[calc(1rem+env(safe-area-inset-bottom))] sm:flex-row sm:justify-end sm:pb-4"
          >
            <slot name="footer" />
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>
