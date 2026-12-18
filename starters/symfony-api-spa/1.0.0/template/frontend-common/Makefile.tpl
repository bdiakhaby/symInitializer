.DEFAULT_GOAL := help

help: ## Affiche cette aide
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'

install: ## Installe les dépendances et configure Git (hooks)
	npm install

serve: ## Serveur de développement (http://localhost:[[ options.frontend == 'angular' ? '4200' : '5173' ]], /api relayé vers le backend)
	npm start

test: ## Tests unitaires
	npm test

e2e: ## Tests end-to-end (Playwright)
	npm run e2e
[% if options.quality == 'full' %]

lint: ## Lint et formatage
	npm run lint && npm run format:check
[% endif %]

build: ## Build de production (dist/)
	npm run build

sync: ## Publie develop et master (seules branches autorisées)
	sh bin/sync

.PHONY: help install serve test e2e lint build sync
