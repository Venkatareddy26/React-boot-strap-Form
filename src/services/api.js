import axios from 'axios'

// Set VITE_API_BASE_URL for a deployed API. Cookies are sent only to this API
// origin; access tokens are deliberately kept in JavaScript memory, never storage.
const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || (window.location.hostname === 'localhost' ? 'http://127.0.0.1:8000/api' : '/api')

const api = axios.create({
  baseURL: API_BASE_URL,
  headers: { 'Content-Type': 'application/json' },
  timeout: 10000,
  withCredentials: true,
})

const refreshClient = axios.create({
  baseURL: API_BASE_URL,
  headers: { 'Content-Type': 'application/json' },
  timeout: 10000,
  withCredentials: true,
})

let authSession = { accessToken: null, csrfToken: null }
let authListeners = { onSession: () => {}, onFailure: () => {} }
let refreshInFlight = null

function csrfCookie() {
  const match = document.cookie.match(/(?:^|; )sm_csrf=([^;]*)/)
  return match ? decodeURIComponent(match[1]) : null
}

export function setAuthListeners(listeners = {}) {
  authListeners = { onSession: listeners.onSession || (() => {}), onFailure: listeners.onFailure || (() => {}) }
}

export function applyAuthSession(payload) {
  authSession = { accessToken: payload?.accessToken || null, csrfToken: payload?.csrfToken || null }
  if (authSession.accessToken) authListeners.onSession(payload)
}

export function clearAuthSession() {
  authSession = { accessToken: null, csrfToken: null }
  authListeners.onFailure()
}

function friendlyError(error) {
  const message = error.response?.data?.message
  if (message) return new Error(message)
  if (error.request) return new Error('Network error — please check your connection and API configuration.')
  return new Error(error.message || 'Something went wrong.')
}

export async function refreshSession() {
  if (refreshInFlight) return refreshInFlight
  const csrfToken = authSession.csrfToken || csrfCookie()
  refreshInFlight = refreshClient.post('/auth/refresh.php', {}, {
    headers: csrfToken ? { 'X-CSRF-Token': csrfToken } : {},
  }).then((response) => {
    const payload = response.data?.data
    if (!payload?.accessToken || !payload?.csrfToken) throw new Error('Invalid session response.')
    applyAuthSession(payload)
    return payload
  }).catch((error) => {
    authSession = { accessToken: null, csrfToken: null }
    authListeners.onFailure()
    throw friendlyError(error)
  }).finally(() => { refreshInFlight = null })
  return refreshInFlight
}

api.interceptors.request.use((config) => {
  const method = (config.method || 'get').toLowerCase()
  config.headers = config.headers || {}
  if (authSession.accessToken) config.headers.Authorization = `Bearer ${authSession.accessToken}`
  if (['post', 'put', 'patch', 'delete'].includes(method) && authSession.csrfToken) config.headers['X-CSRF-Token'] = authSession.csrfToken
  return config
})

api.interceptors.response.use(
  (response) => response,
  async (error) => {
    const original = error.config || {}
    const isAuthRequest = String(original.url || '').includes('/auth/')
    if (error.response?.status === 401 && !original._retry && !isAuthRequest && authSession.csrfToken) {
      original._retry = true
      try {
        await refreshSession()
        return api(original)
      } catch {
        // The user receives a clear session-expired response below.
      }
    }
    return Promise.reject(friendlyError(error))
  },
)

async function request(call) {
  const response = await call()
  return response.data
}

export const authAPI = {
  register: (data) => request(() => api.post('/auth/register.php', data)),
  login: async (data) => {
    const response = await request(() => api.post('/auth/login.php', data))
    applyAuthSession(response.data)
    return response
  },
  logout: async (scope = 'current') => {
    const response = await request(() => api.post('/auth/logout.php', { scope }))
    clearAuthSession()
    return response
  },
  forgotPassword: (identity) => request(() => api.post('/auth/forgot-password.php', { identity })),
  resetPassword: (data) => request(() => api.post('/auth/reset-password.php', data)),
  verifyEmail: (token) => request(() => api.post('/auth/verify-email.php', { token })),
  me: () => request(() => api.get('/auth/me.php')),
  sessions: () => request(() => api.get('/auth/sessions.php')),
  revokeSession: (sessionId) => request(() => api.delete('/auth/sessions.php', { data: { sessionId } })),
  changePassword: (data) => request(() => api.post('/auth/change-password.php', data)),
}

export const userAPI = {
  getAll: () => request(() => api.get('/users.php')),
  create: (userData) => request(() => api.post('/users.php', userData)),
  update: (userId, userData) => request(() => api.put('/users.php', { id: userId, ...userData })),
  delete: (userId) => request(() => api.delete('/users.php', { data: { id: userId } })),
}

export const categoryAPI = {
  getAll: () => request(() => api.get('/categories.php')),
  create: (categoryData) => request(() => api.post('/categories.php', categoryData)),
  update: (categoryId, categoryData) => request(() => api.put('/categories.php', { id: categoryId, ...categoryData })),
  delete: (categoryId) => request(() => api.delete('/categories.php', { data: { id: categoryId } })),
}

export const productAPI = {
  getAll: (params = {}) => {
    const clean = {}
    Object.entries(params).forEach(([key, value]) => {
      if (value === '' || value === false || value === null || value === undefined || key === 'date_filter') return
      clean[key] = value
    })
    return request(() => api.get('/products.php', { params: clean }))
  },
  getById: (productId) => request(() => api.get('/products.php', { params: { id: productId } })),
  create: (productData) => request(() => api.post('/products.php', productData)),
  update: (productId, productData) => request(() => api.put('/products.php', { id: productId, ...productData })),
  delete: (productId) => request(() => api.delete('/products.php', { data: { id: productId } })),
}

export default api
