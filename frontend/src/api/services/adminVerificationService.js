import http from '@/api/http'

const resource = '/admin/verification'

/** Unlocking the admin Users page with a code sent by email. */
export default {
  status: () => http.get(resource).then((r) => r.data),
  send: () => http.post(`${resource}/send`).then((r) => r.data),
  verify: (code) => http.post(`${resource}/verify`, { code }).then((r) => r.data),
}
