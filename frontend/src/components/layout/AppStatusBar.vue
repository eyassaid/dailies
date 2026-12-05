<script setup>
import { watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { WifiOff } from 'lucide-vue-next'
import { usePwa } from '@/composables/usePwa'
import { useToastStore } from '@/stores/toasts'

const { needRefresh, updateServiceWorker, isOnline } = usePwa()
const toast = useToastStore()
const { t } = useI18n()

// A new version was downloaded in the background: offer to switch to it (no timeout)
watch(needRefresh, (ready) => {
  if (ready) toast.push('info', t('pwa.updateAvailable'), 0, { label: t('pwa.reload'), handler: updateServiceWorker })
})
</script>

<template>
  <Transition enter-active-class="transition duration-200" enter-from-class="translate-y-2 opacity-0" leave-active-class="transition duration-150" leave-to-class="translate-y-2 opacity-0">
    <div
      v-if="!isOnline"
      class="pointer-events-none fixed inset-x-0 bottom-[calc(4.75rem+env(safe-area-inset-bottom))] z-[55] flex justify-center px-4 lg:bottom-6"
      role="status"
    >
      <p class="inline-flex items-center gap-2 rounded-full bg-slate-900 dark:bg-white px-4 py-2 text-xs font-medium text-white dark:text-slate-900 shadow-lg">
        <WifiOff class="size-4 shrink-0" aria-hidden="true" /> {{ t('pwa.offline') }}
      </p>
    </div>
  </Transition>
</template>
