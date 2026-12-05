import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import diaryService from '@/api/services/diaryService'

export const useDiaryStore = defineStore('diary', () => {
  // State
  const items = ref([])
  const current = ref(null)
  const meta = ref(null)
  const loading = ref(false)
  const error = ref(null)

  // Getters
  const total = computed(() => meta.value?.total ?? items.value.length)

  // Actions
  // Filters change quickly (typing, tag clicks): only the newest request may update state,
  // otherwise a slow earlier response could overwrite newer results.
  let latestRequest = 0

  async function fetchAll(params = {}) {
    const request = ++latestRequest
    loading.value = true
    error.value = null
    try {
      const res = await diaryService.list(params)
      if (request !== latestRequest) return
      items.value = res.data
      meta.value = res.meta ?? null
    } catch (e) {
      if (request === latestRequest) error.value = e
      throw e
    } finally {
      if (request === latestRequest) loading.value = false
    }
  }

  async function fetchOne(id) {
    loading.value = true
    error.value = null
    current.value = null
    try {
      const res = await diaryService.get(id)
      current.value = res.data
      return res.data
    } catch (e) {
      error.value = e
      throw e
    } finally {
      loading.value = false
    }
  }

  async function create(payload) {
    const res = await diaryService.create(payload)
    items.value.unshift(res.data)
    return res.data
  }

  async function update(id, payload) {
    const res = await diaryService.update(id, payload)
    const i = items.value.findIndex((n) => n.id === id)
    if (i !== -1) items.value[i] = res.data
    current.value = res.data
    return res.data
  }

  async function remove(id) {
    await diaryService.remove(id)
    items.value = items.value.filter((n) => n.id !== id)
    if (meta.value) meta.value.total -= 1
  }

  function $reset() {
    items.value = []
    current.value = null
    meta.value = null
    loading.value = false
    error.value = null
  }

  return { items, current, meta, loading, error, total, fetchAll, fetchOne, create, update, remove, $reset }
})
