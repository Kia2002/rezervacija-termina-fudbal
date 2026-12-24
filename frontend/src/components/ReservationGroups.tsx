import type { ReactNode } from 'react'
import type { Reservation } from '../types'
import { currentTime } from '../utils/slots'
import { Message } from './Message'
import { ReservationCard } from './ReservationCard'

interface ReservationGroupsProps {
  reservations: Reservation[]
  emptyUpcoming: ReactNode
  onChanged: () => void
}

export function ReservationGroups({ reservations, emptyUpcoming, onChanged }: ReservationGroupsProps) {
  const now = currentTime()
  const isUpcoming = (reservation: Reservation) => reservation.status === 'active' && reservation.ends_at > now
  const upcoming = reservations.filter(isUpcoming).reverse()
  const history = reservations.filter((reservation) => !isUpcoming(reservation))

  return (
    <>
      <h2>Predstojeći termini</h2>
      {upcoming.length === 0 && emptyUpcoming}
      <div className="grid">
        {upcoming.map((reservation) => (
          <ReservationCard key={reservation.id} reservation={reservation} onChanged={onChanged} />
        ))}
      </div>

      <h2>Istorija</h2>
      {history.length === 0 && <Message text="Još nema završenih ni otkazanih termina." />}
      <div className="grid">
        {history.map((reservation) => (
          <ReservationCard key={reservation.id} reservation={reservation} onChanged={onChanged} />
        ))}
      </div>
    </>
  )
}
