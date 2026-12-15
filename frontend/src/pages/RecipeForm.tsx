import { useQueryClient } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { api } from '../api/client'
import { errorText, useIngredients, useRecipes } from '../api/queries'
import type { components } from '../api/schema'

type Role = components['schemas']['Role']
type RecipeType = components['schemas']['RecipeType']
type Recipe = components['schemas']['RecipeResource']

const UNITS = ['g', 'kg', 'prise', 'ml', 'l', 'tl', 'el', 'tasse', 'stk'] as const
type Unit = (typeof UNITS)[number]
const isUnit = (u: string | null): u is Unit => UNITS.includes(u as Unit)

const ROLES: Record<Role, string> = {
  protein: 'Protein',
  carb: 'Beilage',
  veg: 'Gemüse',
  sauce: 'Sauce',
  other: 'Sonstiges',
}

// Dimension für neu angelegte Zutaten aus der Einheit ableiten
const dimensionOf = (u: Unit) => (u === 'stk' ? 'count' : ['ml', 'l', 'tl', 'el', 'tasse'].includes(u) ? 'volume' : 'mass')

type Row = {
  key: string
  kind: 'ingredient' | 'component'
  ingredientId: number | null
  componentId: number | null
  hint: string | null // Originalzeile vom Import
  amount: string
  unit: Unit
  role: Role
  optional: boolean
}

type FormState = {
  name: string
  type: RecipeType
  servings: string
  keepsDays: string
  freezable: boolean
  sourceUrl: string
  steps: string
  items: Row[]
}

const emptyRow = (): Row => ({
  key: crypto.randomUUID(),
  kind: 'ingredient',
  ingredientId: null,
  componentId: null,
  hint: null,
  amount: '',
  unit: 'g',
  role: 'other',
  optional: false,
})

const emptyForm = (): FormState => ({
  name: '',
  type: 'dish',
  servings: '2',
  keepsDays: '3',
  freezable: false,
  sourceUrl: '',
  steps: '',
  items: [emptyRow()],
})

function fromRecipe(r: Recipe): FormState {
  return {
    name: r.name,
    type: r.type,
    servings: String(r.servings),
    keepsDays: String(r.keeps_days),
    freezable: r.freezable,
    sourceUrl: r.source_url ?? '',
    steps: r.steps ?? '',
    items: r.items.map((i) => ({
      key: crypto.randomUUID(),
      kind: i.component_id !== null ? 'component' : 'ingredient',
      ingredientId: i.ingredient_id,
      componentId: i.component_id,
      hint: null,
      amount: String(i.amount),
      unit: isUnit(i.unit) ? i.unit : 'g',
      role: i.role,
      optional: i.optional,
    })),
  }
}

export function NewRecipe() {
  return <RecipeForm initial={emptyForm()} id={null} />
}

export function EditRecipe() {
  const { id } = useParams()
  const { data, isPending, error } = useRecipes()
  if (isPending) return <p>Lade …</p>
  if (error) return <p className="error">{error.message}</p>
  const recipe = data.find((r) => String(r.id) === id)
  if (!recipe) return <p className="error">Rezept nicht gefunden.</p>
  return <RecipeForm initial={fromRecipe(recipe)} id={recipe.id} />
}

