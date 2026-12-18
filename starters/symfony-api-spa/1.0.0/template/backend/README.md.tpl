[# README du backend : rubriques du modèle (starters/_shared/README_template_projet.md) conservées. Seules les informations
   techniques connues à la génération sont remplies ; les rubriques fonctionnelles restent vides, à compléter
   par l'équipe selon ses fonctionnalités. #]
[% set separate = options.layout == 'separate' %]
[% set db = options.database == 'mysql' ? 'MySQL 8.4' : 'PostgreSQL 17' %]
[% set docker = options.containerization == 'docker' %]
[% set full = options.quality == 'full' %]
[% set fw = options.frontend == 'angular' ? 'Angular' : 'React' %]
[% set api = docker ? 'http://localhost:8080' : 'http://localhost:8000' %]
[% set exec = docker ? 'docker compose exec php ' : '' %]
[% set github = options.ci == 'github' or options.ci == 'both' %]
[% set gitlab = options.ci == 'gitlab' or options.ci == 'both' %]
# [[ project.title ]] — backend

> **Description courte :** API REST Symfony [[ options.symfony_version ]] du projet `[[ project.package ]]`, consommée par le frontend [[ fw ]].

[![Statut](https://img.shields.io/badge/statut-en%20développement-orange)]()
[![Version](https://img.shields.io/badge/version-0.1.0-blue)]()
[![Symfony](https://img.shields.io/badge/Symfony-[[ options.symfony_version ]]-black)]()
[![Version PHP](https://img.shields.io/badge/PHP-[[ options.php_version ]]-777bb4)]()

[% if separate %]
**Projet associé :** le frontend [[ fw ]] est dans le dépôt `[[ project.repository ]]-frontend`.
[% else %]
**Projet :** ce dossier fait partie du monodépôt `[[ project.repository ]]` ; voir le [README du projet](../README.md) et le [README du frontend](../frontend/README.md).
[% endif %]

------------------------------------------------------------------------

## 1. Présentation

### 1.1 Contexte

### 1.2 Objectifs

### 1.3 Périmètre

### 1.4 Vocabulaire métier

------------------------------------------------------------------------

## 2. Démarrage rapide

### 2.1 Prérequis

| Outil / dépendance | Version | Utilité |
|---|---|---|
[% if docker %]
| Docker + Docker Compose | Docker 24 ou plus | PHP-FPM, nginx et base de données |
[% else %]
| PHP (extensions `intl`, `[[ options.database == 'mysql' ? 'pdo_mysql' : 'pdo_pgsql' ]]`) | [[ options.php_version ]] | Exécution de l'API |
| Composer | 2.x | Dépendances PHP |
| [[ db ]] | [[ options.database == 'mysql' ? '8.4' : '17' ]] | Base de données |
[% endif %]
| Git | 2.30 ou plus | Gestion des versions et hooks |

### 2.2 Récupération du code

``` bash
[% if generation.clone_url %]
git clone [[ generation.clone_url|replace({'.git': (separate ? '-backend' : '') ~ '.git'}) ]]
[% else %]
# Dépôt livré sous forme d'archive par symInitializer : décompressez-la.
[% endif %]
cd [[ project.repository ]][[ separate ? '-backend' : '/backend' ]]
```

### 2.3 Configuration locale

``` bash
cp .env .env.local    # puis renseigner APP_SECRET[[ docker ? '' : ' et DATABASE_URL' ]]
```

| Variable | Description | Obligatoire | Valeur par défaut |
|---|---|---|---|
| `APP_ENV` | Environnement d'exécution | Oui | `dev` |
| `APP_SECRET` | Secret Symfony | Oui | vide : le renseigner dans `.env.local` |
| `DATABASE_URL` | Connexion à la base [[ db ]] | Oui | `[[ options.database == 'mysql' ? 'mysql://app:app@127.0.0.1:3306/app' : 'postgresql://app:app@127.0.0.1:5432/app' ]]` |
| `CORS_ALLOW_ORIGIN` | Origines autorisées à appeler l'API | Oui | `localhost` et `127.0.0.1`, tous ports |

### 2.4 Installation et lancement

``` bash
[% if docker %]
docker compose up -d --build --wait[[ separate ? '' : '    # depuis la racine du monodépôt' ]]
[% endif %]
[[ exec ]]composer install
[[ exec ]]composer db:init       # base, migrations, fixtures
[% if not docker %]
php -S 127.0.0.1:8000 -t public
[% endif %]
```

-   API : [[ api ]]/api/v1
-   Documentation OpenAPI : [[ api ]]/api/doc
-   Compte de démonstration (fixtures) : `demo@example.com` / `demo-password`

### 2.5 Vérification du bon fonctionnement

``` bash
curl [[ api ]]/api/v1/health
```

Résultat attendu : `{"status":"ok","database":"ok"}` (HTTP 200).

------------------------------------------------------------------------

## 3. Fonctionnalités et règles métier

### Règles métier importantes

### Profils et droits d'accès

------------------------------------------------------------------------

## 4. Architecture et conception

### 4.1 Vue d'ensemble

Architecture hexagonale : chaque module de `src/` est découpé en `Domain`, `Application`, `Infrastructure` et `Presentation` ; le domaine ne dépend d'aucun framework (mapping Doctrine XML).

### 4.2 Composants et responsabilités

### 4.3 Flux principaux

### 4.4 Structure du dépôt

``` text
.
├── src/
│   ├── Shared/            # Noyau commun : erreurs Problem Details, santé
│   └── Identity/          # Utilisateurs, jetons d'API
├── tests/                 # Unit, Integration, Functional
├── migrations/            # Migrations Doctrine
├── config/                # Configuration Symfony
├── docs/                  # Documentation technique
[% if docker %]
├── docker/                # Configuration nginx[[ options.database == 'mysql' ? ' et MySQL' : '' ]]
[% endif %]
└── README.md
```

### 4.5 Décisions d'architecture

------------------------------------------------------------------------

## 5. Technologies et dépendances

| Catégorie | Technologie | Version | Utilisation |
|---|---|---|---|
| Langage | PHP | [[ options.php_version ]] | Exécution |
| Framework | Symfony | [[ options.symfony_version ]] | API REST |
| Base de données | [[ db ]] | [[ options.database == 'mysql' ? '8.4' : '17' ]] | Persistance (Doctrine ORM 3) |
| Documentation API | NelmioApiDocBundle | 5 | OpenAPI / Swagger UI |
| Tests | PHPUnit | 12 | Tests automatisés |
[% if full %]
| Qualité | PHPStan, PHP-CS-Fixer | 2, 3 | Analyse statique et style |
[% endif %]

### Dépendances externes et intégrations

------------------------------------------------------------------------

## 6. Utilisation et interfaces

### 6.1 Interfaces disponibles

| Interface | URL / accès | Description |
|---|---|---|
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

------------------------------------------------------------------------

## 7. Développement et qualité

### 7.1 Commandes utiles

| Action | Commande |
|---|---|
| Installer les dépendances | `[[ exec ]]composer install` |
| Exécuter les tests | `[[ exec ]]php bin/phpunit` |
[% if full %]
| Vérifier le formatage et analyser le code | `[[ exec ]]composer lint` |
[% endif %]
| Publier develop et master | `sh bin/sync`[[ separate ? '' : ' (depuis la racine)' ]] |

### 7.2 Stratégie de tests

| Type de test | Périmètre | Commande / emplacement |
|---|---|---|
| Unitaires | Domaine, cas d'utilisation, règles d'architecture | `tests/Unit` |
| Intégration | Adaptateurs Doctrine | `tests/Integration` |
| API / contrat | Endpoints, sécurité, format des erreurs | `tests/Functional` |

### 7.3 Standards de développement

### 7.4 Qualité et sécurité

------------------------------------------------------------------------

## 8. Configuration par environnement

------------------------------------------------------------------------

## 9. Build, déploiement et exploitation

### 9.1 Pipeline CI/CD

[% if options.ci == 'none' %]
Aucun pipeline configuré.
[% else %]
[[ github and gitlab ? 'GitHub Actions et GitLab CI' : (github ? 'GitHub Actions' : 'GitLab CI') ]] : installation, [[ full ? 'analyse statique, style, ' : '' ]]tests avec une base [[ db ]], audit des dépendances[[ docker ? ', construction de l\'image' : '' ]].
[% endif %]

### 9.2 Construction

``` bash
[% if docker %]
docker build -t [[ project.name ]]-api [[ separate ? '.' : 'backend' ]]
[% else %]
composer install --no-dev --optimize-autoloader
[% endif %]
```

### 9.3 Déploiement

### 9.4 Exploitation et supervision

------------------------------------------------------------------------

## 10. Dépannage

------------------------------------------------------------------------

## 11. Documentation complémentaire

| Documentation | Contenu | Lien |
|---|---|---|
| Technique | Versions, architecture, démarrage | [docs/technique.md]([[ separate ? '' : '../' ]]docs/technique.md) |

------------------------------------------------------------------------

## 12. Versions et changements

| Version | Date | Changements principaux |
|---|---|---|
| 0.1.0 | [[ generation.date ]] | Initialisation par symInitializer (starter [[ starter.id ]] [[ starter.version ]]) |

------------------------------------------------------------------------

## 13. Contribution

Seules `develop` et `master` sont publiées : le hook `.githooks/pre-push` refuse toute autre branche. Les branches de travail (`feature/`, `fix/`, `bugfix/`, `hotfix/`) restent locales.

------------------------------------------------------------------------

## 14. Équipe et contacts

------------------------------------------------------------------------

## 15. Licence

------------------------------------------------------------------------

## Consignes de maintenance de ce README

Ce README est le point d'entrée du backend. Il doit rester concis, fiable
et à jour.

-   Compléter les rubriques vides selon les fonctionnalités développées.
-   Supprimer les sections non pertinentes plutôt que de conserver des
    rubriques vides.
-   Vérifier les commandes, versions, URLs et procédures à chaque
    évolution importante.
-   Ne jamais y intégrer de secrets ou d'informations sensibles.

**Dernière mise à jour :** [[ generation.date ]]\
**Version du document :** 1.0
