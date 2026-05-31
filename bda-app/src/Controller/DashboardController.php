<?php

namespace App\Controller;

use App\Repository\FactureRepository;
use App\Repository\AuditFactureRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_dashboard', methods: ['GET'])]
    public function index(FactureRepository $factureRepository, AuditFactureRepository $auditRepository): Response
    {
        // Vérifier que l'utilisateur est connecté
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }
        
        // Récupérer les statistiques pour le dashboard
        $totalFactures = count($factureRepository->findAll());
        $statistics = $auditRepository->getStatistics();
        $audits = $auditRepository->findBy([], ['date_mise_a_jour' => 'DESC'], 5); // 5 dernières activités
        
        return $this->render('dashboard/index.html.twig', [
            'total_factures' => $totalFactures,
            'statistics' => $statistics,
            'audits' => $audits,
        ]);
    }
}
