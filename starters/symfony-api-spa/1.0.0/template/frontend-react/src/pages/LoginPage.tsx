import { type FormEvent, useState } from 'react';
import { useNavigate, useSearchParams } from 'react-router';

import { safeReturnUrl } from '../core/auth/returnUrl';
import { useAuth } from '../core/auth/useAuth';
import { ApiError } from '../core/http/api';

export function LoginPage() {
  const auth = useAuth();
  const navigate = useNavigate();
  const [params] = useSearchParams();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [pending, setPending] = useState(false);

  async function submit(event: FormEvent) {
    event.preventDefault();
    setPending(true);
    setError(null);
    try {
      await auth.login(email, password);
      await navigate(safeReturnUrl(params.get('returnUrl')));
    } catch (e) {
      const problem = e instanceof ApiError ? e.problem : { status: 0, title: 'Erreur inattendue' };
      setError(
        problem.status === 401 ? 'Identifiants invalides.' : (problem.detail ?? problem.title),
      );
      setPending(false);
    }
  }

  return (
    <>
      <h1>Connexion</h1>
      <form onSubmit={(e) => void submit(e)} noValidate>
        <p>
          <label htmlFor="email">E-mail</label>
          <br />
          <input
            id="email"
            type="email"
            autoComplete="username"
            required
            value={email}
            onChange={(e) => setEmail(e.target.value)}
          />
        </p>
        <p>
          <label htmlFor="password">Mot de passe</label>
          <br />
          <input
            id="password"
            type="password"
            autoComplete="current-password"
            required
            value={password}
            onChange={(e) => setPassword(e.target.value)}
          />
        </p>
        {error && (
          <p role="alert" className="error">
            {error}
          </p>
        )}
        <button type="submit" disabled={pending || !email || !password}>
          Se connecter
        </button>
      </form>
    </>
  );
}
