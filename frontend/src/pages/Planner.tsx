import { useMutation } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { api } from '../api/client'
import type { components } from '../api/schema'

type Suggestion = components['schemas']['SuggestionResource']

function Score({ s }: { s: Suggestion }) {
  return (
    <>
      {s.name} <span className="muted">Score {s.score}</span>
      {s.substitutions.length > 0 && <span className="muted"> · mit Ersatz</span>}
    </>
  )
}

export function Planner() {
  const [count, setCount] = useState(4)
  const [portions, setPortions] = useState(2)

  const plan = useMutation({
    mutationFn: async () => {
      const { data, error } = await api.POST('/v1/planner/week', { body: { count, portions } })
      if (error) throw new Error('Planung fehlgeschlagen')
      return data.data
    },
  })

  function submit(e: FormEvent) {
    e.preventDefault()
    plan.mutate()
  }

  return (
    <>
      <form onSubmit={submit} className="card row">
        <label>
          Gerichte
          <input type="number" min={1} max={21} value={count} onChange={(e) => setCount(Number(e.target.value))} />
        </label>
        <label>
          Portionen
          <input type="number" min={1} max={100} value={portions} onChange={(e) => setPortions(Number(e.target.value))} />
        </label>
        <button disabled={plan.isPending}>{plan.isPending ? 'Plane …' : 'Woche planen'}</button>
      </form>

      {plan.error && <p className="error">{plan.error.message}</p>}
      {plan.data?.length === 0 && <p>Keine passenden Rezepte gefunden.</p>}
      <ol className="list">
        {plan.data?.map((slot, i) => (
          <li key={i}>
            <strong>
              <Score s={slot.chosen} />
            </strong>
            {slot.alternatives.length > 0 && (
              <span className="muted">
                Alternativen:{' '}
                {slot.alternatives.map((a) => a.name).join(', ')}
              </span>
            )}
          </li>
        ))}
      </ol>
    </>
  )
}
