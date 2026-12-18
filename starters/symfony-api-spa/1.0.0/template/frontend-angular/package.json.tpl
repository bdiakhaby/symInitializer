{
  "name": "[[ project.name ]]-frontend",
  "version": "0.0.0",
  "description": [[ project.description|default(project.title)|json_encode(320) ]],
  "private": true,
  "type": "module",
  "engines": {
    "node": "^20.19.0 || ^22.12.0 || >=24.0.0"
  },
  "scripts": {
    "ng": "ng",
    "start": "ng serve",
    "build": "ng build",
    "watch": "ng build --watch --configuration development",
    "test": "ng test --watch=false",
    "test:watch": "ng test",
[% if options.quality == 'full' %]
    "lint": "eslint .",
    "format": "prettier --write \"src/**/*.{ts,html,css}\" \"e2e/**/*.ts\"",
    "format:check": "prettier --check \"src/**/*.{ts,html,css}\" \"e2e/**/*.ts\"",
[% endif %]
    "e2e": "playwright test"[% if options.layout == 'separate' %],
    "postinstall": "sh bin/git-setup --quiet"[% endif %]

  },
  "dependencies": {
    "@angular/common": "^[[ options.angular_version ]].0.0",
    "@angular/compiler": "^[[ options.angular_version ]].0.0",
    "@angular/core": "^[[ options.angular_version ]].0.0",
    "@angular/forms": "^[[ options.angular_version ]].0.0",
    "@angular/platform-browser": "^[[ options.angular_version ]].0.0",
    "@angular/router": "^[[ options.angular_version ]].0.0",
    "rxjs": "~7.8.0",
    "tslib": "^2.8.0"
  },
  "devDependencies": {
    "@angular/build": "^[[ options.angular_version ]].0.0",
    "@angular/cli": "^[[ options.angular_version ]].0.0",
    "@angular/compiler-cli": "^[[ options.angular_version ]].0.0",
    "@playwright/test": "^1.56.0",
[% if options.quality == 'full' %]
    "@eslint/js": "^9.39.0",
    "angular-eslint": "^[[ options.angular_version ]].0.0",
    "eslint": "^9.39.0",
    "prettier": "^3.8.0",
    "typescript-eslint": "^8.46.0",
[% endif %]
    "jsdom": "^28.0.0",
    "typescript": "~5.9.2",
    "vitest": "^4.0.8"
  }
}
