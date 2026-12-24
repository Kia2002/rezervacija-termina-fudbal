import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { Card } from '../components/Card'
import { Input } from '../components/Input'
import { Message } from '../components/Message'
import { useApi } from '../hooks/useApi'
import type { Pitch, SportsCenter } from '../types'

function findSuitablePitches(pitches: Pitch[], players: number) {
  return pitches
    .filter((pitch) => pitch.players_per_team >= players)
    .sort((a, b) => a.players_per_team - b.players_per_team)
}

export function SportsCenterPage() {
  const { id } = useParams()
  const [players, setPlayers] = useState('')
  const { data: center, error, isLoading } = useApi<SportsCenter>(`/sports-centers/${id}`)

  if (isLoading) {
    return <Message text="Učitavanje..." />
  }

  if (error || !center) {
    return <Message type="error" text={error ?? 'Centar nije pronađen.'} />
  }

  const allPitches = center.pitches ?? []
  const hasPitches = allPitches.length > 0
  const pitches = findSuitablePitches(allPitches, Number(players))

  return (
    <>
      <Link to="/">Nazad na centre</Link>
      <h1>{center.name}</h1>
      <p className="muted">
        {center.address}, {center.city}
      </p>
      <p>{center.description}</p>

      {hasPitches ? (
        <div className="toolbar">
          <Input
            label="Koliko vas igra po timu?"
            type="number"
            min={3}
            max={11}
            placeholder="npr. 6"
            value={players}
            onChange={(event) => setPlayers(event.target.value)}
          />
        </div>
      ) : (
        <Message text="Ovaj centar trenutno nema terena za rezervaciju." />
      )}

      {hasPitches && pitches.length === 0 && <Message text="Nema dovoljno velikog terena u ovom centru." />}

      <div className="grid">
        {pitches.map((pitch) => (
          <Card
            key={pitch.id}
            title={pitch.name}
            subtitle={`${pitch.players_per_team} na ${pitch.players_per_team}, ${pitch.is_indoor ? 'zatvoren' : 'otvoren'} teren`}
            actions={
              <Link className="button button-primary" to={`/tereni/${pitch.id}`}>
                Izaberi termin
              </Link>
            }
          >
            <p className="price">{pitch.price_per_hour.toLocaleString('sr-Latn-RS')} RSD po satu</p>
            <p>
              {pitch.reviews_count
                ? `Ocena ${pitch.average_rating?.toLocaleString('sr-Latn-RS')} od 5 (broj recenzija: ${pitch.reviews_count})`
                : 'Još nema recenzija'}
            </p>
          </Card>
        ))}
      </div>
    </>
  )
}
