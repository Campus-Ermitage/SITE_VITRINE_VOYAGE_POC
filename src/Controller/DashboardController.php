<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\SimulationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

// Routes déclarées dans config/routes.yaml (accès restreint à ROLE_USER via security.yaml)
class DashboardController extends AbstractController
{
    /** Page « Mes demandes ». */
    public function index(SimulationRepository $simulationRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        // Un admin est redirigé vers son propre espace, comme dans l'ancien dashboard.php
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_dashboard_admin');
        }

        return $this->render('dashboard/index.html.twig', [
            'simulations' => $simulationRepository->findByUserOrderedByDate($user),
        ]);
    }

    public function supprimer(
        int $id,
        Request $request,
        SimulationRepository $simulationRepository,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('supprimer_simulation_'.$id, (string) $request->request->get('csrf_token'))) {
            $this->addFlash('error', 'Action non autorisée (jeton invalide).');

            return $this->redirectToRoute('app_dashboard');
        }

        $simulation = $simulationRepository->find($id);

        // Suppression uniquement si la simulation appartient à l'utilisateur connecté
        if ($simulation && $simulation->getUser() === $this->getUser()) {
            $em->remove($simulation);
            $em->flush();
            $this->addFlash('success', 'La demande a été supprimée.');
        }

        return $this->redirectToRoute('app_dashboard');
    }
}