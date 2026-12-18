<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Identity\Application\Command\RegisterUser;
use App\Identity\Application\Command\RegisterUserHandler;
use App\Identity\Domain\Model\User;
use App\Identity\Domain\Port\UserRepository;
use App\Identity\Presentation\Security\SecurityUser;
use LogicException;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Base des tests fonctionnels : base SQLite isolée par transaction (DAMA), API Git simulée.
 */
abstract class ApplicationTestCase extends WebTestCase
{
    use TemporaryDirectory;

    protected const string PASSWORD = 'mot-de-passe-solide-42';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        FakeGitHubApi::reset($this->temporaryDirectory('symi-remotes'));
    }

    protected function tearDown(): void
    {
        $this->removeTemporaryDirectories();
        parent::tearDown();
    }

    protected function createUser(string $email, bool $admin = false): User
    {
        $container = static::getContainer();
        $id = $container->get(RegisterUserHandler::class)(new RegisterUser($email, self::PASSWORD));
        $users = $container->get(UserRepository::class);
        $user = $users->byId($id) ?? throw new LogicException('Utilisateur non créé.');
        if ($admin) {
            $user->grantAdmin();
            $users->save($user);
        }

        return $user;
    }

    protected function loginAs(User $user): void
    {
        $this->client->loginUser(SecurityUser::fromDomain($user));
    }

    /**
     * Jeton CSRF valide pour la session du navigateur de test.
     */
    protected function csrfToken(string $tokenId): string
    {
        $this->client->request('GET', '/dashboard');
        $request = $this->client->getRequest();
        $stack = static::getContainer()->get('request_stack');
        $stack->push($request);
        try {
            $token = static::getContainer()->get('security.csrf.token_manager')->getToken($tokenId)->getValue();
            $request->getSession()->save();
        } finally {
            $stack->pop();
        }

        return $token;
    }

    /**
     * Paramètre de requête de l'URL de redirection de la dernière réponse.
     */
    protected function redirectQueryParameter(string $name): string
    {
        $location = (string) $this->client->getResponse()->headers->get('Location');
        parse_str((string) parse_url($location, \PHP_URL_QUERY), $query);
        $value = $query[$name] ?? null;
        self::assertIsString($value, \sprintf('Paramètre « %s » absent de %s.', $name, $location));

        return $value;
    }
}
