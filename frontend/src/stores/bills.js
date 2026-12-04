import { ref } from 'vue'
import { defineStore } from 'pinia'
import billService from '@/api/services/billService'

export const useBillStore = defineStore('bills', () => {
  // State
  const items = ref([])
  const meta = ref(null)
  const summary = ref({ total_amount: '0.00' })
  const loading = ref(false)
  const error = ref(null)

  // Bill pictures need the Bearer token, so an <img src> can't load them directly.
  // They're fetched as blobs and cached as object URLs, keyed by id + version.
  const imageUrls = new Map()

  // Actions
  // Only the newest list request may update state (filters can change faster than responses arrive)
  let latestRequest = 0

  async function fetchAll(params = {}) {
    const request = ++latestRequest
    loading.value = true
    error.value = null
    try {
      const res = await billService.list(params)
      if (request !== latestRequest) return
      items.value = res.data
      meta.value = res.meta ?? null
      summary.value = res.summary ?? { total_amount: '0.00' }
    } catch (e) {
      if (request === latestRequest) error.value = e
      throw e
    } finally {
      if (request === latestRequest) loading.value = false
    }
  }

  async function create(payload) {
    const res = await billService.create(payload)
    items.value.unshift(res.data)
    return res.data
  }

  async function update(id, payload) {
    const res = await billService.update(id, payload)
    const i = items.value.findIndex((b) => b.id === id)
    if (i !== -1) items.value[i] = res.data
    return res.data
  }

  async function remove(id) {
    await billService.remove(id)
    items.value = items.value.filter((b) => b.id !== id)
    if (meta.value) meta.value.total -= 1
    revokeImage(id)
  }

  async function fetchImageUrl(bill) {
    const cached = imageUrls.get(bill.id)
    if (cached?.version === bill.image_version) return cached.url

    const blob = await billService.image(bill.id)
    revokeImage(bill.id)
    const url = URL.createObjectURL(blob)
    imageUrls.set(bill.id, { version: bill.image_version, url })
    return url
  }

  function revokeImage(id) {
    const cached = imageUrls.get(id)
    if (cached) URL.revokeObjectURL(cached.url)
    imageUrls.delete(id)
  }

  function $reset() {
    imageUrls.forEach(({ url }) => URL.revokeObjectURL(url))
    imageUrls.clear()
    items.value = []
    meta.value = null
    summary.value = { total_amount: '0.00' }
    loading.value = false
    error.value = null
  }

  return { items, meta, summary, loading, error, fetchAll, create, update, remove, fetchImageUrl, $reset }
})
