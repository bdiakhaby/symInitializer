# ADR-0006 — Génération asynchrone via Messenger et isolation

- Statut : Proposé
- Date : 2026-12-17

## Contexte

Une génération (récupération du template, rendu, git, appels API, push) dure de quelques secondes à plusieurs minutes et touche le système de fichiers et des commandes. Le cahier des charges initial exige le suivi d'état, l'isolation des processus, la protection contre les injections de commandes et le path traversal, et la limitation des ressources (§10).

## Décision

**Asynchrone**
- Le contrôleur persiste `Generation(pending)` puis dispatch `RunGeneration(generationId)` sur le transport **`generation`** (Messenger, **transport Doctrine/PostgreSQL** en V1 — pas d'infrastructure supplémentaire ; Redis/RabbitMQ possible plus tard sans changer le code).
- Worker dédié : `messenger:consume generation --time-limit=3600 --memory-limit=256M`, supervisé (systemd/Docker). Retries : 0 automatique sur les étapes non idempotentes ; reprise manuelle par l'utilisateur depuis l'étape en échec.
- Suivi : rafraîchissement d'un Turbo Frame toutes les 2 s en V1 (Mercure plus tard).

**Isolation et sécurité**
- Un **workspace par génération** : `var/generation/<uuid>/`, créé en 0700, supprimé après archivage ou après 24 h (commande de purge planifiée).
- Toute commande passe par **`Symfony\Component\Process\Process` avec un tableau d'arguments** (jamais `fromShellCommandline`), binaire en liste blanche (`git` uniquement en V1), `cwd` forcé dans le workspace, environnement minimal (`GIT_TERMINAL_PROMPT=0`, `GIT_CONFIG_NOSYSTEM=1`, `HOME` du workspace), **timeout** par étape.
- Chemins : résolution canonique et vérification d'appartenance au workspace, refus des `..`, chemins absolus et liens symboliques sortants dans les templates.
- Limites : taille max du template et de la sortie, nombre de fichiers, une génération active par utilisateur, quota journalier, délai global.
- Aucun code du template ni de l'utilisateur n'est exécuté pendant la génération (ADR-0004).
- Évolution prévue : exécuter le worker (ou les contrôles avancés) dans un conteneur éphémère sans réseau, CPU/mémoire limités.

## Conséquences

- + L'UI reste réactive ; les erreurs réseau des fournisseurs sont isolées et rejouables.
- − Il faut un processus worker en plus du web (documenté, inclus dans `compose.yaml` en phase 3).
