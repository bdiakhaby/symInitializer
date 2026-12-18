# Documentation technique — [[ project.title ]] (backend)

Dépôt backend généré par **symInitializer** (starter `[[ starter.id ]]` [[ starter.version ]], [[ starter.name ]]). Le frontend vit dans un dépôt séparé et n'utilise que l'API HTTP.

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
make up && make install && make db     # API : http://localhost:8080
```
[% else %]
```bash
make install && cp .env .env.local && make db && make serve   # API : http://127.0.0.1:8000
```
[% endif %]

## Backend : architecture hexagonale

```
src/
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

## Git

Seules `develop` et `master` sont publiées (hook `pre-push`, `bin/sync`). Travaillez sur des branches locales, fusionnez dans `develop`.
Après le premier `npm install` et `composer install`, versionnez `package-lock.json` et `composer.lock`.
