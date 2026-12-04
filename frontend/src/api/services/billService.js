import http from '@/api/http'

const resource = '/bills'

/** Bills carry a picture, so writes go out as multipart FormData. */
function toFormData(payload) {
  const data = new FormData()
  Object.entries(payload).forEach(([key, value]) => {
    if (value === undefined || value === null) return
    data.append(key, value)
  })
  return data
}

export default {
  list: (params = {}) => http.get(resource, { params }).then((r) => r.data),
  create: (payload) => http.post(resource, toFormData(payload)).then((r) => r.data),
  // PHP only parses multipart bodies on POST, so spoof PUT for Laravel
  update: (id, payload) =>
    http.post(`${resource}/${id}`, toFormData({ ...payload, _method: 'PUT' })).then((r) => r.data),
  remove: (id) => http.delete(`${resource}/${id}`),
  image: (id) => http.get(`${resource}/${id}/image`, { responseType: 'blob' }).then((r) => r.data),
}
