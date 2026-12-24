import type { BusySlot } from '../types'

const OPENING_HOUR = 8
const CLOSING_HOUR = 24
const MAX_HOURS = 3

export interface Slot {
  hour: number
  status: 'free' | 'busy' | 'past'
}

export function currentTime() {
  return new Date().toLocaleString('sv-SE', { timeZone: 'Europe/Belgrade' }).replace(' ', 'T')
}

export function formatHour(hour: number) {
  return `${String(hour).padStart(2, '0')}:00`
}

export function buildSlots(date: string, busySlots: BusySlot[], now: string): Slot[] {
  const slots: Slot[] = []

  for (let hour = OPENING_HOUR; hour < CLOSING_HOUR; hour++) {
    const start = `${date}T${formatHour(hour)}:00`
    const isBusy = busySlots.some((busy) => busy.starts_at <= start && start < busy.ends_at)

    if (start <= now) {
      slots.push({ hour, status: 'past' })
    } else {
      slots.push({ hour, status: isBusy ? 'busy' : 'free' })
    }
  }

  return slots
}

export function findDurations(slots: Slot[], startHour: number) {
  const durations: number[] = []

  for (let hours = 1; hours <= MAX_HOURS; hours++) {
    const lastSlot = slots.find((slot) => slot.hour === startHour + hours - 1)

    if (lastSlot?.status !== 'free') {
      break
    }

    durations.push(hours)
  }

  return durations
}
