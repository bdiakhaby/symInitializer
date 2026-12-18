# Documentation technique — [[ project.title ]] (frontend)

Dépôt frontend généré par **symInitializer** (starter `[[ starter.id ]]` [[ starter.version ]], [[ starter.name ]]). Il consomme l'API du dépôt backend sous `/api/v1`.

## Versions

| Élément | Version |
|---|---|
| Framework | [[ options.frontend == 'angular' ? 'Angular ' ~ options.angular_version : 'React ' ~ options.react_version ]] |
| Node.js | 24 (LTS) recommandé |

## Démarrage

```bash
npm install     # installe aussi les hooks Git
npm start       # http://localhost:[[ options.frontend == 'angular' ? '4200' : '5173' ]] ; /api est relayé vers le backend ([[ options.containerization == 'docker' ? 'http://localhost:8080' : 'http://127.0.0.1:8000' ]])
```
[% if options.containerization == 'docker' %]
Image de production : `docker compose up -d --build` (http://localhost:8081, `API_UPSTREAM` = adresse du backend).
[% endif %]

[% if options.frontend == 'angular' %]
## Frontend Angular

```
src/app/
├── core/auth/   AuthService (jeton en sessionStorage), authInterceptor (Bearer, 401), authGuard
├── core/http/   ApiProblem et toProblem() (erreurs problem+json)
├── pages/       accueil (état de l'API) et connexion
└── app.routes.ts  routes chargées à la demande
```
Ajoutez une fonctionnalité : un dossier sous `src/app/`, une route dans `app.routes.ts`, `canActivate: [authGuard]` si elle est réservée aux utilisateurs connectés.
[% else %]
## Frontend React

```
src/
├── core/auth/   AuthProvider + useAuth (jeton en sessionStorage), RequireAuth (garde de route)
├── core/http/   api() : appels JSON, jeton Bearer, ApiError (problem+json)
├── pages/       accueil (état de l'API) et connexion
└── router.tsx   routes chargées à la demande (React Router), TanStack Query pour les données
```
Ajoutez une fonctionnalité : un dossier sous `src/`, une route dans `router.tsx`, placée sous `<RequireAuth />` si elle est réservée aux utilisateurs connectés.
[% endif %]

## Git

Seules `develop` et `master` sont publiées (hook `pre-push`, `bin/sync`). Travaillez sur des branches locales, fusionnez dans `develop`.
Après le premier `npm install`, versionnez `package-lock.json`.
