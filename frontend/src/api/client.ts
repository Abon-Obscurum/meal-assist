import createClient, { type Middleware } from 'openapi-fetch'
import type { paths } from './schema'

const TOKEN_KEY = 'token'

export const getToken = () => localStorage.getItem(TOKEN_KEY)
export const setToken = (token: string | null) =>
  token ? localStorage.setItem(TOKEN_KEY, token) : localStorage.removeItem(TOKEN_KEY)

const auth: Middleware = {
  onRequest({ request }) {
    const token = getToken()
    if (token) request.headers.set('Authorization', `Bearer ${token}`)
    request.headers.set('Accept', 'application/json')
    return request
  },
  onResponse({ response }) {
    // Token abgelaufen oder ungültig -> neu anmelden
    if (response.status === 401 && getToken()) {
      setToken(null)
      window.dispatchEvent(new Event('auth:logout'))
    }
  },
}

export const api = createClient<paths>({ baseUrl: '/api' })
api.use(auth)