function RecipeForm({ initial, id }: { initial: FormState; id: number | null }) {
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const ingredients = useIngredients()
  const recipes = useRecipes()
  const [form, setForm] = useState(initial)
  const [error, setError] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)

  const [importUrl, setImportUrl] = useState('')
  const [importing, setImporting] = useState(false)
  const [importError, setImportError] = useState<string | null>(null)

  const ingredientList = [...(ingredients.data ?? [])].sort((a, b) => a.name.localeCompare(b.name, 'de'))
  const components = (recipes.data ?? []).filter((r) => r.type === 'component' && r.id !== id)

  const set = <K extends keyof FormState>(key: K, value: FormState[K]) => setForm((f) => ({ ...f, [key]: value }))
  const setRow = (key: string, patch: Partial<Row>) =>
    setForm((f) => ({ ...f, items: f.items.map((r) => (r.key === key ? { ...r, ...patch } : r)) }))
  const removeRow = (key: string) => setForm((f) => ({ ...f, items: f.items.filter((r) => r.key !== key) }))

  async function runImport() {
    setImporting(true)
    setImportError(null)
    const { data, error } = await api.POST('/v1/recipes/import', { body: { url: importUrl } })
    setImporting(false)
    if (!data) return setImportError(errorText(error, 'Import fehlgeschlagen'))
    const p = data.data
    setForm((f) => ({
      ...f,
      name: p.name,
      servings: p.servings ? String(p.servings) : f.servings,
      sourceUrl: p.source_url,
      steps: p.steps ?? '',
      items: p.items.map((i) => ({
        ...emptyRow(),
        ingredientId: i.ingredient_id,
        // Zeile nur als Hinweis zeigen, wenn die Zutat nicht erkannt wurde
        hint: i.ingredient_id === null ? i.name : null,
        amount: i.amount !== null ? String(i.amount) : '',
        unit: isUnit(i.unit) ? i.unit : 'stk',
      })),
    }))
  }

  async function createIngredient(row: Row) {
    const name = row.hint ?? ''
    const { data, error } = await api.POST('/v1/ingredients', {
      body: { name, category: 'other', primary_dimension: dimensionOf(row.unit) },
    })
    if (!data?.data.id) return setError(errorText(error, `Zutat „${name}“ konnte nicht angelegt werden`))
    await queryClient.invalidateQueries({ queryKey: ['ingredients'] })
    setRow(row.key, { ingredientId: data.data.id, hint: null })
  }

  async function submit(e: FormEvent) {
    e.preventDefault()
    setError(null)

    const bad = form.items.findIndex(
      (r) => !(r.kind === 'ingredient' ? r.ingredientId : r.componentId) || !(Number(r.amount) > 0),
    )
    if (bad >= 0) return setError(`Zeile ${bad + 1}: Zutat und Menge angeben.`)

    const body = {
      name: form.name.trim(),
      type: form.type,
      servings: Number(form.servings),
      keeps_days: Number(form.keepsDays),
      freezable: form.freezable,
      source_url: form.sourceUrl.trim() || null,
      steps: form.steps.trim() || null,
      items: form.items.map((r) => ({
        ...(r.kind === 'ingredient' ? { ingredient_id: r.ingredientId!, unit: r.unit } : { component_id: r.componentId! }),
        amount: Number(r.amount),
        role: r.role,
        optional: r.optional,
      })),
    }

    setBusy(true)
    const res =
      id === null
        ? await api.POST('/v1/recipes', { body })
        : await api.PUT('/v1/recipes/{recipe}', { params: { path: { recipe: id } }, body })
    setBusy(false)

    if (!res.data) return setError(errorText(res.error, 'Speichern fehlgeschlagen'))
    await queryClient.invalidateQueries({ queryKey: ['recipes'] })
    navigate('/recipes')
  }

  return (
    <form onSubmit={submit}>
      <h1>{id === null ? 'Neues Rezept' : 'Rezept bearbeiten'}</h1>

      {id === null && (
        <div className="card row">
          <label className="grow">
            Von URL importieren
            <input
              type="url"
              placeholder="https://…"
              value={importUrl}
              onChange={(e) => setImportUrl(e.target.value)}
            />
          </label>
          <button type="button" disabled={importing || !importUrl} onClick={runImport}>
            {importing ? 'Lade …' : 'Importieren'}
          </button>
        </div>
      )}
      {importError && <p className="error">{importError}</p>}

      <label>
        Name
        <input required maxLength={255} value={form.name} onChange={(e) => set('name', e.target.value)} />
      </label>
      <div className="row">
        <label>
          Art
          <select value={form.type} onChange={(e) => set('type', e.target.value as RecipeType)}>
            <option value="dish">Gericht</option>
            <option value="component">Baustein</option>
          </select>
        </label>
        <label>
          Portionen
          <input type="number" min={1} max={100} required value={form.servings} onChange={(e) => set('servings', e.target.value)} />
        </label>
        <label>
          Haltbar (Tage)
          <input type="number" min={1} max={365} required value={form.keepsDays} onChange={(e) => set('keepsDays', e.target.value)} />
        </label>
        <label className="check">
          <input type="checkbox" checked={form.freezable} onChange={(e) => set('freezable', e.target.checked)} />
          einfrierbar
        </label>
      </div>

      <h2>Zutaten</h2>
      {form.items.map((r, i) => (
        <div key={r.key} className="item">
          {r.hint && (
            <p className="muted">
              Nicht erkannt: <strong>{r.hint}</strong>
            </p>
          )}
          <div className="row">
            <span className="muted">{i + 1}</span>
            <select value={r.kind} onChange={(e) => setRow(r.key, { kind: e.target.value as Row['kind'] })} aria-label="Typ">
              <option value="ingredient">Zutat</option>
              <option value="component">Baustein</option>
            </select>

            {r.kind === 'ingredient' ? (
              <select
                className="grow"
                value={r.ingredientId ?? ''}
                onChange={(e) => setRow(r.key, { ingredientId: e.target.value ? Number(e.target.value) : null, hint: null })}
                aria-label="Zutat"
              >
                <option value="">– Zutat wählen –</option>
                {ingredientList.map((ing) => (
                  <option key={ing.id} value={ing.id!}>
                    {ing.name}
                  </option>
                ))}
              </select>
            ) : (
              <select
                className="grow"
                value={r.componentId ?? ''}
                onChange={(e) => setRow(r.key, { componentId: e.target.value ? Number(e.target.value) : null })}
                aria-label="Baustein"
              >
                <option value="">– Baustein wählen –</option>
                {components.map((c) => (
                  <option key={c.id} value={c.id!}>
                    {c.name}
                  </option>
                ))}
              </select>
            )}
          </div>
          <div className="row">
            <input
              type="number"
              step="any"
              min={0}
              placeholder="Menge"
              value={r.amount}
              onChange={(e) => setRow(r.key, { amount: e.target.value })}
              aria-label="Menge"
              className="amount"
            />
            {r.kind === 'ingredient' && (
              <select value={r.unit} onChange={(e) => setRow(r.key, { unit: e.target.value as Unit })} aria-label="Einheit">
                {UNITS.map((u) => (
                  <option key={u}>{u}</option>
                ))}
              </select>
            )}
            <select value={r.role} onChange={(e) => setRow(r.key, { role: e.target.value as Role })} aria-label="Rolle">
              {Object.entries(ROLES).map(([value, label]) => (
                <option key={value} value={value}>
                  {label}
                </option>
              ))}
            </select>
            <label className="check">
              <input type="checkbox" checked={r.optional} onChange={(e) => setRow(r.key, { optional: e.target.checked })} />
              optional
            </label>
            {r.hint && (
              <button type="button" className="secondary" onClick={() => createIngredient(r)}>
                „{r.hint}“ neu anlegen
              </button>
            )}
            <button type="button" className="link" onClick={() => removeRow(r.key)}>
              Entfernen
            </button>
          </div>
        </div>
      ))}
      <button type="button" className="secondary" onClick={() => setForm((f) => ({ ...f, items: [...f.items, emptyRow()] }))}>
        + Zutat
      </button>

      <label>
        Quelle (URL)
        <input type="url" value={form.sourceUrl} onChange={(e) => set('sourceUrl', e.target.value)} />
      </label>
      <label>
        Zubereitung
        <textarea rows={8} value={form.steps} onChange={(e) => set('steps', e.target.value)} />
      </label>

      {error && <p className="error">{error}</p>}
      <div className="row">
        <button disabled={busy}>{busy ? 'Speichere …' : 'Speichern'}</button>
        <button type="button" className="secondary" onClick={() => navigate('/recipes')}>
          Abbrechen
        </button>
      </div>
    </form>
  )
}
