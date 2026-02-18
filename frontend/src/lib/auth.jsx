import React from 'react'
import { useQuery } from '@tanstack/react-query'
import { http, setToken as storeToken } from '../api/http'

const AuthCtx = React.createContext(null)

export function AuthProvider({ children }) {
  const [token, setToken] = React.useState(localStorage.getItem('token') || '')

  const meQuery = useQuery({
    queryKey: ['me', token],
    enabled: Boolean(token),
    queryFn: async () => {
      const { data } = await http.get('/me')
      return data
    },
    retry: false,
  })

  const login = async (email, password) => {
    const { data } = await http.post('/auth/login', { email, password })
    storeToken(data.token)
    setToken(data.token)
    return data
  }

  const logout = async () => {
    try { await http.post('/auth/logout') } catch {}
    storeToken('')
    localStorage.removeItem('token')
    setToken('')
  }

  const value = {
    token,
    me: meQuery.data || null,
    meLoading: meQuery.isLoading,
    meError: meQuery.isError,
    login,
    logout,
    refetchMe: meQuery.refetch,
  }

  return <AuthCtx.Provider value={value}>{children}</AuthCtx.Provider>
}

export function useAuth() {
  const ctx = React.useContext(AuthCtx)
  if (!ctx) throw new Error('useAuth must be used within AuthProvider')
  return ctx
}
