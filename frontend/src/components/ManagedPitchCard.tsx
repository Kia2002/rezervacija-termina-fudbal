import { useState } from 'react'
import { apiRequest } from '../api/client'
import { useSubmit } from '../hooks/useSubmit'
import type { Pitch } from '../types'
import { Button } from './Button'
import { Card } from './Card'
import { ConfirmButton } from './ConfirmButton'
import { Message } from './Message'
import { PitchForm } from './PitchForm'

interface ManagedPitchCardProps {
  pitch: Pitch
  onChanged: () => void
}

export function ManagedPitchCard({ pitch, onChanged }: ManagedPitchCardProps) {
  const [isEditing, setIsEditing] = useState(false)
  const { submit, isSubmitting, error } = useSubmit()

  function handleSaved() {
    setIsEditing(false)
    onChanged()
  }

  function handleDelete() {
    submit(async () => {
      await apiRequest(`/pitches/${pitch.id}`, { method: 'DELETE' })
      onChanged()
    })
  }

  if (isEditing) {
    return (
      <Card title={`Izmena: ${pitch.name}`}>
        <PitchForm
          centerId={pitch.sports_center_id}
          pitch={pitch}
          onSaved={handleSaved}
          onCancel={() => setIsEditing(false)}
        />
      </Card>
    )
  }

  return (
    <Card
      title={pitch.name}
      subtitle={`${pitch.players_per_team} na ${pitch.players_per_team}, ${pitch.is_indoor ? 'zatvoren' : 'otvoren'} teren`}
      actions={
        <div className="button-row">
          <Button onClick={() => setIsEditing(true)}>Izmeni</Button>
          <ConfirmButton
            label="Obriši"
            confirmLabel={isSubmitting ? 'Brisanje...' : 'Da, obriši'}
            disabled={isSubmitting}
            onConfirm={handleDelete}
          />
        </div>
      }
    >
      <p className="price">{pitch.price_per_hour.toLocaleString('sr-Latn-RS')} RSD po satu</p>
      {error && <Message type="error" text={error} />}
    </Card>
  )
}
