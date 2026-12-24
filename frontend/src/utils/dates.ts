export function formatDate(value: string) {
  return new Date(value).toLocaleDateString('sr-Latn-RS', {
    weekday: 'short',
    day: 'numeric',
    month: 'numeric',
    year: 'numeric',
  })
}

export function formatTime(value: string) {
  return value.slice(11, 16)
}
