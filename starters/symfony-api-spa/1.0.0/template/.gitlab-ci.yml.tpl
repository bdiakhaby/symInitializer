# CI/CD GitLab — générée par symInitializer (starter [[ starter.id ]] [[ starter.version ]]).
stages: [validate, quality, test, security, build, deploy]

workflow:
  rules:
    - if: $CI_PIPELINE_SOURCE == "merge_request_event"
    - if: $CI_COMMIT_BRANCH == "develop" || $CI_COMMIT_BRANCH == "master"
    - if: $CI_PIPELINE_SOURCE == "web"

default:
  image: php:[[ options.php_version ]]-cli
  cache:
    key:
      files: [backend/composer.json]
    paths: [backend/vendor/]
  before_script:
    - cd backend
    - apt-get update -qq && apt-get install -y -qq git unzip libicu-dev [[ options.database == 'mysql' ? '' : 'libpq-dev' ]] > /dev/null
    - docker-php-ext-install -j"$(nproc)" intl [[ options.database == 'mysql' ? 'pdo_mysql' : 'pdo_pgsql' ]] > /dev/null
    - curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer --quiet
    - composer install --prefer-dist --no-progress --no-interaction

validate:
  stage: validate
  script:
    - composer validate --no-check-publish
    - php bin/console lint:container
    - php bin/console lint:yaml config --parse-tags
    - php bin/console doctrine:mapping:info
[% if options.quality == 'full' %]

quality:
  stage: quality
  script:
    - vendor/bin/php-cs-fixer check --diff
    - php bin/console cache:warmup --env=dev
    - vendor/bin/phpstan analyse --memory-limit=512M --no-progress
[% endif %]

tests:
  stage: test
  services:
[% if options.database == 'mysql' %]
    - name: mysql:8.4
      alias: database
  variables:
    MYSQL_ROOT_PASSWORD: root
    MYSQL_DATABASE: app
    DATABASE_URL: mysql://root:root@database:3306/app?serverVersion=8.4.0&charset=utf8mb4
[% else %]
    - name: postgres:17-alpine
      alias: database
  variables:
    POSTGRES_DB: app
    POSTGRES_USER: app
    POSTGRES_PASSWORD: app
    DATABASE_URL: postgresql://app:app@database:5432/app?serverVersion=17&charset=utf8
[% endif %]
  script:
    - php bin/phpunit --testsuite unit
    - php bin/phpunit --testsuite integration
    - php bin/phpunit --testsuite functional --log-junit report.xml
    - php bin/console doctrine:schema:validate --env=test
  artifacts:
    when: always
    reports:
      junit: backend/report.xml

dependencies-audit:
  stage: security
  script:
    - composer audit
[% if options.containerization == 'docker' %]

image:
  stage: build
  image: docker:27
  services: [docker:27-dind]
  cache: []
  before_script:
    - echo "$CI_REGISTRY_PASSWORD" | docker login -u "$CI_REGISTRY_USER" --password-stdin "$CI_REGISTRY"
  script:
    - docker build --target prod -t "$CI_REGISTRY_IMAGE/backend:$CI_COMMIT_REF_SLUG" backend
    - docker push "$CI_REGISTRY_IMAGE/backend:$CI_COMMIT_REF_SLUG"
  rules:
    - if: $CI_COMMIT_BRANCH == "develop" || $CI_COMMIT_BRANCH == "master"
[% endif %]

deploy:
  stage: deploy
  image: curlimages/curl:8.11.1
  cache: []
  before_script: []
  environment: production
  script:
    - 'curl --fail --silent --show-error -X POST -H "Authorization: Bearer $DEPLOY_TOKEN" "$DEPLOY_WEBHOOK_URL?ref=$CI_COMMIT_SHA"'
  rules:
    - if: $CI_COMMIT_BRANCH == "master" && $DEPLOY_WEBHOOK_URL
      when: manual

frontend:
  stage: test
  image: node:24
  cache:
    key:
      files: [frontend/package.json]
    paths: [frontend/node_modules/]
  before_script: []
  script:
    - cd frontend
    - (if [ -f package-lock.json ]; then npm ci; else npm install; fi)
[% if options.quality == 'full' %]
    - npm run lint && npm run format:check
[% endif %]
    - npm test
    - npm run build
    - npx playwright install --with-deps chromium
    - npm run e2e
    - npm audit --omit=dev --audit-level=high
