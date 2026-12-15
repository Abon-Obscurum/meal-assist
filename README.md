# meal-assist

Selbst gehostete Web-App zum Speichern, Filtern und Kombinieren von Rezepten für Meal Prep und Einkauf.

Andere Apps finden selten gut kombinierbare Rezepte. Meal-assist plant eine Woche so, dass Rezepte zusammenpassen: gleiches Protein, wenig Einkauf, gemeinsame Vorbereitung und aufgebrauchte Reste.

## Funktionen

- **Rezepte** als ganze Gerichte oder Bausteine (Reis, Ofengemüse, Sauce), Import per URL (JSON-LD `schema.org/Recipe`)
- **Wochenplaner** mit Fit-Score (Protein, Einkauf, Vorbereitung, Reste, Bewertung), Top-3-Alternativen pro Platz und Tageszuteilung nach Haltbarkeit
- **Einstiegspunkte:** Woche planen, von Protein oder Vorrat ausgehen, im Geschäft spontan „habe X gesehen“
- **Ersatz-Zutaten:** Die App schlägt vor, du bestätigst
- **Vorrat** (Basics und offene Reste), **Einkaufslisten** aus Plänen, **Feedback** nach dem Kochen
- **Stammdaten:** Zutaten, Aliase, Ersatzgruppen, Einheiten, Packungsgrößen, Duplikate zusammenführen

## Stand

| Bereich | Status |
|---|---|
| Backend (Domain, UseCases, API `/api/v1`) | fertig, Tests grün |
| OpenAPI via Scramble | Resources und Requests typisiert |
| Deployment auf All-Inkl (KAS) | Workflow vorbereitet, siehe [DEPLOY.md](DEPLOY.md) |
| BLS-Nährwerte, Preise | geplant |
| Frontend (React, Vite, PWA) | Gerüst mit Login, Rezeptliste und Wochenplaner |

## Architektur

Monorepo mit `backend/` (Laravel) und `frontend/` (React). Das Backend ist eine headless JSON-API mit Laravel und Sanctum (Token-Auth). Der Code folgt der hexagonalen Architektur, Abhängigkeiten zeigen nach innen:

- `src/Domain/`: reines PHP ohne Laravel (Value Objects, Entities, Scorer, Planer)
- `src/Application/`: UseCases und Ports (Interfaces)
- `src/Infrastructure/`: Adapter (Eloquent-Repositories, URL-Import)
- `app/Http/`: Controller, Requests und Resources als Driving Adapter

## Entwicklung

Voraussetzungen: PHP 8.3+ und Composer. Lokal läuft die App mit SQLite.

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan app:create-user du@example.de   # fragt das Passwort ab
php artisan serve
```

Die API liegt unter `http://localhost:8000/api/v1`. Die OpenAPI-Doku (Scramble) gibt es lokal unter `/docs/api`.

### Mit Docker (PHP + MySQL wie auf KAS)

```bash
UID=$(id -u) GID=$(id -g) docker compose up -d --build
docker compose exec app php artisan migrate
docker compose exec app php artisan app:create-user du@example.de
```

Die API läuft dann auf `http://localhost:8000`, MySQL auf `127.0.0.1:3307` (User/Passwort/DB: `meal`/`meal`/`meal_assist`). Logs und Container-Status siehst du in `lazydocker`. Stoppen mit `docker compose down`, Datenbank zurücksetzen mit `docker compose down -v`.

### Frontend

React, Vite, TypeScript, TanStack Query, PWA-Plugin. Der Dev-Server leitet `/api` an `localhost:8000` weiter (Docker-Setup oben).

```bash
cd frontend
npm install
npm run dev        # http://localhost:5173
npm run gen:api    # Schema aus Scramble exportieren und src/api/schema.d.ts neu erzeugen
npm run build
```

Nach jeder API-Änderung `npm run gen:api` ausführen, dann prüft `tsc` die Aufrufe gegen den neuen Vertrag. TypeScript steht auf 5.9, weil `openapi-typescript` TS 7 noch nicht unterstützt.

### Tests

```bash
cd backend
./vendor/bin/pest                 # alle Tests
./vendor/bin/pest tests/Unit      # nur Domain und Unit-Tests, ohne Laravel-Boot
```

Als Watcher: `find src tests -name '*.php' | entr -c ./vendor/bin/pest tests/Unit`

### Login per API

```bash
curl -X POST localhost:8000/api/v1/login \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"du@example.de","password":"...","device_name":"curl"}'
```

Das Token geht danach als `Authorization: Bearer <token>` an alle anderen Endpunkte.

## Deployment

Push auf `main` startet Tests und danach den Deploy per rsync auf All-Inkl (KAS). Die einmalige Einrichtung steht in [DEPLOY.md](DEPLOY.md).
