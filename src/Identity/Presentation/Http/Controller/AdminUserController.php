<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\SetUserEnabled;
use App\Identity\Application\Command\SetUserEnabledHandler;
use App\Identity\Application\Query\ListUsersHandler;
use App\Identity\Presentation\Security\CurrentUser;
use App\Shared\Application\Port\AuditTrail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin')]
final class AdminUserController extends AbstractController
{
    #[Route('/users', name: 'identity_admin_users', methods: ['GET'])]
    public function list(ListUsersHandler $listUsers, AuditTrail $audit): Response
    {
        return $this->render('identity/admin_users.html.twig', [
            'users' => $listUsers(),
            'audit' => $audit->latest(50),
        ]);
    }

    #[Route('/users/{id}/enabled', name: 'identity_admin_user_enabled', methods: ['POST'])]
    public function setEnabled(string $id, Request $request, SetUserEnabledHandler $handler, CurrentUser $currentUser): Response
    {
        if (!$this->isCsrfTokenValid('user-enabled-'.$id, $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
        $handler(new SetUserEnabled($currentUser->id(), $id, $request->getPayload()->getBoolean('enabled')));
        $this->addFlash('success', 'Utilisateur mis à jour.');

        return $this->redirectToRoute('identity_admin_users', status: Response::HTTP_SEE_OTHER);
    }
}
