# ADR-0003 — Dépôt de la plateforme séparé du dépôt des starters

- Statut : Proposé
- Date : 2026-12-17

## Contexte

Le cahier des charges initial interdit de mélanger les responsabilités de la plateforme et des starters (§16.4), exige des starters « développés et testés indépendamment » (§14 phase 4), versionnés (« dernière version disponible », « version du starter ») et une génération reproductible (§7.1).

## Décision

- **Dépôt `symInitializer`** (celui-ci) : la plateforme uniquement — code Symfony à la racine, documentation dans `docs/`.
- **Dépôt `symInitializer-starters`** (à créer en phase 4) : un monodépôt des templates, un dossier par starter :
  ```
  starters/
    symfony-twig/        starter.yaml, projet exécutable, CI propre
    symfony-api-spa/     starter.yaml, backend/, frontend-angular/, frontend-react/
  ```
- Versionnement **par starter** avec des tags préfixés : `symfony-twig/v1.0.0`, `symfony-api-spa/v1.0.0` (SemVer). Un tag est **immuable** ; la plateforme enregistre l'empreinte SHA du commit taggé.
- La plateforme lit les starters via le port `TemplateSource` (adaptateur `GitTagTemplateSource` : `git fetch --depth 1` du tag dans un cache local en lecture seule). En développement, un adaptateur `LocalDirectoryTemplateSource` pointe sur un clone local.
- Le catalogue (`Catalog`) est synchronisé par une commande admin qui lit les tags et les manifestes ; l'affichage n'interroge jamais le dépôt distant.

## Conséquences

- + Starters testables par leur propre CI sur toute leur matrice ; cycles de release indépendants.
- + Ajout d'un starter = un dossier + un tag, sans toucher la plateforme.
- − Deux dépôts à maintenir ; besoin d'une URL du dépôt des starters dans la configuration (`STARTERS_REPOSITORY_URL`).

## Points à valider par le porteur du projet

- Hébergement du dépôt des starters (GitHub ou GitLab, public ou privé ; s'il est privé, la plateforme a besoin d'un jeton de lecture dédié, distinct des jetons utilisateurs).
- Option de repli : héberger temporairement `starters/` dans ce dépôt pendant la phase 4, puis l'extraire — **déconseillé** (mélange des responsabilités).

## Amendement (réalisation V1, 17/12/2026)

- **Starters dans ce dépôt** : faute de dépôt distant disponible (aucun remote configuré), les starters vivent pour l'instant dans `starters/<id>/<version>/` (manifeste `starter.yaml` + dossier `template/`), lus par `LocalDirectoryTemplateSource`. L'extraction vers `symInitializer-starters` reste possible sans changer le moteur : il suffira d'un adaptateur `GitTagTemplateSource` derrière le port `TemplateSource`.
- **Modèle de README (cahier des charges initial, §9)** : la référence unique est `starters/_shared/README_template_projet.md`, fourni par le porteur du projet et jamais modifié par la plateforme (déplacé depuis `docs/` le 18/12/2026).
  - **Écart au cahier des charges initial §9, décidé par le porteur du projet le 17/12/2026** : le projet généré ne reçoit plus le modèle vierge ni de copie du modèle. Chaque starter fournit un `README.md.tpl` qui reprend toutes les rubriques du modèle, remplies à la génération : nom, description, versions, base, Docker ou local, commandes réelles, couches, CI, branches. Une information inconnue à la génération est retirée ; on ne laisse pas d'indication à compléter.
  - **Starter API, trois README (demande du porteur du projet du 18/12/2026)** :
    - `README.md` à la racine du monodépôt : vue d'ensemble backend + frontend, entièrement rempli, avec des liens vers les deux autres ;
    - `backend/README.md` et `frontend/README.md` : toutes les rubriques du modèle sont gardées, et seules les informations techniques connues à la génération sont remplies (versions, prérequis, commandes, structure, variables, endpoints, CI) ;
    - les rubriques fonctionnelles (présentation, fonctionnalités, flux, dépannage, équipe, licence…) gardent leur titre avec un corps vide, que le développeur remplit selon ses fonctionnalités : ni texte d'exemple ni placeholder.
  - **Dépôts séparés** : chaque dépôt reçoit son README de partie, avec une ligne « Projet associé » qui désigne l'autre dépôt. Il n'y a pas de README racine, faute de racine commune : la vue d'ensemble se lit dans les deux README de partie.
  - **Garde-fous** :
    - à l'étape « Vérification de la cohérence », `ReadmeConformity` contrôle chaque `README.md` rendu du projet ; il bloque la génération s'il manque une rubrique ou s'il reste une indication à compléter (`\[…\]`, `[COMMANDE]`, `{{ }}`, une balise entre chevrons, `AAAA-MM-JJ`…) ;
    - `YamlStarterCatalogTest` contrôle les rubriques des gabarits ;
    - `StarterTemplatesTest` contrôle chaque variante générée.
