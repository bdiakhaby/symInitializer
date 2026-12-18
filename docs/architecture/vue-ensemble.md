# symInitializer — Vue d'ensemble de l'architecture

> Phase 1 du cahier des charges initial (document interne non publié) : analyse et conception.
> Statut : **proposition à valider** avant de démarrer la phase 2.
> Date : 2026-12-17.

## 0. Vision : un initializer, rien de plus

symInitializer est **exactement un initializer** : son seul but est de permettre à un développeur de **démarrer rapidement un projet Symfony** sur un socle propre. Ce cap, fixé par le porteur du projet, tranche toute décision de périmètre :

- **Starters = socle technique uniquement.** Architecture (arborescence hexagonale vide), configuration, base de données, Docker, tests d'infrastructure, qualité, CI/CD, README et documentation. **Aucun code métier ni fonctionnalité de démonstration** : le premier code métier du projet est celui du développeur.
- **Chemin le plus court vers la génération.** Toutes les options ont une valeur par défaut sensée ; depuis l'étape « Projet », le bouton **« Réglages recommandés »** (nom + vendor suffisent) mène directement au récapitulatif, soit deux écrans avant « Générer ». Les options moins utilisées (description, nom du dépôt, version du starter) sont repliées dans « Options avancées ». La connexion GitHub/GitLab est facultative et n'est demandée que pour publier (mode B).
- **Liberté de version.** La plateforme tourne sur la dernière version stable de Symfony, mais le développeur choisit librement, parmi les versions **stables et maintenues**, celle de son projet ; la dernière stable est présélectionnée.
- **Pas d'écran superflu.** Tout écran ou fonctionnalité qui ne sert pas l'initialisation d'un projet (ou sa sécurité : comptes, connexions Git, administration minimale) est exclu.

## 1. Analyse du besoin

symInitializer est une **plateforme web** qui permet à un développeur authentifié de :

1. choisir un **starter** technique (Symfony + Twig, ou Symfony API + Angular/React) ;
2. le **configurer** (nom, vendor, PHP, Symfony, base de données, Docker, CI/CD…) ;
3. le **générer** de façon reproductible par un moteur indépendant de l'interface ;
4. le **publier** (ou non) sur GitHub ou GitLab, avec une règle stricte : seules `develop` et `master` partent sur le dépôt distant.

Trois produits distincts sont donc à livrer et ne doivent pas être mélangés (cahier des charges initial, §16.4) :

| Produit | Nature | Où vit le code |
|---|---|---|
| **Plateforme** | Application Symfony 8.2 + Twig (ce dépôt) | racine de `symInitializer/` |
| **Moteur de génération** | Bibliothèque interne de la plateforme, sans dépendance à l'UI ni aux fournisseurs Git | `src/Generation/` (extractible plus tard) |
| **Starters** | Projets modèles versionnés, exécutables et testables seuls | dépôt séparé (cf. [ADR-0003](../adr/0003-structure-des-depots.md)) |

### Acteurs

| Acteur | Description |
|---|---|
| Visiteur | Non authentifié. Consulte la page d'accueil, le catalogue et le détail des starters. Ne peut rien générer (AC-01). |
| Développeur | Utilisateur authentifié (`ROLE_USER`). Connecte ses comptes Git, configure, génère, consulte son historique. |
| Administrateur | `ROLE_ADMIN`. Gère les utilisateurs, synchronise le catalogue de starters, consulte le journal d'audit. |
| GitHub / GitLab | Systèmes externes : OAuth 2.0 + API REST + dépôts Git (HTTPS). |
| Dépôt des starters | Système externe (dépôt Git taggé) d'où le moteur récupère les versions de templates. |

## 2. Fonctionnalités

| Domaine | Fonctionnalités | Réf. cahier des charges |
|---|---|---|
| Identité | Inscription, connexion, déconnexion, sessions, gestion des utilisateurs, rôles, protection des routes | §6.1 |
| Catalogue | Liste des starters (cartes), détail, versions disponibles, matrice de compatibilité des options | §6.2, §6.3 |
| Assistant | Formulaire en plusieurs étapes dépendant du starter, validation, récapitulatif | §6.3, §12 |
| Connexions Git | OAuth GitHub/GitLab, organisations/groupes, dépôts, création, vérification des permissions, révocation | §6.4 |
| Génération | Moteur en 12 étapes, exécution asynchrone, suivi d'avancement, résultat, téléchargement | §7.1 |
| Publication | Mode A (local seul) / Mode B (local + distant filtré `develop`/`master`), protection des branches | §7.2, §7.3 |
| Historique | Projets générés, journal des synchronisations, journal d'audit des actions sensibles | §3.1, §7.2, §10 |

