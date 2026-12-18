# Documentation technique — [[ project.title ]]

Projet généré par **symInitializer** à partir du starter `[[ starter.id ]]` version `[[ starter.version ]]`.
Le `README.md` à la racine présente le projet et son démarrage ; ce document détaille les choix techniques.

## Versions

| Élément | Version |
|---|---|
| PHP | [[ options.php_version ]] |
| Symfony | [[ options.symfony_version ]] |
| Base de données | [[ options.database == 'mysql' ? 'MySQL 8.4' : 'PostgreSQL 17' ]] |
| Conteneurisation | [[ options.containerization == 'docker' ? 'Docker / Docker Compose' : 'Aucune (installation locale)' ]] |
| Tests | PHPUnit |

Les contraintes de versions sont centralisées dans `composer.json` (`require`, `extra.symfony.require`, `config.platform.php`).

## Architecture hexagonale

```
src/
├── Shared/         noyau partagé (exceptions de base, gestion centralisée des erreurs, santé)
└── Identity/       utilisateurs et authentification
Chaque module (les vôtres compris) suit la même structure :
    ├── Domain/          entités, objets-valeur, ports (interfaces), exceptions — PHP pur
    ├── Application/     cas d'utilisation (Command/Query + Handler)
    ├── Infrastructure/  adaptateurs : Doctrine (mapping XML), horloge, UUID
    └── Presentation/    contrôleurs, formulaires, sécurité, Twig
```

Règles de dépendance : `Presentation → Application → Domain ← Infrastructure`. Le domaine ne dépend d'aucun framework ; Doctrine est configuré en XML dans `Infrastructure/Persistence/Doctrine/Mapping`. Un contrôleur transforme une requête en commande, appelle un handler, rend une vue. Les exceptions métier (`App\Shared\Domain\Exception\DomainException`) sont converties en réponses HTTP par `DomainExceptionListener`.

```mermaid
flowchart LR
    P[Presentation] --> A[Application] --> D[Domain]
    I[Infrastructure] -. implémente les ports .-> D
```

## Démarrage

[% if options.containerization == 'docker' %]
### Mode Docker

```bash
docker compose up -d --build --wait     # php, web (nginx), database
docker compose exec php composer install
docker compose exec php composer db:init
```

Application : http://localhost:8080 — santé : http://localhost:8080/health.
Compte de démonstration : `demo@example.com` / `demo-password`.

[% endif %]
### Mode sans Docker

Prérequis : PHP [[ options.php_version ]] avec `intl`, `[[ options.database == 'mysql' ? 'pdo_mysql' : 'pdo_pgsql' ]]`, Composer 2, [[ options.database == 'mysql' ? 'MySQL 8.4' : 'PostgreSQL 17' ]].

```bash
composer install                      # installe aussi les hooks Git (bin/git-setup)
cp .env .env.local                    # puis adaptez DATABASE_URL et APP_SECRET
composer db:init                      # base, migrations, fixtures
php -S 127.0.0.1:8000 -t public       # ou : symfony serve
```

## Tests

```bash
php bin/phpunit                       # toute la suite (recrée la base de test)
php bin/phpunit --testsuite unit      # sans base : SKIP_DB_RESET=1 php bin/phpunit --testsuite unit
```

La base de test (`<base>_test`) est recréée à partir des migrations à chaque exécution ; chaque test est isolé dans une transaction annulée (dama/doctrine-test-bundle).

## Règles Git

- `master` : branche stable ; `develop` : intégration.
- Branches de travail **locales** : `feature/<sujet>`, `fix/<sujet>`, `bugfix/<sujet>`, `hotfix/<sujet>`.
- **Seules `develop` et `master` sont publiées** sur le dépôt distant. Le hook `.githooks/pre-push` refuse toute autre branche, la suppression de `develop`/`master` et la réécriture d'historique ; chaque décision est journalisée dans `.git/symi/sync.log`.
- `bin/git-setup` (lancé par `composer install`) active les hooks et limite `git push` à `develop` et `master`. Après un nouveau clone : `sh bin/git-setup`.
- `bin/sync` : vérifie l'état du dépôt, refuse toute divergence et publie `develop`/`master`.
- Limite : un hook local peut être contourné (`--no-verify`). La protection serveur (rulesets GitHub, push rules GitLab) est appliquée par symInitializer quand votre plan le permet.

## CI/CD

[% if options.ci in ['github', 'both'] %]- GitHub Actions : `.github/workflows/ci.yml`.
[% endif %][% if options.ci in ['gitlab', 'both'] %]- GitLab CI : `.gitlab-ci.yml`.
[% endif %]
Déclenchement : push sur `develop`/`master`, pull/merge requests, lancement manuel. Étapes : validation, installation, analyse statique et formatage, tests unitaires/intégration/fonctionnels, audit des dépendances, image Docker (si Docker), déploiement.
Le déploiement n'est actif que si l'environnement définit `DEPLOY_WEBHOOK_URL` (variable) et `DEPLOY_TOKEN` (secret) — aucun secret n'est versionné.
