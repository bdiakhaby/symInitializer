import { HttpErrorResponse } from '@angular/common/http';

import { toProblem } from './problem';

describe('toProblem', () => {
  it('reprend une réponse problem+json', () => {
    const error = new HttpErrorResponse({
      status: 422,
      error: { title: 'Données invalides', status: 422, detail: 'email : requis' },
    });
    expect(toProblem(error)).toMatchObject({
      status: 422,
      title: 'Données invalides',
      detail: 'email : requis',
    });
  });

  it('signale une API injoignable', () => {
    expect(toProblem(new HttpErrorResponse({ status: 0 })).title).toBe('API injoignable');
  });
});
