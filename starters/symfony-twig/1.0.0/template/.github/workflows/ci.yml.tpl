# CI/CD GitHub Actions — générée par symInitializer (starter [[ starter.id ]] [[ starter.version ]]).
name: CI

on:
  push:
    branches: [develop, master]
  pull_request:
  workflow_dispatch:

concurrency:
  group: ci-${{ github.ref }}
  cancel-in-progress: true

permissions:
  contents: read

env:
  PHP_VERSION: "[[ options.php_version ]]"

jobs:
  validate:
    name: Validation et installation
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: ${{ env.PHP_VERSION }}
          extensions: intl, [[ options.database == 'mysql' ? 'pdo_mysql' : 'pdo_pgsql' ]]
          coverage: none
      - name: Validation de composer.json
        run: composer validate --no-check-publish
      - name: Installation des dépendances
        run: composer install --prefer-dist --no-progress --no-interaction
      - name: Validation de la configuration
        run: |
          php bin/console lint:container
          php bin/console lint:yaml config --parse-tags
          php bin/console lint:twig templates
          php bin/console doctrine:mapping:info
[% if options.quality == 'full' %]

  quality:
    name: Analyse statique et formatage
    needs: validate
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: ${{ env.PHP_VERSION }}
          extensions: intl, [[ options.database == 'mysql' ? 'pdo_mysql' : 'pdo_pgsql' ]]
          coverage: none
      - run: composer install --prefer-dist --no-progress --no-interaction
      - name: Formatage (PHP-CS-Fixer)
        run: vendor/bin/php-cs-fixer check --diff
      - name: Analyse statique (PHPStan)
        run: |
          php bin/console cache:warmup --env=dev
          vendor/bin/phpstan analyse --memory-limit=512M --no-progress
[% endif %]

  tests:
    name: Tests (unitaires, intégration, fonctionnels)
    needs: validate
    runs-on: ubuntu-latest
    services:
      database:
[% if options.database == 'mysql' %]
        image: mysql:8.4
        env:
          MYSQL_ROOT_PASSWORD: root
          MYSQL_DATABASE: app
        ports: ["3306:3306"]
        options: >-
          --health-cmd "mysqladmin ping -h 127.0.0.1 -uroot -proot"
          --health-interval 10s --health-timeout 5s --health-retries 10
    env:
      DATABASE_URL: mysql://root:root@127.0.0.1:3306/app?serverVersion=8.4.0&charset=utf8mb4
[% else %]
        image: postgres:17-alpine
        env:
          POSTGRES_DB: app
          POSTGRES_USER: app
          POSTGRES_PASSWORD: app
        ports: ["5432:5432"]
        options: >-
          --health-cmd "pg_isready -U app -d app"
          --health-interval 10s --health-timeout 5s --health-retries 10
    env:
      DATABASE_URL: postgresql://app:app@127.0.0.1:5432/app?serverVersion=17&charset=utf8
[% endif %]
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: ${{ env.PHP_VERSION }}
          extensions: intl, [[ options.database == 'mysql' ? 'pdo_mysql' : 'pdo_pgsql' ]]
          coverage: none
      - run: composer install --prefer-dist --no-progress --no-interaction
      - name: Tests unitaires
        run: php bin/phpunit --testsuite unit
      - name: Tests d'intégration
        run: php bin/phpunit --testsuite integration
      - name: Tests fonctionnels
        run: php bin/phpunit --testsuite functional
      - name: Schéma Doctrine synchronisé avec les migrations
        run: php bin/console doctrine:schema:validate --env=test

  security:
    name: Sécurité des dépendances
    needs: validate
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: ${{ env.PHP_VERSION }}
          coverage: none
      - run: composer install --prefer-dist --no-progress --no-interaction --no-scripts
      - run: composer audit
[% if options.containerization == 'docker' %]

  image:
    name: Construction et publication de l'image Docker
    needs: [tests, security]
    runs-on: ubuntu-latest
    permissions:
      contents: read
      packages: write
    steps:
      - uses: actions/checkout@v4
      - uses: docker/setup-buildx-action@v3
      - name: Connexion au registre GitHub (publication sur develop et master uniquement)
        if: github.event_name == 'push'
        uses: docker/login-action@v3
        with:
          registry: ghcr.io
          username: ${{ github.actor }}
          password: ${{ secrets.GITHUB_TOKEN }}
      - uses: docker/build-push-action@v6
        with:
          context: .
          target: prod
          push: ${{ github.event_name == 'push' }}
          tags: ghcr.io/${{ github.repository }}:${{ github.ref_name }}
[% endif %]

  deploy:
    name: Déploiement
    needs: [tests, security]
    if: github.event_name == 'push' && github.ref == 'refs/heads/master' && vars.DEPLOY_WEBHOOK_URL != ''
    runs-on: ubuntu-latest
    environment: production
    steps:
      - name: Déclenchement du déploiement (webhook de l'environnement)
        env:
          DEPLOY_TOKEN: ${{ secrets.DEPLOY_TOKEN }}
          DEPLOY_WEBHOOK_URL: ${{ vars.DEPLOY_WEBHOOK_URL }}
        run: |
          curl --fail --silent --show-error -X POST -H "Authorization: Bearer ${DEPLOY_TOKEN}" "${DEPLOY_WEBHOOK_URL}?ref=${GITHUB_SHA}"
