# Contribuer à symInitializer

Merci de votre intérêt ! Toute contribution est la bienvenue : signalement de bug, idée, documentation, correctif, nouveau starter. Ce guide explique comment proposer un changement sur [GitHub](https://github.com/bdiakhaby/symInitializer) (Pull Request) ou [GitLab](https://gitlab.com/diakhaby/syminitializer) (Merge Request).

Toute participation est soumise au [code de conduite](CODE_OF_CONDUCT.md). Pour une faille de sécurité, **n'ouvrez pas d'issue publique** : suivez [SECURITY.md](SECURITY.md).

## Avant de commencer

- Cherchez si une issue existe déjà. Sinon, ouvrez-en une avant un changement important (nouvelle fonctionnalité, nouveau starter, changement d'architecture) : on s'accorde sur l'approche avant que vous ne codiez.
- Les petites corrections (typo, doc, bug évident) peuvent partir directement en PR / MR.

## Workflow : fork et Pull / Merge Request vers `develop`

1. **Forkez** le dépôt sur GitHub ou GitLab, puis clonez votre fork :

   ```bash
   git clone git@github.com:<vous>/symInitializer.git && cd symInitializer
   git remote add upstream git@github.com:bdiakhaby/symInitializer.git
   ```

   Sur GitLab : forkez https://gitlab.com/diakhaby/syminitializer, puis utilisez `git@gitlab.com:diakhaby/syminitializer.git` comme `upstream`.

2. Partez d'un `develop` à jour et créez une branche :

   ```bash
   git fetch upstream && git switch -c feature/42-mon-sujet upstream/develop
   ```

3. Codez, testez (voir plus bas), commitez, puis poussez **sur votre fork** :

   ```bash
   git push -u origin feature/42-mon-sujet
   ```

4. Ouvrez une **Pull Request** (GitHub) ou une **Merge Request** (GitLab) **vers `develop`**. Remplissez le modèle proposé.

> **À propos de la règle « seules `develop` et `master` sont publiées »** : elle s'applique aux **projets générés** par symInitializer (hook `pre-push`, ADR-0008). Pour ce dépôt, les contributeurs poussent leurs branches de travail sur **leur fork**, ce qui est normal ; seules `develop` et `master` existent sur le dépôt principal.

### Nommage des branches

`<type>/<ticket>-<sujet>` en minuscules, mots séparés par `-` (ex. `feature/42-assistant-versions`, `fix/57-readme-placeholder`).

| Préfixe | Usage |
|---|---|
| `feature/` | Nouvelle fonctionnalité |
| `fix/`, `bugfix/` | Correction |
| `docs/` | Documentation |
| `refactor/`, `test/`, `chore/` | Restructuration, tests, maintenance |

### Messages de commit

[Conventional Commits](https://www.conventionalcommits.org/fr/), en français, résumé à l'impératif (≤ 72 caractères) :

```text
feat(generation): proposer Angular 22 dans le starter API

Pourquoi ce changement (pas comment).

Refs #42
```

Types : `feat`, `fix`, `docs`, `test`, `refactor`, `perf`, `build`, `ci`, `chore`. Portées : `identity`, `catalog`, `generation`, `git-provider`, `shared`, `starter-twig`, `starter-api`, `adr`, `docs`. Détails : [docs/conventions.md](docs/conventions.md).

## Installer le projet en local

Suivez [docs/guides/installation.md](docs/guides/installation.md). En résumé : PHP 8.4 ou 8.5, Composer, Git ; PostgreSQL via Docker, ou SQLite pour aller vite.

## Avant d'ouvrir la PR / MR : obligatoire

```bash
composer lint     # PHP-CS-Fixer, PHPStan niveau 8, Deptrac, lint Twig / YAML / conteneur
composer test     # PHPUnit : unitaires, intégration, fonctionnels, acceptation
```

Les deux doivent passer. `vendor/bin/php-cs-fixer fix` corrige le style automatiquement.

Ajoutez des tests pour tout changement de comportement : un test qui échoue avant votre correctif est la meilleure preuve.

## Règles d'architecture

La plateforme est un **monolithe modulaire hexagonal** ([ADR-0002](docs/adr/0002-architecture-hexagonale-modulaire.md)) :

- modules `Identity`, `Catalog`, `Generation`, `GitProvider`, `Shared` dans `src/` ;
- couches `Domain` → `Application` → `Infrastructure` / `Presentation` : le domaine ne dépend d'aucun framework ;
- un module n'utilise un autre module que par ses ports publics.

**Deptrac** vérifie ces règles (`deptrac.yaml`) : une violation fait échouer la CI.

Tout **choix structurant** (nouvelle dépendance majeure, changement d'architecture, de format de starter, de sécurité) s'accompagne d'un **ADR** dans `docs/adr/` : copiez le plus récent, incrémentez le numéro, statut « Proposé ». Voir [docs/adr/README.md](docs/adr/README.md).

## Ajouter une version ou un starter

- **Une version de Symfony, d'Angular ou de React** : suivez [docs/guides/versions-symfony.md](docs/guides/versions-symfony.md). Générez un projet avec cette version, vérifiez qu'il s'installe et que ses tests, son analyse statique et son build passent, puis ajoutez-la aux `choices` du `starter.yaml`.
- **Un nouveau starter** : ouvrez d'abord une issue. Un starter vit dans `starters/<id>/<version>/` :
  - `starter.yaml` : manifeste (options, technologies, règles d'inclusion de fichiers) ;
  - `template/` : un projet **exécutable** ; les fichiers `.tpl` sont rendus par un Twig sandboxé avec les délimiteurs `[[ ]]`, `[% %]` et `[# #]` ([ADR-0004](docs/adr/0004-format-des-templates-et-rendu.md)) ;
  - un `README.md.tpl` qui reprend toutes les rubriques du modèle de référence `starters/_shared/README_template_projet.md`, sans placeholder.

  `StarterTemplatesTest` et `YamlStarterCatalogTest` génèrent et contrôlent chaque variante.

## Ce que vérifie la CI

Sur chaque PR / MR et sur `develop` / `master` ([.github/workflows/ci.yml](.github/workflows/ci.yml), [.gitlab-ci.yml](.gitlab-ci.yml)) :

| Job | Contenu |
|---|---|
| Qualité | `composer lint` |
| Tests | `composer test` avec PHP 8.4 et 8.5 |
| Audit | `composer audit`, `importmap:audit` (GitHub) |

## Revue et fusion

- Le mainteneur relit chaque PR / MR. Il peut demander des changements ; répondez dans le fil, puis poussez des commits sur la même branche.
- Une PR / MR est fusionnée dans `develop` quand la CI est verte et la revue approuvée. `develop` est fusionnée dans `master` à chaque version publiée (voir [CHANGELOG.md](CHANGELOG.md)).
- Le mainteneur peut fusionner les commits en un seul (« squash »).

## Licence

symInitializer est distribué sous [licence MIT](LICENSE). En contribuant, vous acceptez que votre contribution soit publiée sous cette même licence.
