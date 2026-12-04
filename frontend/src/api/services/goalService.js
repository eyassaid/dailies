import http from '@/api/http'

const resource = '/goals'

export default {
  list: (params = {}) => http.get(resource, { params }).then((r) => r.data),
  get: (id, params = {}) => http.get(`${resource}/${id}`, { params }).then((r) => r.data),
  create: (payload) => http.post(resource, payload).then((r) => r.data),
  update: (id, payload) => http.patch(`${resource}/${id}`, payload).then((r) => r.data),
  remove: (id) => http.delete(`${resource}/${id}`),
  // Absolute count for the current period (idempotent): { value, date }
  setProgress: (id, payload) => http.put(`${resource}/${id}/progress`, payload).then((r) => r.data),
}
