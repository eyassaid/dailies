import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import authService from '@/api/services/authService'
import { TOKEN_KEY } from '@/utils/constants'
import { useDiaryStore } from '@/stores/diary'
import { useTagStore } from '@/stores/tags'
import { useLearningStore } from '@/stores/learnings'
import { useLearningCategoryStore } from '@/stores/learningCategories'
import { useGoalStore } from '@/stores/goals'
import { useBillStore } from '@/stores/bills'
import { useExpenseStore } from '@/stores/expenses'
import { useTaskStore } from '@/stores/tasks'
import { useSummaryStore } from '@/stores/summary'
import { useAdminUserStore } from '@/stores/adminUsers'
import { useAdminVerificationStore } from '@/stores/adminVerification'

export const useAuthStore = defineStore('auth', () => {
  // State
  const user = ref(null)
  const token = ref(localStorage.getItem(TOKEN_KEY))
  const loading = ref(false)
  const error = ref(null)
  // Admin sign-in waiting for the emailed code: { challenge, expiresIn, resendIn, sentAt }
  const pendingChallenge = ref(null)

  // Getters
  const isAuthenticated = computed(() => !!token.value)
  const isAdmin = computed(() => !!user.value?.is_admin)
  // New accounts wait for an admin before they can use bills
  const hasBillAccess = computed(() => !!user.value?.bills_approved)

  // Actions
  function setSession(res) {
    token.value = res.token
    user.value = res.data
    localStorage.setItem(TOKEN_KEY, res.token)
  }

  function clearSession() {
    token.value = null
    user.value = null
    localStorage.removeItem(TOKEN_KEY)
    // Drop every cached record so the next account never sees this one's data
    for (const store of [
      useDiaryStore(),
      useTagStore(),
      useLearningStore(),
      useLearningCategoryStore(),
      useGoalStore(),
      useBillStore(),
      useExpenseStore(),
      useTaskStore(),
      useSummaryStore(),
      useAdminUserStore(),
      useAdminVerificationStore(),
    ]) {
      store.$reset()
    }
  }

  function setChallenge(data) {
    pendingChallenge.value = {
      challenge: data.challenge,
      expiresIn: data.expires_in,
      resendIn: data.resend_in,
      sentAt: Date.now(),
    }
  }

  /** Resolves to { twoFactor: true } when an admin still has to enter the emailed code. */
  async function login(credentials) {
    loading.value = true
    error.value = null
    try {
      const res = await authService.login(credentials)
      if (res.data?.two_factor_required) {
        setChallenge(res.data)
        return { twoFactor: true }
      }
      setSession(res)
      return { twoFactor: false }
    } catch (e) {
      error.value = e
      throw e
    } finally {
      loading.value = false
    }
  }

  async function verifyLogin({ code }) {
    loading.value = true
    error.value = null
    try {
      const res = await authService.verifyLogin({ challenge: pendingChallenge.value?.challenge, code })
      setSession(res)
      pendingChallenge.value = null
    } catch (e) {
      error.value = e
      throw e
    } finally {
      loading.value = false
    }
  }

  async function resendLoginCode() {
    const res = await authService.resendLoginCode(pendingChallenge.value?.challenge)
    setChallenge(res.data)
  }

  function cancelTwoFactor() {
    pendingChallenge.value = null
  }

  async function register(payload) {
    loading.value = true
    error.value = null
    try {
      setSession(await authService.register(payload))
    } catch (e) {
      error.value = e
      throw e
    } finally {
      loading.value = false
    }
  }

  async function fetchUser() {
    if (!token.value || user.value) return
    const res = await authService.me()
    user.value = res.data
  }

  /** Reload the account from the API (e.g. to see whether an admin has approved it since). */
  async function refreshUser() {
    if (!token.value) return
    const res = await authService.me()
    user.value = res.data
  }

  async function logout() {
    try {
      await authService.logout()
    } finally {
      clearSession()
    }
  }

  function $reset() {
    clearSession()
    pendingChallenge.value = null
    loading.value = false
    error.value = null
  }

  return {
    user,
    token,
    loading,
    error,
    pendingChallenge,
    isAuthenticated,
    isAdmin,
    hasBillAccess,
    login,
    verifyLogin,
    resendLoginCode,
    cancelTwoFactor,
    register,
    fetchUser,
    refreshUser,
    logout,
    $reset,
  }
})
