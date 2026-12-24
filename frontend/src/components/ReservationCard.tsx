import { useState } from 'react'
import { apiRequest } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import { useSubmit } from '../hooks/useSubmit'
import type { Reservation, ReservationStatus } from '../types'
import { formatDate, formatTime } from '../utils/dates'
import { currentTime } from '../utils/slots'
import { Button } from './Button'
import { Card } from './Card'
import { Message } from './Message'
import { ReviewForm } from './ReviewForm'

const statusNames: Record<ReservationStatus, string> = {
  active: 'zakazan',
  finished: 'završen',
  cancelled: 'otkazan',
}

interface ReservationCardProps {
  reservation: Reservation
  onChanged: () => void
}

export function ReservationCard({ reservation, onChanged }: ReservationCardProps) {
  const { user } = useAuth()
  const [isConfirming, setIsConfirming] = useState(false)
  const { submit, isSubmitting, error } = useSubmit()

  const { pitch, review, status } = reservation
  const now = currentTime()
  const canCancel = status === 'active' && reservation.starts_at > now
  const canReview =
    status !== 'cancelled' &&
    reservation.ends_at <= now &&
    !review &&
    reservation.is_mine &&
    pitch.sports_center?.owner_id !== user?.id

  function handleCancel() {
    submit(async () => {
      await apiRequest(`/reservations/${reservation.id}/cancel`, { method: 'PATCH' })
      onChanged()
    })
  }

  return (
    <Card
      title={`${formatDate(reservation.starts_at)}, ${formatTime(reservation.starts_at)}–${formatTime(reservation.ends_at)}`}
      subtitle={`${pitch.name}, ${pitch.sports_center?.name}`}
      actions={
        canCancel && (
          <div className="button-row">
            {isConfirming ? (
              <>
                <Button variant="danger" disabled={isSubmitting} onClick={handleCancel}>
                  {isSubmitting ? 'Otkazivanje...' : 'Da, otkaži'}
                </Button>
                <Button variant="secondary" disabled={isSubmitting} onClick={() => setIsConfirming(false)}>
                  Ne
                </Button>
              </>
            ) : (
              <Button variant="secondary" onClick={() => setIsConfirming(true)}>
                Otkaži termin
              </Button>
            )}
          </div>
        )
      }
    >
      <p>Status: {statusNames[status]}</p>
      <p className="price">{reservation.total_price.toLocaleString('sr-Latn-RS')} RSD</p>
      {error && <Message type="error" text={error} />}
      {review && (
        <p>
          Tvoja ocena: {review.rating} od 5{review.comment && `, „${review.comment}“`}
        </p>
      )}
      {canReview && <ReviewForm reservationId={reservation.id} onSaved={onChanged} />}
    </Card>
  )
}
