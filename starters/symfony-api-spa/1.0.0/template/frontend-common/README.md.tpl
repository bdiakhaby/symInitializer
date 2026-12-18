[# README du frontend : rubriques du modèle (starters/_shared/README_template_projet.md) conservées. Seules les informations
   techniques connues à la génération sont remplies ; les rubriques fonctionnelles restent vides, à compléter
   par l'équipe selon ses fonctionnalités. #]
[% set separate = options.layout == 'separate' %]
[% set docker = options.containerization == 'docker' %]
[% set full = options.quality == 'full' %]
[% set angular = options.frontend == 'angular' %]
[% set fw = angular ? 'Angular' : 'React' %]
[% set fwv = angular ? options.angular_version : options.react_version %]
[% set devport = angular ? '4200' : '5173' %]
[% set api = docker ? 'http://localhost:8080' : 'http://localhost:8000' %]
[% set src = angular ? 'src/app/' : 'src/' %]
[% set github = options.ci == 'github' or options.ci == 'both' %]
[% set gitlab = options.ci == 'gitlab' or options.ci == 'both' %]
# [[ project.title ]] — frontend

> **Description courte :** Application [[ fw ]] [[ fwv ]] du projet `[[ project.package ]]`, connectée à l'API Symfony.

[![Statut](https://img.shields.io/badge/statut-en%20développement-orange)]()
[![Version](https://img.shields.io/badge/version-0.1.0-blue)]()
[![Version du frontend](https://img.shields.io/badge/[[ fw ]]-[[ fwv ]]-[[ angular ? 'dd0031' : '61dafb' ]])]()

[% if separate %]
**Projet associé :** l'API Symfony est dans le dépôt `[[ project.repository ]]-backend`.
[% else %]
**Projet :** ce dossier fait partie du monodépôt `[[ project.repository ]]` ; voir le [README du projet](../README.md) et le [README du backend](../backend/README.md).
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
| Node.js | [[ angular and fwv == '21' ? '20.19, 22.12 ou 24' : '20.19 ou plus (24 recommandé)' ]] | Outils du frontend |
| npm | 10 ou plus | Dépendances |
| API du projet | — | Démarrée sur [[ api ]] |

### 2.2 Récupération du code

``` bash
[% if generation.clone_url %]
git clone [[ generation.clone_url|replace({'.git': (separate ? '-frontend' : '') ~ '.git'}) ]]
[% else %]
# Dépôt livré sous forme d'archive par symInitializer : décompressez-la.
[% endif %]
cd [[ project.repository ]][[ separate ? '-frontend' : '/frontend' ]]
```

### 2.3 Configuration locale

Aucune variable n'est nécessaire en développement : le serveur de développement relaie `/api` vers l'API ([[ angular ? '`proxy.conf.json`' : '`proxy.target.json`' ]], cible `[[ api ]]`).[% if docker %] En conteneur, nginx relaie `/api` vers `API_UPSTREAM`.[% endif %]


### 2.4 Installation et lancement

``` bash
npm install
npm start      # http://localhost:[[ devport ]]
```

### 2.5 Vérification du bon fonctionnement

``` bash
npm test
```

Résultat attendu : tous les tests passent ; http://localhost:[[ devport ]] affiche la page de connexion.

------------------------------------------------------------------------

## 3. Fonctionnalités et règles métier

### Règles métier importantes

### Profils et droits d'accès

------------------------------------------------------------------------

## 4. Architecture et conception

### 4.1 Vue d'ensemble

Application [[ fw ]] monopage : les appels `/api` passent par [[ angular ? 'un intercepteur HTTP' : 'un client `fetch` commun' ]] qui ajoute le jeton Bearer et convertit les erreurs Problem Details.

### 4.2 Composants et responsabilités

### 4.3 Flux principaux

### 4.4 Structure du dépôt

``` text
.
├── src/
[% if angular %]
│   └── app/
│       ├── core/auth/     # Jeton, garde de routes, intercepteur
│       ├── core/http/     # Erreurs Problem Details
│       └── pages/         # Accueil, connexion
[% else %]
│   ├── core/auth/         # Jeton, garde de routes, contexte
│   ├── core/http/         # Client API, erreurs Problem Details
│   └── pages/             # Accueil, connexion
[% endif %]
├── e2e/                   # Tests end-to-end Playwright
├── public/                # Fichiers statiques
[% if docker %]
├── docker/                # Configuration nginx
[% endif %]
└── README.md
```

### 4.5 Décisions d'architecture

------------------------------------------------------------------------

## 5. Technologies et dépendances

| Catégorie | Technologie | Version | Utilisation |
|---|---|---|---|
| Framework | [[ fw ]] | [[ fwv ]] | Application monopage |
| Langage | TypeScript | 5.9 | Code du frontend |
[% if not angular %]
| Outillage | Vite | 8 | Serveur de développement et build |
[% endif %]
| Tests | [[ angular ? 'Angular TestBed (Vitest)' : 'Vitest + Testing Library' ]], Playwright | — | Tests unitaires et end-to-end |
[% if full %]
| Qualité | ESLint, Prettier | 9, 3 | Lint et formatage |
[% endif %]

### Dépendances externes et intégrations

------------------------------------------------------------------------

## 6. Utilisation et interfaces

### 6.1 Interfaces disponibles

| Interface | URL / accès | Description |
|---|---|---|
| Application web | http://localhost:[[ devport ]] | Serveur de développement |
[% if docker %]
| Application (conteneur) | http://localhost:8081 | Build servi par nginx |
[% endif %]

### 6.2 API

L'application consomme l'API du projet sous `/api/v1` (jeton Bearer obtenu par `POST /api/v1/auth/token`) ; son contrat est publié par l'API sur `/api/doc`.

### 6.3 Exemples d'utilisation

------------------------------------------------------------------------

## 7. Développement et qualité

### 7.1 Commandes utiles

| Action | Commande |
|---|---|
| Installer les dépendances | `npm install` |
| Lancer en local | `npm start` |
| Exécuter les tests | `npm test` |
| Tests end-to-end | `npm run e2e` |
[% if full %]
| Vérifier le formatage et le lint | `npm run lint && npm run format:check` |
[% endif %]
| Construire | `npm run build` |

### 7.2 Stratégie de tests

| Type de test | Périmètre | Commande / emplacement |
|---|---|---|
| Unitaires | Authentification, intercepteur, pages | `npm test` (`[[ src ]]`) |
| End-to-end | Parcours connexion et accueil (API simulée) | `npm run e2e` (`e2e/`) |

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
[[ github and gitlab ? 'GitHub Actions et GitLab CI' : (github ? 'GitHub Actions' : 'GitLab CI') ]] : installation, [[ full ? 'lint, formatage, ' : '' ]]tests unitaires, build, tests end-to-end Playwright, audit npm.
[% endif %]

### 9.2 Construction

``` bash
npm run build     # fichiers statiques dans [[ angular ? 'dist/app/browser' : 'dist' ]]
[% if docker %]
docker build -t [[ project.name ]]-frontend [[ separate ? '.' : 'frontend' ]]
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
| [[ fw ]] | Framework | [[ angular ? '[angular.dev](https://angular.dev)' : '[react.dev](https://react.dev)' ]] |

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

Ce README est le point d'entrée du frontend. Il doit rester concis, fiable
et à jour.

-   Compléter les rubriques vides selon les fonctionnalités développées.
-   Supprimer les sections non pertinentes plutôt que de conserver des
    rubriques vides.
-   Vérifier les commandes, versions, URLs et procédures à chaque
    évolution importante.
-   Ne jamais y intégrer de secrets ou d'informations sensibles.

**Dernière mise à jour :** [[ generation.date ]]\
**Version du document :** 1.0
