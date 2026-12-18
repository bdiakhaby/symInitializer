import { Link, Outlet, useNavigate } from 'react-router';

import { useAuth } from './core/auth/useAuth';

export function Layout() {
  const auth = useAuth();
  const navigate = useNavigate();

  return (
    <>
      <header className="topbar">
        <Link to="/" className="brand">
          [[ project.title ]]
        </Link>
        <nav aria-label="Navigation principale">
          {auth.isAuthenticated ? (
            <button type="button" onClick={() => void auth.logout().then(() => navigate('/login'))}>
              Se déconnecter
            </button>
          ) : (
            <Link to="/login">Se connecter</Link>
          )}
        </nav>
      </header>
      <main>
        <Outlet />
      </main>
    </>
  );
}
