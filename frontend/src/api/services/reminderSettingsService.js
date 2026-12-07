import http from '@/api/http'

const resource = '/reminder-settings'

export default {
  get: () => http.get(resource).then((r) => r.data),
  // payload: { enabled, time: 'HH:MM', timezone, locale }
  update: (payload) => http.put(resource, payload).then((r) => r.data),
}
