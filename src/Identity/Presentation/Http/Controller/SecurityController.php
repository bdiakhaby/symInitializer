<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\RegisterUser;
use App\Identity\Application\Command\RegisterUserHandler;
use App\Identity\Domain\Exception\EmailAlreadyUsed;
use App\Identity\Presentation\Form\RegistrationType;
use LogicException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/login', name: 'identity_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if (null !== $this->getUser()) {
            return $this->redirectToRoute('generation_dashboard');
        }

        return $this->render('identity/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/logout', name: 'identity_logout', methods: ['GET'])]
    public function logout(): never
    {
        throw new LogicException('Intercepté par le pare-feu.');
    }

    #[Route('/register', name: 'identity_register', methods: ['GET', 'POST'])]
    public function register(Request $request, RegisterUserHandler $registerUser): Response
    {
        if (null !== $this->getUser()) {
            return $this->redirectToRoute('generation_dashboard');
        }

        $form = $this->createForm(RegistrationType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array{email: string, password: string} $data */
            $data = $form->getData();
            try {
                $registerUser(new RegisterUser($data['email'], $data['password']));
                $this->addFlash('success', 'Compte créé. Vous pouvez vous connecter.');

                return $this->redirectToRoute('identity_login');
            } catch (EmailAlreadyUsed $e) {
                $form->get('email')->addError(new FormError($e->getMessage()));
            }
        }

        return $this->render('identity/register.html.twig', ['form' => $form]);
    }
}
