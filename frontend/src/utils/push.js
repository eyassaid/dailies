// Browser side of Web Push: feature detection, permission, and the PushSubscription itself.
// The service worker (and so push) only exists in production builds — see usePwa.js.

export const isPushSupported = () => 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window

/** 'default' | 'granted' | 'denied' | 'unsupported' */
export const notificationPermission = () => ('Notification' in window ? Notification.permission : 'unsupported')

/** iPhone/iPad only allow web push for apps added to the Home Screen. */
export const needsHomeScreenInstall = () =>
  /iphone|ipad|ipod/i.test(navigator.userAgent) && !window.matchMedia('(display-mode: standalone)').matches

/** Errors thrown here carry a `code` the UI translates (`notifications.push.errors.<code>`). */
const pushError = (code) => Object.assign(new Error(code), { code })

/** The active service worker registration, or null when there is none (dev server). */
export async function serviceWorkerRegistration() {
  if (!isPushSupported()) return null
  const registration = await navigator.serviceWorker.getRegistration()
  return registration ? navigator.serviceWorker.ready : null
}

export async function currentPushSubscription() {
  const registration = await serviceWorkerRegistration()
  return registration ? registration.pushManager.getSubscription() : null
}

// VAPID public keys are URL-safe base64; pushManager.subscribe() wants the raw bytes
function urlBase64ToUint8Array(base64) {
  const padded = (base64 + '='.repeat((4 - (base64.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/')
  return Uint8Array.from(atob(padded), (c) => c.charCodeAt(0))
}

/** Ask for permission (if needed) and subscribe this browser with the server's VAPID key. */
export async function createPushSubscription(publicKey) {
  const registration = await serviceWorkerRegistration()
  if (!registration) throw pushError('noServiceWorker')

  const permission = await Notification.requestPermission()
  if (permission !== 'granted') throw pushError('denied')

  const options = { userVisibleOnly: true, applicationServerKey: urlBase64ToUint8Array(publicKey) }
  try {
    return await registration.pushManager.subscribe(options)
  } catch {
    // An old subscription made with another server key blocks a new one: drop it and retry once
    const existing = await registration.pushManager.getSubscription()
    if (!existing) throw pushError('failed')
    await existing.unsubscribe()
    return registration.pushManager.subscribe(options).catch(() => {
      throw pushError('failed')
    })
  }
}

/** The JSON the API stores for a subscription. */
export function serializeSubscription(subscription) {
  const encodings = window.PushManager?.supportedContentEncodings ?? []
  return {
    ...subscription.toJSON(),
    content_encoding: encodings.includes('aes128gcm') || !encodings.length ? 'aes128gcm' : 'aesgcm',
  }
}
