import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useRegisterSW } from 'virtual:pwa-register/vue'

/**
 * Registers the service worker (production builds) and tracks connectivity.
 * - needRefresh: a new version of the app has been downloaded and waits to be activated
 * - updateServiceWorker(): activates it and reloads the page
 * - isOnline: false while the device has no network
 */
export function usePwa() {
  const { needRefresh, updateServiceWorker } = useRegisterSW({
    immediate: true,
    onRegisteredSW(swUrl, registration) {
      // Installed apps can stay open for days: look for a new version every hour
      if (registration) setInterval(() => registration.update().catch(() => {}), 60 * 60 * 1000)
    },
  })

  const isOnline = ref(navigator.onLine)
  const update = () => (isOnline.value = navigator.onLine)

  onMounted(() => {
    window.addEventListener('online', update)
    window.addEventListener('offline', update)
  })
  onBeforeUnmount(() => {
    window.removeEventListener('online', update)
    window.removeEventListener('offline', update)
  })

  return { needRefresh, updateServiceWorker: () => updateServiceWorker(true), isOnline }
}
