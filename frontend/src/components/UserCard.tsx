import { apiRequest } from '../api/client'
import { useSubmit } from '../hooks/useSubmit'
import type { User } from '../types'
import { roleNames } from '../utils/roles'
import { Card } from './Card'
import { ConfirmButton } from './ConfirmButton'
import { Message } from './Message'

interface UserCardProps {
  user: User
  onChanged: () => void
}

export function UserCard({ user, onChanged }: UserCardProps) {
  const { submit, isSubmitting, error } = useSubmit()
  const newRole = user.role === 'player' ? 'owner' : 'player'

  function handleChangeRole() {
    submit(async () => {
      await apiRequest(`/users/${user.id}/role`, { method: 'PATCH', body: { role: newRole } })
      onChanged()
    })
  }

  return (
    <Card
      title={user.name}
      subtitle={user.email}
      actions={
        user.role !== 'admin' && (
          <div className="button-row">
            <ConfirmButton
              key={user.role}
              label={newRole === 'owner' ? 'Postavi za vlasnika' : 'Vrati u igrača'}
              confirmLabel={isSubmitting ? 'Čuvanje...' : 'Da, promeni ulogu'}
              disabled={isSubmitting}
              onConfirm={handleChangeRole}
            />
          </div>
        )
      }
    >
      <p>Uloga: {roleNames[user.role]}</p>
      {error && <Message type="error" text={error} />}
    </Card>
  )
}
