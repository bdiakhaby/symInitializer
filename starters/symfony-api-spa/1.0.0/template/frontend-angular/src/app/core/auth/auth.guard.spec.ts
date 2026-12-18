import { TestBed } from '@angular/core/testing';
import {
  ActivatedRouteSnapshot,
  RouterStateSnapshot,
  UrlTree,
  provideRouter,
} from '@angular/router';
import { provideHttpClient } from '@angular/common/http';

import { authGuard } from './auth.guard';

describe('authGuard', () => {
  const run = () =>
    TestBed.runInInjectionContext(() =>
      authGuard({} as ActivatedRouteSnapshot, { url: '/compte' } as RouterStateSnapshot),
    );

  beforeEach(() => {
    sessionStorage.clear();
    TestBed.configureTestingModule({ providers: [provideRouter([]), provideHttpClient()] });
  });

  it('redirige un visiteur vers la connexion en mémorisant la page demandée', () => {
    const result = run() as UrlTree;
    expect(result.toString()).toBe('/login?returnUrl=%2Fcompte');
  });

  it('laisse passer un utilisateur connecté', () => {
    sessionStorage.setItem('api_token', 'tok_abc');
    expect(run()).toBe(true);
  });
});
