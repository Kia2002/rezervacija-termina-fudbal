import type { UserRole } from '../types'

export const roleNames: Record<UserRole, string> = {
  player: 'igrač',
  owner: 'vlasnik',
  admin: 'admin',
}
