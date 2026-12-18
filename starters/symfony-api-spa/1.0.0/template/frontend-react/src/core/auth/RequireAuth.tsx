import { Navigate, Outlet, useLocation } from 'react-router';

import { useAuth } from './useAuth';

/** Réserve les routes enfants aux utilisateurs connectés : `{ element: <RequireAuth />, children: [...] }`. */
export function RequireAuth() {
  const { isAuthenticated } = useAuth();
  const location = useLocation();

  return isAuthenticated ? (
    <Outlet />
  ) : (
    <Navigate to={`/login?returnUrl=${encodeURIComponent(location.pathname)}`} replace />
  );
}
