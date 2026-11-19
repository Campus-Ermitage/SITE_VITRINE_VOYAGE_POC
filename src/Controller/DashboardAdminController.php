<?php

namespace App\Controller;

use App\Entity\Simulation;
use App\Entity\User;
use App\Repository\SimulationRepository;
use App\Repository\UserRepository;
use App\Repository\UserSuppressionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

// Routes déclarées dans config/routes.yaml (accès restreint à ROLE_ADMIN via security.yaml)
class DashboardAdminController extends AbstractController
{
    public function index(SimulationRepository $simulationRepository): Response
    {
        return $this->render('dashboard_admin/index.html.twig', [
            'demandes' => $simulationRepository->findAllOrderedByDate(),
        ]);
    }

    public function changerStatut(
        int $id,
        Request $request,
        SimulationRepository $simulationRepository,
        EntityManagerInterface $em,
        CsrfTokenManagerInterface $csrfTokenManager,
    ): Response {
        $token = new CsrfToken('changer_statut_'.$id, (string) $request->request->get('csrf_token'));
        if (!$csrfTokenManager->isTokenValid($token)) {
            return $this->redirectToRoute('app_dashboard_admin');
        }

        $statut = (string) $request->request->get('statut', '');

        if (\in_array($statut, Simulation::STATUTS, true)) {
            $simulation = $simulationRepository->find($id);
            if ($simulation) {
                $simulation->setStatut($statut);
                $em->flush();
            }
        }

        return $this->redirectToRoute('app_dashboard_admin');
    }

    public function users(
        UserRepository $userRepository,
        UserSuppressionRepository $suppressionRepository,
    ): Response {
        $suppressionRepository->purgerAnciennes();

        return $this->render('dashboard_admin/users.html.twig', [
            'users' => $userRepository->findBy([], ['dateInscription' => 'DESC']),
            'suppressions' => $suppressionRepository->findBy([], ['deletedAt' => 'DESC']),
        ]);
    }

    public function deleteUser(User $user, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete_user_'.$user->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Action non autorisée (jeton invalide).');

            return $this->redirectToRoute('app_admin_users');
        }

        if ($user === $this->getUser()) {
            $this->addFlash('error', 'Tu ne peux pas supprimer ton propre compte admin ici.');

            return $this->redirectToRoute('app_admin_users');
        }

        $em->remove($user);
        $em->flush();

        $this->addFlash('success', 'Le compte a bien été supprimé.');

        return $this->redirectToRoute('app_admin_users');
    }
}
