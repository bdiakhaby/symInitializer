# ADR-0004 — Starters exécutables + manifeste + rendu Twig sandboxé

- Statut : Proposé
- Date : 2026-12-17

## Contexte

Un starter doit être à la fois **un projet réellement exécutable et testable** (phase 4) et **paramétrable** (nom, vendor, BDD, Docker, frontend, CI). Le starter 1 contient lui-même des templates Twig (`*.html.twig`) qu'un moteur de rendu Twig classique interpréterait à tort. La génération doit être reproductible.

## Décision

1. **Le starter est un projet qui fonctionne tel quel** avec des valeurs par défaut (ex. `App`, PostgreSQL, Docker), et ses tests passent dans sa CI.
2. Un **manifeste `starter.yaml`** (validé par un JSON Schema publié par la plateforme) décrit :
   - les métadonnées (nom, description, architecture, technologies, fonctionnalités) affichées sur les cartes ;
   - les **options** (type, valeurs autorisées, défaut, dépendances entre options) et la **matrice de compatibilité** (PHP × Symfony × frontend) ;
   - les **variables** dérivées (ex. `namespace` à partir du vendor) ;
   - les règles **`include`/`exclude`** de fichiers par condition (ex. exclure `docker/` si `container = none`) ;
   - les **variantes** à superposer (ex. `variants/database/mysql/` écrase les fichiers PostgreSQL) ;
   - les fichiers obligatoires à contrôler (`README.md`, CI…).
3. **Deux mécanismes de substitution seulement** :
   - fichiers suffixés **`.tpl`** (ex. `composer.json.tpl`, `compose.yaml.tpl`, `.gitlab-ci.yml.tpl`) rendus par **Twig en mode `SandboxedEnvironment`** avec des **délimiteurs dédiés** `[[ … ]]` et `[% … %]` (lexer personnalisé) ; liste blanche stricte de balises (`if`, `for`), filtres (`lower`, `upper`, `replace`, `json_encode`) et aucune fonction/méthode ; le suffixe `.tpl` est retiré ;
   - **noms de fichiers/dossiers** contenant `__var__` (ex. `src/__namespace__/`), remplacés après validation de la valeur.
   Tous les autres fichiers (dont les `*.html.twig` du starter) sont **copiés octet pour octet**.
4. **Valeurs validées avant rendu** : chaque variable a une expression régulière (ex. vendor `^[a-z][a-z0-9-]{1,38}$`, namespace PHP `^[A-Z][A-Za-z0-9]*$`) ; aucune entrée brute n'atteint un chemin ou une commande.
5. **Reproductibilité** : parcours des fichiers trié, fins de ligne et permissions conservées, aucune date ni valeur aléatoire injectée par le moteur, lockfiles versionnés dans les starters. Le résultat est identifié par une **empreinte** (SHA-256 des chemins + contenus triés) et par le hash d'arbre Git ; les commits initiaux utilisent l'auteur « symInitializer » et la date de la version du starter. Test AC-18 : deux générations identiques ⇒ empreintes égales.

## Conséquences

- + Les starters restent lisibles et exécutables ; aucun conflit avec la syntaxe Twig du starter 1.
- + Surface d'attaque réduite (sandbox, pas de logique arbitraire dans les templates, pas de hooks exécutables).
- − Les fichiers `.tpl` ne sont pas exécutables tels quels dans le dépôt des starters : la CI des starters **génère** d'abord chaque combinaison via le moteur (CLI `bin/console symi:generate`) puis teste le résultat — ce qui teste aussi le moteur.

## Alternatives écartées

- Copier + `str_replace` de jetons partout : pas de conditions (compose, CI), risque de remplacements involontaires.
- Cookiecutter/Copier (Python) : dépendance d'exécution supplémentaire et syntaxe Jinja en conflit avec Twig.
- Hooks de post-génération exécutés (`composer install`, scripts) : surface d'injection, non reproductible (cahier des charges initial, §10).
