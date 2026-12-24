import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { apiRequest } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import { Button } from '../components/Button'
import { ConfirmButton } from '../components/ConfirmButton'
import { ManagedPitchCard } from '../components/ManagedPitchCard'
import { Message } from '../components/Message'
import { PitchForm } from '../components/PitchForm'
import { SportsCenterForm } from '../components/SportsCenterForm'
import { useApi } from '../hooks/useApi'
import { useSubmit } from '../hooks/useSubmit'
import type { SportsCenter } from '../types'
import { canManageCenter } from '../utils/permissions'

export function ManageCenterPage() {
  const { id } = useParams()
  const { user } = useAuth()
  const navigate = useNavigate()
  const [openForm, setOpenForm] = useState<'center' | 'pitch' | null>(null)
  const { data: center, error, isLoading, reload } = useApi<SportsCenter>(`/sports-centers/${id}`)
  const { submit, isSubmitting, error: deleteError } = useSubmit()

  if (isLoading) {
    return <Message text="Učitavanje..." />
  }

  if (error || !center) {
    return <Message type="error" text={error ?? 'Centar nije pronađen.'} />
  }

  if (!canManageCenter(user, center)) {
    return <Message type="error" text="Ovo nije tvoj centar." />
  }

  const pitches = center.pitches ?? []

  function handleSaved() {
    setOpenForm(null)
    reload()
  }

  function handleDelete() {
    submit(async () => {
      await apiRequest(`/sports-centers/${id}`, { method: 'DELETE' })
      navigate('/panel')
    })
  }

  return (
    <>
      <Link to="/panel">Nazad na panel</Link>
      <h1>{center.name}</h1>

      {openForm === 'center' ? (
        <SportsCenterForm center={center} onSaved={handleSaved} onCancel={() => setOpenForm(null)} />
      ) : (
        <>
          <p className="muted">
            {center.address}, {center.city}
          </p>
          <p>{center.description}</p>
          <div className="button-row">
            <Button onClick={() => setOpenForm('center')}>Izmeni podatke</Button>
            <ConfirmButton
              label="Obriši centar"
              confirmLabel={isSubmitting ? 'Brisanje...' : 'Da, obriši centar i terene'}
              disabled={isSubmitting}
              onConfirm={handleDelete}
            />
          </div>
          {deleteError && <Message type="error" text={deleteError} />}
        </>
      )}

      <h2>Tereni</h2>
      {openForm === 'pitch' ? (
        <PitchForm centerId={center.id} onSaved={handleSaved} onCancel={() => setOpenForm(null)} />
      ) : (
        <div className="toolbar">
          <Button onClick={() => setOpenForm('pitch')}>Dodaj teren</Button>
        </div>
      )}

      {pitches.length === 0 && <Message text="Ovaj centar još nema terena." />}
      <div className="grid">
        {pitches.map((pitch) => (
          <ManagedPitchCard key={pitch.id} pitch={pitch} onChanged={reload} />
        ))}
      </div>
    </>
  )
}
