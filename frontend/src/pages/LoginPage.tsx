import { useState } from 'react'
import type { FormEvent } from 'react'
import { Link, Navigate, useLocation } from 'react-router'
import { useAuth } from '../auth/AuthContext'
import { Button } from '../components/Button'
import { Input } from '../components/Input'
import { Message } from '../components/Message'
import { useSubmit } from '../hooks/useSubmit'

export function LoginPage() {
  const { user, login } = useAuth()
  const location = useLocation()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const { submit, isSubmitting, error, fieldErrors } = useSubmit()

  if (user) {
    return <Navigate to={location.state?.from ?? '/'} replace />
  }

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    submit(() => login(email, password))
  }

  return (
    <>
      <h1>Prijava</h1>
      <form className="form" onSubmit={handleSubmit}>
        {error && <Message type="error" text={error} />}
        <Input
          label="Email"
          type="email"
          autoComplete="email"
          required
          value={email}
          onChange={(event) => setEmail(event.target.value)}
          error={fieldErrors.email?.[0]}
        />
        <Input
          label="Lozinka"
          type="password"
          autoComplete="current-password"
          required
          value={password}
          onChange={(event) => setPassword(event.target.value)}
          error={fieldErrors.password?.[0]}
        />
        <Button type="submit" disabled={isSubmitting}>
          {isSubmitting ? 'Prijavljivanje...' : 'Prijavi se'}
        </Button>
        <p>
          Nemaš nalog? <Link to="/registracija">Registruj se</Link>
        </p>
      </form>
    </>
  )
}
