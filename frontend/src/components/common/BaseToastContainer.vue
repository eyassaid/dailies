<script setup>
import { storeToRefs } from 'pinia'
import { CircleAlert, CircleCheck, Info, X } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { useToastStore } from '@/stores/toasts'

const toastStore = useToastStore()
const { items } = storeToRefs(toastStore)
const { dismiss } = toastStore
const { t } = useI18n()

const runAction = (toast) => {
  dismiss(toast.id)
  toast.action.handler()
}

const icons = { success: CircleCheck, error: CircleAlert, info: Info }
const iconColors = { success: 'text-emerald-500', error: 'text-rose-500', info: 'text-brand-500 dark:text-brand-300' }
</script>

<template>
  <Teleport to="body">
    <div
      class="pointer-events-none fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-[60] lg:bottom-0 flex flex-col items-center gap-2 p-4 sm:items-end sm:p-6"
      aria-live="polite"
      aria-atomic="false"
    >
      <TransitionGroup
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="translate-y-2 opacity-0 sm:translate-x-4 sm:translate-y-0 sm:rtl:-translate-x-4"
        leave-active-class="transition duration-150 ease-in"
        leave-to-class="opacity-0"
      >
        <div
          v-for="toast in items"
          :key="toast.id"
          class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl bg-white dark:bg-slate-900 p-4 shadow-lg ring-1 ring-slate-900/5 dark:ring-white/10"
          :role="toast.type === 'error' ? 'alert' : 'status'"
        >
          <component :is="icons[toast.type]" class="mt-0.5 size-5 shrink-0" :class="iconColors[toast.type]" aria-hidden="true" />
          <p class="flex-1 text-sm font-medium text-slate-800 dark:text-slate-100">{{ toast.message }}</p>
          <button
            v-if="toast.action"
            type="button"
            class="rounded text-sm font-semibold text-brand-600 dark:text-brand-400 hover:text-brand-500 dark:hover:text-brand-300"
            @click="runAction(toast)"
          >
            {{ toast.action.label }}
          </button>
          <button type="button" class="rounded text-slate-400 dark:text-slate-500 hover:text-slate-600 dark:hover:text-slate-300" :aria-label="t('common.dismiss')" @click="dismiss(toast.id)">
            <X class="size-4" aria-hidden="true" />
          </button>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>
