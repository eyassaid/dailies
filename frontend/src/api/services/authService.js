import http from '@/api/http'

const resource = '/auth'

export default {
  register: (payload) => http.post(`${resource}/register`, payload).then((r) => r.data),
  login: (credentials) => http.post(`${resource}/login`, credentials).then((r) => r.data),
  me: () => http.get(`${resource}/me`).then((r) => r.data),
  logout: () => http.post(`${resource}/logout`),
}
