import { Navigate, Outlet, useLocation } from 'react-router'
import { useAuth } from '../auth/AuthContext'
import type { UserRole } from '../types'
import { Message } from './Message'

interface ProtectedRouteProps {
  roles?: UserRole[]
}

export function ProtectedRoute({ roles }: ProtectedRouteProps) {
  const { user, isLoading } = useAuth()
  const location = useLocation()

  if (isLoading) {
    return <Message text="Učitavanje..." />
  }

  if (!user) {
    return <Navigate to="/prijava" state={{ from: location.pathname }} replace />
  }

  if (roles && !roles.includes(user.role)) {
    return <Message type="error" text="Nemaš dozvolu za ovu stranicu." />
  }

  return <Outlet />
}
