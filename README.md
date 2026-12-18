# symInitializer

[![CI GitHub](https://github.com/bdiakhaby/symInitializer/actions/workflows/ci.yml/badge.svg?branch=master)](https://github.com/bdiakhaby/symInitializer/actions/workflows/ci.yml)
[![Pipeline GitLab](https://gitlab.com/diakhaby/syminitializer/badges/master/pipeline.svg)](https://gitlab.com/diakhaby/syminitializer/-/pipelines)
![Symfony 8.2](https://img.shields.io/badge/Symfony-8.2-000000?logo=symfony)
![PHP 8.4 | 8.5](https://img.shields.io/badge/PHP-8.4%20%7C%208.5-777BB4?logo=php&logoColor=white)
![PHPStan niveau 8](https://img.shields.io/badge/PHPStan-niveau%208-4F5B93)
[![Licence MIT](https://img.shields.io/badge/licence-MIT-green)](LICENSE)

![Page d'accueil de symInitializer](docs/design/screenshots/accueil-desktop.jpg)

Plateforme web qui génère des projets **Symfony prêts à coder** à partir de starters standardisés. Vous l'installez une fois, puis vos équipes génèrent leurs projets depuis le navigateur.

## Sommaire

1. [Installer symInitializer](#1-installer-syminitializer) : en local, ou sur un serveur en ligne
2. [Générer un starter avec symInitializer](#2-générer-un-starter-avec-syminitializer)
3. [Démarrer le projet généré](#3-démarrer-le-projet-généré)
4. [Fonctionnalités](#fonctionnalités), [base de données](#base-de-données), [qualité](#qualité), [documentation](#documentation), [contribuer](#contribuer), [auteur](#auteur-et-contact), [licence](#licence)

> **Deux projets à ne pas confondre.**
> - **symInitializer** est la plateforme web décrite ici : on l'installe une fois (étape 1), puis on l'utilise dans le navigateur (étape 2).
> - **Le projet généré** est le starter Symfony que symInitializer produit pour vous. Il a ses propres commandes et son propre README (étape 3).

## 1. Installer symInitializer

### En local, sur votre poste

Toutes les commandes de cette partie concernent **la plateforme symInitializer**, pas un projet généré.

**Étape 0 : prérequis**

- PHP 8.4 ou 8.5, avec les extensions `intl`, `pdo_pgsql` (ou `pdo_sqlite`), `sodium` et `zip` ;
- Composer 2 et Git ;
- Docker et Docker Compose pour PostgreSQL 16 (sinon, SQLite) ;
- Symfony CLI (facultatif, pour le serveur HTTPS local) ;
- Node.js n'est **pas** nécessaire.

**Étape 1 : cloner le dépôt de symInitializer**

```bash
git clone https://github.com/bdiakhaby/symInitializer.git
# ou : git clone https://gitlab.com/diakhaby/syminitializer.git
cd symInitializer
```

**Étape 2 : installer les dépendances**

```bash
composer install
```

**Étape 3 : configurer `.env.local`**

Ce fichier n'est pas versionné.

```bash
php bin/console symi:security:generate-key     # affiche une clé, par exemple k1:…
```

Dans `.env.local`, mettez au minimum :

```dotenv
APP_SECRET=<32 caractères aléatoires>
TOKEN_ENCRYPTION_KEYS=<la clé affichée ci-dessus>
# PHP_CLI_BINARY=/usr/local/bin/php    # seulement si la détection du PHP CLI échoue
# GITHUB_CLIENT_ID / GITLAB_CLIENT_ID… : facultatif, pour publier sur GitHub ou GitLab (mode B)
```

**Étape 4 : démarrer la base de données**

```bash
docker compose up -d database                  # PostgreSQL 16
```

Sans Docker, ajoutez `DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"` dans `.env.local`.

**Étape 5 : créer le schéma**

```bash
php bin/console doctrine:migrations:migrate -n
```

**Étape 6 : lancer le serveur web**

```bash
symfony serve                                  # ou : php -S 127.0.0.1:8000 -t public
```

**Étape 7 : lancer le worker de génération**

Dans un second terminal :

```bash
php bin/console messenger:consume generation -vv
```

Sans worker, une génération reste « en attente ».

**Étape 8 : ouvrir la plateforme**

Allez sur https://127.0.0.1:8000 (ou http://127.0.0.1:8000 avec `php -S`).

**Étape 9 : vérifier que l'installation fonctionne**

- la page d'accueil s'affiche avec le catalogue des starters ;
- https://127.0.0.1:8000/health répond `{"status":"ok"}` ;
- le terminal du worker affiche qu'il écoute la file `generation`.

Détails, variables d'environnement et option SQLite : [docs/guides/installation.md](docs/guides/installation.md).

### Sur un serveur en ligne

Pour mettre symInitializer à disposition d'une équipe, déployez-le sur un serveur Linux. Le principe :

1. Installer PHP-FPM 8.4 ou 8.5, PostgreSQL 16, Nginx ou Caddy, Composer et Git.
2. Cloner le dépôt dans `/var/www/syminitializer`, sous un utilisateur dédié.
3. Créer `.env.prod.local` (`APP_ENV=prod`, `APP_SECRET`, `DATABASE_URL`, `TOKEN_ENCRYPTION_KEYS`), puis lancer `composer install --no-dev --optimize-autoloader` et `composer dump-env prod`.
4. Lancer les migrations, `asset-map:compile` et `cache:clear`.
5. Configurer le vhost Nginx avec HTTPS (Let's Encrypt) et le worker en service systemd.
6. Déclarer les callbacks OAuth avec le vrai domaine, puis mettre en place les sauvegardes PostgreSQL et la purge des espaces de génération.

Guide complet, avec ce qui a été vérifié et ce qui reste à valider sur un vrai serveur : [docs/guides/deploiement-production.md](docs/guides/deploiement-production.md).

## 2. Générer un starter avec symInitializer

Une fois symInitializer installé et lancé, tout se passe dans le navigateur.

1. **Créer un compte** (« Créer un compte »), puis **se connecter**.
2. **Choisir un starter** dans le catalogue : « Symfony + Twig » ou « Symfony API + Angular ou React ». La fiche détaille les technologies et ce que vous recevez.
3. **Assistant, étape 1 : le projet.** Renseignez le nom, le vendor Composer et la description. Choisissez la version de Symfony (8.2, 8.1 ou 7.4 LTS) et, pour le starter API, Angular ou React et sa version.
4. **Assistant, étape 2 : les options techniques.** Cliquez sur « Réglages recommandés » ou réglez PHP, la base (PostgreSQL ou MySQL), Docker, la qualité et la CI. Seules les combinaisons compatibles sont proposées.
5. **Assistant, étape 3 : la stratégie Git.**
   - **Mode A** : commits locaux, le projet est livré en archive ZIP.
   - **Mode B** : publication sur GitHub ou GitLab. Il faut d'abord connecter un compte dans « Connexions Git ». Seules `develop` et `master` sont publiées.
6. **Assistant, étape 4 : le récapitulatif.** Vérifiez vos choix, puis cliquez sur **« Générer le projet »**.
7. **Suivre la génération** étape par étape.
8. **Récupérer le projet** : téléchargez le ZIP (mode A) ou ouvrez le dépôt créé (mode B). L'historique garde chaque génération et son empreinte de reproductibilité.

| Choisir un starter | Configurer | Récupérer |
|---|---|---|
| ![Catalogue des starters](docs/design/screenshots/catalogue-desktop.jpg) | ![Assistant, étape 1](docs/design/screenshots/assistant1-desktop.jpg) | ![Suivi de la génération](docs/design/screenshots/generation-desktop.jpg) |

Parcours détaillé, écran par écran : [docs/guides/guide-utilisation.md](docs/guides/guide-utilisation.md).

## 3. Démarrer le projet généré

Les commandes de cette partie se lancent **dans le projet généré** (le dossier extrait du ZIP ou le dépôt cloné), pas dans symInitializer.

Chaque projet généré contient un `README.md` déjà rempli. Le starter API en a trois : la racine, `backend/` et `frontend/`. Avec Docker :

```bash
make up        # construit et démarre les conteneurs
make install   # dépendances et hooks Git
make db        # base, migrations, fixtures
make test      # toute la suite de tests
```

Sans Docker et pour la CI, suivez le README du projet généré et la [section 8 du guide d'utilisation](docs/guides/guide-utilisation.md#8-premiers-pas-dans-le-projet-généré).

## Fonctionnalités

symInitializer génère des projets Symfony avec :

- architecture hexagonale ;
- tests, qualité et CI/CD configurés ;
- dépôt Git initialisé avec `master` et `develop`.

Le projet est livré en archive (mode A) ou publié sur GitHub / GitLab (mode B).

- **Plateforme** : Symfony 8.2, PHP 8.4 ou 8.5, Twig, Stimulus/Turbo, Doctrine ORM 3.
- **Starters** :
  - « Symfony + Twig » ;
  - « Symfony API + Angular/React ».
  - Dans les deux cas, le développeur choisit les versions de Symfony, d'Angular et de React parmi celles encore maintenues.

## Base de données

| Élément | Choix | Détail |
|---|---|---|
| **Base de la plateforme** | **PostgreSQL 16** | Service `database` de [compose.yaml](compose.yaml) : `docker compose up -d database`. Stocke comptes, générations, connexions Git chiffrées et la file Messenger. |
| Alternative sans Docker | SQLite | `DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"` dans `.env.local` |
| Tests | SQLite | Base `var/test.db`, recréée automatiquement par `composer test` |
| File de génération | Symfony Messenger (transport Doctrine) | Un worker exécute les générations : `php bin/console messenger:consume generation` |
| Schéma | Doctrine Migrations | `php bin/console doctrine:migrations:migrate` |

## Documentation

| Sujet | Lien |
|---|---|
| Vue d'ensemble et architecture (C4) | [docs/architecture/vue-ensemble.md](docs/architecture/vue-ensemble.md), [docs/architecture/c4.md](docs/architecture/c4.md) |
| Décisions (ADR) | [docs/adr/README.md](docs/adr/README.md) |
| **Guide d'utilisation** | [docs/guides/guide-utilisation.md](docs/guides/guide-utilisation.md) |
| Installation locale | [docs/guides/installation.md](docs/guides/installation.md) |
| Déploiement sur un serveur | [docs/guides/deploiement-production.md](docs/guides/deploiement-production.md) |
| Connexions GitHub / GitLab | [docs/guides/integrations-git.md](docs/guides/integrations-git.md) |
| Versions proposées (Symfony, Angular, React) | [docs/guides/versions-symfony.md](docs/guides/versions-symfony.md) |
| Design system | [docs/design/design-system.md](docs/design/design-system.md) |
| Conventions | [docs/conventions.md](docs/conventions.md) |

## Qualité

```bash
composer test     # PHPUnit : unitaires, intégration, fonctionnels, acceptation
composer lint     # PHP-CS-Fixer, PHPStan (niveau 8), Deptrac, lint Twig / YAML / conteneur
```

La CI exécute les mêmes commandes avec PHP 8.4 et 8.5, plus un audit des dépendances : [.github/workflows/ci.yml](.github/workflows/ci.yml) et [.gitlab-ci.yml](.gitlab-ci.yml).

## Contribuer

Les contributions sont les bienvenues, sur [GitHub](https://github.com/bdiakhaby/symInitializer) (Pull Request) comme sur [GitLab](https://gitlab.com/diakhaby/syminitializer) (Merge Request), vers `develop` :

- [CONTRIBUTING.md](CONTRIBUTING.md) : workflow, conventions, commandes à lancer ;
- [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md) : code de conduite ;
- [SECURITY.md](SECURITY.md) : signaler une faille en privé ;
- [CHANGELOG.md](CHANGELOG.md) : historique des versions.

## Licence

symInitializer est distribué sous [licence MIT](LICENSE).

Les projets générés appartiennent à leurs auteurs : ils sont livrés avec `"license": "proprietary"` dans leur `composer.json`, à adapter selon votre choix.

## Auteur et contact

- GitHub : [@bdiakhaby](https://github.com/bdiakhaby)
- GitLab : [@diakhaby](https://gitlab.com/diakhaby)
- Contact : [ibosolution20@gmail.com](mailto:ibosolution20@gmail.com) ; pour une faille de sécurité, voir [SECURITY.md](SECURITY.md).

## Branches

`master` est la branche stable et `develop` la branche d'intégration. Les branches de travail restent locales.
