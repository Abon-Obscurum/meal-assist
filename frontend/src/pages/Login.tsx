import { useState, type FormEvent } from 'react'
import { api } from '../api/client'
import { useAuth } from '../auth'

export function Login() {
  const { login } = useAuth()
  const [error, setError] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)

  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    setBusy(true)
    setError(null)
    const { data, error } = await api.POST('/v1/login', {
      body: {
        email: String(form.get('email')),
        password: String(form.get('password')),
        device_name: 'web',
      },
    })
    setBusy(false)
    if (data) login(data.token)
    else setError(error ? 'Anmeldung fehlgeschlagen' : 'Server nicht erreichbar')
  }

  return (
    <form onSubmit={submit} className="card narrow">
      <h1>Meal Assist</h1>
      <label>
        E-Mail
        <input name="email" type="email" required autoComplete="username" />
      </label>
      <label>
        Passwort
        <input name="password" type="password" required autoComplete="current-password" />
      </label>
      {error && <p className="error">{error}</p>}
      <button disabled={busy}>{busy ? 'Anmelden …' : 'Anmelden'}</button>
    </form>
  )
}
