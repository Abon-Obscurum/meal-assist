import { useQuery } from '@tanstack/react-query'
import { api } from './client'

export function useRecipes() {
  return useQuery({
    queryKey: ['recipes'],
    queryFn: async () => {
      const { data, error } = await api.GET('/v1/recipes')
      if (error) throw new Error('Rezepte konnten nicht geladen werden')
      return data.data
    },
  })
}

export function useIngredients() {
  return useQuery({
    queryKey: ['ingredients'],
    queryFn: async () => {
      const { data, error } = await api.GET('/v1/ingredients')
      if (error) throw new Error('Zutaten konnten nicht geladen werden')
      return data.data
    },
  })
}

// Laravel-Validierungsfehler (422) oder generische Meldung als Text
export function errorText(error: unknown, fallback: string): string {
  if (error && typeof error === 'object' && 'errors' in error) {
    const msgs = Object.values((error as { errors: Record<string, string[]> }).errors).flat()
    if (msgs.length) return msgs.join(' ')
  }
  if (error && typeof error === 'object' && 'message' in error) {
    return String((error as { message: unknown }).message)
  }
  return fallback
}
