import http from '@/api/http'

const resource = '/tasks'

export default {
  // params: { status: 'open' | 'completed', date, page }
  list: (params = {}) => http.get(resource, { params }).then((r) => r.data),
  create: (payload) => http.post(resource, payload).then((r) => r.data),
  update: (id, payload) => http.patch(`${resource}/${id}`, payload).then((r) => r.data),
  remove: (id) => http.delete(`${resource}/${id}`),
}
