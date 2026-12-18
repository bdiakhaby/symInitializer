# Commandes de développement. Mode : [[ options.containerization == 'docker' ? 'Docker (make up, puis make install …)' : 'installation locale' ]].
.DEFAULT_GOAL := help
[% if options.containerization == 'docker' %]
PHP = docker compose exec php
[% else %]
PHP =
[% endif %]
CONSOLE = $(PHP) php bin/console

help: ## Affiche cette aide
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'
[% if options.containerization == 'docker' %]

up: ## Construit et démarre les conteneurs
	docker compose up -d --build --wait

down: ## Arrête les conteneurs
	docker compose down
[% endif %]

install: ## Installe les dépendances et configure Git (hooks)
	$(PHP) composer install
	sh bin/git-setup

db: ## Crée la base, applique les migrations et charge les fixtures
	$(PHP) composer db:init

serve: ## Lance le serveur de développement (http://localhost:8000)
[% if options.containerization == 'docker' %]
	@echo "En mode Docker, l'application est servie sur http://localhost:8080"
[% else %]
	php -S 127.0.0.1:8000 -t public
[% endif %]

test: ## Lance toute la suite de tests
	$(PHP) php bin/phpunit
[% if options.quality == 'full' %]

lint: ## Analyse statique et style
	$(CONSOLE) cache:warmup --env=dev
	$(PHP) composer lint
[% endif %]

sync: ## Publie develop et master (seules branches autorisées)
	sh bin/sync

.PHONY: help up down install db serve test lint sync
