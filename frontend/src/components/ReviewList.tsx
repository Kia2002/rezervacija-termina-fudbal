import { useApi } from '../hooks/useApi'
import type { Review } from '../types'
import { Card } from './Card'
import { Message } from './Message'

export function ReviewList({ pitchId }: { pitchId: number }) {
  const { data: reviews, error, isLoading } = useApi<Review[]>(`/pitches/${pitchId}/reviews`)

  if (isLoading) {
    return <Message text="Učitavanje recenzija..." />
  }

  if (error || !reviews) {
    return <Message type="error" text={error ?? 'Recenzije nisu dostupne.'} />
  }

  if (reviews.length === 0) {
    return <Message text="Još nema recenzija." />
  }

  return (
    <div className="grid">
      {reviews.map((review) => (
        <Card key={review.id} title={`Ocena ${review.rating} od 5`} subtitle={review.author_name}>
          {review.comment && <p>{review.comment}</p>}
        </Card>
      ))}
    </div>
  )
}
