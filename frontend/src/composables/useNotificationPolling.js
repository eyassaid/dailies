import { onBeforeUnmount, onMounted } from 'vue'
import { useNotificationStore } from '@/stores/notifications'

const INTERVAL_MS = 5 * 60 * 1000

/**
 * Keeps the unread badge current: on start, whenever the app comes back to the foreground,
 * when the service worker receives a push, and every few minutes while visible.
 * Use once, in the signed-in layout.
 */
export function useNotificationPolling() {
  const notificationStore = useNotificationStore()
  let timer = null

  const refresh = () => {
    if (document.visibilityState !== 'visible') return
    notificationStore.refreshUnreadCount().catch(() => {
      // the badge just keeps its last value; the next refresh tries again
    })
  }
  const onMessage = (event) => {
    if (event.data?.type === 'notification-received') refresh()
  }

  onMounted(() => {
    refresh()
    timer = setInterval(refresh, INTERVAL_MS)
    document.addEventListener('visibilitychange', refresh)
    navigator.serviceWorker?.addEventListener('message', onMessage)
  })
  onBeforeUnmount(() => {
    clearInterval(timer)
    document.removeEventListener('visibilitychange', refresh)
    navigator.serviceWorker?.removeEventListener('message', onMessage)
  })
}
