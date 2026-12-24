import { Link, NavLink, Outlet, useNavigate } from 'react-router'
import { useAuth } from '../auth/AuthContext'
import { roleNames } from '../utils/roles'
import { Button } from './Button'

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
                {user.role === 'admin' && <NavLink to="/korisnici">Korisnici</NavLink>}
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
