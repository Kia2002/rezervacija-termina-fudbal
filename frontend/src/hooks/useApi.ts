import { useEffect, useState } from 'react'
import { apiGet } from '../api/client'

interface Result<T> {
  path: string
  data: T | null
  error: string | null
}

export function useApi<T>(path: string) {
  const [result, setResult] = useState<Result<T> | null>(null)
  const [version, setVersion] = useState(0)

  useEffect(() => {
    const controller = new AbortController()

    async function load() {
      try {
        const data = await apiGet<T>(path, controller.signal)
        setResult({ path, data, error: null })
      } catch (error) {
        if (!controller.signal.aborted) {
          setResult({ path, data: null, error: error instanceof Error ? error.message : 'Došlo je do greške.' })
        }
      }
    }

    load()

    return () => controller.abort()
  }, [path, version])

  const isLoading = result?.path !== path

  return {
    data: isLoading ? null : result.data,
    error: isLoading ? null : result.error,
    isLoading,
    reload: () => setVersion((current) => current + 1),
  }
}
