import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import reminderSettingsService from '@/api/services/reminderSettingsService'
import pushSubscriptionService from '@/api/services/pushSubscriptionService'
import {
  createPushSubscription,
  currentPushSubscription,
  isPushSupported,
  notificationPermission,
  serializeSubscription,
  serviceWorkerRegistration,
} from '@/utils/push'

// The daily goal reminder settings (per account) and push notifications on this browser (per device).
export const useReminderStore = defineStore('reminders', () => {
  // State
  const settings = ref(null) // { enabled, time, timezone, locale, push: { available, public_key } }
  const loading = ref(false)
  const error = ref(null)
  const pushSubscribed = ref(false) // this browser receives the reminders
  const pushPermission = ref(notificationPermission())
  const hasServiceWorker = ref(false)

  // Getters
  const pushSupported = isPushSupported()
  /**
   * Why push can't be turned on here, or null when it can:
   * 'unsupported' (browser) | 'server' (no VAPID keys) | 'noServiceWorker' (dev build) | 'denied' (blocked)
   */
  const pushBlocker = computed(() => {
    if (!pushSupported) return 'unsupported'
    if (!settings.value?.push?.available) return 'server'
    if (!hasServiceWorker.value) return 'noServiceWorker'
    if (pushPermission.value === 'denied') return 'denied'
    return null
  })

  // Actions
  async function fetch() {
    loading.value = true
    error.value = null
    try {
      const res = await reminderSettingsService.get()
      settings.value = res.data
      await refreshPushState()
    } catch (e) {
      error.value = e
      throw e
    } finally {
      loading.value = false
    }
  }

  async function update(payload) {
    const res = await reminderSettingsService.update(payload)
    settings.value = res.data
    return res.data
  }

  /** Read this browser's push state; re-registers an existing subscription so the API has it. */
  async function refreshPushState() {
    pushPermission.value = notificationPermission()
    hasServiceWorker.value = !!(await serviceWorkerRegistration())
    const subscription = hasServiceWorker.value ? await currentPushSubscription() : null
    pushSubscribed.value = !!subscription && pushPermission.value === 'granted'
    if (pushSubscribed.value && settings.value?.push?.available) {
      // Keeps the server's copy current; failing here must not hide the settings
      await pushSubscriptionService
        .subscribe(serializeSubscription(subscription))
        .catch((e) => console.warn('Could not re-register this device for push', e))
    }
  }

  async function enablePush() {
    try {
      const subscription = await createPushSubscription(settings.value.push.public_key)
      await pushSubscriptionService.subscribe(serializeSubscription(subscription))
      pushSubscribed.value = true
    } finally {
      pushPermission.value = notificationPermission()
    }
  }

  async function disablePush() {
    const subscription = await currentPushSubscription()
    if (subscription) {
      await pushSubscriptionService.unsubscribe(subscription.endpoint)
      await subscription.unsubscribe()
    }
    pushSubscribed.value = false
  }

  function $reset() {
    settings.value = null
    loading.value = false
    error.value = null
    pushSubscribed.value = false
  }

  return {
    settings,
    loading,
    error,
    pushSubscribed,
    pushPermission,
    pushSupported,
    pushBlocker,
    fetch,
    update,
    refreshPushState,
    enablePush,
    disablePush,
    $reset,
  }
})
