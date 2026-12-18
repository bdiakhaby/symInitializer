# Versions de Symfony : plateforme et projets générés

| | Version | Où c'est défini |
|---|---|---|
| Plateforme symInitializer | **Symfony 8.2**, PHP ≥ 8.4 | `composer.json` / `composer.lock`, ADR-0001 |
| Projets générés | **au choix du développeur**, parmi les branches maintenues testées par le starter ; dernière stable présélectionnée | `starter.yaml` (versions testées) ∩ branches maintenues |

## Source unique des branches maintenues

1. `App\Catalog\Infrastructure\SymfonyReleases\SymfonyDotComReleases` lit `https://symfony.com/releases.json` : branches `supported_versions` (maintenance complète) et `security_maintained_versions` (correctifs de sécurité seulement), PHP minimum (`min_php_requirements`) ; les branches plus récentes que `latest_stable_version` (en développement) sont ignorées. Les dates de fin de maintenance viennent de `https://symfony.com/releases/<branche>.json`.
2. Résultat mis en cache 24 h (`symi.symfony_releases.ttl`, pool `cache.app`).
3. Si symfony.com est injoignable, **liste de repli** versionnée : `config/symfony_releases.yaml` (aussi utilisée en test, sans réseau). À mettre à jour à chaque nouvelle branche.
4. `App\Catalog\Domain\Service\SymfonyVersionPolicy` croise cette liste avec les versions déclarées par le starter, présélectionne la plus récente, réécrit les libellés (LTS, fin de maintenance) et ajoute une règle de compatibilité « Symfony X exige PHP ≥ Y ».

Conséquence : une branche qui sort de maintenance disparaît automatiquement des choix, sans nouvelle version du starter ; une nouvelle branche n'apparaît qu'une fois ajoutée **et testée** dans le `starter.yaml`.

## Ajouter une branche à un starter

1. Générer un projet par version PHP proposée : `php bin/console symi:generate <starter> /tmp/x --name=demo --vendor=acme -o symfony_version=<branche> -o php_version=<php>`.
2. Dans le projet : `composer install`, `bin/phpunit`, `vendor/bin/phpstan analyse`, `vendor/bin/php-cs-fixer check`.
3. Si tout passe, ajouter la branche aux `choices` de `symfony_version` dans `starter.yaml`.

## Résultats (2026-12-17)

Starter **Symfony + Twig 1.0.0**, base SQLite pour les tests, PHP 8.5.1 sur la machine :

| Symfony | PHP 8.4 (plateforme Composer) | PHP 8.5 | Proposée |
|---|---|---|---|
| 8.2 (8.2.2) | install OK, 13 tests OK, PHPStan OK, CS OK | idem | **oui (défaut)** |
| 8.1 (8.1.15) | idem | idem | oui |
| 7.4 LTS (7.4.27) | idem | idem | oui |
| 6.4 LTS (sécurité seule) | échec : `framework.property_info.with_constructor_extractor` et routes d'erreur `errors.php` inconnus en 6.4 (recettes Flex 7.4+) | idem | **non** |
| 5.4 | non déclarée (PHP 7.2, hors socle) | — | non |

Corrections faites pendant ces essais : plateforme PHP Composer `8.4.1` (Symfony 8.x exige PHP ≥ 8.4.1) et `symfony/monolog-bundle` `^3.10 || ^4.0`.
Les installations ont été faites contre une base SQLite ; PostgreSQL et MySQL ne sont pas installés sur cette machine (voir les critères d'acceptation).

## Versions d'Angular et de React (starter API)

Le starter « Symfony API + Angular/React » demande aussi, à l'étape Projet, la version du framework frontend choisi. Seule la question qui correspond au frontend choisi est affichée.

- **Source** : `https://endoflife.date/api/angular.json` et `react.json`. Ces données sont mises en cache 24 h, et le service est `EndOfLifeDateReleases`. Une version est proposée tant que sa date de fin de vie n'est pas passée.
- **Repli versionné** : `config/frontend_releases.yaml`. Il sert si le service est injoignable, et toujours en test.
- **Intersection** : on ne propose que les versions déclarées dans le manifeste du starter (`angular_version`, `react_version`) **et** encore maintenues. La plus récente est présélectionnée.
- **Demandes anciennes** : une génération demandée avant l'ajout d'une option reçoit la valeur par défaut de cette option. Elle n'échoue pas au rendu.

| Version | Résultat sur cette machine (Node 24.12) | Proposée |
|---|---|---|
| Angular 21 (LTS jusqu'en 06/2027) | install, 9 tests unitaires, build, lint, format, 2 e2e Playwright : OK | oui |
| Angular 22 | exige Node ≥ 24.15 : non testée ici | non (à ajouter au manifeste après test avec Node ≥ 24.15) |
| React 19 | install, 6 tests, build, lint, format, 2 e2e : OK | oui |

Pour proposer Angular 22, ajoutez `'22'` aux `choices` de `angular_version` dans `starters/symfony-api-spa/1.0.0/starter.yaml`. Relancez ensuite les vérifications d'un projet généré.

## Binaire PHP utilisé pour la vérification de syntaxe

L'étape « Vérification de la cohérence » lance `php -l` sur chaque fichier PHP généré. Sous php-fpm (`symfony serve`, nginx), `PHP_BINARY` désigne php-fpm, qui ne sait pas faire cette vérification. `PhpCliBinary` cherche donc le PHP en ligne de commande, dans cet ordre :

1. `PHP_CLI_BINARY`, si cette variable est définie dans `.env.local` ;
2. le binaire `php` voisin de php-fpm ;
3. `PHP_BINDIR` ;
4. le `PATH`.

Le binaire retenu doit répondre `(cli)` à `php -v`. Sinon, la génération échoue avec un message qui invite à définir `PHP_CLI_BINARY`.

En usage normal, la génération tourne dans le worker Messenger, en ligne de commande : `php bin/console messenger:consume async -vv`. Avec `MESSENGER_TRANSPORT_DSN="sync://"`, elle tourne dans la requête web, et c'est là que cette résolution est nécessaire.
