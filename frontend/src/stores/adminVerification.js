import { ref } from 'vue'
import { defineStore } from 'pinia'
import adminVerificationService from '@/api/services/adminVerificationService'

/**
 * Whether the admin Users page is unlocked for this session. A code is only emailed when the
 * admin asks for one; a correct code unlocks the page for 15 minutes (the API decides).
 */
export const useAdminVerificationStore = defineStore('adminVerification', () => {
  // State
  const unlocked = ref(false)
  const unlockedUntil = ref(null)
  const checked = ref(false) // the status has been loaded at least once
  const codeSentAt = ref(null) // ms timestamp of the last code sent, null before asking for one
  const resendIn = ref(60)
  const loading = ref(false)
  const error = ref(null)

  // Lock the page when the unlock runs out, even if no request notices it
  let expiryTimer = null

  function applyStatus(status) {
    unlocked.value = !!status.unlocked
    unlockedUntil.value = status.unlocked_until ?? null
    checked.value = true

    clearTimeout(expiryTimer)
    if (unlocked.value && unlockedUntil.value) {
      const ms = new Date(unlockedUntil.value).getTime() - Date.now()
      expiryTimer = setTimeout(markLocked, Math.max(ms, 0))
    }
  }

  // Actions
  async function fetchStatus() {
    loading.value = true
    error.value = null
    try {
      const res = await adminVerificationService.status()
      applyStatus(res.data)
    } catch (e) {
      error.value = e
      throw e
    } finally {
      loading.value = false
    }
  }

  async function sendCode() {
    const res = await adminVerificationService.send()
    codeSentAt.value = Date.now()
    resendIn.value = res.data.resend_in
  }

  async function verify({ code }) {
    const res = await adminVerificationService.verify(code)
    applyStatus(res.data)
    codeSentAt.value = null
  }

  /** The API refused an admin request because the unlock has run out. */
  function markLocked() {
    clearTimeout(expiryTimer)
    unlocked.value = false
    unlockedUntil.value = null
    codeSentAt.value = null
  }

  function $reset() {
    markLocked()
    checked.value = false
    resendIn.value = 60
    loading.value = false
    error.value = null
  }

  return { unlocked, unlockedUntil, checked, codeSentAt, resendIn, loading, error, fetchStatus, sendCode, verify, markLocked, $reset }
})
