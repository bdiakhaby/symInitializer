import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';

import { AuthService } from './auth.service';

describe('AuthService', () => {
  let auth: AuthService;
  let http: HttpTestingController;

  beforeEach(() => {
    sessionStorage.clear();
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    auth = TestBed.inject(AuthService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it('stocke le jeton obtenu à la connexion', () => {
    auth.login('alice@example.com', 'secret').subscribe();
    const request = http.expectOne('/api/v1/auth/token');
    expect(request.request.method).toBe('POST');
    expect(request.request.body).toEqual({ email: 'alice@example.com', password: 'secret' });
    request.flush({ token: 'tok_123', expiresAt: '2030-01-01T00:00:00+00:00' });

    expect(auth.isAuthenticated()).toBe(true);
    expect(sessionStorage.getItem('api_token')).toBe('tok_123');
  });

  it('révoque et oublie le jeton à la déconnexion', () => {
    auth.login('alice@example.com', 'secret').subscribe();
    http.expectOne('/api/v1/auth/token').flush({ token: 'tok_123', expiresAt: '' });

    auth.logout().subscribe();
    http
      .expectOne({ method: 'DELETE', url: '/api/v1/auth/token' })
      .flush(null, { status: 204, statusText: 'No Content' });

    expect(auth.isAuthenticated()).toBe(false);
    expect(sessionStorage.getItem('api_token')).toBeNull();
  });
});
