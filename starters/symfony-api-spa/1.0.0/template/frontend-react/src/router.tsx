import { createBrowserRouter } from 'react-router';

import { Layout } from './Layout';

/**
 * Routes de l'application, chargées à la demande.
 * Ajoutez vos fonctionnalités ici ; protégez-les en les plaçant sous <RequireAuth />.
 */
export const routes = [
  {
    element: <Layout />,
    children: [
      {
        index: true,
        lazy: async () => ({ Component: (await import('./pages/HomePage')).HomePage }),
      },
      {
        path: 'login',
        lazy: async () => ({ Component: (await import('./pages/LoginPage')).LoginPage }),
      },
      {
        path: '*',
        lazy: async () => ({ Component: (await import('./pages/HomePage')).HomePage }),
      },
    ],
  },
];

export const router = createBrowserRouter(routes);
