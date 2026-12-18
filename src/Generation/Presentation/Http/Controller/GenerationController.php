<?php

declare(strict_types=1);

namespace App\Generation\Presentation\Http\Controller;

use App\Catalog\Application\Query\GetStarterVersionHandler;
use App\Catalog\Application\Query\ListStartersHandler;
use App\Generation\Application\Command\RetryGenerationHandler;
use App\Generation\Application\Query\GetGenerationHandler;
use App\Generation\Domain\Port\SyncLogRepository;
use App\GitProvider\Application\Query\GitAccountQueries;
use App\Identity\Presentation\Security\CurrentUser;
use App\Shared\Domain\Exception\DomainException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Tableau de bord, suivi, résultat et historique des générations (écrans 3, 11, 12, 13).
 */
final class GenerationController extends AbstractController
{
    private const string UUID = '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}';

    public function __construct(private readonly GetGenerationHandler $generations, private readonly CurrentUser $currentUser)
    {
    }

    #[Route('/dashboard', name: 'generation_dashboard', methods: ['GET'])]
    public function dashboard(ListStartersHandler $starters, GitAccountQueries $gitAccounts): Response
    {
        $userId = $this->currentUser->id();

        return $this->render('generation/dashboard.html.twig', [
            'generations' => \array_slice($this->generations->history($userId), 0, 5),
            'starters' => $starters(),
            'connections' => $gitAccounts->connections($userId),
        ]);
    }

    #[Route('/generations', name: 'generation_history', methods: ['GET'])]
    public function history(SyncLogRepository $syncLog): Response
    {
        $userId = $this->currentUser->id();

        return $this->render('generation/history.html.twig', [
            'generations' => $this->generations->history($userId),
            'sync_log' => $syncLog->forOwner($userId, 50),
        ]);
    }

    #[Route('/generations/{id}', name: 'generation_show', requirements: ['id' => self::UUID], methods: ['GET'])]
    public function show(string $id, GetStarterVersionHandler $starters): Response
    {
        $generation = ($this->generations)($this->currentUser->id(), $id);
        // Libellés des options : la version du starter peut ne plus être maintenue, d'où le repli sur les clés brutes.
        try {
            $starter = $starters($generation->request->starterId, $generation->request->starterVersion, maintainedOnly: false);
        } catch (DomainException) {
            $starter = null;
        }

        return $this->render('generation/show.html.twig', ['generation' => $generation, 'starter' => $starter]);
    }

    #[Route('/generations/{id}/progress', name: 'generation_progress', requirements: ['id' => self::UUID], methods: ['GET'])]
    public function progress(string $id): Response
    {
        return $this->render('generation/_progress.html.twig', ['generation' => ($this->generations)($this->currentUser->id(), $id)]);
    }

    #[Route('/generations/{id}/download/{project}', name: 'generation_download', requirements: ['id' => self::UUID, 'project' => '[a-z0-9][a-z0-9-]{0,100}'], methods: ['GET'])]
    public function download(string $id, string $project): BinaryFileResponse
    {
        $generation = ($this->generations)($this->currentUser->id(), $id);
        foreach ($generation->projects as $candidate) {
            if ($candidate['name'] === $project && is_file($candidate['archive'])) {
                return $this->file($candidate['archive'], $project.'.zip', ResponseHeaderBag::DISPOSITION_ATTACHMENT);
            }
        }

        throw $this->createNotFoundException('Archive indisponible (expirée ou inexistante) : relancez la génération.');
    }

    #[Route('/generations/{id}/retry', name: 'generation_retry', requirements: ['id' => self::UUID], methods: ['POST'])]
    public function retry(string $id, Request $request, RetryGenerationHandler $retry): Response
    {
        if (!$this->isCsrfTokenValid('generation-retry-'.$id, $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
        $retry($this->currentUser->id(), $id);
        $this->addFlash('info', 'Génération relancée.');

        return $this->redirectToRoute('generation_show', ['id' => $id], Response::HTTP_SEE_OTHER);
    }
}
