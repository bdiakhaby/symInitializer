<?php

declare(strict_types=1);

namespace App\GitProvider\Presentation\Http\Controller;

use App\GitProvider\Application\Command\CompleteConnectionHandler;
use App\GitProvider\Application\Command\RevokeConnectionHandler;
use App\GitProvider\Application\Query\GitAccountQueries;
use App\GitProvider\Application\Service\GitProviderRegistry;
use App\GitProvider\Domain\Exception\GitProviderException;
use App\Identity\Presentation\Security\CurrentUser;
use App\Shared\Domain\Exception\DomainException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Gestion du compte et des connexions Git (écrans 7 et 14) : flux OAuth 2.0 + PKCE,
 * état anti-CSRF à usage unique, révocation.
 */
#[Route('/account')]
final class GitAccountController extends AbstractController
{
    private const string SESSION_KEY = 'git_oauth';

    public function __construct(private readonly CurrentUser $currentUser)
    {
    }

    #[Route('', name: 'git_account', methods: ['GET'])]
    public function account(GitAccountQueries $queries): Response
    {
        return $this->render('git_provider/account.html.twig', ['connections' => $queries->connections($this->currentUser->id())]);
    }

    #[Route('/git/{provider}/connect', name: 'git_connect', requirements: ['provider' => '[a-z]{2,20}'], methods: ['POST'])]
    public function connect(string $provider, Request $request, GitProviderRegistry $registry): Response
    {
        if (!$this->isCsrfTokenValid('git-connect-'.$provider, $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
        $oauth = $registry->oauth($provider);
        if (!$oauth->isConfigured()) {
            throw GitProviderException::notConfigured($provider);
        }
        $state = bin2hex(random_bytes(32));
        $verifier = rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $request->getSession()->set(self::SESSION_KEY, ['provider' => $provider, 'state' => $state, 'verifier' => $verifier, 'at' => time()]);

        return $this->redirect($oauth->authorizationUrl($state, $challenge, $this->redirectUri($provider)));
    }

    #[Route('/git/{provider}/callback', name: 'git_callback', requirements: ['provider' => '[a-z]{2,20}'], methods: ['GET'])]
    public function callback(string $provider, Request $request, CompleteConnectionHandler $complete): Response
    {
        /** @var array{provider: string, state: string, verifier: string, at: int}|null $pending */
        $pending = $request->getSession()->get(self::SESSION_KEY);
        $request->getSession()->remove(self::SESSION_KEY);

        $state = $request->query->getString('state');
        if (null === $pending || $pending['provider'] !== $provider || '' === $state || !hash_equals($pending['state'], $state) || time() - $pending['at'] > 600) {
            $this->addFlash('error', 'La demande de connexion est invalide ou a expiré. Recommencez.');

            return $this->redirectToRoute('git_account');
        }
        if ($request->query->has('error')) {
            $this->addFlash('warning', 'Autorisation refusée sur '.ucfirst($provider).' : aucune connexion n\'a été créée.');

            return $this->redirectToRoute('git_account');
        }
        try {
            $connection = $complete($this->currentUser->id(), $provider, $request->query->getString('code'), $pending['verifier'], $this->redirectUri($provider));
            $this->addFlash('success', \sprintf('Compte %s « %s » connecté.', ucfirst($provider), $connection->accountLogin()));
        } catch (DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('git_account');
    }

    #[Route('/git/connections/{id}/revoke', name: 'git_revoke', methods: ['POST'])]
    public function revoke(string $id, Request $request, RevokeConnectionHandler $revoke): Response
    {
        if (!$this->isCsrfTokenValid('git-revoke-'.$id, $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
        $confirmed = $revoke($this->currentUser->id(), $id);
        $this->addFlash(
            $confirmed ? 'success' : 'warning',
            $confirmed
                ? 'Connexion révoquée chez le fournisseur et supprimée de la plateforme.'
                : 'Connexion supprimée de la plateforme. La révocation chez le fournisseur n\'a pas pu être confirmée : vérifiez les applications autorisées de votre compte.',
        );

        return $this->redirectToRoute('git_account', status: Response::HTTP_SEE_OTHER);
    }

    private function redirectUri(string $provider): string
    {
        return $this->generateUrl('git_callback', ['provider' => $provider], UrlGeneratorInterface::ABSOLUTE_URL);
    }
}
