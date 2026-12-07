import http from '@/api/http'

const resource = '/notifications'

export default {
  // params: { page, per_page, unread }; meta.unread_count comes with every page
  list: (params = {}) => http.get(resource, { params }).then((r) => r.data),
  markRead: (id, read = true) => http.patch(`${resource}/${id}`, { read }).then((r) => r.data),
  markAllRead: () => http.post(`${resource}/read-all`),
}
