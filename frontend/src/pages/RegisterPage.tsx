import { useState } from 'react'
import type { ChangeEvent, FormEvent } from 'react'
import { Link, Navigate } from 'react-router'
import { useAuth } from '../auth/AuthContext'
import { Button } from '../components/Button'
import { Input } from '../components/Input'
import { Message } from '../components/Message'
import { useSubmit } from '../hooks/useSubmit'

export function RegisterPage() {
  const { user, register } = useAuth()
  const [form, setForm] = useState({ name: '', email: '', password: '', password_confirmation: '' })
  const { submit, isSubmitting, error, fieldErrors } = useSubmit()

  if (user) {
    return <Navigate to="/" replace />
  }

  function handleChange(event: ChangeEvent<HTMLInputElement>) {
    setForm({ ...form, [event.target.name]: event.target.value })
  }

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    submit(() => register(form))
  }

  return (
    <>
      <h1>Registracija</h1>
      <form className="form" onSubmit={handleSubmit}>
        {error && <Message type="error" text={error} />}
        <Input
          label="Ime"
          name="name"
          autoComplete="name"
          required
          value={form.name}
          onChange={handleChange}
          error={fieldErrors.name?.[0]}
        />
        <Input
          label="Email"
          name="email"
          type="email"
          autoComplete="email"
          required
          value={form.email}
          onChange={handleChange}
          error={fieldErrors.email?.[0]}
        />
        <Input
          label="Lozinka (najmanje 8 karaktera)"
          name="password"
          type="password"
          autoComplete="new-password"
          required
          value={form.password}
          onChange={handleChange}
          error={fieldErrors.password?.[0]}
        />
        <Input
          label="Ponovi lozinku"
          name="password_confirmation"
          type="password"
          autoComplete="new-password"
          required
          value={form.password_confirmation}
          onChange={handleChange}
        />
        <Button type="submit" disabled={isSubmitting}>
          {isSubmitting ? 'Pravljenje naloga...' : 'Napravi nalog'}
        </Button>
        <p>
          Već imaš nalog? <Link to="/prijava">Prijavi se</Link>
        </p>
      </form>
    </>
  )
}
