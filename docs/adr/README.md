# Architecture Decision Records

Format : contexte → décision → conséquences → alternatives écartées.
Statuts : `Proposé` (à valider par le porteur du projet), `Accepté`, `Remplacé par NNNN`.

| N° | Titre | Statut |
|---|---|---|
| [0001](0001-stack-de-la-plateforme.md) | Stack de la plateforme : Symfony 8.2 + Twig, PHP ≥ 8.4 | Accepté (8.2 depuis le 2026-12-17) |
| [0002](0002-architecture-hexagonale-modulaire.md) | Monolithe modulaire hexagonal par contextes | Proposé |
| [0003](0003-structure-des-depots.md) | Dépôt plateforme séparé du dépôt des starters | Proposé |
| [0004](0004-format-des-templates-et-rendu.md) | Starters exécutables + manifeste + rendu Twig sandboxé | Proposé |
| [0005](0005-abstraction-des-fournisseurs-git.md) | Abstraction des fournisseurs Git (ports OAuth / hébergement / git) | Proposé |
| [0006](0006-generation-asynchrone-et-isolation.md) | Génération asynchrone via Messenger et isolation | Proposé |
| [0007](0007-chiffrement-des-jetons.md) | Chiffrement des jetons OAuth (AEAD libsodium) | Proposé |
| [0008](0008-regle-de-push-develop-master.md) | Application de la règle de push develop/master | Proposé |
| [0009](0009-strategie-de-tests.md) | Stratégie de tests (PHPUnit, Behat, Deptrac, PHPStan) | Proposé |

Créer un nouvel ADR : copier le plus récent, incrémenter le numéro, ne jamais réécrire un ADR accepté (le remplacer).
