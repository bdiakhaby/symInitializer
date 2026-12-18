import { ChangeDetectionStrategy, Component, inject, input, signal } from '@angular/core';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router } from '@angular/router';

import { AuthService } from '../../core/auth/auth.service';
import { toProblem } from '../../core/http/problem';

@Component({
  selector: 'app-login-page',
  imports: [ReactiveFormsModule],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <h1>Connexion</h1>
    <form [formGroup]="form" (ngSubmit)="submit()" novalidate>
      <p>
        <label for="email">E-mail</label><br />
        <input id="email" type="email" formControlName="email" autocomplete="username" required />
      </p>
      <p>
        <label for="password">Mot de passe</label><br />
        <input
          id="password"
          type="password"
          formControlName="password"
          autocomplete="current-password"
          required
        />
      </p>
      @if (error(); as message) {
        <p role="alert" class="error">{{ message }}</p>
      }
      <button type="submit" [disabled]="form.invalid || pending()">Se connecter</button>
    </form>
  `,
  styles: `
    .error {
      color: #b91c1c;
    }
  `,
})
export class LoginPage {
  /** Page demandée avant la redirection vers la connexion (paramètre ?returnUrl=). */
  readonly returnUrl = input<string>('/');

  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  protected readonly pending = signal(false);
  protected readonly error = signal<string | null>(null);
  protected readonly form = inject(NonNullableFormBuilder).group({
    email: ['', [Validators.required, Validators.email]],
    password: ['', Validators.required],
  });

  protected submit(): void {
    if (this.form.invalid) {
      return;
    }
    this.pending.set(true);
    this.error.set(null);
    const { email, password } = this.form.getRawValue();
    this.auth.login(email, password).subscribe({
      next: () => void this.router.navigateByUrl(this.safeReturnUrl()),
      error: (e: unknown) => {
        const problem = toProblem(e);
        this.error.set(
          problem.status === 401 ? 'Identifiants invalides.' : (problem.detail ?? problem.title),
        );
        this.pending.set(false);
      },
    });
  }

  /** N'accepte qu'un chemin interne, pour éviter toute redirection ouverte. */
  private safeReturnUrl(): string {
    const url = this.returnUrl() ?? '/';
    return url.startsWith('/') && !url.startsWith('//') ? url : '/';
  }
}
