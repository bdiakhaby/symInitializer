# Monodépôt : backend/ (API Symfony) et frontend/ ([[ options.frontend|capitalize ]]).
# Mode : [[ options.containerization == 'docker' ? 'Docker (make up, puis make install …)' : 'installation locale' ]].
.DEFAULT_GOAL := help
[% if options.containerization == 'docker' %]
PHP = docker compose exec php
[% else %]
PHP = cd backend &&
[% endif %]

help: ## Affiche cette aide
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'
[% if options.containerization == 'docker' %]

up: ## Construit et démarre les conteneurs (API :8080, frontend :8081)
	docker compose up -d --build --wait

down: ## Arrête les conteneurs
	docker compose down
[% endif %]

install: ## Installe backend et frontend, configure Git (hooks)
	$(PHP) composer install
	cd frontend && npm install
	sh bin/git-setup

db: ## Crée la base, applique les migrations et charge les fixtures
	$(PHP) composer db:init

api: ## Serveur de l'API (http://localhost:[[ options.containerization == 'docker' ? '8080' : '8000' ]])
[% if options.containerization == 'docker' %]
	@echo "En mode Docker, l'API est servie sur http://localhost:8080"
[% else %]
	cd backend && php -S 127.0.0.1:8000 -t public
[% endif %]

front: ## Serveur de développement du frontend (http://localhost:[[ options.frontend == 'angular' ? '4200' : '5173' ]], /api relayé)
	cd frontend && npm start

test: ## Tous les tests (backend, frontend)
	$(PHP) php bin/phpunit
	cd frontend && npm test

e2e: ## Tests end-to-end du frontend (Playwright)
	cd frontend && npm run e2e
[% if options.quality == 'full' %]

lint: ## Analyse statique et style (backend, frontend)
	$(PHP) php bin/console cache:warmup --env=dev
	$(PHP) composer lint
	cd frontend && npm run lint && npm run format:check
[% endif %]

sync: ## Publie develop et master (seules branches autorisées)
	sh bin/sync

.PHONY: help up down install db api front test e2e lint sync
