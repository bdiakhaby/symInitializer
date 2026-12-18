# Frontend seul (dépôt séparé) : sert le build de production sur http://localhost:8081
# et relaie /api vers le backend démarré à part (par défaut http://host.docker.internal:8080).
name: [[ project.name ]]-frontend

services:
  frontend:
    build:
      context: .
    ports:
      - "${FRONTEND_PORT:-8081}:80"
    environment:
      API_UPSTREAM: ${API_UPSTREAM:-http://host.docker.internal:8080}
    extra_hosts:
      - "host.docker.internal:host-gateway"
