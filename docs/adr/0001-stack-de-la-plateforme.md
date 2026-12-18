# ADR-0001 — Stack de la plateforme : Symfony 8.2 + Twig, PHP ≥ 8.4

- Statut : **Accepté** (décisions du porteur du projet) — version Symfony de la plateforme révisée le 2026-12-17 : 7.4 LTS → **8.2** ; versions des projets générés laissées au choix du développeur (même jour)
- Date : 2026-12-17

## Contexte

Le cahier des charges initial impose une plateforme web (auth, catalogue, assistant, OAuth, suivi) mais ne fixe pas sa technologie. Le porteur du projet a décidé : **Symfony + Twig**, dans ce dépôt, à la racine. Versions vérifiées le 2026-12-17 (symfony.com/releases.json, packagist) :

| Branche Symfony | Statut | Fin de maintenance | Fin de sécurité | PHP min. |
|---|---|---|---|---|
| 6.4 | LTS (sécurité uniquement) | 11/2026 | 11/2027 | 8.1 |
| 7.4 | **LTS** | 11/2028 | 11/2029 | 8.2 |
| 8.1 | stable | 01/2027 | 01/2027 | 8.4 |
| 8.2 | **stable la plus récente** (8.2.2) | 07/2027 | 07/2027 | 8.4 |
| 8.3 | en développement | — | — | 8.4 |
| 8.4 | prochaine LTS (prévue 11/2027) | — | — | 8.4 |

PHP présent sur la machine : **8.5.1**.

## Décision

- **Symfony 8.2** (8.2.2 installée) pour la plateforme, à la demande du porteur du projet, après vérification qu'elle est **stable et utilisable** :
  - publiée en version stable (`is_released: true`, 8.2.2, pas de bêta ni RC), branche stable la plus récente ;
  - PHP 8.4 minimum, **compatible PHP 8.5** (8.5.1 sur la machine) ;
  - toutes les dépendances résolues sans conflit (`composer update "symfony/*" -W`) : Doctrine ORM 3 / bundle / migrations, Twig, Messenger, Security, UX Turbo/Stimulus, AssetMapper, PHPStan + extensions Symfony/Doctrine, Deptrac, PHP-CS-Fixer, dama/doctrine-test-bundle ;
  - les 126 tests, PHPStan (niveau 8), Deptrac et PHP-CS-Fixer passent **sans aucune dépréciation**.
- Version d'origine : Symfony 7.4 LTS (7.4.27), remplacée le 2026-12-17.
- **PHP ≥ 8.4** exigé dans `composer.json` (exécution et CI en 8.5). Exiger 8.4 prépare la montée en Symfony 8.x qui l'impose.
- Interface : **Twig + Symfony UX (Stimulus, Turbo) + AssetMapper** — aucun build Node pour la plateforme.
- Persistance : **Doctrine ORM 3 + Migrations**, **PostgreSQL 16+** pour la plateforme (une seule BDD à exploiter ; MySQL n'est un choix que pour les starters).
- Asynchrone : **Symfony Messenger** (ADR-0006). HTTP sortant : **Symfony HttpClient**. Commandes : **Symfony Process**.
- Tests : **PHPUnit 13** (installé par le pack webapp) — détail en ADR-0009.
- Les versions sont **centralisées** dans `composer.json`/`composer.lock` et récapitulées dans `docs/versions.md` (à créer en phase 2).

## Conséquences

- + Stack homogène avec le starter 1, peu de dépendances, aucune chaîne JS à maintenir.
- + Dernières fonctionnalités de Symfony 8.x, aucune couche de compatibilité 7.x à porter.
- − **Version non LTS** : maintenance et correctifs de sécurité jusqu'en **07/2027** seulement (~8 mois). Montées de version **mineures** à planifier : 8.3 (05/2027) puis **8.4 LTS** (11/2027), avant 07/2027. Chaque montée : `composer update "symfony/*" -W`, vider le cache (`var/cache`), relancer tests + PHPStan, zéro dépréciation tolérée.
- − Bundles tiers : vérifier leur compatibilité à chaque mineure (risque faible, constaté nul pour la 8.2).

## Plateforme ≠ projets générés (révision du 2026-12-17)

La version ci-dessus est celle de **la plateforme symInitializer elle-même**. Elle **ne s'impose pas** aux projets générés (décision du porteur du projet : « on ne doit pas imposer, on propose toutes les versions stables ») :

- chaque starter déclare, dans l'option `symfony_version` de son `starter.yaml`, les branches **qu'il a testées** ;
- la plateforme n'en affiche que celles **encore maintenues**, d'après une **source unique** : `https://symfony.com/releases.json` (+ un fichier par branche pour les dates), mis en cache 24 h, avec repli sur la liste versionnée `config/symfony_releases.yaml` si le service est injoignable (et toujours en test) ;
- la **dernière stable** est présélectionnée ; les libellés indiquent LTS et fin de maintenance ;
- les versions **PHP** proposées sont filtrées par la version Symfony choisie (PHP minimum de la branche, contrôlé côté serveur) ;
- une branche n'est ajoutée à un starter qu'après **génération + installation + tests** réussis ; détail et résultats dans `docs/guides/versions-symfony.md`.

Résultat au 2026-12-17 : starter Symfony + Twig proposé en **8.2** (défaut), **8.1** et **7.4 LTS** ; **6.4 LTS** (sécurité uniquement) écartée car la configuration du starter, issue des recettes Flex 7.4+, ne démarre pas en 6.4.

## Alternatives écartées

- Symfony 7.4 LTS (choix initial) : support long jusqu'en 11/2029, mais le porteur du projet préfère la branche 8.x actuelle ; écartée au profit de 8.2 le 2026-12-17.
- SPA (Angular/React) pour la plateforme : refusée par le porteur du projet ; ajouterait une chaîne de build sans besoin.
