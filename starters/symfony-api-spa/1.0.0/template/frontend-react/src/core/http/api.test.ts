import { ApiError, api, tokenStorage } from './api';

describe('api', () => {
  afterEach(() => {
    vi.restoreAllMocks();
    sessionStorage.clear();
  });

  it('ajoute le jeton Bearer', async () => {
    tokenStorage.set('tok_abc');
    const fetch = vi
      .spyOn(globalThis, 'fetch')
      .mockResolvedValue(Response.json({ email: 'alice@example.com' }));

    await expect(api('/me')).resolves.toEqual({ email: 'alice@example.com' });
    const headers = fetch.mock.calls[0]![1]!.headers as Headers;
    expect(fetch.mock.calls[0]![0]).toBe('/api/v1/me');
    expect(headers.get('Authorization')).toBe('Bearer tok_abc');
  });

  it('convertit une réponse problem+json en ApiError', async () => {
    vi.spyOn(globalThis, 'fetch').mockResolvedValue(
      Response.json(
        { title: 'Données invalides', status: 422, detail: 'email : requis' },
        { status: 422 },
      ),
    );

    const error = await api('/auth/token', { method: 'POST', body: '{}' }).catch((e: unknown) => e);
    expect(error).toBeInstanceOf(ApiError);
    expect((error as ApiError).problem).toMatchObject({
      status: 422,
      detail: 'email : requis',
    });
  });

  it('signale une API injoignable', async () => {
    vi.spyOn(globalThis, 'fetch').mockRejectedValue(new TypeError('Failed to fetch'));
    await expect(api('/health')).rejects.toMatchObject({
      problem: { status: 0, title: 'API injoignable' },
    });
  });
});
