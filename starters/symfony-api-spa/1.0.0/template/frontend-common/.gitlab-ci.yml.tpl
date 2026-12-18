# CI/CD GitLab — générée par symInitializer (starter [[ starter.id ]] [[ starter.version ]]).
stages: [test]

workflow:
  rules:
    - if: $CI_PIPELINE_SOURCE == "merge_request_event"
    - if: $CI_COMMIT_BRANCH == "develop" || $CI_COMMIT_BRANCH == "master"
    - if: $CI_PIPELINE_SOURCE == "web"

frontend:
  stage: test
  image: node:24
  cache:
    key:
      files: [package.json]
    paths: [node_modules/]
  before_script: []
  script:
    - (if [ -f package-lock.json ]; then npm ci; else npm install; fi)
[% if options.quality == 'full' %]
    - npm run lint && npm run format:check
[% endif %]
    - npm test
    - npm run build
    - npx playwright install --with-deps chromium
    - npm run e2e
    - npm audit --omit=dev --audit-level=high
