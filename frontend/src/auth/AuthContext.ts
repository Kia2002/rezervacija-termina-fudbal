import { createContext, useContext } from 'react'
import type { User } from '../types'

export interface RegisterData {
  name: string
  email: string
  password: string
  password_confirmation: string
}

interface AuthContextValue {
  user: User | null
  isLoading: boolean
  login: (email: string, password: string) => Promise<void>
  register: (data: RegisterData) => Promise<void>
  logout: () => Promise<void>
}

export const AuthContext = createContext<AuthContextValue | null>(null)

export function useAuth() {
  const context = useContext(AuthContext)

  if (!context) {
    throw new Error('useAuth mora da se koristi unutar AuthProvider komponente.')
  }

  return context
}
