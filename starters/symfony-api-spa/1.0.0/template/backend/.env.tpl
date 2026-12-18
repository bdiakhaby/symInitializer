# Valeurs par défaut versionnées (aucun secret réel).
# Surcharges locales : .env.local (non versionné). Production : variables d'environnement
# ou coffre de secrets Symfony (php bin/console secrets:set).

###> symfony/framework-bundle ###
APP_ENV=dev
APP_SECRET=
APP_SHARE_DIR=var/share
###< symfony/framework-bundle ###

###> symfony/routing ###
DEFAULT_URI=http://localhost:8000
###< symfony/routing ###

###> doctrine/doctrine-bundle ###
[% if options.database == 'mysql' %]
# MySQL 8.4 LTS
DATABASE_URL="mysql://app:app@127.0.0.1:3306/app?serverVersion=8.4.0&charset=utf8mb4"
[% else %]
# PostgreSQL 17
DATABASE_URL="postgresql://app:app@127.0.0.1:5432/app?serverVersion=17&charset=utf8"
[% endif %]
###< doctrine/doctrine-bundle ###

###> nelmio/cors-bundle ###
# Origines autorisées à appeler l'API (expression régulière) : le serveur de développement du frontend.
CORS_ALLOW_ORIGIN='^https?://(localhost|127\.0\.0\.1)(:[0-9]+)?$'
###< nelmio/cors-bundle ###

API_TITLE="[[ project.title ]] — API"
