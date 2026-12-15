import { Link } from 'react-router-dom'
import { useRecipes } from '../api/queries'

export function Recipes() {
  const { data, isPending, error } = useRecipes()

  return (
    <>
      <div className="row between">
        <h1>Rezepte</h1>
        <Link to="/recipes/new" className="button">
          Neues Rezept
        </Link>
      </div>

      {isPending && <p>Lade …</p>}
      {error && <p className="error">{error.message}</p>}
      {data?.length === 0 && <p>Noch keine Rezepte.</p>}

      <ul className="list">
        {data?.map((r) => (
          <li key={r.id}>
            <Link to={`/recipes/${r.id}`}>
              <strong>{r.name}</strong>
            </Link>
            <span className="muted">
              {r.type === 'component' ? 'Baustein' : 'Gericht'} · {r.servings} Port. · {r.keeps_days} Tage haltbar
              {r.rating_avg !== null && ` · ★ ${r.rating_avg.toFixed(1)}`}
            </span>
          </li>
        ))}
      </ul>
    </>
  )
}
