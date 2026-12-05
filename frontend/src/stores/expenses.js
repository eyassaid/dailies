import { ref } from 'vue'
import { defineStore } from 'pinia'
import expenseService from '@/api/services/expenseService'

const emptySummary = (month = null) => ({ month, total: '0.00', by_category: [] })

export const useExpenseStore = defineStore('expenses', () => {
  // State: one month of expenses at a time
  const items = ref([])
  const summary = ref(emptySummary()) // { month, total, by_category: [{ category, total, count }] }
  const loading = ref(false)
  const error = ref(null)

  // Actions
  // Switching months quickly: only the newest request may update state
  let latestRequest = 0

  async function fetchMonth(month) {
    const request = ++latestRequest
    loading.value = true
    error.value = null
    try {
      const res = await expenseService.list({ month })
      if (request !== latestRequest) return
      items.value = res.data
      summary.value = { ...emptySummary(month), ...res.summary }
    } catch (e) {
      if (request === latestRequest) error.value = e
      throw e
    } finally {
      if (request === latestRequest) loading.value = false
    }
  }

  // The month totals are computed on the server, so callers reload the month after a change
  async function create(payload) {
    const res = await expenseService.create(payload)
    return res.data
  }

  async function update(id, payload) {
    const res = await expenseService.update(id, payload)
    const i = items.value.findIndex((e) => e.id === id)
    if (i !== -1) items.value[i] = res.data
    return res.data
  }

  async function remove(id) {
    await expenseService.remove(id)
    items.value = items.value.filter((e) => e.id !== id)
  }

  function $reset() {
    items.value = []
    summary.value = emptySummary()
    loading.value = false
    error.value = null
  }

  return { items, summary, loading, error, fetchMonth, create, update, remove, $reset }
})
