import type { SportsCenter, User } from '../types'

export function canManageCenter(user: User | null, center: SportsCenter) {
  return user?.role === 'admin' || (user?.role === 'owner' && center.owner_id === user.id)
}
