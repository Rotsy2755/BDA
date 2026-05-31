<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Si l'utilisateur est déjà connecté, rediriger vers le dashboard
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        // Récupérer les erreurs de connexion
        $error = $authenticationUtils->getLastAuthenticationError();
        
        // Dernier identifiant saisi par l'utilisateur
        $lastUsername = $authenticationUtils->getLastUsername();

        // Utiliser le template standalone (SANS sidebar/topbar)
        return $this->render('security/login_standalone.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(Request $request): Response
    {
        // Détruire manuellement la session
        $session = $request->getSession();
        if ($session) {
            $session->clear();
            $session->invalidate(0);
        }
        
        // Ajouter message flash d'avertissement
        $this->addFlash('warning', '⚠️ Vous avez été déconnecté. Veuillez vous reconnecter pour accéder à l\'application.');
        
        // Rediriger vers login
        return $this->redirectToRoute('app_login');
    }
}
