import { useState } from 'react'
import type { FormEvent } from 'react'
import { apiRequest } from '../api/client'
import { useSubmit } from '../hooks/useSubmit'
import type { Pitch } from '../types'
import { Button } from './Button'
import { Input } from './Input'
import { Message } from './Message'

interface PitchFormProps {
  centerId: number
  pitch?: Pitch
  onSaved: () => void
  onCancel: () => void
}

export function PitchForm({ centerId, pitch, onSaved, onCancel }: PitchFormProps) {
  const [name, setName] = useState(pitch?.name ?? '')
  const [players, setPlayers] = useState(String(pitch?.players_per_team ?? 5))
  const [price, setPrice] = useState(String(pitch?.price_per_hour ?? ''))
  const [isIndoor, setIsIndoor] = useState(pitch?.is_indoor ?? false)
  const { submit, isSubmitting, error, fieldErrors } = useSubmit()

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    submit(async () => {
      await apiRequest(pitch ? `/pitches/${pitch.id}` : `/sports-centers/${centerId}/pitches`, {
        method: pitch ? 'PUT' : 'POST',
        body: { name, players_per_team: Number(players), price_per_hour: Number(price), is_indoor: isIndoor },
      })
      onSaved()
    })
  }

  return (
    <form className="form" onSubmit={handleSubmit}>
      {error && <Message type="error" text={error} />}
      <Input
        label="Naziv terena"
        required
        maxLength={255}
        value={name}
        onChange={(event) => setName(event.target.value)}
        error={fieldErrors.name?.[0]}
      />
      <Input
        label="Igrača po timu"
        type="number"
        required
        min={3}
        max={11}
        value={players}
        onChange={(event) => setPlayers(event.target.value)}
        error={fieldErrors.players_per_team?.[0]}
      />
      <Input
        label="Cena po satu (RSD)"
        type="number"
        required
        min={0}
        max={100000}
        step="0.01"
        value={price}
        onChange={(event) => setPrice(event.target.value)}
        error={fieldErrors.price_per_hour?.[0]}
      />
      <div className="button-row" role="group" aria-label="Vrsta terena">
        <Button
          variant={isIndoor ? 'secondary' : 'primary'}
          aria-pressed={!isIndoor}
          onClick={() => setIsIndoor(false)}
        >
          Otvoren
        </Button>
        <Button
          variant={isIndoor ? 'primary' : 'secondary'}
          aria-pressed={isIndoor}
          onClick={() => setIsIndoor(true)}
        >
          Zatvoren
        </Button>
      </div>
      <div className="button-row">
        <Button type="submit" disabled={isSubmitting}>
          {isSubmitting ? 'Čuvanje...' : 'Sačuvaj teren'}
        </Button>
        <Button variant="secondary" disabled={isSubmitting} onClick={onCancel}>
          Odustani
        </Button>
      </div>
    </form>
  )
}
