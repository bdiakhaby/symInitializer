import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { RouterProvider, createMemoryRouter } from 'react-router';

import { AuthProvider } from '../core/auth/AuthProvider';
import { RequireAuth } from '../core/auth/RequireAuth';
import { safeReturnUrl } from '../core/auth/returnUrl';
import { LoginPage } from './LoginPage';

function renderApp(initial: string) {
  const router = createMemoryRouter(
    [
      { path: '/login', element: <LoginPage /> },
      {
        element: <RequireAuth />,
        children: [{ path: '/compte', element: <h1>Mon compte</h1> }],
      },
    ],
    { initialEntries: [initial] },
  );
  render(
    <QueryClientProvider client={new QueryClient()}>
      <AuthProvider>
        <RouterProvider router={router} />
      </AuthProvider>
    </QueryClientProvider>,
  );
}

describe('Connexion', () => {
  afterEach(() => {
    vi.restoreAllMocks();
    sessionStorage.clear();
  });

  it('redirige un visiteur vers la connexion puis vers la page demandée', async () => {
    vi.spyOn(globalThis, 'fetch').mockResolvedValue(
      Response.json({ token: 'tok_123' }, { status: 201 }),
    );
    renderApp('/compte');

    await userEvent.type(await screen.findByLabelText('E-mail'), 'alice@example.com');
    await userEvent.type(screen.getByLabelText('Mot de passe'), 'secret');
    await userEvent.click(screen.getByRole('button', { name: 'Se connecter' }));

    expect(await screen.findByRole('heading', { name: 'Mon compte' })).toBeInTheDocument();
    expect(sessionStorage.getItem('api_token')).toBe('tok_123');
  });

  it('affiche une erreur sur des identifiants invalides', async () => {
    vi.spyOn(globalThis, 'fetch').mockResolvedValue(
      Response.json({ title: 'Unauthorized', status: 401 }, { status: 401 }),
    );
    renderApp('/login');

    await userEvent.type(await screen.findByLabelText('E-mail'), 'alice@example.com');
    await userEvent.type(screen.getByLabelText('Mot de passe'), 'mauvais');
    await userEvent.click(screen.getByRole('button', { name: 'Se connecter' }));

    expect(await screen.findByRole('alert')).toHaveTextContent('Identifiants invalides.');
  });

  it("n'accepte que des redirections internes", () => {
    expect(safeReturnUrl('/compte')).toBe('/compte');
    expect(safeReturnUrl('//evil.example')).toBe('/');
    expect(safeReturnUrl('https://evil.example')).toBe('/');
  });
});
