<?php

declare(strict_types=1);

namespace App\GitProvider\Infrastructure\Provider;

use App\GitProvider\Domain\Exception\GitProviderException;
use App\GitProvider\Domain\Model\OAuthTokens;
use DateTimeImmutable;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Outils HTTP communs aux adaptateurs : erreurs réseau et HTTP traduites en messages
 * compréhensibles, sans jamais inclure de jeton.
 */
abstract class HttpProviderClient
{
    public function __construct(protected readonly HttpClientInterface $http)
    {
    }

    abstract public function label(): string;

    /**
     * @param array<string, mixed> $options
     * @param list<int>            $acceptedStatus
     *
     * @return array<mixed>
     */
    protected function json(string $method, string $url, array $options = [], array $acceptedStatus = [200, 201]): array
    {
        $response = $this->send($method, $url, $options);
        $status = $response->getStatusCode();
        if (!\in_array($status, $acceptedStatus, true)) {
            throw $this->httpError($status, $response);
        }
        if (204 === $status) {
            return [];
        }
        try {
            return $response->toArray(false);
        } catch (ExceptionInterface) {
            return [];
        }
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function send(string $method, string $url, array $options = []): ResponseInterface
    {
        $options['timeout'] ??= 15;
        $options['max_redirects'] ??= 0;
        try {
            $response = $this->http->request($method, $url, $options);
            $response->getStatusCode();

            return $response;
        } catch (ExceptionInterface $e) {
            throw new GitProviderException(\sprintf('%s est injoignable (erreur réseau). Réessayez dans quelques instants.', $this->label()), 0, $e);
        }
    }

    protected function httpError(int $status, ResponseInterface $response): GitProviderException
    {
        $detail = '';
        try {
            $body = $response->toArray(false);
            $detail = (string) ($body['message'] ?? $body['error_description'] ?? $body['error'] ?? '');
            if (\is_array($body['message'] ?? null)) {
                $detail = json_encode($body['message'], \JSON_UNESCAPED_UNICODE) ?: '';
            }
        } catch (ExceptionInterface) {
        }
        $message = match (true) {
            401 === $status => 'autorisation refusée ou expirée : reconnectez votre compte',
            403 === $status => 'permission insuffisante',
            404 === $status => 'ressource introuvable ou inaccessible',
            409 === $status, 422 === $status => 'conflit ou donnée refusée',
            429 === $status => 'limite de requêtes atteinte',
            $status >= 500 => 'erreur du fournisseur',
            default => 'réponse inattendue',
        };

        return new GitProviderException(\sprintf('%s : %s (HTTP %d%s).', $this->label(), $message, $status, '' === $detail ? '' : ', '.mb_substr($detail, 0, 200)));
    }

    /**
     * @param array<mixed> $data
     */
    protected function tokensFrom(array $data, DateTimeImmutable $now): OAuthTokens
    {
        if (!isset($data['access_token']) || !\is_string($data['access_token'])) {
            throw new GitProviderException(\sprintf('%s n\'a pas délivré de jeton (%s).', $this->label(), (string) ($data['error_description'] ?? $data['error'] ?? 'réponse invalide')));
        }
        $expiresIn = isset($data['expires_in']) ? (int) $data['expires_in'] : null;

        return new OAuthTokens(
            $data['access_token'],
            isset($data['refresh_token']) && \is_string($data['refresh_token']) && '' !== $data['refresh_token'] ? $data['refresh_token'] : null,
            null === $expiresIn || $expiresIn <= 0 ? null : $now->modify('+'.$expiresIn.' seconds'),
            str_replace(',', ' ', (string) ($data['scope'] ?? '')),
        );
    }
}
