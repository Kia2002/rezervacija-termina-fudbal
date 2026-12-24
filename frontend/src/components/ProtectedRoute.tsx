import { Navigate, Outlet, useLocation } from 'react-router'
import { useAuth } from '../auth/AuthContext'
import { Message } from './Message'

export function ProtectedRoute() {
  const { user, isLoading } = useAuth()
  const location = useLocation()

  if (isLoading) {
    return <Message text="Učitavanje..." />
  }

  if (!user) {
    return <Navigate to="/prijava" state={{ from: location.pathname }} replace />
  }

  return <Outlet />
}