## 3. Cas d'utilisation

| ID | Cas d'utilisation | Acteur | Préconditions | Critères liés |
|---|---|---|---|---|
| UC-01 | Consulter le catalogue et le détail d'un starter | Visiteur | — | AC-02 |
| UC-02 | S'inscrire / se connecter / se déconnecter | Visiteur | — | AC-01 |
| UC-03 | Connecter un compte GitHub ou GitLab (OAuth) | Développeur | Authentifié | AC-09, AC-10 |
| UC-04 | Révoquer une connexion Git | Développeur | Connexion existante | §6.4 |
| UC-05 | Configurer un projet via l'assistant | Développeur | Authentifié | AC-02 → AC-08 |
| UC-06 | Choisir un dépôt existant ou demander sa création | Développeur | Connexion Git (mode B) | AC-11 |
| UC-07 | Lancer une génération et suivre son avancement | Développeur | Configuration valide | AC-01, AC-18 |
| UC-08 | Télécharger le projet généré (archive avec `.git`) | Développeur | Génération réussie | AC-12 |
| UC-09 | Publier le projet sur le dépôt distant (`develop` + `master`) | Système (worker) | Mode B, permissions vérifiées | AC-11, AC-13, AC-14 |
| UC-10 | Pousser depuis son poste : seules `develop`/`master` sont acceptées | Développeur (hors plateforme) | Projet généré en mode B | AC-12 → AC-15 |
| UC-11 | Consulter l'historique des générations et des synchronisations | Développeur | Authentifié | §3.1 |
| UC-12 | Relancer une génération échouée (reprise) | Développeur | Génération en échec | §12 |
| UC-13 | Gérer les utilisateurs et synchroniser le catalogue | Administrateur | `ROLE_ADMIN` | §6.1 |

## 4. Composants

```
┌──────────────────────────── Plateforme (Symfony 8.2) ───────────────────────────────┐
│  Presentation (Twig, contrôleurs, formulaires, commandes console)                   │
│        │                                                                            │
│  Application (cas d'utilisation : commandes / requêtes, ports sortants)             │
│        │                                                                            │
│  Domain  ── Identity · Catalog · Generation · GitProvider · Shared                  │
│        ▲                                                                            │
│  Infrastructure (Doctrine, HttpClient GitHub/GitLab, Process git, Messenger,        │
│                  système de fichiers, chiffrement sodium)                           │
└─────────────────────────────────────────────────────────────────────────────────────┘
        │ Messenger (transport Doctrine)            │ HTTPS (OAuth 2.0 / API REST / git)
        ▼                                           ▼
  Worker de génération                     GitHub · GitLab · dépôt des starters
```

### Contextes délimités (modules)

| Module | Responsabilité | Agrégats pressentis |
|---|---|---|
| `Identity` | Comptes, authentification, rôles, sessions | `User` |
| `Catalog` | Starters, versions, schéma d'options, matrice de compatibilité | `Starter`, `StarterVersion` |
| `Generation` | Demandes de génération, moteur, étapes, résultats, reproductibilité | `GenerationRequest`, `Generation` (étapes, statut, empreinte) |
| `GitProvider` | Connexions OAuth, jetons chiffrés, abstraction des fournisseurs, publication, journal des synchronisations | `GitConnection`, `Publication`, `SyncLogEntry` |
| `Shared` | Noyau partagé minimal : identifiants, horloge, bus, exceptions de base, santé | — |

Chaque module suit la même arborescence (déjà créée dans `src/`) :

```
src/<Module>/
├── Domain/
│   ├── Model/          # entités, objets-valeur, événements de domaine (PHP pur)
│   ├── Port/           # interfaces exigées par le domaine (dépôts, services de domaine)
│   └── Exception/      # exceptions métier
├── Application/
│   ├── Command/        # cas d'utilisation en écriture (commande + handler)
│   ├── Query/          # cas d'utilisation en lecture (requête + handler + DTO de lecture)
│   └── Port/           # ports sortants techniques (client Git, archive, chiffrement, horloge…)
├── Infrastructure/
│   └── Persistence/Doctrine/Mapping/   # mapping XML (le domaine n'a aucun attribut Doctrine)
└── Presentation/
    ├── Http/Controller/  # contrôleurs fins : formulaire → commande/requête → vue
    └── Twig/             # extensions et composants Twig propres au module
```

## 5. Couches hexagonales et règles de dépendance

