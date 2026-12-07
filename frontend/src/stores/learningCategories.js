import { ref } from 'vue'
import { defineStore } from 'pinia'
import learningCategoryService from '@/api/services/learningCategoryService'

const byName = (a, b) => a.name.localeCompare(b.name)

export const useLearningCategoryStore = defineStore('learningCategories', () => {
  // State
  const items = ref([])
  const loading = ref(false)
  const error = ref(null)

  // Actions
  async function fetchAll() {
    loading.value = true
    error.value = null
    try {
      const res = await learningCategoryService.list()
      items.value = res.data
    } catch (e) {
      error.value = e
      throw e
    } finally {
      loading.value = false
    }
  }

  async function create(payload) {
    const res = await learningCategoryService.create(payload)
    items.value = [...items.value, res.data].sort(byName)
    return res.data
  }

  async function update(id, payload) {
    const res = await learningCategoryService.update(id, payload)
    items.value = items.value.map((c) => (c.id === id ? res.data : c)).sort(byName)
    return res.data
  }

  async function remove(id) {
    await learningCategoryService.remove(id)
    items.value = items.value.filter((c) => c.id !== id)
  }

  function $reset() {
    items.value = []
    loading.value = false
    error.value = null
  }

  return { items, loading, error, fetchAll, create, update, remove, $reset }
})
