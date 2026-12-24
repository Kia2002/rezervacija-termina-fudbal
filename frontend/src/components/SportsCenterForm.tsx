import { useState } from 'react'
import type { FormEvent } from 'react'
import { apiRequest } from '../api/client'
import { useSubmit } from '../hooks/useSubmit'
import type { SportsCenter } from '../types'
import { Button } from './Button'
import { Input } from './Input'
import { Message } from './Message'

interface SportsCenterFormProps {
  center?: SportsCenter
  onSaved: () => void
  onCancel: () => void
}

export function SportsCenterForm({ center, onSaved, onCancel }: SportsCenterFormProps) {
  const [name, setName] = useState(center?.name ?? '')
  const [city, setCity] = useState(center?.city ?? '')
  const [address, setAddress] = useState(center?.address ?? '')
  const [description, setDescription] = useState(center?.description ?? '')
  const { submit, isSubmitting, error, fieldErrors } = useSubmit()

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    submit(async () => {
      await apiRequest(center ? `/sports-centers/${center.id}` : '/sports-centers', {
        method: center ? 'PUT' : 'POST',
        body: { name, city, address, description: description.trim() || null },
      })
      onSaved()
    })
  }

  return (
    <form className="form" onSubmit={handleSubmit}>
      {error && <Message type="error" text={error} />}
      <Input
        label="Naziv centra"
        required
        maxLength={255}
        value={name}
        onChange={(event) => setName(event.target.value)}
        error={fieldErrors.name?.[0]}
      />
      <Input
        label="Grad"
        required
        maxLength={255}
        value={city}
        onChange={(event) => setCity(event.target.value)}
        error={fieldErrors.city?.[0]}
      />
      <Input
        label="Adresa"
        required
        maxLength={255}
        value={address}
        onChange={(event) => setAddress(event.target.value)}
        error={fieldErrors.address?.[0]}
      />
      <Input
        label="Opis (nije obavezan)"
        maxLength={2000}
        value={description}
        onChange={(event) => setDescription(event.target.value)}
        error={fieldErrors.description?.[0]}
      />
      <div className="button-row">
        <Button type="submit" disabled={isSubmitting}>
          {isSubmitting ? 'Čuvanje...' : 'Sačuvaj centar'}
        </Button>
        <Button variant="secondary" disabled={isSubmitting} onClick={onCancel}>
          Odustani
        </Button>
      </div>
    </form>
  )
}
