import axios from 'axios'
import router from '@/router'
import { TOKEN_KEY } from '@/utils/constants'
import { currentLocale, t } from '@/i18n'

const http = axios.create({
  // Same-origin /api by default (Vite in dev, nginx in production proxy it to Laravel);
  // VITE_API_URL only overrides it.
  baseURL: import.meta.env.VITE_API_URL || '/api',
  headers: { Accept: 'application/json' },
  timeout: 15000,
})

// Attach the Passport access token and the UI language (the API answers in it) to every request
http.interceptors.request.use((config) => {
  const token = localStorage.getItem(TOKEN_KEY)
  if (token) config.headers.Authorization = `Bearer ${token}`
  config.headers['Accept-Language'] = currentLocale()
  return config
})

// The API translates validation (422) messages itself; other failures get a message in the UI language
const messageFor = (status, data) => {
  if (status === 422 && data?.message) return data.message
  if (!status) return t('errors.network')
  if (status === 401) return t('errors.unauthorized')
  if (status === 403) return t('errors.forbidden')
  if (status === 404) return t('errors.notFound')
  if (status === 429) return t('errors.tooMany')
  return t('errors.server')
}

// Normalize errors + handle 401 globally
http.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status

    if (status === 401 && localStorage.getItem(TOKEN_KEY)) {
      localStorage.removeItem(TOKEN_KEY)
      // Full reload clears in-memory store state for the expired session
      const redirect = router.currentRoute.value.fullPath
      window.location.href = router.resolve({ name: 'login', query: { redirect } }).href
    }

    return Promise.reject({
      status: status ?? 0,
      message: messageFor(status, error.response?.data),
      errors: error.response?.data?.errors ?? {}, // Laravel 422 field errors
      code: error.response?.data?.code ?? null, // machine-readable reason, e.g. 'storage_quota_exceeded'
      data: error.response?.data ?? null, // extra details that come with some errors (e.g. storage usage)
    })
  },
)

export default http
