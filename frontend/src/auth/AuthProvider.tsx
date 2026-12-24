import { useEffect, useState } from 'react'
import type { ReactNode } from 'react'
import { ApiError, apiGet, apiRequest } from '../api/client'
import type { User } from '../types'
import { AuthContext } from './AuthContext'
import type { RegisterData } from './AuthContext'
import { getToken, removeToken, saveToken } from './token'

interface AuthResponse {
  user: User
  token: string
}

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null)
  const [isLoading, setIsLoading] = useState(() => getToken() !== null)

  useEffect(() => {
    if (!getToken()) {
      return
    }

    const controller = new AbortController()

    async function loadUser() {
      try {
        setUser(await apiGet<User>('/me', controller.signal))
      } catch (error) {
        if (error instanceof ApiError && error.status === 401) {
          removeToken()
        }
      }

      if (!controller.signal.aborted) {
        setIsLoading(false)
      }
    }

    loadUser()

    return () => controller.abort()
  }, [])

  function startSession({ user, token }: AuthResponse) {
    saveToken(token)
    setUser(user)
  }

  async function login(email: string, password: string) {
    startSession(await apiRequest<AuthResponse>('/login', { method: 'POST', body: { email, password } }))
  }

  async function register(data: RegisterData) {
    startSession(await apiRequest<AuthResponse>('/register', { method: 'POST', body: data }))
  }

  async function logout() {
    try {
      await apiRequest('/logout', { method: 'POST' })
    } finally {
      removeToken()
      setUser(null)
    }
  }

  return <AuthContext value={{ user, isLoading, login, register, logout }}>{children}</AuthContext>
}
