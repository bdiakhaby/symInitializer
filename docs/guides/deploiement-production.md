# Déployer symInitializer sur un serveur en ligne

> **Ce guide concerne le déploiement de la plateforme symInitializer sur un serveur.**
> Pour l'installer sur votre poste, voir [installation.md](installation.md). Pour déployer un **projet généré**, voir le README de ce projet.

Exemple de référence : un serveur **Ubuntu 24.04 LTS** avec Nginx, PHP-FPM, PostgreSQL 16 et le worker Messenger lancé par systemd. Le domaine utilisé ici, `syminitializer.example.com`, est à remplacer par le vôtre.

## Ce qui a été vérifié, et ce qui ne l'a pas été

| Étape | Vérifiée ? |
|---|---|
| `composer install --no-dev --optimize-autoloader`, `composer dump-env prod`, migrations, `asset-map:compile`, `cache:clear` / `cache:warmup` | **Oui**, en `APP_ENV=prod` sur une copie propre du dépôt (macOS, PHP 8.5, SQLite) |
| Démarrage en prod : `/health` répond `{"status":"ok"}`, accueil, catalogue et connexion en 200, CSS versionnée servie | **Oui** (serveur PHP intégré) |
| Worker `messenger:consume generation --time-limit --memory-limit` | **Oui** : il démarre, consomme et s'arrête proprement |
| Génération d'un projet en prod (`symi:generate symfony-twig`) | **Oui** |
| Nginx, PHP-FPM, systemd, Let's Encrypt, PostgreSQL sur un vrai serveur Ubuntu | **Non** : ces configurations sont des modèles standard, à relire et à adapter |
| Callbacks OAuth GitHub / GitLab sur un vrai domaine | **Non** : à tester après le déploiement |

Il n'y a pas d'image Docker de production dans le dépôt : `compose.yaml` ne fournit que la base PostgreSQL pour le développement. Ce guide décrit donc un déploiement classique sur serveur.

## 1. Prérequis du serveur

| Élément | Version | Remarque |
|---|---|---|
| PHP-FPM et PHP CLI | 8.4 ou 8.5 | Le CLI sert au worker et à la vérification `php -l` des projets générés |
| Extensions PHP | `ctype`, `iconv`, `intl`, `mbstring`, `xml`, `pdo_pgsql`, `sodium`, `zip`, `opcache` | `sodium` chiffre les jetons OAuth ; `zip` produit les archives |
| Composer | 2.x | |
| Git | 2.30 ou plus | Initialise les dépôts générés |
| PostgreSQL | 16 | Base de la plateforme et file Messenger |
| Nginx (ou Caddy) | récent | HTTPS avec Let's Encrypt |
| Node.js | **non requis** | La plateforme n'a pas de build front (AssetMapper) |

```bash
sudo apt update
sudo apt install -y nginx postgresql git unzip \
  php8.4-fpm php8.4-cli php8.4-intl php8.4-mbstring php8.4-xml php8.4-pgsql php8.4-zip php8.4-opcache
# sodium, ctype et iconv sont inclus dans les paquets PHP d'Ubuntu
```

Si PHP 8.4 n'est pas dans les dépôts de votre distribution, utilisez le dépôt `ppa:ondrej/php`. Installez Composer depuis [getcomposer.org](https://getcomposer.org/download/).

Contrôle :

```bash
php -v && php -m | grep -E 'intl|pdo_pgsql|sodium|zip'
```

## 2. Utilisateur et dossier

```bash
sudo adduser --system --group --home /var/www/syminitializer syminit
sudo -u syminit git clone https://github.com/bdiakhaby/symInitializer.git /var/www/syminitializer/app
# ou : https://gitlab.com/diakhaby/syminitializer.git
cd /var/www/syminitializer/app
sudo -u syminit git checkout master
```

Faites tourner PHP-FPM et le worker sous cet utilisateur. Le pool PHP-FPM correspondant est décrit à l'étape 7.

## 3. Base PostgreSQL

```bash
sudo -u postgres createuser --pwprompt syminit
sudo -u postgres createdb --owner=syminit syminitializer
```

## 4. Configuration de production

Créez `.env.prod.local`. Ce fichier n'est jamais versionné : réservez sa lecture à l'utilisateur `syminit` (`chmod 600`).

