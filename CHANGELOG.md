# Journal des modifications

Toutes les évolutions notables de symInitializer sont consignées ici.

Le format suit [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) et le projet respecte le [versionnage sémantique](https://semver.org/lang/fr/).

## [Non publié]

## [0.1.0] - 2026-12-18

Première version publique.

### Ajouté

- **Plateforme** :
  - Symfony 8.2, PHP 8.4 ou 8.5, Twig, Stimulus et Turbo ;
  - monolithe modulaire hexagonal en 5 modules (Identity, Catalog, Generation, GitProvider, Shared).
- **Comptes** : inscription, connexion, administration des utilisateurs.
- **Catalogue versionné** de starters, avec fiches détaillées.
- **Starter « Symfony + Twig »** : application web prête à coder (Doctrine ORM 3, PHPUnit, PHPStan, PHP-CS-Fixer, Docker).
- **Starter « Symfony API + Angular / React »** :
  - API REST documentée (OpenAPI 3, Swagger UI) et authentification par jeton ;
  - frontend Angular 21 ou React 19 ;
  - monodépôt ou deux dépôts ;
  - trois README (racine, backend, frontend).
- **Choix des versions** : uniquement des versions maintenues.
  - Symfony 8.2, 8.1 ou 7.4 LTS ;
  - PHP 8.4 ou 8.5 ;
  - PostgreSQL 17 ou MySQL 8.4 ;
  - Docker ou non ;
  - CI GitHub Actions, GitLab CI, les deux ou aucune.
- **Assistant en 4 étapes** :
  - « Réglages recommandés » pour aller directement au récapitulatif ;
  - messages de validation sur les champs obligatoires.
- **Moteur de génération** :
  - asynchrone (Messenger) ;
  - suivi en direct étape par étape ;
  - vérification de cohérence avant livraison : syntaxe, variables non remplacées, secrets, README ;
  - empreinte de reproductibilité.
- **Mode A** : archive ZIP avec dépôt Git initialisé (`master`, `develop`).
- **Mode B** :
  - connexion OAuth GitHub / GitLab avec PKCE ;
  - jetons chiffrés (libsodium) avec rotation des clés ;
  - création ou réutilisation de dépôt, publication de `master` et `develop` uniquement, branches protégées.
- **Règle develop / master** dans les projets générés : hook `pre-push` et `make sync`.
- **Qualité** :
  - 230 tests PHPUnit ;
  - PHPStan niveau 8, Deptrac, PHP-CS-Fixer ;
  - CI GitHub Actions et GitLab CI.
- **Licence MIT**.
- **Documentation** : guide d'utilisation, installation, intégrations Git, 9 ADR, design system, critères d'acceptation.

[Non publié]: https://github.com/bdiakhaby/symInitializer/compare/v0.1.0...develop
[0.1.0]: https://github.com/bdiakhaby/symInitializer/releases/tag/v0.1.0
