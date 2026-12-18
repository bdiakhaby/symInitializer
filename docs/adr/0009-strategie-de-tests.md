# ADR-0009 — Stratégie de tests et qualité

- Statut : Proposé
- Date : 2026-12-17

## Contexte

Le cahier des charges initial exige TDD/BDD, tests unitaires, d'intégration, fonctionnels, de sécurité, exécutables localement et en CI, et la couverture automatisée des critères AC-01 à AC-18 « lorsque c'est techniquement possible ».

## Décision

| Niveau | Outil | Portée | Dossier |
|---|---|---|---|
| Unitaire | PHPUnit 13 | Domain et handlers Application avec doubles en mémoire ; aucun noyau Symfony | `tests/Unit/<Module>/` |
| Intégration | PHPUnit + `KernelTestCase` | Adaptateurs : Doctrine (PostgreSQL réel), `ProcessGitRepository` (dépôts nus locaux), `SodiumTokenCipher`, rendu sandboxé, clients GitHub/GitLab via `MockHttpClient` + fixtures JSON | `tests/Integration/<Module>/` |
| Fonctionnel | PHPUnit + `WebTestCase` | Contrôleurs, formulaires, sécurité (routes protégées, CSRF, rôles, AC-01) | `tests/Functional/<Module>/` |
| Acceptation (BDD) | **Behat** + FriendsOfBehat SymfonyExtension | Un scénario Gherkin (en français) par critère AC-xx | `features/` (phase 2) |
| Architecture | **Deptrac** | Règles de dépendance des couches et entre modules | `deptrac.yaml` |
| Contrat fournisseurs | PHPUnit (suite abstraite partagée) | Même jeu de scénarios pour chaque adaptateur `RepositoryHostingClient` | `tests/Integration/GitProvider/Contract/` |
| Bout en bout fournisseurs | PHPUnit, groupe `@external` | Comptes de test GitHub/GitLab réels, exécutés manuellement / nightly, jamais bloquants pour une PR | — |
| Reproductibilité | PHPUnit | Double génération ⇒ empreintes identiques (AC-18) ; snapshots « golden » des arborescences générées | `tests/Integration/Generation/` |

Qualité statique : **PHPStan** niveau max (+ extensions Symfony/Doctrine/PHPUnit), **PHP-CS-Fixer** (règles `@Symfony`, `@PER-CS`), `composer audit`, `composer validate --strict`, `lint:twig`, `lint:yaml`, `lint:container`, `doctrine:schema:validate`.

Règles :
- TDD sur Domain et Application : test rouge avant le code.
- PHPUnit `failOnDeprecation`, `failOnWarning`, `failOnNotice` activés (déjà en place).
- Base de test isolée (`dbname_suffix` + transactions annulées via `dama/doctrine-test-bundle`).
- Couverture visée : ≥ 90 % Domain/Application ; pas d'objectif global artificiel.
- Les starters ont leur **propre** CI qui génère chaque combinaison puis exécute leurs tests (phase 4/5).

## Conséquences

- Dépendances de dev à ajouter en phase 2 : `behat/behat`, `friends-of-behat/symfony-extension`, `deptrac/deptrac`, `phpstan/phpstan` (+ extensions), `friendsofphp/php-cs-fixer`, `dama/doctrine-test-bundle`.

## Amendement (réalisation V1, 17/12/2026)

- **Acceptation en PHPUnit plutôt que Behat** : les critères AC-xx sont couverts par `tests/Acceptance/` (WebTestCase, parcours complets de l'assistant). Cela évite une seconde chaîne d'outillage ; chaque test cite le critère qu'il vérifie.
- **Base de test SQLite**, recréée à chaque exécution depuis les migrations (ce qui vérifie aussi les migrations), isolée par transaction (dama/doctrine-test-bundle). PostgreSQL/MySQL sont vérifiés par la CI.
- **Aucun appel réseau en test** : `FakeGitHubApi` simule l'API GitHub (`framework.http_client.mock_response_factory`), les dépôts « distants » sont des dépôts nus locaux : le push git est réel.
- Contrats fournisseurs : `tests/Integration/GitProvider/{GitHub,GitLab}ProviderTest.php`.