```dotenv
APP_ENV=prod
APP_DEBUG=0
APP_SECRET=<32 caractères aléatoires : php -r 'echo bin2hex(random_bytes(16));'>
DEFAULT_URI=https://syminitializer.example.com
DATABASE_URL="postgresql://syminit:<mot-de-passe>@127.0.0.1:5432/syminitializer?serverVersion=16&charset=utf8"
MESSENGER_TRANSPORT_DSN=doctrine://default?auto_setup=0
TOKEN_ENCRYPTION_KEYS=<sortie de : php bin/console symi:security:generate-key>
SYMI_WORKSPACE_DIR=/var/lib/syminitializer/generation
# PHP_CLI_BINARY=/usr/bin/php8.4     # si la détection automatique du PHP CLI échoue sous PHP-FPM
# Mode B (facultatif) : applications OAuth
GITHUB_CLIENT_ID=
GITHUB_CLIENT_SECRET=
GITLAB_URL=https://gitlab.com
GITLAB_CLIENT_ID=
GITLAB_CLIENT_SECRET=
```

**À propos de la clé de chiffrement** :

- générez-la une seule fois et gardez-en une copie hors du serveur ;
- si elle est perdue, les connexions Git enregistrées sont à refaire ;
- pour la rotation, ajoutez une nouvelle clé en tête : `TOKEN_ENCRYPTION_KEYS="k2:…,k1:…"` (voir l'ADR-0007).

Vous pouvez aussi utiliser le coffre de secrets Symfony, par exemple `php bin/console secrets:set TOKEN_ENCRYPTION_KEYS --env=prod`. Dans ce cas, ne versionnez jamais la clé de déchiffrement `config/secrets/prod/prod.decrypt.private.php`.

## 5. Installation de l'application

```bash
cd /var/www/syminitializer/app
sudo -u syminit APP_ENV=prod composer install --no-dev --optimize-autoloader --no-interaction
sudo -u syminit composer dump-env prod                 # compile la configuration dans .env.local.php
sudo -u syminit php bin/console doctrine:migrations:migrate -n
sudo -u syminit php bin/console asset-map:compile       # CSS, JS et polices versionnés dans public/assets
sudo -u syminit php bin/console cache:clear
sudo -u syminit php bin/console symi:user:create admin@votre-domaine.fr --admin
```

## 6. Droits et espace de génération

```bash
sudo mkdir -p /var/lib/syminitializer/generation
sudo chown -R syminit:syminit /var/lib/syminitializer var/
sudo chmod 750 /var/lib/syminitializer/generation
```

L'espace de génération est isolé par génération, et les chemins sont validés (ADR-0006). Des quotas par utilisateur s'appliquent à la mise en file. Placez cet espace sur un disque qui a de la marge, et purgez-le régulièrement (étape 10).

## 7. PHP-FPM et Nginx

Pool PHP-FPM dédié, dans `/etc/php/8.4/fpm/pool.d/syminitializer.conf` :

```ini
[syminitializer]
user = syminit
group = syminit
listen = /run/php/syminitializer.sock
listen.owner = www-data
listen.group = www-data
pm = dynamic
pm.max_children = 10
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 4
```

Vhost Nginx, dans `/etc/nginx/sites-available/syminitializer` :

```nginx
server {
    server_name syminitializer.example.com;
    root /var/www/syminitializer/app/public;

    location / {
        try_files $uri /index.php$is_args$args;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/syminitializer.sock;
        fastcgi_split_path_info ^(.+\.php)(/.*)$;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        internal;
    }

    location ~ \.php$ { return 404; }

    location /assets/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    client_max_body_size 2m;
}
```

```bash
sudo ln -s /etc/nginx/sites-available/syminitializer /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx php8.4-fpm
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d syminitializer.example.com      # HTTPS Let's Encrypt et renouvellement automatique
```

**Avec Caddy**, le HTTPS est automatique :

```caddy
syminitializer.example.com {
    root * /var/www/syminitializer/app/public
    php_fastcgi unix//run/php/syminitializer.sock
    file_server
}
```

**Proxy et hôtes de confiance** : avec Nginx et PHP-FPM sur le même serveur, il n'y a rien à faire. Si un répartiteur de charge ou un CDN se place devant, déclarez-le dans `config/packages/framework.yaml` :

```yaml
framework:
    trusted_proxies: '%env(TRUSTED_PROXIES)%'
    trusted_headers: ['x-forwarded-for', 'x-forwarded-proto', 'x-forwarded-host']
    trusted_hosts: ['^syminitializer\.example\.com$']
```

Définissez alors `TRUSTED_PROXIES` dans `.env.prod.local`.

## 8. Worker de génération (systemd)

Les générations sont asynchrones : sans worker, elles restent « en attente ». Créez `/etc/systemd/system/syminitializer-worker.service` :

```ini
[Unit]
Description=symInitializer : worker de génération
After=network.target postgresql.service

[Service]
User=syminit
Group=syminit
WorkingDirectory=/var/www/syminitializer/app
ExecStart=/usr/bin/php bin/console messenger:consume generation --time-limit=3600 --memory-limit=256M --no-interaction
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now syminitializer-worker
journalctl -u syminitializer-worker -f      # journaux du worker
```

Pour traiter plusieurs générations en parallèle, utilisez un service gabarit `syminitializer-worker@.service` et lancez par exemple `@1` et `@2`.

## 9. Connexions GitHub et GitLab (mode B, facultatif)

Déclarez les URL de rappel avec **votre vrai domaine** :

- GitHub : `https://syminitializer.example.com/account/git/github/callback` ;
- GitLab : `https://syminitializer.example.com/account/git/gitlab/callback`.

Le détail des applications OAuth et des scopes minimaux se trouve dans [integrations-git.md](integrations-git.md). Après avoir modifié les identifiants, relancez `composer dump-env prod` et `cache:clear`.

## 10. Exploitation

**Sauvegardes** de la base, une fois par nuit, avec une rétention à adapter :

```bash
sudo -u postgres pg_dump -Fc syminitializer > /var/backups/syminitializer-$(date +%F).dump
```

Sauvegardez aussi `.env.prod.local` (ou la clé du coffre de secrets), dans un endroit sûr et séparé.

**Purge** des espaces de génération, par une tâche cron de l'utilisateur `syminit` :

```cron
0 3 * * * cd /var/www/syminitializer/app && php bin/console symi:workspace:purge --older-than="7 days" --no-interaction
```

**Supervision** : `GET /health` répond `{"status":"ok"}`.

## 11. Mettre à jour

```bash
cd /var/www/syminitializer/app
sudo -u syminit git pull --ff-only
sudo -u syminit APP_ENV=prod composer install --no-dev --optimize-autoloader --no-interaction
sudo -u syminit composer dump-env prod
sudo -u syminit php bin/console doctrine:migrations:migrate -n
sudo -u syminit php bin/console asset-map:compile
sudo -u syminit php bin/console cache:clear
sudo -u syminit php bin/console messenger:stop-workers   # systemd relance le worker avec le nouveau code
sudo systemctl reload php8.4-fpm
```

## 12. Checklist sécurité

- [ ] HTTPS actif, et HTTP redirigé vers HTTPS (Certbot le configure).
- [ ] `APP_ENV=prod` et `APP_DEBUG=0` : `php bin/console about` affiche `prod` et `Debug false`.
- [ ] `.env.prod.local` et `.env.local.php` lisibles seulement par `syminit` ; aucun secret dans Git.
- [ ] `TOKEN_ENCRYPTION_KEYS` sauvegardée hors du serveur.
- [ ] PostgreSQL n'écoute qu'en local (`listen_addresses = 'localhost'`).
- [ ] Le pare-feu n'ouvre que les ports 22, 80 et 443 (`ufw allow 'Nginx Full'`).
- [ ] Le worker et PHP-FPM tournent sous `syminit`, pas sous root.
- [ ] Les applications OAuth utilisent les scopes minimaux, et les callbacks pointent sur le bon domaine.
- [ ] Les sauvegardes sont testées : restauration avec `pg_restore` sur une base de test.

## 13. Dépannage

| Symptôme | Cause probable | Solution |
|---|---|---|
| Générations bloquées « en attente » | Le worker est arrêté | `systemctl status syminitializer-worker`, puis `journalctl -u syminitializer-worker` |
| « TOKEN_ENCRYPTION_KEYS est vide » | Clé absente de la configuration compilée | La renseigner, puis `composer dump-env prod` et `cache:clear` |
| « PHP invalide (Usage: php-fpm …) » dans un rapport de génération | La vérification `php -l` a appelé PHP-FPM au lieu du CLI | Définir `PHP_CLI_BINARY=/usr/bin/php8.4` |
| Page sans style (CSS 404) | Assets non compilés | `php bin/console asset-map:compile` |
| Erreur 500 juste après une mise à jour | Cache ou migrations en retard | `doctrine:migrations:migrate -n`, puis `cache:clear` ; lire `var/log/prod.log` |
| Retour OAuth en erreur | URL de rappel ou domaine différent | Vérifier `DEFAULT_URI` et l'URL déclarée chez GitHub ou GitLab |
