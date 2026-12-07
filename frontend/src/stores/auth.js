import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import authService from '@/api/services/authService'
import { TOKEN_KEY } from '@/utils/constants'
import { useDiaryStore } from '@/stores/diary'
import { useTagStore } from '@/stores/tags'
import { useGoalStore } from '@/stores/goals'
import { useBillStore } from '@/stores/bills'
import { useExpenseStore } from '@/stores/expenses'
import { useTaskStore } from '@/stores/tasks'
import { useSummaryStore } from '@/stores/summary'
import { useAdminUserStore } from '@/stores/adminUsers'
import { useNotificationStore } from '@/stores/notifications'
import { useReminderStore } from '@/stores/reminders'

export const useAuthStore = defineStore('auth', () => {
  // State
  const user = ref(null)
  const token = ref(localStorage.getItem(TOKEN_KEY))
  const loading = ref(false)
  const error = ref(null)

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
      useGoalStore(),
      useBillStore(),
      useExpenseStore(),
      useTaskStore(),
      useSummaryStore(),
      useAdminUserStore(),
      useNotificationStore(),
      useReminderStore(),
    ]) {
      store.$reset()
    }
  }

  async function login(credentials) {
    loading.value = true
    error.value = null
    try {
      setSession(await authService.login(credentials))
    } catch (e) {
      error.value = e
      throw e
    } finally {
      loading.value = false
    }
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
      // This device must stop receiving this account's reminders (needs the token, so first).
      // Best effort: a push failure must never keep the user signed in.
      await useReminderStore()
        .disablePush()
        .catch((e) => console.warn('Could not turn off push notifications on logout', e))
      await authService.logout()
    } finally {
      clearSession()
    }
  }

  function $reset() {
    clearSession()
    loading.value = false
    error.value = null
  }

  return { user, token, loading, error, isAuthenticated, isAdmin, hasBillAccess, login, register, fetchUser, refreshUser, logout, $reset }
})
