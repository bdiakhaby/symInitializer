<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Http\EventListener;

use App\Shared\Domain\Exception\AccessDenied;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\NotFound;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Twig\Environment;

/**
 * Gestion centralisée des exceptions métier : message compréhensible,
 * code HTTP cohérent, lien de reprise. Les autres exceptions suivent
 * le traitement standard de Symfony (page d'erreur générique en prod).
 */
#[AsEventListener(event: KernelEvents::EXCEPTION)]
final readonly class DomainExceptionListener
{
    public function __construct(private Environment $twig)
    {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!$exception instanceof DomainException) {
            return;
        }

        $status = match (true) {
            $exception instanceof NotFound => Response::HTTP_NOT_FOUND,
            $exception instanceof AccessDenied => Response::HTTP_FORBIDDEN,
            default => Response::HTTP_UNPROCESSABLE_ENTITY,
        };

        $event->setResponse(new Response(
            $this->twig->render('shared/domain_error.html.twig', [
                'message' => $exception->getMessage(),
                'back' => $event->getRequest()->headers->get('referer'),
            ]),
            $status,
        ));
    }
}
