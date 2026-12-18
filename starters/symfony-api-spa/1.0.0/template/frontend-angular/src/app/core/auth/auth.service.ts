import { HttpClient } from '@angular/common/http';
import { Injectable, computed, inject, signal } from '@angular/core';
import { Observable, catchError, map, of, tap } from 'rxjs';

import { environment } from '../../../environments/environment';

export interface CurrentUser {
  id: string;
  email: string;
}

interface TokenResponse {
  token: string;
  expiresAt: string;
}

const STORAGE_KEY = 'api_token';

/**
 * Jeton d'API obtenu par POST /auth/token, conservé pour la session de l'onglet (sessionStorage).
 */
@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly tokenSignal = signal<string | null>(sessionStorage.getItem(STORAGE_KEY));

  readonly token = this.tokenSignal.asReadonly();
  readonly isAuthenticated = computed(() => this.tokenSignal() !== null);

  login(email: string, password: string): Observable<void> {
    return this.http
      .post<TokenResponse>(`${environment.apiUrl}/auth/token`, { email, password })
      .pipe(
        tap(({ token }) => this.store(token)),
        map(() => undefined),
      );
  }

  logout(): Observable<void> {
    const request = this.tokenSignal()
      ? this.http.delete<void>(`${environment.apiUrl}/auth/token`)
      : of(undefined);
    return request.pipe(
      catchError(() => of(undefined)),
      tap(() => this.store(null)),
      map(() => undefined),
    );
  }

  me(): Observable<CurrentUser> {
    return this.http.get<CurrentUser>(`${environment.apiUrl}/me`);
  }

  /** Oublie un jeton refusé par l'API (expiré ou révoqué). */
  forget(): void {
    this.store(null);
  }

  private store(token: string | null): void {
    if (token) {
      sessionStorage.setItem(STORAGE_KEY, token);
    } else {
      sessionStorage.removeItem(STORAGE_KEY);
    }
    this.tokenSignal.set(token);
  }
}
