<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

// Routes déclarées dans config/routes.yaml (accès restreint à ROLE_USER via security.yaml)
class ProfilController extends AbstractController
{
    public function index(): Response
    {
        return $this->render('profil/index.html.twig');
    }

    public function modifierInfos(
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $em,
        CsrfTokenManagerInterface $csrfTokenManager,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $token = new CsrfToken('profil_infos', (string) $request->request->get('csrf_token'));
        if (!$csrfTokenManager->isTokenValid($token)) {
            $this->addFlash('erreur', 'Session expirée ou requête invalide. Merci de réessayer.');

            return $this->redirectToRoute('app_profil');
        }

        $prenom = trim((string) $request->request->get('prenom', ''));
        $nom = trim((string) $request->request->get('nom', ''));
        $email = trim((string) $request->request->get('email', ''));
        $existant = $userRepository->findOneByEmail($email);

        if ('' === $prenom || '' === $nom || '' === $email) {
            $this->addFlash('erreur', 'Le prénom, le nom et l\'email sont obligatoires.');
        } elseif (mb_strlen($prenom) > 100 || mb_strlen($nom) > 100 || mb_strlen($email) > 50) {
            $this->addFlash('erreur', 'Le prénom ou le nom (100 caractères max) ou l\'email (50 caractères max) est trop long.');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->addFlash('erreur', "L'adresse email n'est pas valide.");
        } elseif (null !== $existant && $existant !== $user) {
            $this->addFlash('erreur', 'Un compte existe déjà avec cet email.');
        } else {
            $user->setPrenom($prenom);
            $user->setNom($nom);
            $user->setEmail($email);
            $em->flush();

            $this->addFlash('succes', 'Vos informations ont été mises à jour.');
        }

        return $this->redirectToRoute('app_profil');
    }

    public function modifierMotDePasse(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $em,
        CsrfTokenManagerInterface $csrfTokenManager,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $token = new CsrfToken('profil_mot_de_passe', (string) $request->request->get('csrf_token'));
        if (!$csrfTokenManager->isTokenValid($token)) {
            $this->addFlash('erreur', 'Session expirée ou requête invalide. Merci de réessayer.');

            return $this->redirectToRoute('app_profil');
        }

        $actuel = (string) $request->request->get('password_actuel', '');
        $nouveau = (string) $request->request->get('password', '');
        $nouveau2 = (string) $request->request->get('password2', '');

        if ('' === $actuel || '' === $nouveau || '' === $nouveau2) {
            $this->addFlash('erreur', 'Tous les champs du mot de passe sont obligatoires.');
        } elseif (!$passwordHasher->isPasswordValid($user, $actuel)) {
            $this->addFlash('erreur', 'Le mot de passe actuel est incorrect.');
        } elseif ($nouveau !== $nouveau2) {
            $this->addFlash('erreur', 'Les nouveaux mots de passe ne correspondent pas.');
        } elseif (\strlen($nouveau) < 6) {
            $this->addFlash('erreur', 'Le mot de passe doit faire au moins 6 caractères.');
        } else {
            $user->setPassword($passwordHasher->hashPassword($user, $nouveau));
            $em->flush();

            $this->addFlash('succes', 'Votre mot de passe a été modifié.');
        }

        return $this->redirectToRoute('app_profil');
    }

    public function supprimerCompte(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $em,
        CsrfTokenManagerInterface $csrfTokenManager,
        Security $security,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $token = new CsrfToken('profil_supprimer', (string) $request->request->get('csrf_token'));
        if (!$csrfTokenManager->isTokenValid($token)) {
            $this->addFlash('erreur', 'Session expirée ou requête invalide. Merci de réessayer.');

            return $this->redirectToRoute('app_profil');
        }

        // Un administrateur ne peut pas supprimer son propre compte (évite de perdre l'accès admin)
        if ($user->isAdmin()) {
            $this->addFlash('erreur', 'Un compte administrateur ne peut pas être supprimé depuis cette page.');

            return $this->redirectToRoute('app_profil');
        }

        if (!$passwordHasher->isPasswordValid($user, (string) $request->request->get('password', ''))) {
            $this->addFlash('erreur', 'Mot de passe incorrect : le compte n\'a pas été supprimé.');

            return $this->redirectToRoute('app_profil');
        }

        // Suppression différée : compte bloqué tout de suite, effacé de la base 2 jours plus tard
        $user->demanderSuppression();
        $em->flush();
        $dateDefinitive = $user->getDateSuppressionDefinitive();

        // Déconnexion sans vérification CSRF (la requête vient déjà d'un formulaire protégé)
        $security->logout(false);

        $this->addFlash('succes', 'Votre compte est désactivé et sera supprimé définitivement le '
            .$dateDefinitive->format('d/m/Y à H:i').', avec toutes vos simulations.');

        return $this->redirectToRoute('app_accueil');
    }
}
