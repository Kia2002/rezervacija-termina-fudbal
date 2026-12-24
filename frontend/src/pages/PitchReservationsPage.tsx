import { Link } from 'react-router'
import { useAuth } from '../auth/AuthContext'
import { Message } from '../components/Message'
import { ReservationGroups } from '../components/ReservationGroups'
import { useApi } from '../hooks/useApi'
import type { Reservation } from '../types'
import { canManageCenter } from '../utils/permissions'

export function PitchReservationsPage() {
  const { user } = useAuth()
  const { data: reservations, error, isLoading, reload } = useApi<Reservation[]>('/reservations')

  if (isLoading) {
    return <Message text="Učitavanje..." />
  }

  if (error || !reservations) {
    return <Message type="error" text={error ?? 'Rezervacije nisu dostupne.'} />
  }

  const managed = reservations.filter(
    ({ pitch }) => pitch.sports_center !== undefined && canManageCenter(user, pitch.sports_center),
  )

  return (
    <>
      <Link to="/panel">Nazad na panel</Link>
      <h1>Rezervacije na terenima</h1>
      <ReservationGroups
        reservations={managed}
        emptyUpcoming={<Message text="Nema zakazanih termina." />}
        onChanged={reload}
      />
    </>
  )
}
