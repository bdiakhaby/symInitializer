/** Erreur renvoyée par l'API au format application/problem+json (RFC 9457). */
export interface ApiProblem {
  type?: string;
  title: string;
  status: number;
  detail?: string;
  violations?: { propertyPath: string; title: string }[];
}

export class ApiError extends Error {
  constructor(readonly problem: ApiProblem) {
    super(problem.detail ?? problem.title);
  }
}

export const API_URL = '/api/v1';
const STORAGE_KEY = 'api_token';

export const tokenStorage = {
  get: (): string | null => sessionStorage.getItem(STORAGE_KEY),
  set: (token: string | null): void =>
    token ? sessionStorage.setItem(STORAGE_KEY, token) : sessionStorage.removeItem(STORAGE_KEY),
};

/** Appel de l'API : ajoute le jeton Bearer et convertit toute erreur en ApiError (problem+json). */
export async function api<T>(path: string, init: RequestInit = {}): Promise<T> {
  const headers = new Headers(init.headers);
  headers.set('Accept', 'application/json');
  if (init.body !== undefined) {
    headers.set('Content-Type', 'application/json');
  }
  const token = tokenStorage.get();
  if (token) {
    headers.set('Authorization', `Bearer ${token}`);
  }

  let response: Response;
  try {
    response = await fetch(`${API_URL}${path}`, { ...init, headers });
  } catch {
    throw new ApiError({ status: 0, title: 'API injoignable' });
  }
  if (!response.ok) {
    const body = (await response.json().catch(() => null)) as Partial<ApiProblem> | null;
    throw new ApiError({
      status: response.status,
      title: body?.title ?? (response.statusText || 'Erreur'),
      ...body,
    } as ApiProblem);
  }

  return response.status === 204 ? (undefined as T) : ((await response.json()) as T);
}
