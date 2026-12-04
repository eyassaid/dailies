import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import tagService from '@/api/services/tagService'

export const useTagStore = defineStore('tags', () => {
  // State
  const items = ref([])
  const loading = ref(false)
  const error = ref(null)

  // Getters
  const names = computed(() => items.value.map((t) => t.name))

  // Actions
  async function fetchAll(params = {}) {
    loading.value = true
    error.value = null
    try {
      const res = await tagService.list(params)
      items.value = res.data
    } catch (e) {
      error.value = e
      throw e
    } finally {
      loading.value = false
    }
  }

  async function create(payload) {
    const res = await tagService.create(payload)
    items.value = [...items.value, res.data].sort((a, b) => a.name.localeCompare(b.name))
    return res.data
  }

  async function update(id, payload) {
    const res = await tagService.update(id, payload)
    const i = items.value.findIndex((t) => t.id === id)
    if (i !== -1) items.value[i] = res.data
    return res.data
  }

  async function remove(id) {
    await tagService.remove(id)
    items.value = items.value.filter((t) => t.id !== id)
  }

  function $reset() {
    items.value = []
    loading.value = false
    error.value = null
  }

  return { items, loading, error, names, fetchAll, create, update, remove, $reset }
})
