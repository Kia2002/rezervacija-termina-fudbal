import { apiRequest } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import { useSubmit } from '../hooks/useSubmit'
import type { Reservation, ReservationStatus } from '../types'
import { formatDate, formatTime } from '../utils/dates'
import { currentTime } from '../utils/slots'
import { Card } from './Card'
import { ConfirmButton } from './ConfirmButton'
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
  const { submit, isSubmitting, error } = useSubmit()

  const { pitch, review } = reservation
  const now = currentTime()
  const status = reservation.status === 'active' && reservation.ends_at <= now ? 'finished' : reservation.status
  const canCancel = status === 'active' && reservation.starts_at > now
  const canReview =
    status === 'finished' &&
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
            <ConfirmButton
              label="Otkaži termin"
              confirmLabel={isSubmitting ? 'Otkazivanje...' : 'Da, otkaži'}
              disabled={isSubmitting}
              onConfirm={handleCancel}
            />
          </div>
        )
      }
    >
      {!reservation.is_mine && <p>Rezervisao/la: {reservation.player_name}</p>}
      <p>Status: {statusNames[status]}</p>
      <p className="price">{reservation.total_price.toLocaleString('sr-Latn-RS')} RSD</p>
      {error && <Message type="error" text={error} />}
      {review && (
        <p>
          {reservation.is_mine ? 'Tvoja ocena' : 'Ocena igrača'}: {review.rating} od 5{review.comment && `, „${review.comment}“`}
        </p>
      )}
      {canReview && <ReviewForm reservationId={reservation.id} onSaved={onChanged} />}
    </Card>
  )
}
