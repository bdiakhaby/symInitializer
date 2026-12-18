import { Routes } from '@angular/router';

/**
 * Routes de l'application, chargées à la demande.
 * Ajoutez vos fonctionnalités ici ; protégez-les avec `canActivate: [authGuard]`.
 */
export const routes: Routes = [
  {
    path: '',
    loadComponent: () => import('./pages/home/home.page').then((m) => m.HomePage),
    title: 'Accueil',
  },
  {
    path: 'login',
    loadComponent: () => import('./pages/login/login.page').then((m) => m.LoginPage),
    title: 'Connexion',
  },
  { path: '**', redirectTo: '' },
];
