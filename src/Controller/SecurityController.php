<?php

namespace App\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

// Routes déclarées dans config/routes.yaml
class SecurityController extends AbstractController
{
    public function login(Request $request, AuthenticationUtils $authenticationUtils, UserRepository $userRepository): Response
    {
        // Si déjà connecté, on redirige comme dans l'ancien login.php
        if ($this->getUser()) {
            return $this->redirectToRoute($this->isGranted('ROLE_ADMIN') ? 'app_dashboard_admin' : 'app_dashboard');
        }

        // Efface les comptes dont la suppression date de plus de 2 jours
        $userRepository->purgerComptesSupprimes();

        $erreur = $authenticationUtils->getLastAuthenticationError();
        $lastEmail = $authenticationUtils->getLastUsername();
        $expire = $request->query->getBoolean('expire');

        // "continue" : l'utilisateur a été redirigé ici depuis le simulateur complet
        // (soit via ?continue=1, soit via la cible mémorisée par le firewall Symfony).
        $continue = $request->query->getBoolean('continue');

        $messageErreur = null;
        if ($erreur instanceof CustomUserMessageAccountStatusException) {
            $messageErreur = $erreur->getMessageKey();
        } elseif (null !== $erreur) {
            $messageErreur = 'Identifiants incorrects.';
        }

        return $this->render('security/login.html.twig', [
            'erreur' => $messageErreur,
            'last_email' => $lastEmail,
            'continue' => $continue,
            'expire' => $expire,
        ]);
    }
}