| Couche | Contient | Peut dépendre de | Ne doit jamais dépendre de |
|---|---|---|---|
| **Domain** | Règles métier, invariants, objets-valeur, interfaces de dépôts | Domain (même module), `Shared\Domain`, PHP standard | Symfony, Doctrine, HTTP, Twig, Application, Infrastructure, Presentation |
| **Application** | Orchestration des cas d'utilisation, transactions, ports sortants, DTO | Domain, `Shared\Application` | Infrastructure, Presentation, frameworks (hors attributs neutres comme `#[AsMessageHandler]`, cf. ADR-0002) |
| **Infrastructure** | Adaptateurs : Doctrine, HttpClient, Process, Messenger, système de fichiers, chiffrement | Domain, Application, bibliothèques techniques | Presentation |
| **Presentation** | Contrôleurs, formulaires, Twig, commandes console | Application (commandes/requêtes/DTO), Symfony | Infrastructure directement, Domain en écriture |

Règles complémentaires :

- **Dépendances orientées vers le domaine** : les adaptateurs implémentent des interfaces déclarées en Domain/Application ; l'injection de dépendances Symfony fait le câblage.
- **Entre modules** : un module n'appelle un autre module que via sa couche Application (requête/commande publique) ou via des événements. Jamais d'accès direct à l'entité ou au dépôt d'un autre module.
- **Le moteur de génération** (`Generation\Domain` + `Generation\Application`) ne connaît ni GitHub, ni GitLab, ni HTTP : il manipule les ports `TemplateSource`, `Workspace`, `GitRepository` et `RemotePublisher`.
- Ces règles seront **vérifiées automatiquement** (Deptrac en CI, cf. [ADR-0009](../adr/0009-strategie-de-tests.md)).

## 6. Moteur de génération — étapes (cahier des charges initial, §7.1)

| # | Étape | Port / composant |
|---|---|---|
| 1 | Recevoir les paramètres | `GenerationRequest` (objet-valeur validé) |
| 2 | Identifier le starter | `StarterCatalog` |
| 3 | Récupérer la version du template | `TemplateSource` (tag Git → cache immuable + empreinte) |
| 4 | Appliquer les configurations | `StarterManifest` (options → variables, variantes) |
| 5 | Générer l'arborescence | `Workspace` (répertoire isolé par génération) |
| 6 | Remplacer variables et placeholders | `TemplateRenderer` (Twig sandboxé, délimiteurs dédiés — ADR-0004) |
| 7 | Supprimer les fichiers inutiles | règles `include/exclude` du manifeste |
| 8 | Vérifier la cohérence | `ProjectValidator` (fichiers obligatoires, README, syntaxe JSON/YAML/PHP) |
| 9 | Initialiser Git | `GitRepository` (master, develop, hook pre-push, `remote.origin.push`) |
| 10 | Contrôles de génération | empreinte de l'arbre, absence de placeholders résiduels, absence de secrets |
| 11 | Préparer le dépôt distant | `RepositoryHostingClient` (création / vérification des permissions) |
| 12 | Publier | `RemotePublisher` (push explicite `develop` et `master` uniquement) |

Chaque étape est **idempotente** et journalisée ; une génération est un agrégat avec un statut (`pending`, `running`, `succeeded`, `failed`, `cancelled`) et la liste de ses étapes, ce qui permet l'affichage d'avancement et la reprise à partir de l'étape en échec.

## 7. Risques techniques

