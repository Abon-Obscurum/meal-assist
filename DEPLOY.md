# Deployment auf All-Inkl (KAS)

Ablauf: Push auf `main` → Tests → Job `deploy` baut `vendor/` (ohne Dev) und lädt per rsync hoch → `migrate --force` + Caches.

## Einmalig auf KAS

1. **PHP-Version** für die Domain/Subdomain auf 8.3+ stellen (KAS → Tools → PHP-Einstellungen). Den CLI-Pfad merken, z. B. `php85` (Repo-Variable `KAS_PHP_BIN`).
2. **Datenbank** anlegen (KAS → Datenbank), Zugangsdaten notieren.
3. **Domain-Ziel** (Document Root) auf `<KAS_PATH>/public` setzen, nicht auf das Projektverzeichnis.
4. **SSH-Zugang** aktivieren (nicht in jedem Tarif) und Deploy-Key anlegen:
   `ssh-keygen -t ed25519 -f ~/.ssh/kas_deploy -C meal-assist-deploy`; den Public Key in KAS hinterlegen.
5. **Verzeichnisse und `.env`** auf dem Server anlegen:
   - `storage/{app,framework/{cache,sessions,views},logs}` und `bootstrap/cache` (schreibbar)
   - `.env` aus `backend/.env.production.example`, dann `php artisan key:generate`
6. **Ersten User** anlegen: `php artisan app:create-user <email>`

## GitHub (Settings → Environments → `production`)

| Name | Art | Inhalt |
|---|---|---|
| `KAS_HOST` | Secret | SSH-Host (z. B. `w0123456.kasserver.com`) |
| `KAS_USER` | Secret | SSH-User |
| `KAS_PATH` | Secret | Absoluter Zielpfad auf dem Server |
| `KAS_SSH_KEY` | Secret | privater Deploy-Key |
| `KAS_KNOWN_HOSTS` | Secret | Ausgabe von `ssh-keyscan -t ed25519 <host>` (einmal prüfen, dann pinnen) |
| `KAS_PHP_BIN` | Variable | optional, Standard `php` |

## Hinweise

- `.env`, `storage/` und SQLite-Dateien sind vom rsync ausgenommen und bleiben auf dem Server.
- MySQL-Standard-Collation ist case-insensitiv: `ingredients.name` ist dort unique ohne Beachtung der Groß-/Kleinschreibung (lokal in SQLite nicht).
- Scramble-Docs (`/docs/api`) sind außerhalb von `local` gesperrt (Gate `viewApiDocs`).
- Rollback: vorherigen Commit auf `main` neu pushen/Workflow erneut starten. `migrate` hat keinen Rollback.
