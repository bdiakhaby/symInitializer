[% set db = options.database == 'mysql' ? 'MySQL 8.4' : 'PostgreSQL 17' %]
[% set docker = options.containerization == 'docker' %]
[% set full = options.quality == 'full' %]
[% set url = docker ? 'http://localhost:8080' : 'http://127.0.0.1:8000' %]
[% set run = docker ? 'docker compose exec php ' : '' %]
[% set github = options.ci == 'github' or options.ci == 'both' %]
[% set gitlab = options.ci == 'gitlab' or options.ci == 'both' %]
# [[ project.title ]]

> **Description courte :** [[ project.description|default('Application web Symfony ' ~ options.symfony_version ~ ' rendue côté serveur avec Twig, organisée en architecture hexagonale.') ]]

[![Statut](https://img.shields.io/badge/statut-en%20développement-orange)]()
[![Version](https://img.shields.io/badge/version-0.1.0-blue)]()
[![Symfony](https://img.shields.io/badge/Symfony-[[ options.symfony_version ]]-black)]()
[![Version PHP](https://img.shields.io/badge/PHP-[[ options.php_version ]]-777bb4)]()

------------------------------------------------------------------------

## 1. Présentation

### 1.1 Contexte

`[[ project.package ]]` est une application web Symfony rendue côté serveur (Twig). Le projet a été initialisé le [[ generation.date ]] par symInitializer, à partir du starter « [[ starter.name ]] » version [[ starter.version ]]. Il fournit un socle technique prêt à l'emploi, sans code métier : le développement commence directement par les fonctionnalités du projet.

### 1.2 Objectifs

-   Disposer d'un socle Symfony [[ options.symfony_version ]] / PHP [[ options.php_version ]] installable en quelques minutes.
-   Isoler le code métier du framework grâce à l'architecture hexagonale.
-   Garantir la qualité dès le premier commit : tests automatisés[[ full ? ', analyse statique et contrôle du style' : '' ]][[ options.ci != 'none' ? ', intégration continue' : '' ]].

### 1.3 Périmètre

**Inclus**

-   Authentification par formulaire (Symfony Security, protection CSRF, limitation des tentatives).
-   Arborescence hexagonale prête (`src/Shared`, `src/Identity`) et test d'architecture des couches.
-   Gestion centralisée des exceptions métier, point de santé `/health`.
-   Base [[ db ]], migrations Doctrine et fixtures.
-   [[ docker ? 'Environnement Docker Compose (PHP-FPM, nginx, base de données).' : 'Installation locale, sans Docker.' ]]

**Hors périmètre**

-   Fonctionnalités métier : elles sont ajoutées sous forme de modules dans `src/`.
-   Inscription en libre-service et gestion des mots de passe oubliés.

### 1.4 Vocabulaire métier

| Terme | Définition |
|---|---|
| Module | Dossier de `src/` regroupant un domaine fonctionnel (ex. `Identity`), découpé en quatre couches. |
| Domaine | Couche `Domain` : entités, objets-valeur et règles métier, en PHP pur. |
| Port | Interface du domaine ou de l'application, implémentée par un adaptateur de la couche `Infrastructure`. |
| Cas d'utilisation | Commande ou requête de la couche `Application`, traitée par un handler. |

------------------------------------------------------------------------

## 2. Démarrage rapide

> Cette section permet de lancer le projet sans lire toute la documentation.

### 2.1 Prérequis

| Outil / dépendance | Version | Utilité |
|---|---|---|
[% if docker %]
| Docker + Docker Compose | Docker 24 ou plus | Exécution de PHP, nginx et de la base |
| GNU Make | 3.81 ou plus | Raccourcis de commandes (`make help`) |
[% else %]
| PHP (extensions `intl`, `[[ options.database == 'mysql' ? 'pdo_mysql' : 'pdo_pgsql' ]]`) | [[ options.php_version ]] | Exécution de l'application |
| Composer | 2.x | Dépendances PHP |
| [[ db ]] | [[ options.database == 'mysql' ? '8.4' : '17' ]] | Base de données |
[% endif %]
| Git | 2.30 ou plus | Gestion des versions et hooks |

### 2.2 Récupération du code

``` bash
[% if generation.clone_url %]
git clone [[ generation.clone_url ]]
[% else %]
# Dépôt livré sous forme d'archive par symInitializer : décompressez-la.
[% endif %]
cd [[ project.repository ]]
```

### 2.3 Configuration locale

1.  Créer le fichier de configuration local (non versionné) :

    ``` bash
    cp .env .env.local
    ```

2.  Renseigner `APP_SECRET` dans `.env.local`[[ docker ? '' : ' et adapter `DATABASE_URL` à votre serveur ' ~ db ]].

3.  [[ docker ? 'Démarrer les conteneurs : `make up`.' : 'Démarrer le serveur ' ~ db ~ ' local.' ]]

| Variable | Description | Obligatoire | Valeur par défaut |
|---|---|---|---|
| `APP_ENV` | Environnement d'exécution | Oui | `dev` |
| `APP_SECRET` | Secret Symfony (signatures, CSRF) | Oui | vide : le renseigner dans `.env.local` |
| `DATABASE_URL` | Connexion à la base [[ db ]] | Oui | `[[ options.database == 'mysql' ? 'mysql://app:app@127.0.0.1:3306/app' : 'postgresql://app:app@127.0.0.1:5432/app' ]]` |
| `DEFAULT_URI` | URL de base pour les URL générées hors requête | Non | `http://localhost:8000` |

> Ne jamais versionner de secret, mot de passe, clé privée ou jeton
> d'accès : `.env` ne contient que des valeurs de développement, les
> valeurs réelles vont dans `.env.local` ou dans les secrets Symfony.

### 2.4 Installation et lancement

``` bash
[% if docker %]
make up        # construit et démarre php, web (nginx) et database
make install   # composer install + hooks Git
make db        # base, migrations, fixtures
[% else %]
composer install          # installe aussi les hooks Git (bin/git-setup)
composer db:init          # base, migrations, fixtures
php -S 127.0.0.1:8000 -t public
[% endif %]
```

**Accès locaux**

-   Application : [[ url ]]
-   Santé : [[ url ]]/health
-   Compte de démonstration (fixtures) : `demo@example.com` / `demo-password`

### 2.5 Vérification du bon fonctionnement

``` bash
curl [[ url ]]/health
```

Résultat attendu : `{"status":"ok","database":"ok"}` avec le code HTTP 200 (503 si la base est injoignable).

------------------------------------------------------------------------

## 3. Fonctionnalités et règles métier

| Domaine | Fonctionnalité | Description | Documentation |
|---|---|---|---|
| Identity | Connexion / déconnexion | Formulaire `/login`, session Symfony, déconnexion `/logout`. | [docs/technique.md](docs/technique.md) |
| Shared | Santé de l'application | `/health` vérifie l'accès à la base de données. | [docs/technique.md](docs/technique.md) |

### Règles métier importantes

-   **Accès authentifié :** toute page hors `/login` et `/health` exige une session.
-   **Erreurs métier :** les exceptions du domaine sont converties en réponses HTTP par un écouteur central.

### Profils et droits d'accès

| Profil | Responsabilités | Principales permissions |
|---|---|---|
| Visiteur | Non connecté | `/login`, `/health` |
| Utilisateur (`ROLE_USER`) | Utilisateur connecté | Toutes les pages de l'application |

------------------------------------------------------------------------

## 4. Architecture et conception

### 4.1 Vue d'ensemble

Monolithe modulaire Symfony en architecture hexagonale : chaque module est découpé en `Domain`, `Application`, `Infrastructure` et `Presentation`. Le domaine ne dépend d'aucun framework ; Doctrine est configuré en XML dans la couche `Infrastructure`.

``` mermaid
flowchart TD
    U[Navigateur] --> W["[[ docker ? 'nginx' : 'Serveur PHP' ]]"]
    W --> P[Presentation : contrôleurs, Twig]
    P --> A[Application : cas d'utilisation]
    A --> D[Domain]
    I[Infrastructure : Doctrine] -. implémente les ports .-> D
    I --> DB[([[ db ]])]
```

### 4.2 Composants et responsabilités

| Composant | Responsabilité | Technologie | Emplacement |
|---|---|---|---|
| Shared | Noyau commun : exceptions, gestion des erreurs, santé | PHP, Symfony | `src/Shared` |
| Identity | Utilisateurs et authentification | Symfony Security, Doctrine | `src/Identity` |
| Vues | Rendu des pages | Twig | `templates/` |
| Base de données | Persistance | [[ db ]] | [[ docker ? 'service `database` (compose.yaml)' : 'serveur local' ]] |

### 4.3 Flux principaux

-   **Authentification :** `/login` → authentificateur de formulaire Symfony → utilisateur chargé par le dépôt Doctrine → session.
-   **Requête applicative :** contrôleur (`Presentation`) → commande ou requête (`Application`) → domaine → adaptateur (`Infrastructure`) → vue Twig.

### 4.4 Structure du dépôt

``` text
.
├── src/                   # Code applicatif (modules Shared, Identity)
├── templates/             # Vues Twig
├── tests/                 # Tests unitaires, d'intégration et fonctionnels
├── migrations/            # Migrations Doctrine
├── config/                # Configuration Symfony
├── docs/                  # Documentation technique
├── bin/                   # Console, git-setup, sync
├── .githooks/             # Hook pre-push (develop et master uniquement)
[% if docker %]
├── compose.yaml           # Services Docker
[% endif %]
└── README.md              # Présentation et guide de démarrage
```

### 4.5 Décisions d'architecture

| Référence | Décision | Justification |
|---|---|---|
| [docs/technique.md](docs/technique.md) | Architecture hexagonale par module | Domaine testable et indépendant du framework |
| [docs/technique.md](docs/technique.md) | Mapping Doctrine XML | Entités du domaine sans attribut d'infrastructure |
| [docs/technique.md](docs/technique.md) | Publication de `develop` et `master` uniquement | Branches de travail locales, historique distant maîtrisé |

------------------------------------------------------------------------

## 5. Technologies et dépendances

| Catégorie | Technologie | Version | Utilisation |
|---|---|---|---|
| Langage | PHP | [[ options.php_version ]] | Exécution |
| Framework | Symfony | [[ options.symfony_version ]] | Framework web |
| Vues | Twig | 3 | Rendu des pages |
| Base de données | [[ db ]] | [[ options.database == 'mysql' ? '8.4' : '17' ]] | Persistance (Doctrine ORM 3) |
| Tests | PHPUnit | 12 | Tests automatisés |
[% if full %]
| Qualité | PHPStan, PHP-CS-Fixer | 2, 3 | Analyse statique et style |
[% endif %]
[% if options.ci != 'none' %]
| CI/CD | [[ github and gitlab ? 'GitHub Actions et GitLab CI' : (github ? 'GitHub Actions' : 'GitLab CI') ]] | — | Intégration continue |
[% endif %]
| Infrastructure | [[ docker ? 'Docker Compose (PHP-FPM, nginx)' : 'Serveur PHP local' ]] | — | Exécution locale |

### Dépendances externes et intégrations

| Système | Usage | Mode d'échange | Documentation |
|---|---|---|---|
| [[ db ]] | Stockage des données | Doctrine DBAL | [Doctrine](https://www.doctrine-project.org/projects/orm.html) |

------------------------------------------------------------------------

## 6. Utilisation et interfaces

### 6.1 Interfaces disponibles

| Interface | URL / accès | Description |
|---|---|---|
| Application web | [[ url ]] | Pages Twig, connexion requise |
| Santé | [[ url ]]/health | État de l'application (JSON) |

### 6.2 API

L'application ne publie pas d'API : les pages sont rendues côté serveur. Seul `/health` répond en JSON, sans authentification.

| Méthode | Endpoint | Description |
|---|---|---|
| `GET` | `/health` | État de l'application et de la base |

### 6.3 Exemples d'utilisation

``` bash
curl -i [[ url ]]/health
```

------------------------------------------------------------------------

## 7. Développement et qualité

### 7.1 Commandes utiles

| Action | Commande |
|---|---|
| Installer les dépendances | `[[ docker ? 'make install' : 'composer install' ]]` |
| Lancer en local | `[[ docker ? 'make up' : 'php -S 127.0.0.1:8000 -t public' ]]` |
| Exécuter les tests | `[[ docker ? 'make test' : 'php bin/phpunit' ]]` |
[% if full %]
| Vérifier le formatage et analyser le code | `[[ docker ? 'make lint' : 'composer lint' ]]` |
[% endif %]
| Publier develop et master | `make sync` |

### 7.2 Stratégie de tests

| Type de test | Périmètre | Commande / emplacement |
|---|---|---|
| Unitaires | Domaine, cas d'utilisation, règles d'architecture | `tests/Unit` |
| Intégration | Adaptateurs Doctrine | `tests/Integration` |
| Fonctionnels | Pages, sécurité, santé | `tests/Functional` |

La base de test est recréée à partir des migrations à chaque exécution ; chaque test s'exécute dans une transaction annulée.

### 7.3 Standards de développement

-   Conventions de nommage : PSR-4 (`App\` → `src/`), une classe par fichier.
-   Formatage et lint : [[ full ? 'PHP-CS-Fixer (règles Symfony) et PHPStan.' : 'règles PSR-12.' ]]
-   Gestion des erreurs et des logs : exceptions métier dérivées de `DomainException`, journalisation Monolog.
-   Gestion des branches et commits : `master` stable, `develop` intégration, branches de travail locales.
-   Revue de code : par Pull Request / Merge Request vers `develop`.
-   Critères de validation : tests verts[[ full ? ', analyse statique et style sans erreur' : '' ]].

### 7.4 Qualité et sécurité

-   Analyse statique et qualité du code : [[ full ? 'PHPStan, PHP-CS-Fixer.' : 'PHPUnit.' ]]
-   Détection des vulnérabilités et dépendances : `composer audit`[[ options.ci != 'none' ? ' (exécuté en CI)' : '' ]].
-   Gestion des secrets : `.env.local` (non versionné) ou secrets Symfony (`bin/console secrets:set`).
-   Authentification et autorisations : Symfony Security, mots de passe hachés, CSRF, limitation des tentatives.
-   Journalisation et traçabilité : Monolog (`var/log`).
-   Sauvegardes et protection des données : sauvegardes de la base [[ db ]] à prévoir par l'exploitation.

------------------------------------------------------------------------

## 8. Configuration par environnement

| Paramètre | Local | Test |
|---|---|---|
| URL | [[ url ]] | client de test Symfony |
| Base de données | `DATABASE_URL` de `.env.local` | base suffixée `_test` |
| Authentification | Formulaire et session | Formulaire et session |

> Ne renseigner aucune valeur secrète. Utiliser des références vers le
> gestionnaire de secrets ou la documentation d'exploitation.

------------------------------------------------------------------------

## 9. Build, déploiement et exploitation

### 9.1 Pipeline CI/CD

[% if options.ci == 'none' %]
Aucun pipeline n'est configuré : les contrôles sont lancés localement (`make test`[[ full ? ', `make lint`' : '' ]]).
[% else %]
[[ github and gitlab ? '`.github/workflows/ci.yml` et `.gitlab-ci.yml`' : (github ? '`.github/workflows/ci.yml`' : '`.gitlab-ci.yml`') ]] : installation, [[ full ? 'analyse statique, style, ' : '' ]]tests avec une base [[ db ]], audit des dépendances[[ docker ? ', construction de l\'image Docker' : '' ]].
[% endif %]

### 9.2 Construction

``` bash
[% if docker %]
docker build -t [[ project.name ]] .
[% else %]
composer install --no-dev --optimize-autoloader
APP_ENV=prod php bin/console cache:warmup
[% endif %]
```

### 9.3 Déploiement

Aucune cible de déploiement n'est configurée à la génération. [[ docker ? 'L\'image Docker produite par `docker build` peut être déployée sur tout hôte de conteneurs.' : 'L\'application se déploie sur tout serveur PHP ' ~ options.php_version ~ ' avec un serveur web pointant sur `public/`.' ]]

### 9.4 Exploitation et supervision

-   Health checks : `GET /health` (200 ou 503).
-   Logs : `var/log/` (Monolog).
-   Métriques et alertes : non configurées.
-   Sauvegarde et restauration : sauvegarde de la base [[ db ]].
-   Procédure de retour arrière : redéployer la version précédente de `master`, puis `doctrine:migrations:migrate prev` si une migration doit être annulée.

------------------------------------------------------------------------

## 10. Dépannage

| Symptôme | Cause possible | Solution / vérification |
|---|---|---|
| `/health` répond 503 | Base injoignable | Vérifier `DATABASE_URL`[[ docker ? ' et `docker compose ps`' : '' ]] |
| `git push` refusé | Branche autre que `develop` ou `master` | Fusionner dans `develop`, puis `make sync` |
| Erreur `APP_SECRET` | Secret non défini | Renseigner `APP_SECRET` dans `.env.local` |

------------------------------------------------------------------------

## 11. Documentation complémentaire

| Documentation | Contenu | Lien |
|---|---|---|
| Technique | Versions, architecture, démarrage, règles Git | [docs/technique.md](docs/technique.md) |
| Symfony | Framework | [symfony.com/doc](https://symfony.com/doc/[[ options.symfony_version ]]/index.html) |

------------------------------------------------------------------------

## 12. Versions et changements

| Version | Date | Changements principaux |
|---|---|---|
| 0.1.0 | [[ generation.date ]] | Initialisation par symInitializer (starter [[ starter.id ]] [[ starter.version ]]) |

------------------------------------------------------------------------

## 13. Contribution

1.  Créer une branche locale à partir de `develop` (`feature/…`, `fix/…`).
2.  Appliquer les conventions du projet.
3.  Ajouter ou adapter les tests.
4.  Vérifier que les contrôles locaux passent (`make test`[[ full ? ', `make lint`' : '' ]]).
5.  Fusionner dans `develop`, puis publier avec `make sync`.

**Convention de branches :** `feature/`, `fix/`, `bugfix/`, `hotfix/` (locales). Seules `develop` et `master` sont publiées : le hook `.githooks/pre-push` refuse toute autre branche.

**Convention de commits :** Conventional Commits (`feat:`, `fix:`, `chore:`…).

------------------------------------------------------------------------

## 14. Équipe et contacts

| Rôle | Équipe / personne | Contact / canal |
|---|---|---|
| Organisation | `[[ project.vendor ]]` | Dépôt `[[ project.repository ]]` (tickets, Pull / Merge Requests) |

------------------------------------------------------------------------

## 15. Licence

Aucune licence n'est déclarée : tous droits réservés à `[[ project.vendor ]]`.

------------------------------------------------------------------------

## Consignes de maintenance de ce README

Ce README est le point d'entrée du projet. Il doit rester concis, fiable
et à jour.

-   Supprimer les sections non pertinentes plutôt que de conserver des
    rubriques vides.
-   Privilégier les liens vers des documents détaillés plutôt que de
    dupliquer leur contenu.
-   Vérifier les commandes, versions, URLs et procédures à chaque
    évolution importante.
-   Décrire le fonctionnement réel du projet, et non l'architecture
    cible ou souhaitée.
-   Ne jamais y intégrer de secrets ou d'informations sensibles.

**Dernière mise à jour :** [[ generation.date ]]\
**Version du document :** 1.0
