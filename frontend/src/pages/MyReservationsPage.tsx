import { Link } from 'react-router'
import { Message } from '../components/Message'
import { ReservationGroups } from '../components/ReservationGroups'
import { useApi } from '../hooks/useApi'
import type { Reservation } from '../types'

export function MyReservationsPage() {
  const { data: reservations, error, isLoading, reload } = useApi<Reservation[]>('/reservations')

  if (isLoading) {
    return <Message text="Učitavanje..." />
  }

  if (error || !reservations) {
    return <Message type="error" text={error ?? 'Rezervacije nisu dostupne.'} />
  }

  return (
    <>
      <h1>Moje rezervacije</h1>
      <ReservationGroups
        reservations={reservations.filter((reservation) => reservation.is_mine)}
        emptyUpcoming={
          <p>
            Nemaš zakazanih termina. <Link to="/">Pronađi teren</Link>
          </p>
        }
        onChanged={reload}
      />
    </>
  )
}
