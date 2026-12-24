import { Link } from 'react-router'

export function NotFoundPage() {
  return (
    <>
      <h1>Stranica ne postoji</h1>
      <Link to="/">Nazad na početnu</Link>
    </>
  )
}
