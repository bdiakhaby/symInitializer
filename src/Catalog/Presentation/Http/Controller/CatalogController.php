<?php

declare(strict_types=1);

namespace App\Catalog\Presentation\Http\Controller;

use App\Catalog\Application\Query\GetStarterVersionHandler;
use App\Catalog\Application\Query\ListStartersHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Pages publiques (cahier des charges §6.1) : accueil, catalogue et détail d'un starter.
 */
final class CatalogController extends AbstractController
{
    public function __construct(private readonly ListStartersHandler $listStarters)
    {
    }

    #[Route('/', name: 'catalog_home', methods: ['GET'])]
    public function home(): Response
    {
        return $this->render('catalog/home.html.twig', ['starters' => ($this->listStarters)()]);
    }

    #[Route('/starters', name: 'catalog_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('catalog/index.html.twig', ['starters' => ($this->listStarters)()]);
    }

    #[Route('/starters/{starterId}', name: 'catalog_show', requirements: ['starterId' => '[a-z][a-z0-9-]{1,40}'], methods: ['GET'])]
    public function show(string $starterId, GetStarterVersionHandler $starters): Response
    {
        return $this->render('catalog/show.html.twig', ['starter' => $starters->card($starterId)]);
    }
}
