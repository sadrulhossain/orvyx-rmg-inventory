import { createClient } from '@orvyx/api-client'
import { getValidToken, refreshTokens } from './auth/oauth'
import { useAuth } from './auth/store'
import { config } from './lib/config'
import { batchHeaders } from './station/batch'

/** The one API client. A 401 triggers one token refresh and a retry; if that fails the session is cleared. */
export const api = createClient({
  baseUrl: config.apiBase(),
  getToken: getValidToken,
  headers: batchHeaders,
  onUnauthorized: async () => {
    const renewed = await refreshTokens()
    if (!renewed) useAuth.getState().clear()

    return renewed
  },
})
