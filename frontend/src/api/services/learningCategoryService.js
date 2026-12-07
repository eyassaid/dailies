import http from '@/api/http'

const resource = '/learning-categories'

export default {
  list: () => http.get(resource).then((r) => r.data),
  create: (payload) => http.post(resource, payload).then((r) => r.data),
  update: (id, payload) => http.put(`${resource}/${id}`, payload).then((r) => r.data),
  remove: (id) => http.delete(`${resource}/${id}`),
}
