import http from '@/api/http'

const resource = '/admin/users'

export default {
  list: (params = {}) => http.get(resource, { params }).then((r) => r.data),
  update: (id, payload) => http.patch(`${resource}/${id}`, payload).then((r) => r.data),
}
