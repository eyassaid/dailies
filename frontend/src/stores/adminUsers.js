import { ref } from 'vue'
import { defineStore } from 'pinia'
import adminUserService from '@/api/services/adminUserService'
import { useAdminVerificationStore } from '@/stores/adminVerification'

// The API answers this when the Users page needs a fresh emailed code
const VERIFICATION_REQUIRED = 'admin_verification_required'

/** Accounts as the admin manages them: approval for bills and storage limits. */
export const useAdminUserStore = defineStore('adminUsers', () => {
  // State
  const items = ref([])
  const meta = ref(null)
  const loading = ref(false)
  const error = ref(null)

  // Actions
  // Only the newest list request may update state (search can change faster than responses arrive)
  let latestRequest = 0

  async function fetchAll(params = {}) {
    const request = ++latestRequest
    loading.value = true
    error.value = null
    try {
      const res = await adminUserService.list(params)
      if (request !== latestRequest) return
      items.value = res.data
      meta.value = res.meta ?? null
    } catch (e) {
      if (e.code === VERIFICATION_REQUIRED) useAdminVerificationStore().markLocked()
      if (request === latestRequest) error.value = e
      throw e
    } finally {
      if (request === latestRequest) loading.value = false
    }
  }

  async function update(id, payload) {
    let res
    try {
      res = await adminUserService.update(id, payload)
    } catch (e) {
      if (e.code === VERIFICATION_REQUIRED) useAdminVerificationStore().markLocked()
      throw e
    }
    const i = items.value.findIndex((u) => u.id === id)
    if (i !== -1) items.value[i] = res.data
    return res.data
  }

  const setApproved = (id, approved) => update(id, { bills_approved: approved })
  const setQuota = (id, megabytes) => update(id, { storage_quota_mb: megabytes })

  function $reset() {
    items.value = []
    meta.value = null
    loading.value = false
    error.value = null
  }

  return { items, meta, loading, error, fetchAll, update, setApproved, setQuota, $reset }
})
