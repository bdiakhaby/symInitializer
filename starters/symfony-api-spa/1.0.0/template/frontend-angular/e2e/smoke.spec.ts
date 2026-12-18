import { expect, test } from '@playwright/test';

// Test de fumée de l'interface : l'API est simulée, il ne nécessite pas de backend démarré.
test.beforeEach(async ({ page }) => {
  await page.route('**/api/v1/health', (route) =>
    route.fulfill({ json: { status: 'ok', database: 'ok' } }),
  );
});

test("affiche l'état de l'API et la connexion", async ({ page }) => {
  await page.goto('/');
  await expect(page.getByText('disponible')).toBeVisible();
  await page.getByRole('link', { name: 'Se connecter' }).click();
  await expect(page.getByRole('heading', { name: 'Connexion' })).toBeVisible();
});

test('refuse des identifiants invalides', async ({ page }) => {
  await page.route('**/api/v1/auth/token', (route) =>
    route.fulfill({
      status: 401,
      contentType: 'application/problem+json',
      json: { title: 'Identifiants invalides', status: 401 },
    }),
  );
  await page.goto('/login');
  await page.getByLabel('E-mail').fill('alice@example.com');
  await page.getByLabel('Mot de passe').fill('mauvais');
  await page.getByRole('button', { name: 'Se connecter' }).click();
  await expect(page.getByRole('alert')).toHaveText('Identifiants invalides.');
});
