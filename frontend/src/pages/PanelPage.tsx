import { useState } from 'react'
import { Link } from 'react-router'
import { useAuth } from '../auth/AuthContext'
import { Button } from '../components/Button'
import { Card } from '../components/Card'
import { Message } from '../components/Message'
import { SportsCenterForm } from '../components/SportsCenterForm'
import { useApi } from '../hooks/useApi'
import type { SportsCenter } from '../types'
import { canManageCenter } from '../utils/permissions'

export function PanelPage() {
  const { user } = useAuth()
  const [isAdding, setIsAdding] = useState(false)
  const { data, error, isLoading, reload } = useApi<SportsCenter[]>('/sports-centers')

  if (isLoading) {
    return <Message text="Učitavanje..." />
  }

  if (error || !data) {
    return <Message type="error" text={error ?? 'Centri nisu dostupni.'} />
  }

  const centers = data.filter((center) => canManageCenter(user, center))

  function handleSaved() {
    setIsAdding(false)
    reload()
  }

  return (
    <>
      <h1>{user?.role === 'admin' ? 'Svi centri' : 'Moji centri'}</h1>
      <div className="toolbar">
        {user?.role === 'owner' && !isAdding && <Button onClick={() => setIsAdding(true)}>Dodaj centar</Button>}
        <Link className="button button-secondary" to="/panel/rezervacije">
          Rezervacije na terenima
        </Link>
      </div>

      {isAdding && (
        <section>
          <h2>Novi centar</h2>
          <SportsCenterForm onSaved={handleSaved} onCancel={() => setIsAdding(false)} />
        </section>
      )}

      {centers.length === 0 && <Message text="Još nema centara." />}
      <div className="grid">
        {centers.map((center) => (
          <Card
            key={center.id}
            title={center.name}
            subtitle={`${center.address}, ${center.city}`}
            actions={
              <Link className="button button-primary" to={`/panel/centri/${center.id}`}>
                Uredi centar i terene
              </Link>
            }
          >
            <p>Broj terena: {center.pitches_count}</p>
          </Card>
        ))}
      </div>
    </>
  )
}
