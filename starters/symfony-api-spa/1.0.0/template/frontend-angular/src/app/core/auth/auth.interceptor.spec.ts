import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { Router, provideRouter } from '@angular/router';

import { authInterceptor } from './auth.interceptor';
import { AuthService } from './auth.service';

describe('authInterceptor', () => {
  let http: HttpClient;
  let backend: HttpTestingController;

  beforeEach(() => {
    sessionStorage.setItem('api_token', 'tok_abc');
    TestBed.configureTestingModule({
      providers: [
        provideRouter([]),
        provideHttpClient(withInterceptors([authInterceptor])),
        provideHttpClientTesting(),
      ],
    });
    http = TestBed.inject(HttpClient);
    backend = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    backend.verify();
    sessionStorage.clear();
  });

  it("ajoute le jeton Bearer aux appels de l'API uniquement", () => {
    http.get('/api/v1/me').subscribe();
    http.get('https://example.com/autre').subscribe();

    expect(backend.expectOne('/api/v1/me').request.headers.get('Authorization')).toBe(
      'Bearer tok_abc',
    );
    expect(
      backend.expectOne('https://example.com/autre').request.headers.has('Authorization'),
    ).toBe(false);
  });

  it('oublie le jeton et renvoie vers la connexion sur un 401', () => {
    const navigate = vi.spyOn(TestBed.inject(Router), 'navigateByUrl').mockResolvedValue(true);

    http.get('/api/v1/me').subscribe({ error: () => undefined });
    backend
      .expectOne('/api/v1/me')
      .flush({ title: 'Unauthorized', status: 401 }, { status: 401, statusText: 'Unauthorized' });

    expect(TestBed.inject(AuthService).isAuthenticated()).toBe(false);
    expect(navigate).toHaveBeenCalledWith('/login');
  });
});
