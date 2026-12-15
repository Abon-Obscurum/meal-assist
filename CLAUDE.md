# meal-assist

Selbst gehostete Web-App zum Speichern, Filtern und Kombinieren von Rezepten für Meal Prep und Einkauf.
Kernproblem: Andere Apps finden keine gut kombinierbaren Rezepte (gleiches Protein, ähnliche/ersetzbare Zutaten, Reste aufbrauchen, ausgewogener Wochenplan).

## Lernmodus (WICHTIG)

Moritz baut dieses Projekt, um zu lernen. Er schreibt den Code selbst.

- **Keinen Produktivcode in `src/` oder `tests/` schreiben oder ändern**, außer er verlangt es ausdrücklich.
- Pro Schritt: Konzept kurz erklären → Anforderungen + Testfälle → Code-Gerüst mit `// TODO` → er schreibt → Review.
- Bei Fehlern: Ursache erklären (warum), dann korrigierte Stelle zeigen. Erst Hinweis, Lösung nur auf Nachfrage.
- TDD: zuerst Test (rot), dann Klasse (grün), dann committen.
- Neue PHP-/Laravel-/Architektur-Konzepte beim ersten Auftreten kurz erklären.
- Er nutzt Neovim (LazyVim, Omarchy/Arch) und die Konsole. Tipps zu Shortcuts und Shell-Befehlen sind erwünscht, bei Bedarf kurz erklären.

## Kommunikation

- Deutsch, direkt, knapp, sachlich.
- Erklärungen als normales Markdown, nicht in Code-Blöcke verpackt. Code-Blöcke nur für echten Code/Befehle.
- Code-Kommentare kurz und einfach, keine langen Block-Kommentare.

## Funktionsumfang (Konzept)

### Einstiegspunkte (alle nutzen denselben Planer, nur anderer Start + Gewichtung)
- Woche planen: Anzahl Gerichte + Portionen (flexibel pro Woche)
- Von Protein ausgehen
- Von Vorrat/Resten ausgehen
- Im Geschäft spontan: „habe X gesehen“ → passende Rezepte zum aktuellen Plan

### Kombinierbarkeit (alle vier Kriterien, Gewichtung pro Plan einstellbar)
- Gleiches Protein (inkl. Ersatzgruppe)
- Wenig Einkauf (gemeinsame Zutaten)
- Gemeinsame Vorbereitung (gleiche Bausteine/Components)
- Reste aufbrauchen (offene Packungen, Vorrat)

### Weitere Entscheidungen
- Rezepte: ganze Rezepte + Bausteine (Components wie Reis, Ofengemüse, Sauce); Dishes verweisen auf Components.
- Ersatz-Zutaten: App **schlägt vor** („Pute → Huhn spart 1 Einkauf“), Nutzer bestätigt.
- Vorrat: Basics („immer da“) + offene Reste mit Menge.
- Packungsgrößen: Standardgrößen pro Zutat → Reste vorhersagen.
- Ausgewogenheit Phase 1: grobe Kategorien (Teller-Modell: Protein + Gemüse pro Gericht, Abwechslung der Proteinquellen). Phase 2: Nährwerte aus BLS (Bundeslebensmittelschlüssel, seit 12/2025 kostenlos).
- Tage: Gerichte werden Tagen zugeordnet, Haltbarkeit (keeps_days) wird geprüft; kurz haltbar zuerst; einfrierbar → Hinweis statt Strafe.
- Einheiten: alle (g, kg, ml, l, EL, TL, Prise, Tasse, Stück, Bund, Dose …) mit Umrechnung; intern alles in g/ml/stk.
- Preise: später (Feld vorsehen).
- Rezept-Erfassung: manuell + URL-Import (JSON-LD schema.org/Recipe), Zutaten über Alias-Tabelle matchen.
- Rezepte sind „live“: Änderungen wirken auch in alten Plänen. Erzeugte Einkaufslisten sind eigene Datensätze und ändern sich nicht mehr.
- Feedback nach Kochen: Bewertung, Notizen pro Mal, Werte lernen (servings/keeps_days als Vorschlag anpassen).
- Stammdaten-Verwaltung (Zutaten, Aliase, Ersatzgruppen, Einheiten, Packungen) inkl. Duplikate zusammenführen.
- Einkaufsliste offline nutzbar (PWA, IndexedDB, Sync-Queue).
- Nutzer: vorerst nur Moritz; später eventuell iPhone-App.

## Datenmodell (Entwurf)

