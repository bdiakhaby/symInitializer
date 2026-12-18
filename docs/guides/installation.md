# Installer et lancer symInitializer en local

> **Ce guide concerne l'installation de la plateforme symInitializer sur votre poste.**
>
> - Pour la déployer sur un serveur en ligne, voir [deploiement-production.md](deploiement-production.md).
> - Pour démarrer un **projet généré** par symInitializer, voir le README de ce projet (inclus dans le ZIP ou le dépôt généré) et la [section 8 du guide d'utilisation](guide-utilisation.md#8-premiers-pas-dans-le-projet-généré).

## Prérequis

| Outil | Version | Rôle |
|---|---|---|
| PHP (extensions `intl`, `pdo_pgsql` ou `pdo_sqlite`, `sodium`) | 8.4 ou 8.5 | Plateforme et vérification `php -l` des projets générés |
| Composer | 2.x | Dépendances |
| Git | 2.30 ou plus | Initialisation des dépôts générés |
| Docker + Docker Compose | 24 ou plus | Base PostgreSQL (recommandé) |
| Symfony CLI | facultatif | Serveur local HTTPS (`symfony serve`) |

## 1. Installation

```bash
git clone https://github.com/bdiakhaby/symInitializer.git    # ou https://gitlab.com/diakhaby/symInitializer.git
cd symInitializer
composer install
cp .env .env.local
php bin/console symi:security:generate-key    # copier la ligne affichée dans .env.local
```

Dans `.env.local`, renseignez au minimum `APP_SECRET` et `TOKEN_ENCRYPTION_KEYS`. Ce fichier n'est pas versionné. Les autres variables sont décrites plus bas.

## 2. Base de données

### Option A : PostgreSQL avec Docker (configuration par défaut)

```bash
docker compose up -d database                 # PostgreSQL 16 (compose.yaml)
php bin/console doctrine:migrations:migrate -n
```

`DATABASE_URL` vaut par défaut `postgresql://app:…@127.0.0.1:5432/app` (voir `.env`).

### Option B : SQLite, sans Docker

Dans `.env.local` :

```dotenv
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"
```

puis `php bin/console doctrine:migrations:migrate -n`.

## 3. Premier compte

```bash
php bin/console symi:user:create vous@exemple.com --admin
```

Vous pouvez aussi créer un compte depuis la page « Créer un compte ».

## 4. Lancer la plateforme

Lancez deux terminaux :

```bash
symfony serve                                  # ou : php -S 127.0.0.1:8000 -t public
php bin/console messenger:consume generation -vv
```

La génération est **asynchrone** (ADR-0006) : la demande part dans la file `generation`, et le worker l'exécute en ligne de commande. Sans worker, une génération reste « en attente ».

En développement, on peut aussi la lancer **dans la requête**, sans worker :

```dotenv
MESSENGER_TRANSPORT_DSN="sync://"
```

Ce mode est à réserver au développement. Sous php-fpm (`symfony serve`), la vérification `php -l` utilise alors le PHP en ligne de commande, détecté automatiquement. Si la détection échoue, définissez `PHP_CLI_BINARY` (par exemple `/usr/local/bin/php`).

## 5. Vérifier

Ouvrez https://127.0.0.1:8000 : l'accueil affiche le catalogue des starters, et `/health` répond `{"status":"ok"}`. Ensuite :

```bash
composer test     # suite PHPUnit
composer lint     # PHP-CS-Fixer, PHPStan, Deptrac, lint Twig/YAML/conteneur
php bin/console symi:generate symfony-twig /tmp/essai --name=essai --vendor=acme
```

## Variables d'environnement

| Variable | Rôle | Valeur par défaut |
|---|---|---|
| `APP_SECRET` | Secret Symfony | vide : à définir |
| `DATABASE_URL` | Base de la plateforme | PostgreSQL local |
| `MESSENGER_TRANSPORT_DSN` | File des générations | `doctrine://default?auto_setup=0` |
| `TOKEN_ENCRYPTION_KEYS` | Clés de chiffrement des jetons OAuth (`id:base64`, la première chiffre) | vide : à générer |
| `SYMI_WORKSPACE_DIR` | Espace de travail des générations | `var/generation` |
| `PHP_CLI_BINARY` | PHP CLI pour `php -l`, si la détection échoue | détection automatique |
| `GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET` | Application OAuth GitHub (mode B) | vides |
| `GITLAB_URL`, `GITLAB_CLIENT_ID`, `GITLAB_CLIENT_SECRET` | Application OAuth GitLab (mode B) | `https://gitlab.com`, vides |

Les connexions Git sont décrites dans [integrations-git.md](integrations-git.md), et les versions proposées dans [versions-symfony.md](versions-symfony.md).

## Entretien

```bash
php bin/console symi:workspace:purge --older-than="7 days"    # supprime les espaces de génération anciens
```
