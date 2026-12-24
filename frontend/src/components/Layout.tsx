import { Link, NavLink, Outlet } from 'react-router'

export function Layout() {
  return (
    <>
      <header className="header">
        <div className="container header-content">
          <Link to="/" className="logo">
            Termin za fudbal
          </Link>
          <nav>
            <NavLink to="/">Centri</NavLink>
          </nav>
        </div>
      </header>
      <main className="container">
        <Outlet />
      </main>
    </>
  )
}
