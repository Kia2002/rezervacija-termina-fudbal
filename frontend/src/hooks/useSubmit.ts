import { useState } from 'react'
import { ApiError } from '../api/client'
import type { FieldErrors } from '../api/client'

export function useSubmit() {
  const [isSubmitting, setIsSubmitting] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [fieldErrors, setFieldErrors] = useState<FieldErrors>({})

  async function submit(action: () => Promise<void>) {
    setIsSubmitting(true)
    setError(null)
    setFieldErrors({})

    try {
      await action()
    } catch (error) {
      setError(error instanceof ApiError ? error.message : 'Server trenutno nije dostupan.')
      setFieldErrors(error instanceof ApiError ? error.fieldErrors : {})
    } finally {
      setIsSubmitting(false)
    }
  }

  return { submit, isSubmitting, error, fieldErrors }
}
