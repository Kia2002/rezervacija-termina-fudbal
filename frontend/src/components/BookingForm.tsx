import { useState } from 'react'
import { Link, useLocation } from 'react-router'
import { apiRequest } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import { useApi } from '../hooks/useApi'
import { useSubmit } from '../hooks/useSubmit'
import type { BusySlot, Pitch } from '../types'
import { buildSlots, currentTime, findDurations, formatHour } from '../utils/slots'
import { Button } from './Button'
import { Message } from './Message'
import { WeatherInfo } from './WeatherInfo'

const statusNames = { free: 'slobodno', busy: 'zauzeto', past: 'prošlo' }

interface BookingFormProps {
  pitch: Pitch
  date: string
}

export function BookingForm({ pitch, date }: BookingFormProps) {
  const { user } = useAuth()
  const location = useLocation()
  const [startHour, setStartHour] = useState<number | null>(null)
  const [hours, setHours] = useState(1)
  const [success, setSuccess] = useState<string | null>(null)
  const { data: busySlots, error, isLoading, reload } = useApi<BusySlot[]>(`/pitches/${pitch.id}/busy-slots?date=${date}`)
  const { submit, clearErrors, isSubmitting, error: submitError } = useSubmit()

  if (isLoading) {
    return <Message text="Učitavanje termina..." />
  }

  if (error || !busySlots) {
    return <Message type="error" text={error ?? 'Termini nisu dostupni.'} />
  }

  const slots = buildSlots(date, busySlots, currentTime())
  const durations = startHour === null ? [] : findDurations(slots, startHour)

  function selectHour(hour: number) {
    setStartHour(hour)
    selectDuration(1)
  }

  function selectDuration(duration: number) {
    setHours(duration)
    setSuccess(null)
    clearErrors()
  }

  function handleReserve(start: number) {
    setSuccess(null)
    submit(async () => {
      try {
        await apiRequest(`/pitches/${pitch.id}/reservations`, {
          method: 'POST',
          body: { starts_at: `${date} ${formatHour(start)}`, hours },
        })
        setSuccess(`Rezervisano od ${formatHour(start)} do ${formatHour(start + hours)}.`)
        setStartHour(null)
      } finally {
        reload()
      }
    })
  }

  return (
    <>
      <div className="slots">
        {slots.map(({ hour, status }) => (
          <Button
            key={hour}
            variant={hour === startHour ? 'primary' : 'secondary'}
            disabled={status !== 'free'}
            aria-pressed={hour === startHour}
            onClick={() => selectHour(hour)}
          >
            {formatHour(hour)}
            <small>{statusNames[status]}</small>
          </Button>
        ))}
      </div>

      {success && (
        <>
          <Message type="success" text={success} />
          <Link to="/moje-rezervacije">Pogledaj moje rezervacije</Link>
        </>
      )}
      {submitError && <Message type="error" text={submitError} />}

      {startHour !== null && durations.length > 0 && (
        <section>
          <h2>Koliko sati?</h2>
          <div className="toolbar">
            {durations.map((duration) => (
              <Button
                key={duration}
                variant={duration === hours ? 'primary' : 'secondary'}
                aria-pressed={duration === hours}
                onClick={() => selectDuration(duration)}
              >
                {duration} h
              </Button>
            ))}
          </div>
          <p>
            Od {formatHour(startHour)} do {formatHour(startHour + hours)}, ukupno{' '}
            <strong>{(pitch.price_per_hour * hours).toLocaleString('sr-Latn-RS')} RSD</strong>
          </p>
          {!pitch.is_indoor && <WeatherInfo pitchId={pitch.id} date={date} hour={startHour} />}
          {user ? (
            <Button disabled={isSubmitting} onClick={() => handleReserve(startHour)}>
              {isSubmitting ? 'Rezervisanje...' : 'Rezerviši'}
            </Button>
          ) : (
            <Link className="button button-primary" to="/prijava" state={{ from: location.pathname }}>
              Prijavi se da rezervišeš
            </Link>
          )}
        </section>
      )}
    </>
  )
}
