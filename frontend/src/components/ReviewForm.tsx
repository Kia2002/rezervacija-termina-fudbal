import { useState } from 'react'
import type { FormEvent } from 'react'
import { apiRequest } from '../api/client'
import { useSubmit } from '../hooks/useSubmit'
import { Button } from './Button'
import { Input } from './Input'
import { Message } from './Message'

const RATINGS = [1, 2, 3, 4, 5]

interface ReviewFormProps {
  reservationId: number
  onSaved: () => void
}

export function ReviewForm({ reservationId, onSaved }: ReviewFormProps) {
  const [rating, setRating] = useState(5)
  const [comment, setComment] = useState('')
  const { submit, isSubmitting, error, fieldErrors } = useSubmit()

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    submit(async () => {
      await apiRequest(`/reservations/${reservationId}/review`, {
        method: 'POST',
        body: { rating, comment: comment.trim() || null },
      })
      onSaved()
    })
  }

  return (
    <form className="form" onSubmit={handleSubmit}>
      {error && <Message type="error" text={error} />}
      <div className="button-row" role="group" aria-label="Ocena od 1 do 5">
        {RATINGS.map((value) => (
          <Button
            key={value}
            variant={value === rating ? 'primary' : 'secondary'}
            aria-pressed={value === rating}
            onClick={() => setRating(value)}
          >
            {value}
          </Button>
        ))}
      </div>
      <Input
        label="Komentar (nije obavezan)"
        maxLength={1000}
        value={comment}
        onChange={(event) => setComment(event.target.value)}
        error={fieldErrors.comment?.[0]}
      />
      <Button type="submit" disabled={isSubmitting}>
        {isSubmitting ? 'Slanje...' : 'Pošalji ocenu'}
      </Button>
    </form>
  )
}
