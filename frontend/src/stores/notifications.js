import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import notificationService from '@/api/services/notificationService'

const PER_PAGE = 20

// In-app notifications (goal reminders) and the unread count shown on the bell.
export const useNotificationStore = defineStore('notifications', () => {
  // State
  const items = ref([])
  const meta = ref(null)
  const unreadCount = ref(0)
  const loading = ref(false)
  const error = ref(null)

  // Getters
  const hasMore = computed(() => !!meta.value && meta.value.current_page < meta.value.last_page)

  // Actions
  /** First page (page 1) replaces the list; later pages are appended ("Load more"). */
  async function fetchPage(page = 1) {
    loading.value = true
    error.value = null
    try {
      const res = await notificationService.list({ page, per_page: PER_PAGE })
      items.value = page === 1 ? res.data : [...items.value, ...res.data]
      meta.value = res.meta
      unreadCount.value = res.meta.unread_count
    } catch (e) {
      error.value = e
      throw e
    } finally {
      loading.value = false
    }
  }

  const fetchMore = () => fetchPage((meta.value?.current_page ?? 0) + 1)

  /** Cheap check for the badge: a one-item page carries the unread count. */
  async function refreshUnreadCount() {
    const res = await notificationService.list({ per_page: 1 })
    unreadCount.value = res.meta.unread_count
    // A new reminder arrived since the list was loaded: show it on top
    if (items.value.length && res.data[0] && res.data[0].id !== items.value[0].id) await fetchPage(1)
  }

  async function markRead(id, read = true) {
    const res = await notificationService.markRead(id, read)
    const i = items.value.findIndex((n) => n.id === id)
    if (i !== -1) {
      if (items.value[i].read !== res.data.read) unreadCount.value += res.data.read ? -1 : 1
      items.value[i] = res.data
    }
    return res.data
  }

  async function markAllRead() {
    await notificationService.markAllRead()
    items.value = items.value.map((n) => ({ ...n, read: true, read_at: n.read_at ?? new Date().toISOString() }))
    unreadCount.value = 0
  }

  function $reset() {
    items.value = []
    meta.value = null
    unreadCount.value = 0
    loading.value = false
    error.value = null
  }

  return { items, meta, unreadCount, loading, error, hasMore, fetchPage, fetchMore, refreshUnreadCount, markRead, markAllRead, $reset }
})
