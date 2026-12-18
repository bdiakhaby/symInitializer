import { HttpErrorResponse } from '@angular/common/http';

/** Erreur renvoyée par l'API au format application/problem+json (RFC 9457). */
export interface ApiProblem {
  type?: string;
  title: string;
  status: number;
  detail?: string;
  violations?: { propertyPath: string; title: string }[];
}

/** Convertit toute erreur HTTP en ApiProblem, que l'API ait répondu en problem+json ou non. */
export function toProblem(error: unknown): ApiProblem {
  if (error instanceof HttpErrorResponse) {
    const body = error.error as Partial<ApiProblem> | null;
    if (body && typeof body === 'object' && typeof body.title === 'string') {
      return { status: error.status, ...body } as ApiProblem;
    }
    return {
      status: error.status,
      title: error.status === 0 ? 'API injoignable' : error.statusText || 'Erreur',
    };
  }
  return { status: 0, title: 'Erreur inattendue' };
}
