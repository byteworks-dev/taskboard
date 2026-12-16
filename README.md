# Taskboard

![CI](https://github.com/byteworks-dev/taskboard/actions/workflows/ci.yml/badge.svg)

Projektmanagement-Tool mit Kanban-Board für kleine Teams. Full-Stack-Portfolioprojekt mit Laravel-REST-API und Vue-3-Frontend.

![Kanban-Board](docs/screenshots/board.png)

## Funktionen

- Registrierung und Login mit Token-Authentifizierung (Laravel Sanctum)
- Projekte anlegen, Mitglieder per E-Mail einladen und entfernen
- Kanban-Board mit drei Spalten und Drag & Drop (Statuswechsel und Reihenfolge)
- Aufgaben mit Beschreibung, Priorität, Fälligkeitsdatum und Zuweisung
- Kommentare an Aufgaben
- Rollen: Der Owner verwaltet das Projekt, Mitglieder arbeiten an Aufgaben
- Filter nach Status, Priorität und Zuweisung sowie Textsuche (API)

| Projektliste | Aufgabe im Detail |
|---|---|
| ![Projekte](docs/screenshots/projects.png) | ![Aufgabe](docs/screenshots/task-modal.png) |

## Tech-Stack

| Bereich | Technologie |
|---|---|
| Backend | PHP, Laravel, Sanctum |
| Datenbank | PostgreSQL |
| Frontend | Vue 3 (Composition API), Vue Router, Pinia, Tailwind CSS 4, Vite |
| Tests | PHPUnit (Backend), Lint und Build in der CI (Frontend) |
| DevOps | Docker (Laravel Sail), GitHub Actions |

## Architektur

```
taskboard/
├── backend/    Laravel-REST-API (Controller, Policies, Migrationen, Tests)
├── frontend/   Vue-3-SPA, kommuniziert nur über die API
└── .github/    CI-Pipeline
```

Frontend und Backend sind bewusst getrennt: Das Frontend kennt nur die API und speichert den Token im Browser.

### Datenmodell

`users` · `projects` (owner_id) · `project_user` (Rolle) · `tasks` (Status, Priorität, Position) · `comments`

### Wichtige Entscheidungen

- **Zugriffsrechte über Policies:** Nur Mitglieder sehen ein Projekt, nur der Owner ändert, löscht oder lädt ein.
- **Positionen in Spalten:** Beim Verschieben, Anlegen und Löschen werden die Positionen in einer Datenbank-Transaktion neu berechnet, damit die Reihenfolge nie inkonsistent wird.
- **Zuweisung nur an Mitglieder:** Die Validierung verhindert, dass Aufgaben an Personen außerhalb des Projekts gehen. Beim Entfernen eines Mitglieds werden seine Aufgaben freigegeben.
- **Automatisierte Tests:** 36 Feature-Tests decken Authentifizierung, Rechte, Aufgabenlogik und Kommentare ab.

## Lokal starten

Voraussetzungen: Docker Desktop und Node.js.

### Backend

```bash
cd backend
cp .env.example .env

# Abhängigkeiten einmalig über einen Container installieren
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
  laravelsail/php84-composer:latest composer install --ignore-platform-reqs

./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
```

Die API läuft danach unter `http://localhost/api`.

### Frontend

```bash
cd frontend
npm install
npm run dev
```

Die App läuft unter `http://localhost:5173`.

### Demo-Daten (optional)

```bash
cd backend
./vendor/bin/sail artisan db:seed --class=DemoSeeder
./vendor/bin/sail artisan db:seed --class=DemoProjectsSeeder
```

Danach kannst du dich mit `mia@example.com` und dem Passwort `demo1234` anmelden. Beide Seeder jeweils nur einmal ausführen.

### Tests

```bash
cd backend && ./vendor/bin/sail artisan test
cd frontend && npm run lint && npm run build
```

## API-Überblick

| Methode | Pfad | Beschreibung |
|---|---|---|
| POST | `/api/register`, `/api/login` | Konto erstellen, anmelden |
| POST | `/api/logout` | Abmelden |
| GET | `/api/me` | Aktueller Nutzer |
| GET, POST | `/api/projects` | Projekte auflisten, anlegen |
| GET, PATCH, DELETE | `/api/projects/{id}` | Projekt lesen, ändern, löschen |
| POST, DELETE | `/api/projects/{id}/members` | Mitglied einladen, entfernen |
| GET, POST | `/api/projects/{id}/tasks` | Aufgaben auflisten (mit Filtern), anlegen |
| GET, PATCH, DELETE | `/api/tasks/{id}` | Aufgabe lesen, ändern oder verschieben, löschen |
| POST | `/api/tasks/{id}/comments` | Kommentar schreiben |
| DELETE | `/api/comments/{id}` | Kommentar löschen |

## Bekannte Einschränkungen und Roadmap

- Der Token liegt im `localStorage`. Für eine Produktivumgebung wäre ein httpOnly-Cookie sicherer.
- Einladen verrät, ob eine E-Mail-Adresse registriert ist. Besser wäre eine Einladungs-E-Mail mit immer gleicher Antwort.
- [ ] E-Mail-Benachrichtigung bei Zuweisung (Laravel Queues)
- [ ] Aktivitätsverlauf pro Aufgabe
- [ ] Datei-Anhänge
- [ ] Statistik-Dashboard
- [ ] Deployment mit Live-Demo