| # | Risque | Impact | Mitigation proposée |
|---|---|---|---|
| R1 | Injection de commandes / path traversal pendant la génération | Critique | `Process` avec tableau d'arguments (jamais de shell), liste blanche des binaires (`git`), validation stricte des noms (regex), résolution `realpath` confinée au workspace, refus des liens symboliques sortants (ADR-0006) |
| R2 | Fuite de jetons OAuth (BDD, logs, URL de remote) | Critique | Chiffrement AEAD au repos, jeton jamais dans l'URL Git (passé via `GIT_ASKPASS` éphémère), filtrage des logs, rotation de clé (ADR-0007) |
| R3 | Règle `develop`/`master` contournable (`git push --no-verify`) | Élevé | Défense en profondeur : refspecs configurés, hook pre-push, et règles serveur (rulesets GitHub / push rules GitLab) quand le plan le permet ; limite documentée (ADR-0008) |
| R4 | Écrasement d'un dépôt existant non vide | Élevé | Jamais de `--force` ; dépôt cible non vide refusé en V1 sauf branches absentes ; échec explicite avec reprise |
| R5 | Permissions OAuth trop larges (scope `repo` GitHub, `api` GitLab) | Élevé | GitHub App (permissions fines, jetons expirants) à valider par un spike ; GitLab : scope minimal effectivement nécessaire ; documenté (ADR-0005) |
| R6 | Fonctionnalités dépendantes du plan du fournisseur (protections, push rules) | Moyen | Détection des capacités, affichage clair de ce qui a été appliqué ou non ; jamais présenté comme fait si ce n'est pas le cas (cahier des charges initial, §16.3) |
| R7 | Non-reproductibilité (dates, ordre de parcours, versions flottantes) | Moyen | Tri déterministe, `composer.lock`/`package-lock.json` versionnés dans les starters, dates de commit fixées, empreinte d'arbre (ADR-0004) |
| R8 | Consommation de ressources (gros templates, générations simultanées) | Moyen | File Messenger, limite de taille/nombre de fichiers, délai max par étape, quotas par utilisateur, nettoyage des workspaces |
| R9 | Maintenance des versions compatibles (PHP, Symfony, Angular, React) | Moyen | Matrice de compatibilité déclarée dans le manifeste de chaque version de starter ; revue à chaque release (cf. ADR-0001) |
| R10 | Volume de travail des starters (3 variantes × 2 BDD × Docker/sans Docker × 2 CI) | Élevé | Starters testés par leur propre CI en matrice ; génération incrémentale par jalons |
| R11 | Template README absent (cahier des charges initial, §9) | Bloquant pour AC-17 | **Levé le 17/12/2026** : modèle fourni (`starters/_shared/README_template_projet.md`), AC-17 couvert par les tests. |
| R12 | Rendu de templates contenant eux-mêmes du Twig (starter Twig) | Moyen | Délimiteurs de rendu distincts de Twig standard et rendu limité aux fichiers suffixés `.tpl` (ADR-0004) |

## 8. Périmètre proposé pour la V1

La V1 couvre **l'ensemble des critères AC-01 à AC-18** (le cahier des charges initial l'exige), livrée par jalons :

| Jalon | Contenu | Critères |
|---|---|---|
| J1 | Identité (inscription, connexion, rôles), catalogue, détail starter, assistant + récapitulatif | AC-01, AC-02 |
| J2 | Moteur de génération + starter Symfony + Twig (PostgreSQL/MySQL, Docker/sans Docker), mode A (archive) | AC-05 → AC-08, AC-17, AC-18 |
| J3 | Connexions GitHub et GitLab, sélection/création de dépôt, mode B, hook pre-push, historique des synchronisations | AC-09 → AC-15 |
| J4 | Starter Symfony API + Angular / React, monorepo ou dépôts séparés | AC-03, AC-04 |
| J5 | CI/CD des starters (GitLab CI + GitHub Actions) validée de bout en bout, preuves | AC-16 |

