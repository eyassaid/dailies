import http from '@/api/http'

export default {
  // params: { range: 'week' | 'month' | '30d', tz: IANA timezone }
  get: (params = {}) => http.get('/summary', { params }).then((r) => r.data),
}
