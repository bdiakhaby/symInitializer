# Politique de sécurité

## Versions prises en charge

| Version | Correctifs de sécurité |
|---|---|
| 0.1.x (branche `master`) | Oui |
| Versions antérieures | Non |

Seule la dernière version publiée reçoit des correctifs. Les projets **générés** appartiennent à leurs auteurs : mettez à jour leurs dépendances vous-même (`composer update`, `npm update`).

## Signaler une vulnérabilité

**N'ouvrez pas d'issue publique** pour une faille de sécurité.

- **GitHub** : onglet *Security* → *Report a vulnerability* (GitHub Security Advisories, signalement privé).
- **GitLab** : ouvrez une issue en cochant **« This issue is confidential »**.
- **E-mail** : [ibosolution20@gmail.com](mailto:ibosolution20@gmail.com), avec « [sécurité] symInitializer » en objet.

Indiquez si possible :

- la version ou le commit concerné ;
- les étapes pour reproduire ;
- l'impact (fuite de jeton, exécution de commande, accès à un projet d'un autre utilisateur…) ;
- une piste de correctif, si vous en avez une.

## Délais indicatifs

| Étape | Délai |
|---|---|
| Accusé de réception | 5 jours ouvrés |
| Première évaluation | 10 jours ouvrés |
| Correctif | Selon la gravité ; les failles critiques sont traitées en priorité |

Le projet est maintenu bénévolement : ces délais sont des objectifs, pas des engagements. Nous publions un avis de sécurité une fois le correctif disponible, en vous créditant si vous le souhaitez.

## Périmètre

Sont notamment concernés :

- le moteur de génération (rendu des templates, exécution de commandes) ;
- l'authentification ;
- les connexions OAuth GitHub / GitLab et le chiffrement des jetons ;
- l'isolation entre utilisateurs ;
- la publication Git.

Les mesures en place sont décrites dans les ADR 0005 à 0008 ([docs/adr](docs/adr/README.md)).
