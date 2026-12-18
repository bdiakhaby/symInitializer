# Guide d'utilisation de symInitializer

symInitializer génère en quelques minutes un projet Symfony **prêt à coder**, déjà configuré :

- architecture hexagonale ;
- tests, analyse statique et style ;
- CI GitHub Actions et GitLab CI ;
- Docker ;
- README rempli ;
- dépôt Git initialisé avec `master` et `develop`.

> **Ce guide concerne l'utilisation de la plateforme symInitializer, une fois installée et lancée.**
>
> - Pour l'installer, voir [installation.md](installation.md) (en local) ou [deploiement-production.md](deploiement-production.md) (sur un serveur).
> - Les commandes du projet **généré** sont regroupées à la [section 8](#8-premiers-pas-dans-le-projet-généré).

## Sommaire

1. [Créer un compte et se connecter](#1-créer-un-compte-et-se-connecter)
2. [Parcourir le catalogue](#2-parcourir-le-catalogue)
3. [Assistant, étape 1 : le projet](#3-assistant-étape-1--le-projet)
4. [Assistant, étape 2 : les options techniques](#4-assistant-étape-2--les-options-techniques)
5. [Assistant, étape 3 : la stratégie Git (mode A ou B)](#5-assistant-étape-3--la-stratégie-git-mode-a-ou-b)
6. [Assistant, étape 4 : vérifier et générer](#6-assistant-étape-4--vérifier-et-générer)
7. [Suivre la génération et récupérer le projet](#7-suivre-la-génération-et-récupérer-le-projet)
8. [Premiers pas dans le projet généré](#8-premiers-pas-dans-le-projet-généré)
9. [Historique, compte et connexions Git](#9-historique-compte-et-connexions-git)
10. [Pour l'administrateur : connecter GitHub et GitLab](#10-pour-ladministrateur--connecter-github-et-gitlab)
11. [FAQ et dépannage](#11-faq-et-dépannage)

## 1. Créer un compte et se connecter

Le catalogue est public. **Générer un projet demande un compte.**

1. Cliquez sur **Créer un compte**, puis saisissez votre e-mail et un mot de passe (deux fois). Un mot de passe trop faible est refusé.
2. Connectez-vous avec **Se connecter**. Vous arrivez sur votre **tableau de bord**, qui montre vos dernières générations.

![Inscription](../design/screenshots/inscription-desktop.jpg)
![Connexion](../design/screenshots/connexion-desktop.jpg)

Un champ obligatoire laissé vide affiche « Ce champ est obligatoire. » sous le champ, et le curseur va sur le premier champ à corriger.

## 2. Parcourir le catalogue

![Catalogue](../design/screenshots/catalogue-desktop.jpg)

| Starter | Pour quoi | Ce que vous obtenez |
|---|---|---|
| **Symfony + Twig** | Application web rendue côté serveur | Symfony, Twig, Doctrine ORM 3, PHPUnit, PHPStan, PHP-CS-Fixer, Docker |
| **Symfony API + Angular / React** | API REST et application monopage | API Symfony documentée (OpenAPI 3, Swagger UI), frontend Angular ou React, Vitest, Playwright, Docker |

Cliquez sur un starter pour voir sa fiche : technologies, contenu livré, options. Lancez ensuite l'assistant depuis la fiche.

![Fiche du starter API](../design/screenshots/starter-api-desktop.jpg)

## 3. Assistant, étape 1 : le projet

![Étape 1](../design/screenshots/assistant1-desktop.jpg)

| Champ | Obligatoire | Règle |
|---|---|---|
| **Nom du projet** | oui | Minuscules, chiffres et tirets simples (ex. `gestion-stock`). Sert aux dossiers et au package Composer. |
| **Namespace / Vendor** | oui | Préfixe Composer : `<vendor>/<nom du projet>` (ex. `acme/gestion-stock`). |
| Description | non | 300 caractères au plus ; reprise dans le README. |
| Nom du dépôt | non | Par défaut, le nom du projet. |
| **Framework frontend** | oui (starter API) | Angular ou React. |
| **Versions** | oui | Symfony, Angular ou React : seules les versions **encore maintenues** sont proposées, et la plus récente est présélectionnée. |

Les versions proposées aujourd'hui :

- **Symfony** 8.2, 8.1 et 7.4 LTS ;
- **Angular** 21 ;
- **React** 19.

Le détail est dans [versions-symfony.md](versions-symfony.md).

Deux façons de continuer :

- **Réglages recommandés** : garde les valeurs par défaut et le mode A, puis va directement au récapitulatif. C'est le chemin le plus rapide.
- **Continuer** : vous réglez chaque option à l'étape suivante.

Le bloc **Options avancées** permet de choisir une autre version du starter.

## 4. Assistant, étape 2 : les options techniques

![Étape 2](../design/screenshots/assistant2-desktop.jpg)

| Option | Choix | Par défaut |
|---|---|---|
| Version PHP | 8.4, 8.5 | 8.4 |
| Base de données | PostgreSQL 17, MySQL 8.4 | PostgreSQL |
| Conteneurisation | Docker + Docker Compose, aucune | Docker |
| Tests et qualité | complet (tests, PHPStan, PHP-CS-Fixer, ESLint) ou minimal | complet |
| CI/CD | GitHub Actions et GitLab CI, l'un des deux, ou aucune | les deux |
| Organisation des dépôts (starter API) | monodépôt (`backend/` et `frontend/`) ou deux dépôts séparés | monodépôt |

Une option qui ne s'applique pas est masquée : par exemple, la version d'Angular quand React est choisi.

## 5. Assistant, étape 3 : la stratégie Git (mode A ou B)

![Étape 3](../design/screenshots/assistant3-desktop.jpg)

### Mode A : commits locaux uniquement

Rien n'est envoyé sur Internet. Vous recevez une **archive ZIP** qui contient le projet et son dépôt Git, avec les branches `master` et `develop`. Aucun compte GitHub ou GitLab n'est nécessaire.

### Mode B : local et synchronisation distante

symInitializer crée le dépôt sur GitHub ou GitLab, ou utilise un dépôt existant. Il y pousse `master` et `develop`, puis protège ces deux branches.

- Ce mode demande un compte connecté (voir [§9](#9-historique-compte-et-connexions-git)).
- Une étape **Dépôt de destination** s'ajoute. Vous y choisissez :
  - l'**organisation ou le groupe** ;
  - **Créer un nouveau dépôt** (public ou privé) ou **Utiliser un dépôt existant** ;
  - le nom du dépôt.
- Un dépôt existant doit être **vide**, ou ne contenir ni `master` ni `develop`. Sinon il est refusé et rien n'est écrasé.

### La règle develop / master

Dans tous les cas, **seules `master` et `develop` sont publiées**. Vos branches de travail (`feature/…`, `fix/…`) restent sur votre poste. Le projet généré l'applique lui-même :

- un **hook `pre-push`**, activé par `make install`, refuse de pousser toute autre branche et explique pourquoi ;
- `make sync` publie `develop` et `master`, et elles seules.

## 6. Assistant, étape 4 : vérifier et générer

![Récapitulatif](../design/screenshots/recapitulatif-desktop.jpg)

Le récapitulatif reprend chaque choix. Un lien **Modifier** ramène à l'étape concernée.

Ces choix et la version du starter forment l'**empreinte de reproductibilité** : la même configuration, générée le même jour, produit exactement le même projet et le même commit.

En mode B, chaque destination est vérifiée avant la génération. Une destination refusée est marquée **Bloquant**, avec la raison, et le bouton reste désactivé.

Cliquez sur **Générer le projet**.

## 7. Suivre la génération et récupérer le projet

![Suivi de la génération](../design/screenshots/generation-desktop.jpg)

La page de suivi montre chaque étape en direct :

1. réception des paramètres ;
2. identification du starter ;
3. récupération du template ;
4. application des configurations ;
5. génération de l'arborescence ;
6. remplacement des variables ;
7. suppression des fichiers inutiles ;
8. vérification de la cohérence ;
9. initialisation de Git ;
10. contrôles de génération ;
11. en mode B, préparation du dépôt distant et publication.

La **vérification de la cohérence** bloque le projet si l'un de ces contrôles échoue :

- les fichiers obligatoires sont présents ;
- les fichiers PHP, JSON et YAML sont syntaxiquement valides ;
- il ne reste aucune variable non remplacée ;
- aucun secret n'est détecté ;
- les README sont complets.

Quand la génération réussit, le bloc **Votre projet est prêt** s'affiche :

- **mode A** : bouton **Télécharger (.zip)**, plus les commandes pour démarrer ;
- **mode B** : lien vers le ou les dépôts créés.

```bash
unzip gestion-stock.zip && cd gestion-stock
git switch develop
git switch -c feature/ma-fonctionnalite     # reste locale
```

## 8. Premiers pas dans le projet généré

Les commandes de cette section se lancent **dans le projet généré** (le dossier extrait du ZIP ou le dépôt cloné), pas dans symInitializer.

Chaque projet contient un `README.md` **déjà rempli** : présentation, prérequis, installation, commandes et architecture. Le starter API en a trois :

- à la racine : le README du projet complet ;
- `backend/README.md` et `frontend/README.md` : les rubriques fonctionnelles sont à compléter au fil des fonctionnalités.

En dépôts séparés, chaque dépôt a son README.

### Avec Docker

```bash
make up         # construit et démarre les conteneurs
make install    # dépendances et hooks Git
make db         # base, migrations, fixtures
make test       # toute la suite de tests
```

Starter API : l'API répond sur http://localhost:8080 et le frontend sur http://localhost:8081.

### Sans Docker

Il faut PHP, Composer et la base choisie ; pour le starter API, ajoutez Node.js.

```bash
make install
make db
make serve      # starter Twig : http://localhost:8000
make api        # starter API : l'API
make front      # starter API : le frontend (http://localhost:4200 pour Angular, http://localhost:5173 pour React)
```

### Qualité et CI

- `make test` : PHPUnit, et pour le starter API aussi Vitest et Playwright.
- `make lint` : PHPStan, PHP-CS-Fixer, ESLint.
- La CI générée (`.github/workflows/ci.yml` et `.gitlab-ci.yml`) exécute les mêmes contrôles à chaque push sur `develop` ou `master`, ou à chaque merge request.

## 9. Historique, compte et connexions Git

![Historique](../design/screenshots/historique-desktop.jpg)

- **Historique** : toutes vos générations, avec leur statut (en attente, en cours, réussie, échouée) et leurs paramètres. Vous pouvez ouvrir le détail pour retélécharger un projet.
- **Connexions Git** (menu du compte) :

  ![Compte et connexions Git](../design/screenshots/compte-desktop.jpg)

  - **Connecter GitHub** ou **Connecter GitLab** : vous êtes redirigé vers le fournisseur pour autoriser symInitializer, puis vous revenez à la plateforme. **Votre mot de passe Git n'est jamais demandé.**
  - Le jeton obtenu est **chiffré** avant d'être enregistré.
  - **Révoquer** supprime la connexion et le jeton. Vous pouvez aussi retirer l'autorisation côté fournisseur : GitHub, *Settings → Applications* ; GitLab, *Preferences → Applications*.
- Les **administrateurs** gèrent les comptes dans *Administration → Utilisateurs* et peuvent en désactiver un.

## 10. Pour l'administrateur : connecter GitHub et GitLab

Tant qu'une application OAuth n'est pas configurée, le fournisseur apparaît « non configuré » dans *Connexions Git* et le mode B ne peut pas l'utiliser. Pour chaque fournisseur :

| | GitHub | GitLab |
|---|---|---|
| Où créer l'application | *Settings → Developer settings → OAuth Apps* | *Preferences → Applications* (ou *Admin → Applications*) |
| URL de rappel | `https://<hôte>/account/git/github/callback` | `https://<hôte>/account/git/gitlab/callback` |
| Portées | `repo`, `read:org` | `api`, `read_user` |
| Variables | `GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET` | `GITLAB_URL`, `GITLAB_CLIENT_ID`, `GITLAB_CLIENT_SECRET` |

Il faut aussi une clé de chiffrement des jetons, générée par `php bin/console symi:security:generate-key` et placée dans `TOKEN_ENCRYPTION_KEYS`.

Les secrets se placent dans `.env.local` ou dans le coffre de secrets Symfony, **jamais dans un fichier versionné**. Le pas-à-pas complet est dans [integrations-git.md](integrations-git.md).

## 11. FAQ et dépannage

**Ma génération reste « en attente ».**
Le worker de génération n'est pas lancé. Côté serveur, lancez :

```bash
php bin/console messenger:consume generation -vv
```

Voir [installation.md](installation.md#4-lancer-la-plateforme).

**« Projet incohérent : … PHP invalide (Usage: php-fpm …) ».**
La vérification `php -l` a trouvé php-fpm au lieu du PHP en ligne de commande. C'est le cas quand la génération tourne dans la requête web (`MESSENGER_TRANSPORT_DSN=sync://`). Indiquez le binaire CLI, par exemple `PHP_CLI_BINARY=/usr/local/bin/php`, ou lancez un worker.

**« Le mode B exige un compte GitHub ou GitLab connecté ».**
Connectez un compte dans *Connexions Git* (§9). Si le fournisseur est marqué « non configuré », l'administrateur doit créer l'application OAuth (§10).

**« Dépôt refusé : master ou develop existe déjà ».**
symInitializer n'écrase jamais l'historique d'un dépôt. Choisissez un nouveau nom, ou un dépôt vide.

**`git push` d'une branche `feature/…` est refusé.**
C'est voulu : seules `develop` et `master` sont publiées. Fusionnez votre branche dans `develop`, puis lancez `make sync`.

**`make up` échoue : « Cannot connect to the Docker daemon ».**
Docker n'est pas démarré. Lancez Docker Desktop (ou `sudo systemctl start docker`), ou suivez l'installation sans Docker (§8).

**Je ne vois pas Angular 22.**
Angular 22 demande Node.js 24.15 ou plus. Il sera proposé quand le starter aura été validé avec cette version.

**Deux générations identiques ont des empreintes différentes.**
La date de génération fait partie du README. Deux générations faites le même jour avec les mêmes choix sont identiques.
