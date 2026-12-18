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

jobs:
  frontend:
    name: Frontend (lint, tests, build, end-to-end)
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: actions/setup-node@v4
        with:
          node-version: 24
      - name: Installation des dépendances
        run: if [ -f package-lock.json ]; then npm ci; else npm install; fi
[% if options.quality == 'full' %]
      - name: Lint et formatage
        run: |
          npm run lint
          npm run format:check
[% endif %]
      - name: Tests unitaires
        run: npm test
      - name: Build de production
        run: npm run build
      - name: Tests end-to-end (Playwright)
        run: |
          npx playwright install --with-deps chromium
          npm run e2e
      - name: Audit des dépendances
        run: npm audit --omit=dev --audit-level=high
