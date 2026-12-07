import http from '@/api/http'

const resource = '/push-subscriptions'

export default {
  // payload: PushSubscription.toJSON() ({ endpoint, keys: { p256dh, auth } }) + content_encoding
  subscribe: (payload) => http.post(resource, payload).then((r) => r.data),
  unsubscribe: (endpoint) => http.delete(resource, { data: { endpoint } }),
}
