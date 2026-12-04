import { ref } from 'vue'
import { defineStore } from 'pinia'
import taskService from '@/api/services/taskService'

const byDueDate = (a, b) => a.due_date.localeCompare(b.due_date) || a.id - b.id

export const useTaskStore = defineStore('tasks', () => {
  // State — open tasks
  const items = ref([])
  const loading = ref(false)
  const error = ref(null)

  // State — completed history (paginated)
  const completed = ref([])
  const completedMeta = ref(null)
  const completedLoading = ref(false)
  const completedError = ref(null)

  // Actions
  /** Open tasks; the server first carries unfinished tasks from earlier days over to `date`. */
  async function fetchOpen(date) {
    loading.value = true
    error.value = null
    try {
      const res = await taskService.list({ status: 'open', date })
      items.value = res.data
    } catch (e) {
      error.value = e
      throw e
    } finally {
      loading.value = false
    }
  }

  async function fetchCompleted(page = 1) {
    completedLoading.value = true
    completedError.value = null
    try {
      const res = await taskService.list({ status: 'completed', page })
      completed.value = res.data
      completedMeta.value = res.meta ?? null
    } catch (e) {
      completedError.value = e
      throw e
    } finally {
      completedLoading.value = false
    }
  }

  async function create(payload) {
    const res = await taskService.create(payload)
    items.value = [...items.value, res.data].sort(byDueDate)
    return res.data
  }

  async function update(id, payload) {
    const res = await taskService.update(id, payload)
    items.value = items.value.map((t) => (t.id === id ? res.data : t)).sort(byDueDate)
    return res.data
  }

  /** Check a task off: it leaves the open list right away (optimistic) and joins the history. */
  async function complete(task, date) {
    const previous = items.value
    items.value = items.value.filter((t) => t.id !== task.id)
    try {
      const res = await taskService.update(task.id, { completed: true, date })
      if (completedMeta.value) {
        completed.value = [res.data, ...completed.value]
        completedMeta.value = { ...completedMeta.value, total: completedMeta.value.total + 1 }
      }
      return res.data
    } catch (e) {
      items.value = previous // roll back
      throw e
    }
  }

  /** Undo a completion: the task returns to the open list (for today if it was from an earlier day). */
  async function reopen(task, date) {
    const res = await taskService.update(task.id, { completed: false, date })
    completed.value = completed.value.filter((t) => t.id !== task.id)
    if (completedMeta.value) completedMeta.value = { ...completedMeta.value, total: Math.max(0, completedMeta.value.total - 1) }
    items.value = [...items.value.filter((t) => t.id !== task.id), res.data].sort(byDueDate)
    return res.data
  }

  async function remove(id) {
    await taskService.remove(id)
    items.value = items.value.filter((t) => t.id !== id)
    if (completed.value.some((t) => t.id === id)) {
      completed.value = completed.value.filter((t) => t.id !== id)
      if (completedMeta.value) completedMeta.value = { ...completedMeta.value, total: Math.max(0, completedMeta.value.total - 1) }
    }
  }

  function $reset() {
    items.value = []
    loading.value = false
    error.value = null
    completed.value = []
    completedMeta.value = null
    completedLoading.value = false
    completedError.value = null
  }

  return {
    items,
    loading,
    error,
    completed,
    completedMeta,
    completedLoading,
    completedError,
    fetchOpen,
    fetchCompleted,
    create,
    update,
    complete,
    reopen,
    remove,
    $reset,
  }
})
