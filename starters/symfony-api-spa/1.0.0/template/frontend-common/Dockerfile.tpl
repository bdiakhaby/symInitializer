# syntax=docker/dockerfile:1
# Frontend : build Node puis service statique nginx (relais /api vers le backend).
FROM node:24-alpine AS build
WORKDIR /app
COPY package*.json ./
RUN if [ -f package-lock.json ]; then npm ci --ignore-scripts; else npm install --ignore-scripts; fi
COPY . .
RUN npm run build

FROM nginx:1.27-alpine AS prod
# API_UPSTREAM : adresse du backend (service « web » du monodépôt par défaut).
ENV API_UPSTREAM=http://web:80
COPY docker/nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY --from=build /app/[[ options.frontend == 'angular' ? 'dist/app/browser' : 'dist' ]] /usr/share/nginx/html
EXPOSE 80
