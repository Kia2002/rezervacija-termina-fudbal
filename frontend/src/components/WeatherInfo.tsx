import { useApi } from '../hooks/useApi'
import type { HourlyWeather } from '../types'
import { formatHour } from '../utils/slots'

interface WeatherInfoProps {
  pitchId: number
  date: string
  hour: number
}

export function WeatherInfo({ pitchId, date, hour }: WeatherInfoProps) {
  const { data: forecast, isLoading } = useApi<HourlyWeather[]>(`/pitches/${pitchId}/weather?date=${date}`)

  if (isLoading) {
    return <p className="muted">Učitavanje prognoze...</p>
  }

  const weather = forecast?.find((item) => item.hour === hour)

  if (!weather) {
    return <p className="muted">Prognoza za ovaj termin nije dostupna.</p>
  }

  return (
    <p>
      Prognoza za {formatHour(hour)}: {weather.temperature}°C, {weather.description}
      {weather.rain_chance !== null && `, verovatnoća padavina ${weather.rain_chance}%`}
    </p>
  )
}
