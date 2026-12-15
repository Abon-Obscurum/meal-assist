import { createContext, useContext, useEffect, useState, type ReactNode } from 'react'
import { getToken, setToken } from './api/client'

type Auth = { loggedIn: boolean; login: (token: string) => void; logout: () => void }

const AuthContext = createContext<Auth | null>(null)

export function AuthProvider({ children }: { children: ReactNode }) {
  const [loggedIn, setLoggedIn] = useState(() => getToken() !== null)

  useEffect(() => {
    const onLogout = () => setLoggedIn(false)
    window.addEventListener('auth:logout', onLogout)
    return () => window.removeEventListener('auth:logout', onLogout)
  }, [])

  const login = (token: string) => {
    setToken(token)
    setLoggedIn(true)
  }
  const logout = () => {
    setToken(null)
    setLoggedIn(false)
  }

  return <AuthContext value={{ loggedIn, login, logout }}>{children}</AuthContext>
}

export function useAuth() {
  const ctx = useContext(AuthContext)
  if (!ctx) throw new Error('useAuth braucht AuthProvider')
  return ctx
}
