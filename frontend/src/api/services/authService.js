import http from '@/api/http'

const resource = '/auth'

export default {
  register: (payload) => http.post(`${resource}/register`, payload).then((r) => r.data),
  // Admins get { data: { two_factor_required, challenge, ... } } instead of a token
  login: (credentials) => http.post(`${resource}/login`, credentials).then((r) => r.data),
  verifyLogin: (payload) => http.post(`${resource}/login/verify`, payload).then((r) => r.data),
  resendLoginCode: (challenge) => http.post(`${resource}/login/resend`, { challenge }).then((r) => r.data),
  me: () => http.get(`${resource}/me`).then((r) => r.data),
  logout: () => http.post(`${resource}/logout`),
}
