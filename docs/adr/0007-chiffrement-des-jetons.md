# ADR-0007 — Chiffrement des jetons OAuth au repos

- Statut : Proposé
- Date : 2026-12-17

## Contexte

Les jetons GitHub/GitLab donnent accès au code des utilisateurs. Le cahier des charges initial exige chiffrement au repos, permissions minimales, gestion des expirations et révocation (§6.4, §10).

## Décision

- Port `TokenCipher` (`encrypt(plaintext, context): EncryptedToken`, `decrypt(EncryptedToken, context)`), adaptateur **`SodiumTokenCipher`** : **XChaCha20-Poly1305 (AEAD)** via `sodium_crypto_aead_xchacha20poly1305_ietf_*` (extension `sodium` présente).
- **Données associées** = `userId|providerId|connectionId` : un jeton copié vers une autre ligne ne se déchiffre pas.
- Nonce aléatoire de 24 octets par chiffrement ; stockage `keyId:nonce:ciphertext` (base64).
- **Clé** 256 bits dans le **coffre de secrets Symfony** (`TOKEN_ENCRYPTION_KEYS`, prod), jamais versionnée ; plusieurs clés identifiées par `keyId` pour la **rotation** (déchiffrement avec l'ancienne, rechiffrement avec la courante par une commande dédiée).
- Les jetons déchiffrés ne vivent qu'en mémoire le temps d'un appel ; transmis à git via un `GIT_ASKPASS` éphémère (fichier 0700 dans le workspace, supprimé ensuite), **jamais dans l'URL du remote**, jamais loggés (processeur Monolog de masquage).
- Expiration : refresh automatique avant appel si `expiresAt` dépassé ; échec ⇒ connexion marquée « à reconnecter ».
- Révocation : appel de l'endpoint de révocation du fournisseur puis suppression des jetons ; entrée d'audit.

## Conséquences

- + Une fuite de la base seule n'expose aucun jeton exploitable.
- − Perte de la clé = reconnexion de tous les comptes (acceptable, documentée).

## Alternatives écartées

- `defuse/php-encryption` : dépendance inutile, libsodium est natif.
- Chiffrement au niveau de la BDD (pgcrypto) : la clé transiterait dans les requêtes SQL et les logs.
