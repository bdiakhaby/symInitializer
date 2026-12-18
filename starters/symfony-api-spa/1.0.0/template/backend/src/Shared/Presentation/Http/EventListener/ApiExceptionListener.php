<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Http\EventListener;

use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\NotFoundException;
use App\Shared\Domain\Exception\UnauthorizedException;
use App\Shared\Presentation\Http\Problem\ProblemResponse;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Gestion centralisée des erreurs de l'API : chaque exception devient un « problem+json ».
 * Les erreurs inattendues (500) ne révèlent aucun détail technique hors mode debug.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: -10)]
final readonly class ApiExceptionListener
{
    public function __construct(
        private LoggerInterface $logger,
        #[Autowire('%kernel.debug%')] private bool $debug,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }
        $exception = $event->getThrowable();

        $response = match (true) {
            $exception instanceof NotFoundException => ProblemResponse::create(404, $exception->getMessage()),
            $exception instanceof UnauthorizedException => ProblemResponse::create(401, $exception->getMessage(), headers: ['WWW-Authenticate' => 'Bearer']),
            $exception instanceof DomainException => ProblemResponse::create(422, $exception->getMessage()),
            $exception instanceof HttpExceptionInterface => $this->fromHttpException($exception),
            default => null,
        };

        if (null === $response) {
            $this->logger->error('Erreur inattendue de l\'API', ['exception' => $exception]);
            $response = ProblemResponse::create(500, $this->debug ? $exception->getMessage() : 'Une erreur interne est survenue.');
        }
        $event->setResponse($response);
    }

    private function fromHttpException(HttpExceptionInterface&\Throwable $exception): ProblemResponse
    {
        $previous = $exception->getPrevious();
        if ($previous instanceof ValidationFailedException) {
            return ProblemResponse::create(422, 'Les données envoyées sont invalides.', self::violations($previous->getViolations()));
        }
        $status = $exception->getStatusCode();
        // Message d'une exception HTTP : affiché pour les erreurs client, masqué pour les erreurs serveur.
        $detail = $status < 500 || $this->debug ? $exception->getMessage() : null;

        return ProblemResponse::create($status, $detail, headers: $exception->getHeaders());
    }

    /**
     * @return list<array{property: string, message: string}>
     */
    private static function violations(ConstraintViolationListInterface $list): array
    {
        $violations = [];
        foreach ($list as $violation) {
            $violations[] = ['property' => $violation->getPropertyPath(), 'message' => (string) $violation->getMessage()];
        }

        return $violations;
    }
}
