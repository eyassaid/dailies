import { ref } from 'vue'
import { defineStore } from 'pinia'
import tagService from '@/api/services/tagService'

// Diary and learnings each have their own tags; every list is kept per type.
export const TAG_TYPES = ['diary', 'learning']

const emptyLists = () => Object.fromEntries(TAG_TYPES.map((type) => [type, []]))
const byName = (a, b) => a.name.localeCompare(b.name)

export const useTagStore = defineStore('tags', () => {
  // State
  const items = ref(emptyLists()) // { diary: [...], learning: [...] }
  const loading = ref(false)
  const error = ref(null)

  // Actions
  async function fetchAll(type, params = {}) {
    loading.value = true
    error.value = null
    try {
      const res = await tagService.list({ ...params, type })
      items.value[type] = res.data
    } catch (e) {
      error.value = e
      throw e
    } finally {
      loading.value = false
    }
  }

  /** payload: { name, type } */
  async function create(payload) {
    const res = await tagService.create(payload)
    const type = res.data.type
    items.value[type] = [...items.value[type], res.data].sort(byName)
    return res.data
  }

  async function update(id, payload) {
    const res = await tagService.update(id, payload)
    const type = res.data.type
    items.value[type] = items.value[type].map((t) => (t.id === id ? res.data : t)).sort(byName)
    return res.data
  }

  async function remove(id) {
    await tagService.remove(id)
    for (const type of TAG_TYPES) items.value[type] = items.value[type].filter((t) => t.id !== id)
  }

  function $reset() {
    items.value = emptyLists()
    loading.value = false
    error.value = null
  }

  return { items, loading, error, fetchAll, create, update, remove, $reset }
})
