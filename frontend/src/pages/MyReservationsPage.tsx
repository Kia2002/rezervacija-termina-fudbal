import { Link } from 'react-router'
import { Message } from '../components/Message'
import { ReservationCard } from '../components/ReservationCard'
import { useApi } from '../hooks/useApi'
import type { Reservation } from '../types'
import { currentTime } from '../utils/slots'

export function MyReservationsPage() {
  const { data: reservations, error, isLoading, reload } = useApi<Reservation[]>('/reservations')

  if (isLoading) {
    return <Message text="Učitavanje..." />
  }

  if (error || !reservations) {
    return <Message type="error" text={error ?? 'Rezervacije nisu dostupne.'} />
  }

  const now = currentTime()
  const mine = reservations.filter((reservation) => reservation.is_mine)
  const isUpcoming = (reservation: Reservation) => reservation.status === 'active' && reservation.ends_at > now
  const upcoming = mine.filter(isUpcoming).reverse()
  const history = mine.filter((reservation) => !isUpcoming(reservation))

  return (
    <>
      <h1>Moje rezervacije</h1>

      <h2>Predstojeći termini</h2>
      {upcoming.length === 0 && (
        <p>
          Nemaš zakazanih termina. <Link to="/">Pronađi teren</Link>
        </p>
      )}
      <div className="grid">
        {upcoming.map((reservation) => (
          <ReservationCard key={reservation.id} reservation={reservation} onChanged={reload} />
        ))}
      </div>

      <h2>Istorija</h2>
      {history.length === 0 && <Message text="Još nema završenih ni otkazanih termina." />}
      <div className="grid">
        {history.map((reservation) => (
          <ReservationCard key={reservation.id} reservation={reservation} onChanged={reload} />
        ))}
      </div>
    </>
  )
}
