/** N'accepte qu'un chemin interne, pour éviter toute redirection ouverte. */
export function safeReturnUrl(url: string | null): string {
  return url && url.startsWith('/') && !url.startsWith('//') ? url : '/';
}
