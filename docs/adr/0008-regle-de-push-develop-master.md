# ADR-0008 — Application de la règle de push `develop` / `master`

- Statut : Proposé
- Date : 2026-12-17

## Contexte

En mode B, seules `develop` et `master` peuvent être publiées ; `feature/*`, `fix/*`, `hotfix/*`, `bugfix/*` et toute autre branche restent locales (§7.2, AC-12 à AC-15). La création de branches locales reste libre. Aucun commit ne doit être écrasé ou supprimé silencieusement.

## Décision : défense en profondeur sur trois niveaux

**1. Publication par la plateforme** (`RemotePublisher`)
- Push explicite et unique : `git push origin refs/heads/master:refs/heads/master refs/heads/develop:refs/heads/develop` ; jamais `--all`, `--mirror`, `--force` ni `--force-with-lease`.
- La politique est un objet du domaine **`BranchPublicationPolicy`** (liste blanche `develop`, `master`) testée unitairement et utilisée avant tout push.
- Rejet non-fast-forward ⇒ échec explicite « conflit » avec reprise, jamais d'écrasement.

**2. Dans le projet généré** (poste du développeur)
- Configuration Git locale posée à l'initialisation :
  - `remote.origin.push = refs/heads/develop:refs/heads/develop` et `refs/heads/master:refs/heads/master` → un `git push` sans argument ne propose que ces deux branches ;
  - `push.default = nothing` (aucune branche poussée implicitement) ;
  - `core.hooksPath = .githooks`.
- Hook versionné **`.githooks/pre-push`** (POSIX `sh`, sans dépendance) : pour chaque ref reçue sur stdin, refuse toute ref distante autre que `refs/heads/develop|master`, refuse les suppressions de ref distante, refuse les non-fast-forward ; message explicite ; journalise ACCEPTÉ/REFUSÉ dans `.git/symi/sync.log`.
- La config locale n'étant pas versionnée, le starter fournit `bin/git-setup` appelé par `composer install` (`post-install-cmd`) et documenté (README, mode sans Docker) pour réappliquer `core.hooksPath` et les refspecs après un clone.
- Script `bin/sync` (optionnel) : vérifie l'état du dépôt (arbre propre, branche courante, fetch, divergence) puis pousse `develop`/`master` ; gère les erreurs réseau avec message de reprise.

**3. Côté serveur** (lorsque le plan/les permissions le permettent, cf. `capabilities()`)
- GitHub : **ruleset** « Restrict creations » sur toutes les branches sauf `develop`/`master`, protection de `master` et `develop` (pas de force-push, pas de suppression, PR obligatoire vers `master`).
- GitLab : **push rule** `branch_name_regex = ^(develop|master)$` (Premium), branches protégées `master`/`develop` (force-push interdit).
- L'UI et le résultat de génération indiquent précisément ce qui a été appliqué.

**Mode A** : aucun remote configuré ; le hook est installé et refuse tout push tant que le développeur n'a pas explicitement activé le mode B (`bin/git-setup --remote <url>`).

## Limites assumées et documentées

- Un hook client est contournable (`git push --no-verify`, suppression du hook). Seule la règle serveur (niveau 3) est infaillible ; elle dépend du plan du fournisseur. La V1 ne prétend donc pas à une garantie absolue sans niveau 3 et l'affiche.
- La CI n'est pas un mécanisme de blocage (elle s'exécute après le push).

## Tests

- Unitaires : `BranchPublicationPolicy`.
- Intégration : dépôt nu local comme remote ; scénarios AC-12 (commit feature, `git push` ⇒ rien n'est envoyé), AC-13/14 (develop/master acceptés), AC-15 (`git push origin feature/x` refusé), suppression et force-push refusés.

## Amendement (réalisation V1, 17/12/2026)

- **Mode A** : le dépôt livré contient le même hook `pre-push` (`core.hooksPath=.githooks`) et aucun remote ; la règle s'applique dès que le développeur ajoute son remote via `bin/git-setup`.
- **Tags** : les tags `v*` (releases) sont autorisés à la publication par le hook ; toute autre référence est refusée (ambiguïté A21).
- Le hook refuse aussi la suppression de `master`/`develop` et toute réécriture d'historique (non fast-forward). Ces scénarios sont vérifiés par `tests/Integration/Generation/ProcessGitRepositoryTest`.
- Les dépôts distants `file://` ne sont acceptés que si `SYMI_GIT_ALLOW_FILE_REMOTES=1` (environnement de test uniquement).