**Hors V1** (l'architecture doit le permettre sans refonte) : autres starters (API Platform, Vue, Next.js, Laravel, Spring Boot, NestJS), autres fournisseurs Git (Bitbucket, Gitea), SSO / connexion via GitHub, temps réel Mercure (remplacé par un rafraîchissement Turbo périodique), exécution des tests du projet généré dans un bac à sable Docker à chaque génération, équipes/organisations multi-utilisateurs.

## 9. Ambiguïtés du cahier des charges et propositions

Chaque point ci-dessous est une **proposition** à valider ; aucune hypothèse silencieuse.

| # | Ambiguïté | Proposition argumentée |
|---|---|---|
| A1 | ~~Le fichier `README_template_projet(1).md` (§9) est absent.~~ **Résolu le 17/12/2026** : fourni par le porteur du projet sous `starters/_shared/README_template_projet.md`. | Référence unique, jamais modifiée. Depuis le 17/12/2026 (demande du porteur du projet) : chaque starter fournit un `README.md.tpl` qui reprend toutes les rubriques du modèle, rempli à la génération sans placeholder ; le modèle n'est plus copié dans le projet (voir ADR-0003). AC-17 adapté et vérifié. |
| A2 | Technologie de la plateforme non imposée. | Décidé par le porteur du projet : Symfony + Twig (ADR-0001). |
| A3 | « Le projet est généré **localement** » (mode A/B) alors que la génération a lieu sur le serveur. | « Localement » = dans un workspace isolé du serveur. Mode A : le développeur récupère une **archive ZIP contenant le dépôt Git** (`master`, `develop`, hook) sans remote. Mode B : idem + création/sélection du dépôt distant et push initial de `master` et `develop`. |
| A4 | « Commit sur develop → publication distante autorisée » (AC-13) : push automatique ou simplement permis ? | **Permis, pas automatique.** Le cahier des charges initial interdit tout push automatique des branches de travail et demande que l'utilisateur garde la maîtrise. La plateforme ne pousse automatiquement qu'à la publication initiale ; ensuite le développeur pousse lui-même `develop`/`master`, les autres branches sont refusées (AC-15). |
| A5 | « Lorsque le mode de synchronisation avec publication sélective est activé » laisse penser à un mode B non sélectif. | Pas de mode « tout publier » : le mode B est **toujours** sélectif. Un troisième mode n'est pas demandé et violerait §16.8. |
| A6 | « Mode de génération » (paramètre commun §6.3) : mode A/B, ou Docker/sans Docker ? | « Mode de génération » = **mode de gestion des commits A/B**. La conteneurisation a son propre paramètre technique. |
| A7 | Branche stable `master` alors que GitHub/GitLab créent `main` par défaut. | Respecter le cahier des charges initial : `master` + `develop`, `master` définie comme branche par défaut via l'API lors de la création du dépôt. |
| A8 | Dépôt existant **non vide** sélectionné. | V1 : accepté seulement si `master` et `develop` n'existent pas ou sont vides ; sinon refus explicite (jamais d'écrasement, §7.2). Fusion assistée hors V1. |
| A9 | CI/CD : générer les deux fournisseurs ou seulement celui choisi ? | Paramètre « Configuration CI/CD » : par défaut le fournisseur choisi ; « les deux » proposé (défaut en mode A, sans fournisseur). |
| A10 | « PostgreSQL et/ou MySQL » : les deux dans un même projet ? | **Un seul choix par projet** (AC-05/AC-06). Le starter source contient les deux variantes. |
| A11 | « Exécuter les contrôles de génération » : jusqu'où (installer les dépendances, lancer les tests) ? | V1 : contrôles **statiques** sans exécuter de code du template (syntaxe, placeholders résiduels, fichiers obligatoires, secrets, empreinte). L'exécutabilité réelle est prouvée par la **CI des starters** sur toute la matrice (phase 5). Exécuter `composer install` à chaque génération = surface d'attaque et coût élevés. |
| A12 | « Reproductible : résultat prévisible ». Un commit Git contient une date → hash différent. | Reproductibilité = **arbre de fichiers identique** (même empreinte SHA-256 des contenus et même hash d'arbre Git) à paramètres + version de starter identiques. Dates de commit fixées à la date de la version du starter pour obtenir aussi des hash de commit identiques. |
| A13 | « Historique des synchronisations » : côté plateforme ou côté poste développeur ? | Les deux : la plateforme historise ses publications (`Publication`, `SyncLogEntry`) ; le projet généré journalise localement chaque push accepté/refusé (`.git/symi/sync.log`) via le script de synchronisation. |
| A14 | « Version du starter » : peut-on générer une ancienne version ? | Oui, parmi les versions encore marquées « maintenues » dans le catalogue ; défaut = dernière. |
| A15 | « Ne proposer que des versions maintenues » : source de vérité ? | Matrice déclarée dans le manifeste de chaque version de starter, revue à chaque release ; une commande admin peut signaler les versions arrivées en fin de vie (symfony.com/releases.json, php.net). Pas d'appel réseau à chaque affichage. |
| A16 | Inscription : ouverte à tous ? vérification d'e-mail ? | Inscription ouverte + vérification de l'adresse e-mail avant toute génération ; désactivable par configuration pour un usage interne. **V1 réalisée : inscription ouverte, sans vérification d'e-mail** (aucun service d'envoi configuré) ; l'administrateur peut désactiver un compte. |
| A17 | Authentification « via GitHub/GitLab » ou comptes propres ? | Comptes propres (email + mot de passe haché) ; la connexion Git est une **liaison** distincte. Connexion SSO possible plus tard via l'abstraction d'authentification. |
| A18 | Starter 2 en dépôts séparés : nommage des deux dépôts. | `<nom>-backend` et `<nom>-frontend`, modifiables dans l'assistant ; règle develop/master appliquée aux deux. |
| A19 | Protection des branches « lorsque les permissions le permettent » (§7.3). | Appliquer ce que l'API autorise (protection de `master`/`develop`, interdiction de force-push, règles de création de branches), afficher précisément ce qui a été appliqué ou non. |
| A20 | Le cahier des charges initial demande Angular **et** React à l'auteur (§1) mais la plateforme est en Twig. | Angular/React ne concernent que le starter 2 ; la plateforme reste en Twig + Stimulus/Turbo (pas de build Node). |
| A21 | Les tags de release sont-ils des « branches » soumises à la règle develop/master ? | Non : les tags `v*` peuvent être publiés (releases) ; toute autre référence reste refusée par le hook. |
