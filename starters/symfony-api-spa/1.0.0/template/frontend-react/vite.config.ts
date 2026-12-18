/// <reference types="vitest/config" />
import react from '@vitejs/plugin-react';
import { defineConfig } from 'vite';

import proxy from './proxy.target.json' with { type: 'json' };

// En développement, /api est relayé vers le backend Symfony (cible dans proxy.target.json).
export default defineConfig({
  plugins: [react()],
  server: {
    proxy: { '/api': { target: proxy.target, changeOrigin: true } },
  },
  test: {
    environment: 'jsdom',
    globals: true,
    setupFiles: ['./src/test-setup.ts'],
    include: ['src/**/*.test.{ts,tsx}'],
  },
});
