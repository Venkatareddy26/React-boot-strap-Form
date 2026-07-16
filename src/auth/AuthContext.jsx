import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import { authAPI, clearAuthSession, refreshSession, setAuthListeners } from '../services/api'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [ready, setReady] = useState(false)

  const acceptSession = useCallback((payload) => {
    setUser(payload?.user || null)
  }, [])
  const clearSession = useCallback(() => setUser(null), [])

  useEffect(() => {
    let alive = true
    setAuthListeners({
      onSession: (payload) => { if (alive) acceptSession(payload) },
      onFailure: () => { if (alive) clearSession() },
    })
    refreshSession().catch(() => {}).finally(() => { if (alive) setReady(true) })
    return () => {
      alive = false
      setAuthListeners()
    }
  }, [acceptSession, clearSession])

  const login = useCallback(async (credentials) => {
    const response = await authAPI.login(credentials)
    acceptSession(response.data)
    return response
  }, [acceptSession])

  const logout = useCallback(async (scope = 'current') => {
    try { await authAPI.logout(scope) } finally { clearAuthSession(); clearSession() }
  }, [clearSession])

  const value = useMemo(() => ({
    user,
    ready,
    isAuthenticated: Boolean(user),
    hasRole: (...roles) => roles.some((role) => user?.roles?.includes(role)),
    login,
    logout,
  }), [login, logout, ready, user])

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth() {
  const context = useContext(AuthContext)
  if (!context) throw new Error('useAuth must be used inside AuthProvider')
  return context
}
