import { ref } from 'vue'
import { defineStore } from 'pinia'
import goalService from '@/api/services/goalService'

// Mirrors GoalService::COUNT_LIMIT (upper bound when a goal has no maximum)
export const COUNT_LIMIT = 100000

/**
 * Goals with client-side caching (stale-while-revalidate):
 * - every list is cached per `frequency + date`; revisiting a tab shows the cached list instantly
 *   while a fresh copy loads in the background (`refreshing`);
 * - other tabs can be prefetched so switching tabs never shows a spinner;
 * - progress changes are applied optimistically and rolled back if the request fails.
 * The cache key includes the date, so lists naturally expire at the user's midnight.
 */
export const useGoalStore = defineStore('goals', () => {
  // State
  const items = ref([])
  const loading = ref(false) // nothing cached to show yet
  const refreshing = ref(false) // showing cached data, fresh copy on its way
  const error = ref(null)
  const cache = ref({}) // key → goals[]
  let currentKey = null // key of what `items` holds

  const keyFor = ({ frequency, date }) => `${frequency ?? 'all'}|${date}`

  // Getters (functions, as they take params)
  const cached = (params) => cache.value[keyFor(params)] ?? null

  // Actions
  async function fetchAll(params) {
    const key = keyFor(params)
    const hit = cache.value[key]
    error.value = null

    if (hit) {
      items.value = hit
      refreshing.value = true
    } else {
      if (currentKey !== key) items.value = [] // never show another tab's goals while loading
      loading.value = true
    }
    currentKey = key

    try {
      const res = await goalService.list(params)
      cache.value[key] = res.data
      if (currentKey === key) items.value = res.data
    } catch (e) {
      if (currentKey === key) error.value = e
      throw e
    } finally {
      if (currentKey === key) {
        loading.value = false
        refreshing.value = false
      }
    }
  }

  /** Warm the cache for a list the user is likely to open next. */
  async function prefetch(params) {
    if (cached(params)) return
    try {
      const res = await goalService.list(params)
      cache.value[keyFor(params)] = res.data
    } catch {
      // Opportunistic only: the real fetch reports errors when the tab is opened
    }
  }

  async function create(payload) {
    const res = await goalService.create(payload)
    const goal = res.data
    const [frequency] = (currentKey ?? '').split('|')
    if (frequency === 'all' || frequency === goal.frequency) items.value = [...items.value, goal]
    resetCacheTo(currentKey)
    return goal
  }

  async function update(id, payload) {
    const res = await goalService.update(id, payload)
    const goal = res.data
    const before = items.value.find((g) => g.id === id)

    if (before && before.frequency !== goal.frequency) {
      // It moved to another tab: drop it here and forget other cached lists
      const [frequency] = (currentKey ?? '').split('|')
      items.value = frequency === 'all' ? replaceIn(items.value, goal) : items.value.filter((g) => g.id !== id)
      resetCacheTo(currentKey)
    } else {
      patchEverywhere(goal)
    }
    return goal
  }

  async function setProgress(goal, value, date) {
    const previous = goal
    patchEverywhere(withLocalProgress(goal, value)) // optimistic
    try {
      const res = await goalService.setProgress(goal.id, { value, date })
      patchEverywhere(res.data)
      return res.data
    } catch (e) {
      patchEverywhere(previous) // roll back
      throw e
    }
  }

  async function remove(id) {
    await goalService.remove(id)
    items.value = items.value.filter((g) => g.id !== id)
    for (const key of Object.keys(cache.value)) cache.value[key] = cache.value[key].filter((g) => g.id !== id)
  }

  function $reset() {
    items.value = []
    cache.value = {}
    currentKey = null
    loading.value = false
    refreshing.value = false
    error.value = null
  }

  // Helpers
  const replaceIn = (list, goal) => list.map((g) => (g.id === goal.id ? goal : g))

  function patchEverywhere(goal) {
    items.value = replaceIn(items.value, goal)
    for (const key of Object.keys(cache.value)) cache.value[key] = replaceIn(cache.value[key], goal)
  }

  function resetCacheTo(key) {
    cache.value = key ? { [key]: items.value } : {}
  }

  function withLocalProgress(goal, rawValue) {
    const value = Math.max(0, Math.min(rawValue, goal.max_target ?? COUNT_LIMIT))
    const accomplished = value >= goal.min_target
    const history = goal.history.map((slot, i) =>
      i === goal.history.length - 1 ? { ...slot, value, accomplished } : slot,
    )
    return {
      ...goal,
      current: { ...goal.current, value, accomplished, max_reached: goal.max_target !== null && value >= goal.max_target },
      history,
    }
  }

  return { items, loading, refreshing, error, cached, fetchAll, prefetch, create, update, setProgress, remove, $reset }
})
