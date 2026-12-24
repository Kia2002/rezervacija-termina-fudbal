export interface Pitch {
  id: number
  sports_center_id: number
  name: string
  players_per_team: number
  is_indoor: boolean
  price_per_hour: number
  average_rating?: number | null
  reviews_count?: number
  sports_center?: SportsCenter
}

export interface BusySlot {
  starts_at: string
  ends_at: string
}

export interface HourlyWeather {
  hour: number
  temperature: number
  rain_chance: number | null
  description: string
}

export interface Review {
  id: number
  reservation_id: number
  rating: number
  comment: string | null
  author_name: string
  created_at: string
}

export interface SportsCenter {
  id: number
  owner_id: number
  name: string
  city: string
  address: string
  description: string | null
  pitches_count?: number
  pitches?: Pitch[]
}

export type UserRole = 'player' | 'owner' | 'admin'

export interface User {
  id: number
  name: string
  email: string
  role: UserRole
}

export type ReservationStatus = 'active' | 'finished' | 'cancelled'

export interface Reservation {
  id: number
  starts_at: string
  ends_at: string
  status: ReservationStatus
  total_price: number
  is_mine: boolean
  player_name?: string
  pitch: Pitch
  review?: Review | null
}
