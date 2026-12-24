import { useState } from 'react'
import type { FormEvent } from 'react'
import { Link } from 'react-router'
import { Button } from '../components/Button'
import { Card } from '../components/Card'
import { Input } from '../components/Input'
import { Message } from '../components/Message'
import { useApi } from '../hooks/useApi'
import type { SportsCenter } from '../types'

export function HomePage() {
  const [text, setText] = useState('')
  const [search, setSearch] = useState('')
  const { data: centers, error, isLoading } = useApi<SportsCenter[]>(
    `/sports-centers?search=${encodeURIComponent(search)}`,
  )

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    setSearch(text.trim())
  }

  return (
    <>
      <h1>Pronađi teren za fudbal</h1>
      <form className="toolbar" onSubmit={handleSubmit}>
        <Input label="Naziv centra" value={text} onChange={(event) => setText(event.target.value)} />
        <Button type="submit">Pretraži</Button>
      </form>

      {isLoading && <Message text="Učitavanje..." />}
      {error && <Message type="error" text={error} />}
      {centers?.length === 0 && <Message text="Nema centara za ovu pretragu." />}

      <div className="grid">
        {centers?.map((center) => (
          <Card
            key={center.id}
            title={center.name}
            subtitle={`${center.address}, ${center.city}`}
            actions={
              center.pitches_count ? (
                <Link className="button button-primary" to={`/centri/${center.id}`}>
                  Pogledaj terene
                </Link>
              ) : (
                <span className="muted">Trenutno nema terena</span>
              )
            }
          >
            <p>{center.description}</p>
            {center.pitches_count ? <p>Broj terena: {center.pitches_count}</p> : null}
          </Card>
        ))}
      </div>
    </>
  )
}
