import { Link, NavLink, Outlet, useNavigate } from 'react-router'
import { useAuth } from '../auth/AuthContext'
import type { UserRole } from '../types'
import { Button } from './Button'

const roleNames: Record<UserRole, string> = {
  player: 'igrač',
  owner: 'vlasnik',
  admin: 'admin',
}

export function Layout() {
  const { user, isLoading, logout } = useAuth()
  const navigate = useNavigate()

  async function handleLogout() {
    await logout().catch(() => undefined)
    navigate('/prijava')
  }

  return (
    <>
      <header className="header">
        <div className="container header-content">
          <Link to="/" className="logo">
            Termin za fudbal
          </Link>
          <nav>
            <NavLink to="/">Centri</NavLink>
            {!isLoading && !user && (
              <>
                <NavLink to="/prijava">Prijava</NavLink>
                <NavLink to="/registracija">Registracija</NavLink>
              </>
            )}
            {user && (
              <>
                <NavLink to="/moje-rezervacije">Moje rezervacije</NavLink>
                {user.role !== 'player' && <NavLink to="/panel">Panel</NavLink>}
                <span>
                  {user.name} ({roleNames[user.role]})
                </span>
                <Button variant="secondary" onClick={handleLogout}>
                  Odjavi se
                </Button>
              </>
            )}
          </nav>
        </div>
      </header>
      <main className="container">
        <Outlet />
      </main>
    </>
  )
}
