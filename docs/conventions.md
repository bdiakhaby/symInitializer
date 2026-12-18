# Conventions de développement — symInitializer

S'applique à la plateforme (ce dépôt) et, sauf mention contraire, aux starters générés.

## 1. Git

### Branches

| Branche | Rôle | Publiée sur le distant | Protection |
|---|---|---|---|
| `master` | Référence stable, chaque commit est livrable | Oui | Pas de push direct ni de force-push ; fusion depuis `develop` (ou `hotfix/*` via `develop`) après CI verte |
| `develop` | Intégration continue | Oui | Pas de force-push ; CI verte obligatoire |
| `feature/<ticket>-<sujet>` | Nouvelle fonctionnalité | **Non** (locale) | — |
| `fix/<ticket>-<sujet>` | Correction non urgente | **Non** | — |
| `bugfix/<ticket>-<sujet>` | Correction d'un défaut détecté en recette | **Non** | — |
| `hotfix/<version>-<sujet>` | Correctif urgent sur `master` | **Non** | — |
| `chore/…`, `docs/…`, `refactor/…`, `test/…` | Autres travaux | **Non** | — |

Règles de nommage : minuscules, mots séparés par `-`, ASCII uniquement, `<ticket>` optionnel (ex. `feature/42-assistant-configuration`). Regex : `^(feature|fix|bugfix|hotfix|chore|docs|refactor|test)/[a-z0-9][a-z0-9._-]{1,60}$`.

Flux : les branches de travail partent de `develop` et y sont fusionnées **localement** (`git merge --no-ff`), puis `develop` est poussée. Les relectures se font via Merge/Pull Request **de `develop` vers `master`**. Ce flux est imposé par la règle §7.2 du cahier des charges initial (seules `develop` et `master` sont publiées) ; il remplace le flux « une PR par branche de fonctionnalité ».

Interdits : `git push --force` sur `develop`/`master`, réécriture d'un historique publié, suppression de `develop`/`master`.

### Messages de commit

[Conventional Commits](https://www.conventionalcommits.org/fr/) en français :

```
<type>(<portée>): <résumé à l'impératif, ≤ 72 caractères>

<corps : pourquoi, pas comment>

<pied : Refs #42, BREAKING CHANGE: …>
```

Types : `feat`, `fix`, `docs`, `test`, `refactor`, `perf`, `build`, `ci`, `chore`. Portées : `identity`, `catalog`, `generation`, `git-provider`, `shared`, `starter-twig`, `starter-api`, `adr`, `docs`.

### Versions

SemVer. Plateforme : tags `vX.Y.Z` sur `master`. Starters : tags `<starter>/vX.Y.Z` (ADR-0003).

## 2. Code PHP

- `declare(strict_types=1);` dans tous les fichiers ; classes `final` par défaut ; propriétés `readonly` quand c'est possible.
- Style : PHP-CS-Fixer (`@Symfony`, `@PER-CS`), PHPStan niveau max sans baseline sur le nouveau code.
- Namespaces : `App\<Module>\<Couche>\…` (ex. `App\Generation\Domain\Model\Generation`).
- Nommage :
  - commandes : verbe à l'impératif (`RequestGeneration`) + `RequestGenerationHandler` ;
  - requêtes : `Get…`/`List…` + handler + DTO de lecture `…View` ;
  - ports : nom du rôle, sans suffixe `Interface` (`TemplateSource`, `TokenCipher`) ; adaptateurs préfixés par la technologie (`DoctrineUserRepository`, `SodiumTokenCipher`, `GitHubClient`) ;
  - exceptions métier : `…Exception` étendant une exception de base du module, messages destinés à l'utilisateur traduisibles.
- Objets-valeur immuables, validés dans le constructeur (factory nommée si plusieurs formes).
- Règles de dépendance vérifiées par Deptrac (`deptrac.yaml`) : Domain ne dépend de rien ; Application dépend du Domain et seulement des interfaces PSR (`Psr\Clock`, `Psr\Log`) et d'attributs déclaratifs Symfony (`#[Autowire]`, `#[AsMessageHandler]`) ; Infrastructure et Presentation dépendent d'Application/Domain et des bibliothèques.
- Pas de logique dans les contrôleurs, pas d'accès Doctrine hors Infrastructure, pas de `new` d'un service dans le Domain/Application.
- Aucune commande système construite par concaténation ; `Process` avec tableau d'arguments uniquement.
- Aucun secret dans le dépôt : `.env` ne contient que des valeurs de développement ; prod via le coffre `config/secrets/` ou variables d'environnement.

## 3. Twig et front de la plateforme

- Gabarits par module : `templates/<module>/<page>.html.twig` ; fragments préfixés `_`.
- Échappement automatique conservé ; `|raw` interdit sauf contenu produit par la plateforme et justifié en commentaire.
- Formulaires Symfony avec CSRF ; Stimulus pour les interactions, Turbo pour la navigation et le suivi.
- Libellés en français, regroupés dans `translations/messages.fr.yaml` dès qu'ils sont réutilisés.

## 4. Tests

- Arborescence miroir : `tests/{Unit,Integration,Functional,Acceptance}/<Module>/…Test.php`.
- Nom de méthode descriptif en anglais ou français, au choix mais constant par fichier : `testItRefusesToPushAFeatureBranch()`.
- Structure Given / When / Then (commentaires ou méthodes privées) ; un comportement par test.
- Pas d'appel réseau réel dans la suite par défaut ; les tests sur fournisseurs réels sont dans le groupe `external`.
- Commandes :

```bash
php bin/phpunit                         # toute la suite
php bin/phpunit --testsuite unit        # unitaires seuls
php bin/phpunit --exclude-group external
```

## 5. Documentation

- Architecture : `docs/architecture/` ; décisions : `docs/adr/NNNN-titre.md` (une décision par fichier, jamais réécrite après acceptation).
- Tout choix structurant nouveau ⇒ ADR. Toute ambiguïté rencontrée ⇒ consignée dans un ADR ou dans `docs/architecture/vue-ensemble.md` §9.
- Diagrammes en Mermaid dans le Markdown.
