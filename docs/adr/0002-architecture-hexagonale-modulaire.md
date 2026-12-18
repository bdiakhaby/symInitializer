# ADR-0002 — Monolithe modulaire hexagonal par contextes délimités

- Statut : Proposé
- Date : 2026-12-17

## Contexte

Le cahier des charges initial (document interne non publié) exige une architecture hexagonale, SOLID, DDD lorsque pertinent, un moteur de génération et des intégrations Git découplés de l'UI, et des abstractions pour fournisseurs Git, starters, moteur, stockage, authentification et asynchrone.

## Décision

1. **Monolithe modulaire** : un seul déploiement, découpé en modules `Identity`, `Catalog`, `Generation`, `GitProvider` et un noyau `Shared` minimal (`src/<Module>/`).
2. Chaque module a les couches **Domain / Application / Infrastructure / Presentation** (règles détaillées dans `docs/architecture/vue-ensemble.md` §5).
3. **Domain en PHP pur** : aucun attribut Doctrine/Symfony. Le mapping ORM est en **XML** dans `Infrastructure/Persistence/Doctrine/Mapping` (configuré par module dans `config/packages/doctrine.yaml`).
4. **CQRS léger** : cas d'utilisation = commande ou requête + handler, transportés par des bus Messenger (`command.bus` synchrone, `query.bus`, `async` pour la génération). Les handlers peuvent porter `#[AsMessageHandler]` (attribut de métadonnée sans effet sur la logique) ; s'il fallait une Application strictement indépendante, l'enregistrement passerait en YAML.
5. Communication inter-modules uniquement via commandes/requêtes publiques ou événements de domaine.
6. Règles vérifiées par **Deptrac** en CI (ADR-0009) — une violation casse le build.
7. Contrôleurs **fins** : désérialiser/valider (Form ou DTO + Validator), envoyer une commande/requête, rendre une vue. Gestion d'erreurs centralisée : exceptions de domaine traduites en réponses par un `ExceptionListener` de la couche Presentation.

## Conséquences

- + Le moteur (`Generation`) est testable sans HTTP ni fournisseur ; un module peut être extrait en bibliothèque.
- + Ajouter un starter ou un fournisseur = ajouter un adaptateur, sans refonte (§11).
- − Plus de fichiers (mapping XML, DTO, handlers) qu'une application Symfony « classique » : assumé, c'est l'exigence du cahier des charges initial.

## Alternatives écartées

- Couches globales (`src/Domain`, `src/Application`…) : favorise le couplage entre contextes.
- Microservices (plateforme / moteur / connecteurs) : complexité d'exploitation injustifiée en V1 ; le découpage en modules permet de les extraire plus tard.
