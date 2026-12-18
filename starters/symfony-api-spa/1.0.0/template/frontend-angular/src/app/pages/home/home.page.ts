import { HttpClient } from '@angular/common/http';
import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { catchError, map, of } from 'rxjs';

import { environment } from '../../../environments/environment';
import { AuthService } from '../../core/auth/auth.service';

/**
 * Page d'accueil technique : état de l'API et utilisateur connecté.
 * Point de départ à remplacer par vos fonctionnalités.
 */
@Component({
  selector: 'app-home-page',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <h1>{{ title }}</h1>
    <p>
      API :
      @switch (apiStatus()) {
        @case ('ok') {
          <strong class="ok">disponible</strong>
        }
        @case ('down') {
          <strong class="down">injoignable</strong>
        }
        @default {
          <span>vérification…</span>
        }
      }
    </p>
    @if (user(); as u) {
      <p class="welcome">
        Connecté en tant que <strong>{{ u.email }}</strong>.
      </p>
    }
    <p class="hint">
      Ajoutez vos fonctionnalités dans <code>src/app/</code> et déclarez leurs routes dans
      <code>app.routes.ts</code>.
    </p>
  `,
  styles: `
    .ok {
      color: #15803d;
    }
    .down {
      color: #b91c1c;
    }
    .hint {
      opacity: 0.75;
    }
  `,
})
export class HomePage {
  protected readonly title = 'Bienvenue';
  private readonly http = inject(HttpClient);
  private readonly auth = inject(AuthService);

  protected readonly apiStatus = toSignal(
    this.http.get<{ status: string }>(`${environment.apiUrl}/health`).pipe(
      map((r) => (r.status === 'ok' ? 'ok' : 'down')),
      catchError(() => of('down')),
    ),
    { initialValue: 'pending' },
  );

  protected readonly user = toSignal(
    this.auth.isAuthenticated() ? this.auth.me().pipe(catchError(() => of(null))) : of(null),
    {
      initialValue: null,
    },
  );
}
