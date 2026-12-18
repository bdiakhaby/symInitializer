# Connecter GitHub et GitLab (mode B)

En mode B, symInitializer crée le dépôt distant et y publie `master` et `develop`, puis protège ces deux branches. L'utilisateur relie son compte par **OAuth** : la plateforme ne demande jamais de mot de passe Git. Les jetons sont chiffrés au repos (libsodium, ADR-0007) et révocables depuis « Connexions Git ».

Le mode A (archive locale) ne demande aucune configuration.

## URL de rappel

Déclarez cette URL dans l'application OAuth du fournisseur, en remplaçant l'hôte par celui de votre plateforme :

```text
https://<hôte>/account/git/github/callback
https://<hôte>/account/git/gitlab/callback
```

En local avec `symfony serve` : `https://127.0.0.1:8000/account/git/github/callback`.

## GitHub

1. Sur GitHub, ouvrez **Settings → Developer settings → OAuth Apps → New OAuth App** (ou les paramètres de l'organisation).
2. Renseignez :
   - **Homepage URL** : l'URL de la plateforme ;
   - **Authorization callback URL** : l'URL de rappel GitHub ci-dessus.
3. Copiez le *Client ID*, puis générez un *Client secret*.
4. Dans `.env.local` (ou `secrets:set` en production) :

   ```dotenv
   GITHUB_CLIENT_ID=...
   GITHUB_CLIENT_SECRET=...
   ```

Portées demandées : `repo` (créer le dépôt, pousser `master` et `develop`, protéger les branches) et `read:org` (lister les organisations où créer le dépôt).

## GitLab (gitlab.com ou instance auto-hébergée)

1. Ouvrez **User settings → Applications** (ou **Admin → Applications** pour une instance).
2. Renseignez :
   - **Redirect URI** : l'URL de rappel GitLab ci-dessus ;
   - portées `api` et `read_user` ;
   - **Confidential** coché.
3. Dans `.env.local` :

   ```dotenv
   GITLAB_URL=https://gitlab.com          # ou l'URL de votre instance
   GITLAB_CLIENT_ID=...
   GITLAB_CLIENT_SECRET=...
   ```

Les jetons GitLab expirent ; la plateforme les renouvelle avec le *refresh token*.

## Clé de chiffrement des jetons

```bash
php bin/console symi:security:generate-key
```

Placez la ligne `TOKEN_ENCRYPTION_KEYS=…` dans `.env.local`, ou dans le coffre de secrets en production : `php bin/console secrets:set TOKEN_ENCRYPTION_KEYS`.

**Rotation** : ajoutez la nouvelle clé **en tête** de la liste (`nouvelle:…,ancienne:…`). La première clé chiffre ; les suivantes restent utilisables pour déchiffrer.

## Règles appliquées à la publication

- Seules `master` et `develop` sont poussées (ADR-0008). Les branches de travail restent locales.
- Un dépôt existant qui contient déjà `master` ou `develop` est refusé : rien n'est écrasé.
- Chaque publication est journalisée (historique de la génération et journal d'audit).

## Vérifier sans fournisseur réel

Les tests d'acceptation simulent GitHub et GitLab (`tests/Support`). Ils couvrent la connexion OAuth, la création du dépôt, la publication et les refus : lancez `composer test`.

Une connexion à un vrai compte GitHub ou GitLab **n'a pas été vérifiée** sur le poste de développement, faute d'application OAuth configurée.
