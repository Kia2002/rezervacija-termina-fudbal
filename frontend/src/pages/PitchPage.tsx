import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { BookingForm } from '../components/BookingForm'
import { Input } from '../components/Input'
import { Message } from '../components/Message'
import { ReviewList } from '../components/ReviewList'
import { useApi } from '../hooks/useApi'
import type { Pitch } from '../types'
import { currentTime } from '../utils/slots'

export function PitchPage() {
  const { id } = useParams()
  const today = currentTime().slice(0, 10)
  const [date, setDate] = useState(today)
  const { data: pitch, error, isLoading } = useApi<Pitch>(`/pitches/${id}`)

  if (isLoading) {
    return <Message text="Učitavanje..." />
  }

  if (error || !pitch) {
    return <Message type="error" text={error ?? 'Teren nije pronađen.'} />
  }

  return (
    <>
      <Link to={`/centri/${pitch.sports_center_id}`}>Nazad na centar</Link>
      <h1>{pitch.name}</h1>
      <p className="muted">
        {pitch.sports_center?.name}, {pitch.players_per_team} na {pitch.players_per_team},{' '}
        {pitch.is_indoor ? 'zatvoren' : 'otvoren'} teren
      </p>
      <p className="price">{pitch.price_per_hour.toLocaleString('sr-Latn-RS')} RSD po satu</p>

      <h2>Izaberi termin</h2>
      <div className="toolbar">
        <Input label="Datum" type="date" min={today} value={date} onChange={(event) => setDate(event.target.value)} />
      </div>
      {date ? <BookingForm key={date} pitch={pitch} date={date} /> : <Message text="Izaberi datum." />}

      <h2>Recenzije</h2>
      <ReviewList pitchId={pitch.id} />
    </>
  )
}
