<?php

namespace App\Controller;

use App\Entity\Facture;
use App\Form\FactureType;
use App\Repository\FactureRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/facture')]
class FactureController extends AbstractController
{
    #[Route(name: 'app_facture_index', methods: ['GET'])]
    public function index(FactureRepository $factureRepository): Response
    {
        // Réservé aux utilisateurs (ROLE_USER uniquement, pas ROLE_ADMIN)
        if ($this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', "Cette section est réservée aux utilisateurs. Les administrateurs peuvent consulter l'audit.");
            return $this->redirectToRoute('app_audit_index');
        }
        
        // Récupérer toutes les factures triées par date décroissante (plus récentes en haut)
        $factures = $factureRepository->findBy([], ['date_facture' => 'DESC']);
        
        return $this->render('facture/index.html.twig', [
            'factures' => $factures,
        ]);
    }

    #[Route('/new', name: 'app_facture_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        // Réservé aux utilisateurs (pas aux admins)
        if ($this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', 'Action réservée aux utilisateurs. Les administrateurs ne peuvent pas créer de factures.');
            return $this->redirectToRoute('app_audit_index');
        }
        
        $facture = new Facture();
        $form = $this->createForm(FactureType::class, $facture);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $entityManager->persist($facture);
                $entityManager->flush();

                $this->addFlash('success', 'Facture créée avec succès!');

                return $this->redirectToRoute('app_facture_index', [], Response::HTTP_SEE_OTHER);
            } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
                $this->addFlash('error', 'Une facture avec ce nom existe déjà. Veuillez utiliser un nom différent.');
            } catch (\Exception $e) {
                $this->addFlash('error', 'Une erreur est survenue lors de la création de la facture.');
            }
        }

        return $this->render('facture/new.html.twig', [
            'facture' => $facture,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_facture_show', methods: ['GET'])]
    public function show(Facture $facture): Response
    {
        // Réservé aux utilisateurs
        if ($this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', "Cette section est réservée aux utilisateurs.");
            return $this->redirectToRoute('app_audit_index');
        }
        
        return $this->render('facture/show.html.twig', [
            'facture' => $facture,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_facture_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Facture $facture, EntityManagerInterface $entityManager): Response
    {
        // Réservé aux utilisateurs (pas aux admins)
        if ($this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', 'Action réservée aux utilisateurs. Les administrateurs ne peuvent pas modifier les factures.');
            return $this->redirectToRoute('app_audit_index');
        }
        
        $form = $this->createForm(FactureType::class, $facture);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $entityManager->flush();

                $this->addFlash('success', 'Facture modifiée avec succès!');

                return $this->redirectToRoute('app_facture_index', [], Response::HTTP_SEE_OTHER);
            } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
                $this->addFlash('error', 'Une facture avec ce nom existe déjà. Veuillez utiliser un nom différent.');
            } catch (\Exception $e) {
                $this->addFlash('error', 'Une erreur est survenue lors de la modification de la facture.');
            }
        }

        return $this->render('facture/edit.html.twig', [
            'facture' => $facture,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_facture_delete', methods: ['POST'])]
    public function delete(Request $request, Facture $facture, EntityManagerInterface $entityManager): Response
    {
        // Vérifier que seul un utilisateur peut supprimer (pas admin)
        if ($this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', 'Action réservée aux utilisateurs. Les administrateurs ne peuvent pas supprimer les factures.');
            return $this->redirectToRoute('app_facture_index');
        }
        
        // Suppression simple sans vérification CSRF stricte (pour développement)
        // Dans un environnement de production, vous devriez activer CSRF
        $entityManager->remove($facture);
        $entityManager->flush();
        
        $this->addFlash('success', 'Facture supprimée avec succès!');

        return $this->redirectToRoute('app_facture_index', [], Response::HTTP_SEE_OTHER);
    }
}
