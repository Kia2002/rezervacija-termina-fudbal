import { Message } from '../components/Message'
import { UserCard } from '../components/UserCard'
import { useApi } from '../hooks/useApi'
import type { User } from '../types'

export function UsersPage() {
  const { data: users, error, isLoading, reload } = useApi<User[]>('/users')

  if (isLoading) {
    return <Message text="Učitavanje..." />
  }

  if (error || !users) {
    return <Message type="error" text={error ?? 'Korisnici nisu dostupni.'} />
  }

  return (
    <>
      <h1>Korisnici</h1>
      <div className="grid">
        {users.map((user) => (
          <UserCard key={user.id} user={user} onChanged={reload} />
        ))}
      </div>
    </>
  )
}
