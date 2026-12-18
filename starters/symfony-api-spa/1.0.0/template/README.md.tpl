[# README racine du monodépôt (vue d'ensemble backend + frontend), rempli à la génération. Chaque partie a
   son propre README : backend/README.md et frontend/README.md (rubriques du modèle à compléter). #]
[% set part = 'all' %]
[% set back = part != 'frontend' %]
[% set front = part != 'backend' %]
[% set db = options.database == 'mysql' ? 'MySQL 8.4' : 'PostgreSQL 17' %]
[% set docker = options.containerization == 'docker' %]
[% set full = options.quality == 'full' %]
[% set fw = options.frontend == 'angular' ? 'Angular' : 'React' %]
[% set fwv = options.frontend == 'angular' ? options.angular_version : options.react_version %]
[% set devport = options.frontend == 'angular' ? '4200' : '5173' %]
[% set api = docker ? 'http://localhost:8080' : 'http://localhost:8000' %]
[% set app = docker ? 'http://localhost:8081' : 'http://localhost:' ~ devport %]
[% set bdir = part == 'all' ? 'backend/' : '' %]
[% set fdir = part == 'all' ? 'frontend/' : '' %]
[% set github = options.ci == 'github' or options.ci == 'both' %]
[% set gitlab = options.ci == 'gitlab' or options.ci == 'both' %]
[% set title = part == 'all' ? project.title : project.title ~ (part == 'backend' ? ' — API' : ' — frontend ' ~ fw) %]
# [[ title ]]

> **Description courte :** [[ project.description|default(part == 'frontend' ? 'Application ' ~ fw ~ ' ' ~ fwv ~ ' qui consomme l\'API Symfony du projet.' : (part == 'backend' ? 'API REST Symfony ' ~ options.symfony_version ~ ' en architecture hexagonale, consommée par un frontend ' ~ fw ~ '.' : 'API REST Symfony ' ~ options.symfony_version ~ ' et application ' ~ fw ~ ' ' ~ fwv ~ ', réunies dans un même dépôt.')) ]]

[![Statut](https://img.shields.io/badge/statut-en%20développement-orange)]()
[![Version](https://img.shields.io/badge/version-0.1.0-blue)]()
[% if back %]
[![Symfony](https://img.shields.io/badge/Symfony-[[ options.symfony_version ]]-black)]()
[% endif %]
[% if front %]
[![Version du frontend](https://img.shields.io/badge/[[ fw ]]-[[ fwv ]]-[[ options.frontend == 'angular' ? 'dd0031' : '61dafb' ]])]()
[% endif %]

**README des parties :** [backend](backend/README.md) (API Symfony) · [frontend](frontend/README.md) (application [[ fw ]]).

------------------------------------------------------------------------

## 1. Présentation

### 1.1 Contexte

[% if part == 'all' %]
`[[ project.package ]]` réunit une API REST Symfony (`backend/`) et une application [[ fw ]] (`frontend/`) dans un même dépôt.
[% elseif part == 'backend' %]
`[[ project.package ]]` est l'API REST Symfony du projet ; l'application [[ fw ]] est dans le dépôt `[[ project.repository ]]-frontend`.
[% else %]
Application [[ fw ]] du projet `[[ project.package ]]` ; l'API Symfony est dans le dépôt `[[ project.repository ]]-backend`.
[% endif %]
Le projet a été initialisé le [[ generation.date ]] par symInitializer, à partir du starter « [[ starter.name ]] » version [[ starter.version ]]. Il fournit un socle technique sans code métier : le développement commence directement par les fonctionnalités du projet.

### 1.2 Objectifs

[% if back %]
-   Exposer une API REST versionnée (`/api/v1`), documentée en OpenAPI et protégée par jeton.
[% endif %]
[% if front %]
-   Fournir une application [[ fw ]] [[ fwv ]] connectée à l'API, avec authentification et routes protégées.
[% endif %]
-   Garantir la qualité dès le premier commit : tests automatisés[[ full ? ', analyse statique et contrôle du style' : '' ]][[ options.ci != 'none' ? ', intégration continue' : '' ]].

### 1.3 Périmètre

**Inclus**

[% if back %]
-   Authentification par jeton d'API (`POST /api/v1/auth/token`), limitation des tentatives, révocation.
-   Arborescence hexagonale prête (`src/Shared`, `src/Identity`) et test d'architecture des couches.
-   Erreurs au format Problem Details (RFC 9457), documentation OpenAPI, point de santé.
-   Base [[ db ]], migrations Doctrine et fixtures.
[% endif %]
[% if front %]
-   Pages d'accueil et de connexion, garde de routes, intercepteur ajoutant le jeton aux appels `/api`.
-   Tests unitaires et end-to-end (Playwright).
[% endif %]
-   [[ docker ? 'Environnement Docker Compose.' : 'Installation locale, sans Docker.' ]]

**Hors périmètre**

-   Fonctionnalités métier : elles s'ajoutent [[ back ? 'sous forme de modules dans `' ~ bdir ~ 'src/`' : 'sous forme de pages et de services dans `src/`' ]].
-   Inscription en libre-service et gestion des mots de passe oubliés.

### 1.4 Vocabulaire métier

| Terme | Définition |
|---|---|
[% if back %]
| Module | Dossier de `[[ bdir ]]src/` regroupant un domaine fonctionnel (ex. `Identity`), découpé en quatre couches. |
| Port | Interface du domaine ou de l'application, implémentée par un adaptateur de la couche `Infrastructure`. |
[% endif %]
| Jeton d'API | Chaîne `tok_…` remise à la connexion, envoyée dans l'en-tête `Authorization: Bearer`, valable 8 heures. |
| Problem Details | Format JSON des erreurs de l'API (`application/problem+json`, RFC 9457). |

------------------------------------------------------------------------

## 2. Démarrage rapide

> Cette section permet de lancer le projet sans lire toute la documentation.

### 2.1 Prérequis

| Outil / dépendance | Version | Utilité |
|---|---|---|
[% if docker %]
| Docker + Docker Compose | Docker 24 ou plus | Exécution des services |
[% endif %]
[% if back and not docker %]
| PHP (extensions `intl`, `[[ options.database == 'mysql' ? 'pdo_mysql' : 'pdo_pgsql' ]]`) | [[ options.php_version ]] | Exécution de l'API |
| Composer | 2.x | Dépendances PHP |
| [[ db ]] | [[ options.database == 'mysql' ? '8.4' : '17' ]] | Base de données |
[% endif %]
[% if front %]
| Node.js | [[ options.frontend == 'angular' and fwv == '21' ? '20.19, 22.12 ou 24' : '20.19 ou plus (24 recommandé)' ]] | Outils du frontend |
| npm | 10 ou plus | Dépendances du frontend |
[% endif %]
| GNU Make | 3.81 ou plus | Raccourcis de commandes (`make help`) |
| Git | 2.30 ou plus | Gestion des versions et hooks |

### 2.2 Récupération du code

``` bash
[% if generation.clone_url %]
git clone [[ generation.clone_url|replace({'.git': (part == 'all' ? '' : '-' ~ part) ~ '.git'}) ]]
[% else %]
# Dépôt livré sous forme d'archive par symInitializer : décompressez-la.
[% endif %]
cd [[ project.repository ]][[ part == 'all' ? '' : '-' ~ part ]]
```

### 2.3 Configuration locale

[% if back %]
1.  Créer le fichier de configuration local de l'API (non versionné) :

    ``` bash
    cp [[ bdir ]].env [[ bdir ]].env.local
    ```

2.  Renseigner `APP_SECRET` dans `[[ bdir ]].env.local`[[ docker ? '' : ' et adapter `DATABASE_URL` à votre serveur ' ~ db ]].

3.  [[ docker ? 'Démarrer les conteneurs : `make up`.' : 'Démarrer le serveur ' ~ db ~ ' local.' ]]

| Variable | Description | Obligatoire | Valeur par défaut |
|---|---|---|---|
| `APP_ENV` | Environnement d'exécution | Oui | `dev` |
| `APP_SECRET` | Secret Symfony | Oui | vide : le renseigner dans `.env.local` |
| `DATABASE_URL` | Connexion à la base [[ db ]] | Oui | `[[ options.database == 'mysql' ? 'mysql://app:app@127.0.0.1:3306/app' : 'postgresql://app:app@127.0.0.1:5432/app' ]]` |
| `CORS_ALLOW_ORIGIN` | Origines autorisées à appeler l'API | Oui | `localhost` et `127.0.0.1`, tous ports |
[% endif %]
[% if front %]
[[ back ? 'Côté frontend, aucune' : 'Aucune' ]] variable n'est nécessaire en développement : le serveur de développement relaie `/api` vers l'API ([[ options.frontend == 'angular' ? '`proxy.conf.json`' : '`proxy.target.json`' ]], cible `[[ api ]]`).[% if docker %] En conteneur, nginx relaie `/api` vers `API_UPSTREAM`.[% endif %]

[% endif %]
> Ne jamais versionner de secret, mot de passe, clé privée ou jeton
> d'accès : les valeurs réelles vont dans `.env.local` ou dans les
> secrets Symfony.

### 2.4 Installation et lancement

``` bash
[% if part == 'all' %]
[% if docker %]
make up        # API, frontend (nginx) et base de données
[% endif %]
make install   # dépendances backend et frontend, hooks Git
make db        # base, migrations, fixtures
[% if not docker %]
make api       # API sur [[ api ]]
[% endif %]
make front     # serveur de développement du frontend sur http://localhost:[[ devport ]]
[% elseif part == 'backend' %]
[% if docker %]
make up        # php, web (nginx) et database
[% endif %]
make install   # composer install + hooks Git
make db        # base, migrations, fixtures
[% if not docker %]
make serve     # API sur [[ api ]]
[% endif %]
[% else %]
make install   # npm install + hooks Git
make serve     # serveur de développement sur http://localhost:[[ devport ]]
[% endif %]
```

**Accès locaux**

[% if front %]
-   Application : http://localhost:[[ devport ]] (développement)[[ docker and part == 'all' ? ', ' ~ app ~ ' (conteneur nginx)' : '' ]]
[% endif %]
[% if back %]
-   API : [[ api ]]/api/v1
-   Documentation API : [[ api ]]/api/doc
[% endif %]
-   Compte de démonstration (fixtures) : `demo@example.com` / `demo-password`

### 2.5 Vérification du bon fonctionnement

``` bash
curl [[ api ]]/api/v1/health
```

Résultat attendu : `{"status":"ok","database":"ok"}` avec le code HTTP 200[[ front ? ' ; l\'application affiche la page de connexion' : '' ]].

------------------------------------------------------------------------

## 3. Fonctionnalités et règles métier

| Domaine | Fonctionnalité | Description | Documentation |
|---|---|---|---|
[% if back %]
| Identity | Jeton d'API | Échange e-mail + mot de passe contre un jeton, révocation, profil `/api/v1/me`. | [[ api ]]/api/doc |
| Shared | Santé | `/api/v1/health` vérifie l'accès à la base de données. | [[ api ]]/api/doc |
[% endif %]
[% if front %]
| Interface | Connexion | Formulaire de connexion, jeton conservé pour la session du navigateur, retour à la page demandée. | [docs/technique.md]([[ fdir ]]docs/technique.md) |
| Interface | Accueil protégé | Page d'accueil accessible une fois connecté, déconnexion. | [docs/technique.md]([[ fdir ]]docs/technique.md) |
[% endif %]

### Règles métier importantes

-   **Accès authentifié :** toute route `/api/` exige un jeton valide, sauf la connexion, la santé et la documentation.
-   **Limitation des tentatives :** 5 échecs de connexion par compte et par adresse IP, 20 par adresse IP, sur 15 minutes.

### Profils et droits d'accès

| Profil | Responsabilités | Principales permissions |
|---|---|---|
| Visiteur | Non connecté | Connexion, santé, documentation de l'API |
| Utilisateur (`ROLE_USER`) | Titulaire d'un jeton valide | Toutes les routes `/api/v1` |

------------------------------------------------------------------------

## 4. Architecture et conception

### 4.1 Vue d'ensemble

[% if back %]
API Symfony en architecture hexagonale : chaque module est découpé en `Domain`, `Application`, `Infrastructure` et `Presentation` ; le domaine ne dépend d'aucun framework.
[% endif %]
[% if front %]
Application [[ fw ]] monopage : les appels `/api` passent par [[ options.frontend == 'angular' ? 'un intercepteur HTTP' : 'un client `fetch` commun' ]] qui ajoute le jeton et convertit les erreurs Problem Details.
[% endif %]

``` mermaid
flowchart TD
    U[Navigateur] --> F[Application [[ fw ]]]
    F -->|/api, jeton Bearer| A[API Symfony]
    A --> DB[([[ db ]])]
```

### 4.2 Composants et responsabilités

| Composant | Responsabilité | Technologie | Emplacement |
|---|---|---|---|
[% if back %]
| Shared | Noyau commun : erreurs Problem Details, santé | Symfony | `[[ bdir ]]src/Shared` |
| Identity | Utilisateurs, jetons d'API | Symfony Security, Doctrine | `[[ bdir ]]src/Identity` |
| Base de données | Persistance | [[ db ]] | [[ docker ? 'service `database`' : 'serveur local' ]] |
[% endif %]
[% if front %]
| Authentification | Jeton, garde de routes, intercepteur | [[ fw ]] [[ fwv ]] | `[[ fdir ]]src/[[ options.frontend == 'angular' ? 'app/' : '' ]]core/auth` |
| Pages | Accueil, connexion | [[ fw ]] [[ fwv ]] | `[[ fdir ]]src/[[ options.frontend == 'angular' ? 'app/' : '' ]]pages` |
[% endif %]

### 4.3 Flux principaux

-   **Connexion :** formulaire → `POST /api/v1/auth/token` → jeton conservé dans le stockage de session du navigateur.
-   **Appel authentifié :** requête `/api/v1/…` avec `Authorization: Bearer` → authentificateur de jeton → contrôleur → cas d'utilisation → domaine → réponse JSON.

### 4.4 Structure du dépôt

``` text
.
[% if part == 'all' %]
├── backend/               # API Symfony (src/, tests/, migrations/, config/)
├── frontend/              # Application [[ fw ]] (src/, e2e/)
├── docs/                  # Documentation technique
[% elseif part == 'backend' %]
├── src/                   # Code applicatif (modules Shared, Identity)
├── tests/                 # Tests unitaires, d'intégration et fonctionnels
├── migrations/            # Migrations Doctrine
├── config/                # Configuration Symfony
├── docs/                  # Documentation technique
[% else %]
├── src/                   # Code de l'application [[ fw ]]
├── e2e/                   # Tests end-to-end Playwright
├── docs/                  # Documentation technique
[% endif %]
├── bin/                   # git-setup, sync
├── .githooks/             # Hook pre-push (develop et master uniquement)
[% if docker %]
├── compose.yaml           # Services Docker
[% endif %]
├── Makefile               # Commandes de développement (make help)
└── README.md              # Présentation et guide de démarrage
```

### 4.5 Décisions d'architecture

| Référence | Décision | Justification |
|---|---|---|
| [docs/technique.md](docs/technique.md) | [[ back ? 'Architecture hexagonale par module' : 'Frontend séparé de l\'API' ]] | [[ back ? 'Domaine testable et indépendant du framework' : 'Déploiement et cycle de vie indépendants' ]] |
| [docs/technique.md](docs/technique.md) | Authentification par jeton Bearer | API sans état, utilisable par le frontend et d'autres clients |
| [docs/technique.md](docs/technique.md) | Publication de `develop` et `master` uniquement | Branches de travail locales, historique distant maîtrisé |

------------------------------------------------------------------------

## 5. Technologies et dépendances

| Catégorie | Technologie | Version | Utilisation |
|---|---|---|---|
[% if back %]
| Langage | PHP | [[ options.php_version ]] | API |
| Framework | Symfony | [[ options.symfony_version ]] | API REST |
| Base de données | [[ db ]] | [[ options.database == 'mysql' ? '8.4' : '17' ]] | Persistance (Doctrine ORM 3) |
| Tests | PHPUnit | 12 | Tests de l'API |
[% endif %]
[% if front %]
| Framework | [[ fw ]] | [[ fwv ]] | Application monopage |
| Langage | TypeScript | 5.9 | Frontend |
| Tests | [[ options.frontend == 'angular' ? 'Angular TestBed (Vitest)' : 'Vitest + Testing Library' ]], Playwright | — | Tests unitaires et end-to-end |
[% endif %]
[% if options.ci != 'none' %]
| CI/CD | [[ github and gitlab ? 'GitHub Actions et GitLab CI' : (github ? 'GitHub Actions' : 'GitLab CI') ]] | — | Intégration continue |
[% endif %]
[% if docker %]
| Infrastructure | Docker Compose, nginx | — | Exécution locale |
[% endif %]

### Dépendances externes et intégrations

| Système | Usage | Mode d'échange | Documentation |
|---|---|---|---|
[% if back %]
| [[ db ]] | Stockage des données | Doctrine DBAL | [Doctrine](https://www.doctrine-project.org/projects/orm.html) |
[% endif %]
[% if part == 'frontend' %]
| API `[[ project.repository ]]-backend` | Données et authentification | REST JSON, jeton Bearer | `/api/doc` de l'API |
[% endif %]

------------------------------------------------------------------------

## 6. Utilisation et interfaces

### 6.1 Interfaces disponibles

| Interface | URL / accès | Description |
|---|---|---|
[% if front %]
| Application web | http://localhost:[[ devport ]] | Interface [[ fw ]] |
[% endif %]
| API | [[ api ]]/api/v1 | API REST, jeton Bearer |
| Documentation API | [[ api ]]/api/doc | Swagger UI (contrat : `/api/doc.json`) |

### 6.2 API

-   Préfixe / base path : `/api/v1`
-   Authentification : jeton Bearer obtenu par `POST /api/v1/auth/token`
-   Documentation interactive : [[ api ]]/api/doc
-   Contrat OpenAPI : [[ api ]]/api/doc.json

| Méthode | Endpoint | Description |
|---|---|---|
| `POST` | `/api/v1/auth/token` | Connexion : renvoie un jeton |
| `DELETE` | `/api/v1/auth/token` | Révoque le jeton courant |
| `GET` | `/api/v1/me` | Utilisateur connecté |
| `GET` | `/api/v1/health` | État de l'API et de la base |

### 6.3 Exemples d'utilisation

``` bash
TOKEN=$(curl -s -X POST [[ api ]]/api/v1/auth/token \
  -H "Content-Type: application/json" \
  -d '{"email":"demo@example.com","password":"demo-password"}' | jq -r .token)
curl [[ api ]]/api/v1/me -H "Authorization: Bearer $TOKEN"
```

------------------------------------------------------------------------

## 7. Développement et qualité

### 7.1 Commandes utiles

| Action | Commande |
|---|---|
| Installer les dépendances | `make install` |
| Lancer en local | `[[ part == 'all' ? (docker ? 'make up' : 'make api') ~ '` et `make front' : (docker and back ? 'make up' : 'make serve') ]]` |
| Exécuter les tests | `make test` |
[% if front %]
| Tests end-to-end | `make e2e` |
[% endif %]
[% if full %]
| Vérifier le formatage et analyser le code | `make lint` |
[% endif %]
[% if front %]
| Construire | `[[ part == 'all' ? 'cd frontend && npm run build' : 'make build' ]]` |
[% endif %]
| Publier develop et master | `make sync` |

### 7.2 Stratégie de tests

| Type de test | Périmètre | Commande / emplacement |
|---|---|---|
[% if back %]
| Unitaires | Domaine, cas d'utilisation, règles d'architecture | `[[ bdir ]]tests/Unit` |
| Intégration | Adaptateurs Doctrine | `[[ bdir ]]tests/Integration` |
| API / contrat | Endpoints, sécurité, format des erreurs | `[[ bdir ]]tests/Functional` |
[% endif %]
[% if front %]
| Unitaires frontend | Services d'authentification, intercepteur, pages | `npm test` (`[[ fdir ]]src/`) |
| End-to-end | Parcours connexion et accueil (API simulée) | `npm run e2e` (`[[ fdir ]]e2e/`) |
[% endif %]

### 7.3 Standards de développement

-   Conventions de nommage : [[ back ? 'PSR-4 (`App\\` → `src/`) pour l\'API' : '' ]][[ back and front ? ' ; ' : '' ]][[ front ? 'guide de style ' ~ fw ~ ' pour le frontend' : '' ]].
-   Formatage et lint : [[ full ? (back ? 'PHP-CS-Fixer, PHPStan' : '') ~ (back and front ? ', ' : '') ~ (front ? 'ESLint, Prettier' : '') : 'non configurés (option qualité minimale)' ]].
-   Gestion des erreurs et des logs : erreurs de l'API au format Problem Details[[ back ? ', journalisation Monolog' : '' ]].
-   Gestion des branches et commits : `master` stable, `develop` intégration, branches de travail locales.
-   Revue de code : par Pull Request / Merge Request vers `develop`.
-   Critères de validation : tests verts[[ full ? ', analyse statique et style sans erreur' : '' ]].

### 7.4 Qualité et sécurité

-   Analyse statique et qualité du code : [[ full ? (back ? 'PHPStan, PHP-CS-Fixer' : '') ~ (back and front ? ', ' : '') ~ (front ? 'ESLint, Prettier' : '') : 'tests automatisés' ]].
-   Détection des vulnérabilités et dépendances : [[ back ? '`composer audit`' : '' ]][[ back and front ? ', ' : '' ]][[ front ? '`npm audit`' : '' ]][[ options.ci != 'none' ? ' (exécutés en CI)' : '' ]].
-   Gestion des secrets : `.env.local` (non versionné) ou secrets Symfony.
-   Authentification et autorisations : jetons d'API stockés hachés, durée limitée, révocables ; limitation des tentatives.
-   Journalisation et traçabilité : Monolog (`[[ bdir ]]var/log`).
-   Sauvegardes et protection des données : sauvegardes de la base [[ db ]] à prévoir par l'exploitation.

------------------------------------------------------------------------

## 8. Configuration par environnement

| Paramètre | Local | Test |
|---|---|---|
| URL | [[ front ? 'http://localhost:' ~ devport ~ ' (application), ' : '' ]][[ api ]] (API) | client de test Symfony[[ front ? ', serveur Playwright' : '' ]] |
| Base de données | `DATABASE_URL` de `.env.local` | base suffixée `_test` |
| Authentification | Jeton Bearer | Jeton Bearer |

> Ne renseigner aucune valeur secrète. Utiliser des références vers le
> gestionnaire de secrets ou la documentation d'exploitation.

------------------------------------------------------------------------

## 9. Build, déploiement et exploitation

### 9.1 Pipeline CI/CD

[% if options.ci == 'none' %]
Aucun pipeline n'est configuré : les contrôles sont lancés localement (`make test`[[ full ? ', `make lint`' : '' ]]).
[% else %]
[[ github and gitlab ? '`.github/workflows/ci.yml` et `.gitlab-ci.yml`' : (github ? '`.github/workflows/ci.yml`' : '`.gitlab-ci.yml`') ]] : [[ back ? 'installation, ' ~ (full ? 'analyse statique, style, ' : '') ~ 'tests avec une base ' ~ db ~ ', audit des dépendances' : '' ]][[ back and front ? ' ; ' : '' ]][[ front ? (full ? 'lint, formatage, ' : '') ~ 'tests unitaires, build, tests end-to-end Playwright, audit npm' : '' ]].
[% endif %]

### 9.2 Construction

``` bash
[% if docker %]
[% if back %]
docker build -t [[ project.name ]]-api [[ part == 'all' ? 'backend' : '.' ]]
[% endif %]
[% if front %]
docker build -t [[ project.name ]]-frontend [[ part == 'all' ? 'frontend' : '.' ]]
[% endif %]
[% else %]
[% if back %]
[[ part == 'all' ? 'cd backend && ' : '' ]]composer install --no-dev --optimize-autoloader
[% endif %]
[% if front %]
[[ part == 'all' ? 'cd frontend && ' : '' ]]npm ci && npm run build
[% endif %]
[% endif %]
```

### 9.3 Déploiement

Aucune cible de déploiement n'est configurée à la génération.[% if front %] Le frontend est un ensemble de fichiers statiques (`dist/`) servi par nginx, qui relaie `/api` vers l'API.[% endif %][% if back %] L'API se déploie sur tout hôte PHP [[ options.php_version ]][[ docker ? ' ou de conteneurs' : '' ]].[% endif %]


### 9.4 Exploitation et supervision

-   Health checks : `GET /api/v1/health` (200 ou 503).
-   Logs : `[[ bdir ]]var/log/` (Monolog)[[ front ? ', journaux nginx du frontend' : '' ]].
-   Métriques et alertes : non configurées.
-   Sauvegarde et restauration : sauvegarde de la base [[ db ]].
-   Procédure de retour arrière : redéployer la version précédente de `master`.

------------------------------------------------------------------------

## 10. Dépannage

| Symptôme | Cause possible | Solution / vérification |
|---|---|---|
| `/api/v1/health` répond 503 | Base injoignable | Vérifier `DATABASE_URL`[[ docker ? ' et `docker compose ps`' : '' ]] |
| 401 sur `/api/v1/…` | Jeton absent ou expiré | Se reconnecter : `POST /api/v1/auth/token` |
| 429 à la connexion | Trop de tentatives | Attendre la durée indiquée par `Retry-After` |
| `git push` refusé | Branche autre que `develop` ou `master` | Fusionner dans `develop`, puis `make sync` |

------------------------------------------------------------------------

## 11. Documentation complémentaire

| Documentation | Contenu | Lien |
|---|---|---|
| Technique | Versions, architecture, démarrage, règles Git | [docs/technique.md](docs/technique.md) |
| Backend | API Symfony : démarrage, structure, endpoints | [backend/README.md](backend/README.md) |
| Frontend | Application [[ fw ]] : démarrage, structure, tests | [frontend/README.md](frontend/README.md) |
[% if back %]
| API / OpenAPI | Contrats et endpoints | [[ api ]]/api/doc |
[% endif %]
[% if front %]
| [[ fw ]] | Framework frontend | [[ options.frontend == 'angular' ? '[angular.dev](https://angular.dev)' : '[react.dev](https://react.dev)' ]] |
[% endif %]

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
| Organisation | `[[ project.vendor ]]` | Dépôt `[[ project.repository ]][[ part == 'all' ? '' : '-' ~ part ]]` (tickets, Pull / Merge Requests) |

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
