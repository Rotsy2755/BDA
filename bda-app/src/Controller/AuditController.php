<?php

namespace App\Controller;

use App\Repository\AuditFactureRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/audit')]
class AuditController extends AbstractController
{
    #[Route(name: 'app_audit_index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN', message: "Seuls les administrateurs peuvent accéder à l'audit")]
    public function index(Request $request, AuditFactureRepository $auditRepository): Response
    {
        // Get filters from request
        $filters = [
            'type_action' => $request->query->get('type_action'),
            'date_debut' => $request->query->get('date_debut') ? new \DateTime($request->query->get('date_debut')) : null,
            'date_fin' => $request->query->get('date_fin') ? new \DateTime($request->query->get('date_fin')) : null,
            'utilisateur' => $request->query->get('utilisateur'),
        ];

        // Get filtered audits
        $audits = $auditRepository->findWithFilters($filters);

        // Get statistics
        $statistics = $auditRepository->getStatistics();

        return $this->render('audit/index.html.twig', [
            'audits' => $audits,
            'statistics' => $statistics,
            'filters' => $filters,
        ]);
    }
}
