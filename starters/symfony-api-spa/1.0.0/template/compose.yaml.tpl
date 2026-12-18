# Monodépôt, mode Docker : php (FPM), web (nginx, API sur http://localhost:8080),
# frontend (build servi par nginx sur http://localhost:8081, /api relayé vers web), database ([[ options.database == 'mysql' ? 'MySQL 8.4' : 'PostgreSQL 17' ]]).
# Démarrage : docker compose up -d --build --wait
# En développement, préférez « make front » (serveur de développement avec rechargement à chaud).
name: [[ project.name ]]

services:
  php:
    build:
      context: ./backend
      target: dev
    volumes:
      - ./backend:/srv/app:rw
    environment:
      APP_ENV: ${APP_ENV:-dev}
[% if options.database == 'mysql' %]
      DATABASE_URL: mysql://app:${DATABASE_PASSWORD:-app}@database:3306/app?serverVersion=8.4.0&charset=utf8mb4
[% else %]
      DATABASE_URL: postgresql://app:${DATABASE_PASSWORD:-app}@database:5432/app?serverVersion=17&charset=utf8
[% endif %]
      DEFAULT_URI: http://localhost:8080
    depends_on:
      database:
        condition: service_healthy
    healthcheck:
      test: ["CMD-SHELL", "php-fpm -t || exit 1"]
      interval: 30s
      timeout: 5s
      retries: 3

  web:
    image: nginx:1.27-alpine
    ports:
      - "${HTTP_PORT:-8080}:80"
    volumes:
      - ./backend/public:/srv/app/public:ro
      - ./backend/docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro
    depends_on:
      php:
        condition: service_started
    healthcheck:
      test: ["CMD-SHELL", "wget -q -O /dev/null http://localhost/health || exit 1"]
      interval: 30s
      timeout: 5s
      retries: 3

  frontend:
    build:
      context: ./frontend
    ports:
      - "${FRONTEND_PORT:-8081}:80"
    environment:
      API_UPSTREAM: http://web:80
    depends_on:
      web:
        condition: service_started

  database:
[% if options.database == 'mysql' %]
    image: mysql:8.4
    environment:
      MYSQL_DATABASE: app
      MYSQL_USER: app
      MYSQL_PASSWORD: ${DATABASE_PASSWORD:-app}
      MYSQL_ROOT_PASSWORD: ${DATABASE_ROOT_PASSWORD:-root}
    volumes:
      - database_data:/var/lib/mysql:rw
      - ./backend/docker/mysql/init.sql:/docker-entrypoint-initdb.d/init.sql:ro
    healthcheck:
      test: ["CMD", "mysqladmin", "ping", "-h", "127.0.0.1", "-u", "app", "-p${DATABASE_PASSWORD:-app}"]
      interval: 10s
      timeout: 5s
      retries: 10
      start_period: 30s
[% else %]
    image: postgres:17-alpine
    environment:
      POSTGRES_DB: app
      POSTGRES_USER: app
      POSTGRES_PASSWORD: ${DATABASE_PASSWORD:-app}
    volumes:
      - database_data:/var/lib/postgresql/data:rw
    healthcheck:
      test: ["CMD", "pg_isready", "-d", "app", "-U", "app"]
      interval: 10s
      timeout: 5s
      retries: 10
      start_period: 30s
[% endif %]
    ports:
      - "[[ options.database == 'mysql' ? '3306:3306' : '5432:5432' ]]"

volumes:
  database_data:
