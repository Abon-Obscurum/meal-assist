import { NavLink, Navigate, Route, Routes } from 'react-router-dom'
import { useAuth } from './auth'
import { Login } from './pages/Login'
import { Planner } from './pages/Planner'
import { EditRecipe, NewRecipe } from './pages/RecipeForm'
import { Recipes } from './pages/Recipes'

export default function App() {
  const { loggedIn, logout } = useAuth()

  if (!loggedIn) return <Login />

  return (
    <>
      <nav>
        <NavLink to="/plan">Woche planen</NavLink>
        <NavLink to="/recipes">Rezepte</NavLink>
        <button className="link" onClick={logout}>
          Abmelden
        </button>
      </nav>
      <main>
        <Routes>
          <Route path="/plan" element={<Planner />} />
          <Route path="/recipes" element={<Recipes />} />
          <Route path="/recipes/new" element={<NewRecipe />} />
          <Route path="/recipes/:id" element={<EditRecipe />} />
          <Route path="*" element={<Navigate to="/plan" replace />} />
        </Routes>
      </main>
    </>
  )
}