- ingredient: name, category, primary_dimension, subst_group_id, is_staple, bls_code
- ingredient_alias: Alternativnamen für Import
- ingredient_unit: zutatenspezifische Umrechnung (1 stk Zwiebel = 110 g, 1 EL Mehl = 8 g)
- unit: code, dimension, to_base
- package_size: ingredient_id, amount, price (nullable)
- subst_group + Mitglieder mit quality (gleichwertig / geht auch)
- recipe: type (dish/component), servings, keeps_days, freezable, source_url, steps, rating_avg, times_cooked, last_cooked_at
- recipe_item: recipe_id, ingredient_id ODER component_id, amount, unit, role (protein/carb/veg/sauce/other), optional
- pantry: ingredient_id, amount (NULL = Basic), opened_at
- plan, plan_recipe (portions, day_from, day_to, accepted_substitutions)
- shopping_list, shopping_item (checked, updated_at)
- cook_log: rating, note, actual_portions, actual_keeps_days

## Planer-Logik

Fit-Score für Kandidat R zum bisherigen Set S:

score(R) = wP·Protein + wE·Einkauf + wV·Vorbereitung + wR·Reste + wB·Bewertung − Strafen

- Protein: 1 wenn Hauptprotein (oder Ersatzgruppe) schon in S
- Einkauf: Anteil der Zutaten von R (nach Gewicht), die schon in S/Vorrat sind
- Vorbereitung: gemeinsame Components / Components von R
- Reste: verbrauchte offene Reste / Bedarf von R
- Strafen: gleiche Sauce/Richtung, fehlendes Gemüse, Haltbarkeit überschritten, kürzlich gekocht
- Staples zählen nie
- Ersatz-Varianten werden als eigene Kandidaten mit Score bewertet
- Ablauf: Greedy (Start → bestes hinzufügen → Bedarf/Packungen neu rechnen → wiederholen), pro Platz Top-3-Alternativen
- Danach Tageszuteilung nach keeps_days

## Architektur

- Monorepo: `backend/` (Laravel), später `frontend/` (React), `.github/workflows/`
- Backend: Laravel, **headless JSON-API** (`/api/v1`), Sanctum Token-Auth
- Hosting: All-Inkl (KAS) Webhosting → PHP + MySQL (kein dauerhafter Node-Prozess). Lokal: SQLite.
- Code-Struktur: **Hexagonal / Clean**
  - `src/Domain/` – reines PHP, keine Laravel-/DB-Abhängigkeit (Value Objects, Entities, Scorer, Planer)
  - `src/Application/` – UseCases + Ports (Interfaces wie RecipeRepository)
  - `src/Infrastructure/` – Adapter (Eloquent-Repositories, JSON-LD-Import, BLS)
  - `app/Http/` – Controller als Driving Adapter, rufen nur UseCases auf
  - Abhängigkeiten zeigen nach innen; Eloquent-Models nie in Domain
- PSR-4 in composer.json: `Domain\\` → src/Domain/, `Application\\` → src/Application/, `Infrastructure\\` → src/Infrastructure/
- Planer/Score-Logik läuft auf dem Server.
- API-Vertrag: Laravel Resources + Scramble (OpenAPI automatisch) → openapi-typescript für Frontend-Typen.
- Frontend (später): React + Vite + TypeScript, TanStack Query, vite-plugin-pwa, Dexie (IndexedDB), Capacitor für iOS-App.
- Deployment: GitHub Actions (Tests, Build, rsync per SSH auf KAS, migrate --force).
- Tests: Pest 4. Domain-Tests in `tests/Unit/Domain/` ohne Laravel-Boot.

## Konventionen

- `declare(strict_types=1);` in jeder PHP-Datei
- Value Objects: `final readonly class`, Validierung im Konstruktor, Operationen geben neue Objekte zurück
- Entities: haben `id`, Gleichheit über id (`sameAs()`)
- Einheiten-Codes intern: g, kg, prise, ml, l, tl, el, tasse, stk (Entscheidung: `stk`, nicht `pcs`)
- Dimension-Basis: Mass → g, Volume → ml, Count → stk

## Arbeitsumgebung

- Projekt: `~/Projects/meal-assist`, Backend in `backend/`
- Watcher: `find src tests -name '*.php' | entr -c ./vendor/bin/pest tests/Unit` (bei neuen Dateien neu starten)
- Spickzettel mit Referenzlösung Schritt 1: `~/Projects/meal-assist-spick/` (nicht ins Repo)

## Stand

- [x] Laravel-Setup, Sanctum, Pest, PSR-4-Autoload
- [x] `Domain\Shared` (Dimension, Unit, Units, Quantity)
- [x] Domain: Ingredient, Recipe/Catalog, Pantry, Plan, Scorer, Planer, Tageszuteilung, Einkaufsliste, CookLog
- [x] Application (Ports, UseCases), Migrations, Eloquent-Repositories
- [x] API `/api/v1` mit Token-Login, `php artisan app:create-user <email>`
- [x] Ingredient-Aliase + URL-Import als Vorschau (`POST recipes/import`)
- [x] Duplikate zusammenführen (`POST ingredients/{id}/merge`)
- [x] Test-Workflow (GitHub Actions)
- [ ] Scramble: installiert, Resources noch nicht typisiert
- [ ] Deployment auf KAS
- [ ] BLS-Nährwerte, Preise
- [ ] Frontend
