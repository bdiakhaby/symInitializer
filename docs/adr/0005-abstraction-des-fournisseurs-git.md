# ADR-0005 — Abstraction des fournisseurs Git

- Statut : Proposé
- Date : 2026-12-17

## Contexte

Le moteur doit être indépendant de GitHub et GitLab et permettre d'autres fournisseurs (§7.1, §11). Fonctions attendues (§6.4) : OAuth, organisations/groupes, dépôts, création, initialisation, publication, vérification des permissions, révocation, protection des branches.

## Décision

Trois ports distincts (ségrégation des interfaces), identifiés par un objet-valeur `ProviderId` (`github`, `gitlab`, …) et résolus par un registre (`GitProviderRegistry`, services taggés) :

| Port | Couche | Méthodes (indicatives) |
|---|---|---|
| `OAuthProvider` | GitProvider\Application\Port | `authorizationUrl(state, pkceChallenge)`, `exchangeCode(code, verifier)`, `refresh(token)`, `revoke(token)`, `fetchAccount(token)` |
| `RepositoryHostingClient` | GitProvider\Application\Port | `listNamespaces()`, `listRepositories(namespace)`, `createRepository(spec)`, `permissionsOn(repo)`, `setDefaultBranch()`, `protectBranches(policy): AppliedProtections`, `capabilities()` |
| `RemotePublisher` | Generation\Application\Port | `publish(workspace, remote, refs = [master, develop]): PublicationResult` — implémenté au-dessus de `GitRepository` (git CLI via Process) |

- **GitHub** : **GitHub App** avec jetons utilisateur (user-to-server) expirants + refresh, permissions fines (Contents RW, Administration RW pour création/protection, Metadata R). Repli **OAuth App** (scope `repo`) si le spike montre une limite bloquante (ex. création de dépôt personnel). → **Spike en phase 2.**
- **GitLab** (gitlab.com et instance auto-hébergée via URL configurable) : application OAuth 2.0 + PKCE, scopes `api` (création de projet, protections) — GitLab n'offre pas plus fin pour la création ; `read_user` pour l'identité.
- Bibliothèque OAuth : `knpuniversity/oauth2-client-bundle` + `league/oauth2-github` / `omines/oauth2-gitlab` (standards, maintenues), enveloppés derrière `OAuthProvider`. Appels API via **Symfony HttpClient** (pas de SDK lourd).
- Le moteur ne manipule que des objets du domaine (`RemoteRepositoryRef`, `NamespaceRef`, `Permission`) ; les DTO JSON des fournisseurs restent dans l'Infrastructure.
- `capabilities()` indique ce que le compte/plan permet (rulesets, push rules, protections) : l'UI affiche **ce qui a réellement été appliqué**.

## Conséquences

- + Ajouter Bitbucket/Gitea = trois adaptateurs + configuration, sans toucher au moteur.
- + Tests de contrat communs à tous les adaptateurs (mêmes scénarios, réponses HTTP simulées).
- − GitHub App demande une configuration côté GitHub (création de l'app, clé privée) : documentée dans le guide d'installation.

## Amendement (réalisation V1, 17/12/2026)

- **Pas de bibliothèque OAuth tierce** : le flux *authorization code* + PKCE (S256) est implémenté directement avec Symfony HttpClient dans `GitHubProvider` et `GitLabProvider` (base commune `HttpProviderClient`). Le flux est court et standard ; cela évite trois dépendances et garde la maîtrise des journaux (aucun jeton loggé).
- **GitHub : OAuth App** (scopes `repo read:org`) retenue pour la V1 : elle permet la création de dépôts personnels et d'organisation sans installation préalable d'une GitHub App. Le passage à une GitHub App reste possible derrière les mêmes ports.
- **GitLab** : scopes `api read_user`, URL d'instance configurable (`GITLAB_URL`, https obligatoire).
- **Non vérifié contre les vrais services** : les adaptateurs sont couverts par des tests de contrat (MockHttpClient) et par un parcours de bout en bout contre une API GitHub simulée avec push git réel vers des dépôts nus locaux. Un essai réel exige des identifiants d'application OAuth (voir `docs/guides/integrations-git.md`).
