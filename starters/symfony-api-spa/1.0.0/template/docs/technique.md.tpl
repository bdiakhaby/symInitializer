# Documentation technique — [[ project.title ]]

Projet généré par **symInitializer** à partir du starter `[[ starter.id ]]` version `[[ starter.version ]]` ([[ starter.name ]]).
Monodépôt : `backend/` (API Symfony) et `frontend/` (application monopage), techniquement indépendants : ils ne communiquent que par l'API HTTP.

## Versions

| Élément | Version |
|---|---|
| PHP | [[ options.php_version ]] |
| Symfony | [[ options.symfony_version ]] |
| Frontend | [[ options.frontend == 'angular' ? 'Angular ' ~ options.angular_version : 'React ' ~ options.react_version ]] |
| Base de données | [[ options.database == 'mysql' ? 'MySQL 8.4' : 'PostgreSQL 17' ]] |
| Node.js | 24 (LTS) recommandé |

## Démarrage

[% if options.containerization == 'docker' %]
```bash
make up        # php, web (API :8080), frontend (:8081), database
make install   # dépendances backend + frontend, hooks Git
make db        # base, migrations, fixtures
make front     # serveur de développement du frontend : http://localhost:[[ options.frontend == 'angular' ? '4200' : '5173' ]]
```
[% else %]
Prérequis : PHP [[ options.php_version ]] (`intl`, `[[ options.database == 'mysql' ? 'pdo_mysql' : 'pdo_pgsql' ]]`), Composer 2, Node.js 24, [[ options.database == 'mysql' ? 'MySQL 8.4' : 'PostgreSQL 17' ]].

```bash
make install                 # dépendances backend + frontend, hooks Git
cp backend/.env backend/.env.local   # puis adaptez DATABASE_URL et APP_SECRET
make db
make api                     # API : http://127.0.0.1:8000
make front                   # frontend : http://localhost:[[ options.frontend == 'angular' ? '4200' : '5173' ]] (/api relayé)
```
[% endif %]

## Backend : architecture hexagonale

```
backend/src/
├── Shared/      noyau : exceptions de base, ports Clock/IdGenerator, erreurs problem+json, santé
└── Identity/    utilisateurs et jetons d'API
Chaque module (les vôtres compris) suit la même structure :
    ├── Domain/          entités, objets-valeur, ports, exceptions — PHP pur
    ├── Application/     cas d'utilisation (Command/Query + Handler)
    ├── Infrastructure/  adaptateurs : Doctrine (mapping XML), système
    └── Presentation/    contrôleurs HTTP, DTO de requête, sécurité
```

Règles : `Presentation → Application → Domain ← Infrastructure`, vérifiées par `tests/Unit/Architecture/LayerDependencyTest.php`.
Aucun module métier n'est fourni : créez le vôtre (ex. `src/Catalogue/`) sur ce modèle, déclarez son mapping dans `config/packages/doctrine.yaml` et ses routes sous `/api/v1`.

### API

| Point d'entrée | Rôle |
|---|---|
| `POST /api/v1/auth/token` | e-mail + mot de passe → jeton Bearer (durée : `app.api_token_ttl`, 8 h), 5 essais / 15 min |
| `DELETE /api/v1/auth/token` | révoque le jeton courant |
| `GET /api/v1/me` | utilisateur connecté |
| `GET /health`, `GET /api/v1/health` | santé (base de données comprise) |
| `GET /api/doc` | documentation OpenAPI (Swagger UI), `GET /api/doc.json` |

Erreurs au format `application/problem+json` (RFC 9457). CORS : origine du frontend dans `CORS_ALLOW_ORIGIN` (`.env`).
Compte de développement (fixtures) : `demo@example.com` / `demo-password`.

[% if options.frontend == 'angular' %]
## Frontend Angular

```
frontend/src/app/
├── core/auth/   AuthService (jeton en sessionStorage), authInterceptor (Bearer, 401), authGuard
├── core/http/   ApiProblem et toProblem() (erreurs problem+json)
├── pages/       accueil (état de l'API) et connexion
└── app.routes.ts  routes chargées à la demande
```
Ajoutez une fonctionnalité : un dossier sous `src/app/`, une route dans `app.routes.ts`, `canActivate: [authGuard]` si elle est réservée aux utilisateurs connectés.
[% else %]
## Frontend React

```
frontend/src/
├── core/auth/   AuthProvider + useAuth (jeton en sessionStorage), RequireAuth (garde de route)
├── core/http/   api() : appels JSON, jeton Bearer, ApiError (problem+json)
├── pages/       accueil (état de l'API) et connexion
└── router.tsx   routes chargées à la demande (React Router), TanStack Query pour les données
```
Ajoutez une fonctionnalité : un dossier sous `src/`, une route dans `router.tsx`, placée sous `<RequireAuth />` si elle est réservée aux utilisateurs connectés.
[% endif %]

## Tests

| Niveau | Où | Commande |
|---|---|---|
| Unitaires, architecture | `backend/tests/Unit` | `php bin/phpunit --testsuite unit` |
| Intégration (base réelle) | `backend/tests/Integration` | `php bin/phpunit --testsuite integration` |
| API (fonctionnels, sécurité) | `backend/tests/Functional` | `php bin/phpunit --testsuite functional` |
| Frontend unitaires | `frontend/src` (`*.spec.ts`, `*.test.tsx`) | `npm test` (Vitest) |
| End-to-end | `frontend/e2e` | `npm run e2e` (Playwright, API simulée ; `PLAYWRIGHT_CHANNEL=chrome` pour utiliser Chrome installé) |

## Git

Seules `develop` et `master` sont publiées (hook `pre-push`, `bin/sync`). Travaillez sur des branches locales, fusionnez dans `develop`.
Après le premier `npm install` et `composer install`, versionnez `package-lock.json` et `composer.lock`.
