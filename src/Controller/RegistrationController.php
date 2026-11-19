<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

// Routes déclarées dans config/routes.yaml
class RegistrationController extends AbstractController
{
    public function register(
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
        CsrfTokenManagerInterface $csrfTokenManager,
        \Doctrine\ORM\EntityManagerInterface $em,
        Security $security,
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        $continue = $request->query->getBoolean('continue');
        $erreur = null;

        if ($request->isMethod('POST')) {
            $token = new CsrfToken('inscription', (string) $request->request->get('csrf_token'));

            if (!$csrfTokenManager->isTokenValid($token)) {
                $erreur = 'Session expirée ou requête invalide. Merci de réessayer.';
            } elseif (!$request->request->getBoolean('rgpd')) {
                $erreur = "Merci d'accepter les CGU et la politique de confidentialité.";
            } else {
                $prenom = trim((string) $request->request->get('prenom', ''));
                $nom = trim((string) $request->request->get('nom', ''));
                $email = trim((string) $request->request->get('email', ''));
                $password = (string) $request->request->get('password', '');
                $password2 = (string) $request->request->get('password2', '');

                if ('' === $prenom || '' === $nom || '' === $email || '' === $password || '' === $password2) {
                    $erreur = 'Tous les champs sont obligatoires.';
                } elseif (mb_strlen($prenom) > 100 || mb_strlen($nom) > 100 || mb_strlen($email) > 50) {
                    $erreur = 'Le prénom ou le nom (100 caractères max) ou l\'email (50 caractères max) est trop long.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $erreur = "L'adresse email n'est pas valide.";
                } elseif ($password !== $password2) {
                    $erreur = 'Les mots de passe ne correspondent pas.';
                } elseif (\strlen($password) < 6) {
                    $erreur = 'Le mot de passe doit faire au moins 6 caractères.';
                } elseif (null !== $userRepository->findOneByEmail($email)) {
                    $erreur = 'Un compte existe déjà avec cet email.';
                } else {
                    $user = new User();
                    $user->setPrenom($prenom);
                    $user->setNom($nom);
                    $user->setEmail($email);
                    $user->setRole('user');
                    $user->setPassword($passwordHasher->hashPassword($user, $password));

                    $em->persist($user);
                    $em->flush();

                    $security->login($user, 'form_login', 'main');

                    if ($continue) {
                        return $this->redirectToRoute('app_simulateur_complet');
                    }

                    return $this->redirectToRoute('app_dashboard');
                }
            }
        }

        return $this->render('registration/register.html.twig', [
            'erreur' => $erreur,
            'continue' => $continue,
        ]);
    }
}
