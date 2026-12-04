import { ref } from 'vue'
import { defineStore } from 'pinia'
import summaryService from '@/api/services/summaryService'

const timezone = () => Intl.DateTimeFormat().resolvedOptions().timeZone

/**
 * Goals + tasks summary per range. Switching ranges keeps the previous charts on screen
 * (faded) while the new data loads; a range already seen renders instantly from memory.
 */
export const useSummaryStore = defineStore('summary', () => {
  // State
  const data = ref(null)
  const loading = ref(false) // nothing to show yet
  const refreshing = ref(false) // showing previous data while loading
  const error = ref(null)
  const cache = new Map() // range → data
  let latestRequest = 0

  // Actions
  async function fetch(range) {
    const request = ++latestRequest
    error.value = null
    if (cache.has(range)) data.value = cache.get(range)
    if (data.value) refreshing.value = true
    else loading.value = true

    try {
      const res = await summaryService.get({ range, tz: timezone() })
      cache.set(range, res.data)
      if (request === latestRequest) data.value = res.data
    } catch (e) {
      if (request === latestRequest) error.value = e
      throw e
    } finally {
      if (request === latestRequest) {
        loading.value = false
        refreshing.value = false
      }
    }
  }

  function $reset() {
    data.value = null
    cache.clear()
    loading.value = false
    refreshing.value = false
    error.value = null
  }

  return { data, loading, refreshing, error, fetch, $reset }
})
