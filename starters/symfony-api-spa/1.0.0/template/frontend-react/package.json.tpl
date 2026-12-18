{
  "name": "[[ project.name ]]-frontend",
  "version": "0.0.0",
  "description": [[ project.description|default(project.title)|json_encode(320) ]],
  "private": true,
  "type": "module",
  "engines": {
    "node": "^20.19.0 || >=22.12.0"
  },
  "scripts": {
    "dev": "vite",
    "start": "vite",
    "build": "tsc -b && vite build",
    "preview": "vite preview",
    "test": "vitest run",
    "test:watch": "vitest",
[% if options.quality == 'full' %]
    "lint": "eslint .",
    "format": "prettier --write \"src/**/*.{ts,tsx,css}\" \"e2e/**/*.ts\"",
    "format:check": "prettier --check \"src/**/*.{ts,tsx,css}\" \"e2e/**/*.ts\"",
[% endif %]
    "e2e": "playwright test"[% if options.layout == 'separate' %],
    "postinstall": "sh bin/git-setup --quiet"[% endif %]

  },
  "dependencies": {
    "@tanstack/react-query": "^5.90.0",
    "react": "^[[ options.react_version ]].2.7",
    "react-dom": "^[[ options.react_version ]].2.7",
    "react-router": "^8.5.0"
  },
  "devDependencies": {
    "@playwright/test": "^1.56.0",
    "@testing-library/jest-dom": "^8.0.0",
    "@testing-library/react": "^16.3.0",
    "@testing-library/user-event": "^14.6.0",
    "@types/node": "^24.0.0",
    "@types/react": "^[[ options.react_version ]].2.0",
    "@types/react-dom": "^[[ options.react_version ]].2.0",
    "@vitejs/plugin-react": "^6.0.0",
[% if options.quality == 'full' %]
    "@eslint/js": "^9.39.0",
    "eslint": "^9.39.0",
    "eslint-plugin-react-hooks": "^7.0.0",
    "eslint-plugin-react-refresh": "^0.5.0",
    "globals": "^17.0.0",
    "prettier": "^3.8.0",
    "typescript-eslint": "^8.46.0",
[% endif %]
    "jsdom": "^28.0.0",
    "typescript": "~5.9.3",
    "vite": "^8.0.0",
    "vitest": "^5.0.0"
  }
}
