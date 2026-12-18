<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Identity\Domain\Model\User;
use App\Identity\Domain\Port\UserRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

/**
 * Base des tests d'API : client JSON, création d'utilisateurs et obtention de jetons.
 */
abstract class ApiTestCase extends WebTestCase
{
    protected const string PASSWORD = 'correct-horse-battery';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // Compteurs du limiteur de débit remis à zéro : chaque test part d'un état propre.
        static::getContainer()->get('cache.rate_limiter')->clear();
    }

    protected function createUser(string $email): User
    {
        $container = static::getContainer();
        $hash = $container->get(PasswordHasherFactoryInterface::class)->getPasswordHasher(PasswordAuthenticatedUserInterface::class)->hash(self::PASSWORD);
        $user = new User(\sprintf('0193f0b4-0000-7000-8000-%012d', random_int(1, 999_999_999)), $email, $hash);
        $container->get(UserRepository::class)->save($user);

        return $user;
    }

    protected function tokenFor(string $email): string
    {
        $this->json('POST', '/api/v1/auth/token', ['email' => $email, 'password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(201);

        return (string) $this->response()['token'];
    }

    /**
     * @param array<mixed>|null $body
     */
    protected function json(string $method, string $uri, ?array $body = null, ?string $token = null): void
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        if (null !== $token) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
        }
        $this->client->request($method, $uri, server: $server, content: null === $body ? null : json_encode($body, \JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<mixed>
     */
    protected function response(): array
    {
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    protected function assertProblem(int $status): void
    {
        self::assertResponseStatusCodeSame($status);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        self::assertSame($status, $this->response()['status']);
    }
}
