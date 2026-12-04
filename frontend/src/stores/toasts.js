import { ref } from 'vue'
import { defineStore } from 'pinia'

// UI-only store (no API calls): transient notifications shown by BaseToastContainer.
export const useToastStore = defineStore('toasts', () => {
  // State
  const items = ref([])
  let nextId = 1
  const MAX_VISIBLE = 3

  // Actions
  // action (optional): { label: 'Undo', handler: () => … } renders a button in the toast
  function push(type, message, timeout = 4000, action = null) {
    const id = nextId++
    items.value = [...items.value, { id, type, message, action }].slice(-MAX_VISIBLE) // newest wins
    if (timeout) setTimeout(() => dismiss(id), timeout)
    return id
  }

  const success = (message, action = null) => push('success', message, action ? 6000 : 4000, action)
  const error = (message) => push('error', message, 6000)
  const info = (message) => push('info', message)

  function dismiss(id) {
    items.value = items.value.filter((t) => t.id !== id)
  }

  function $reset() {
    items.value = []
  }

  return { items, push, success, error, info, dismiss, $reset }
})
