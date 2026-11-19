<?php

namespace App\Controller;

use App\Entity\JournalAdmin;
use App\Entity\User;
use App\Repository\JournalAdminRepository;
use App\Repository\SimulationRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

// Routes déclarées dans config/routes.yaml (accès restreint à ROLE_ADMIN via security.yaml)
class DashboardAdminController extends AbstractController
{
    /** Page « Demandes de voyage ». */
    public function index(SimulationRepository $simulationRepository, JournalAdminRepository $journalRepository): Response
    {
        return $this->render('dashboard_admin/index.html.twig', [
            'demandes' => $simulationRepository->findAllOrderedByDate(),
            'traitements' => $journalRepository->derniersTraitementsDemandes(),
        ]);
    }

    public function changerStatut(
        int $id,
        Request $request,
        SimulationRepository $simulationRepository,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('changer_statut_'.$id, (string) $request->request->get('csrf_token'))) {
            $this->addFlash('error', 'Action non autorisée (jeton invalide).');

            return $this->redirectToRoute('app_dashboard_admin');
        }

        $statut = (string) $request->request->get('statut', '');

        // L'admin ne peut que valider ou refuser (« en_attente » est le statut de création)
        $simulation = \in_array($statut, ['validé', 'refusé'], true) ? $simulationRepository->find($id) : null;
        if (!$simulation) {
            return $this->redirectToRoute('app_dashboard_admin');
        }

        if ($simulation->getStatut() === $statut) {
            $this->addFlash('error', 'Cette demande a déjà ce statut.');

            return $this->redirectToRoute('app_dashboard_admin');
        }

        /** @var User $admin */
        $admin = $this->getUser();
        $client = $simulation->getUser();

        $simulation->setStatut($statut);
        $em->persist(new JournalAdmin(
            $admin,
            'validé' === $statut ? JournalAdmin::ACTION_DEMANDE_VALIDEE : JournalAdmin::ACTION_DEMANDE_REFUSEE,
            \sprintf(
                'Demande n°%d – %s (%s)',
                $simulation->getId(),
                $simulation->getDestinationRef()?->getVille() ?? '?',
                $client ? $client->getNomComplet() : 'compte supprimé'
            ),
            JournalAdmin::CIBLE_DEMANDE,
            $simulation->getId()
        ));
        $em->flush();

        $this->addFlash('success', 'validé' === $statut ? 'La demande a été validée.' : 'La demande a été refusée.');

        return $this->redirectToRoute('app_dashboard_admin');
    }

    /** Page « Gestion des comptes » : administrateurs d'un côté, utilisateurs de l'autre. */
    public function users(UserRepository $userRepository): Response
    {
        // Efface définitivement les comptes dont la suppression date de plus de 2 jours
        $userRepository->purgerComptesSupprimes();

        $comptes = $userRepository->findBy([], ['dateInscription' => 'ASC', 'id' => 'ASC']);

        return $this->render('dashboard_admin/users.html.twig', [
            'admins' => array_values(array_filter($comptes, static fn (User $u) => $u->isAdmin())),
            'clients' => array_values(array_filter($comptes, static fn (User $u) => !$u->isAdmin())),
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

        /** @var User $admin */
        $admin = $this->getUser();

        if ($user->isAdminPrincipal()) {
            $this->addFlash('error', 'Le compte administrateur principal ne peut pas être supprimé.');

            return $this->redirectToRoute('app_admin_users');
        }

        if ($user->isAdmin() && !$admin->isAdminPrincipal()) {
            $this->addFlash('error', 'Seul l\'administrateur principal peut supprimer un compte administrateur.');

            return $this->redirectToRoute('app_admin_users');
        }

        if ($user->isSuppressionDemandee()) {
            $this->addFlash('error', 'La suppression de ce compte est déjà programmée.');

            return $this->redirectToRoute('app_admin_users');
        }

        // Suppression différée : compte bloqué tout de suite, effacé de la base 2 jours plus tard
        $user->demanderSuppression();
        $em->persist(new JournalAdmin(
            $admin,
            JournalAdmin::ACTION_COMPTE_SUPPRIME,
            \sprintf('%s (%s)', $user->getNomComplet(), $user->getEmail()),
            JournalAdmin::CIBLE_COMPTE,
            $user->getId()
        ));
        $em->flush();

        $this->addFlash('success', 'Le compte est désactivé et sera supprimé définitivement le '
            .$user->getDateSuppressionDefinitive()->format('d/m/Y à H:i').'.');

        return $this->redirectToRoute('app_admin_users');
    }

    public function changerRole(User $user, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('role_user_'.$user->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Action non autorisée (jeton invalide).');

            return $this->redirectToRoute('app_admin_users');
        }

        /** @var User $admin */
        $admin = $this->getUser();

        if (!$admin->isAdminPrincipal()) {
            $this->addFlash('error', 'Seul l\'administrateur principal peut modifier les rôles.');

            return $this->redirectToRoute('app_admin_users');
        }

        $role = (string) $request->request->get('role', '');
        if (!\in_array($role, ['admin', 'user'], true)) {
            $this->addFlash('error', 'Rôle inconnu.');

            return $this->redirectToRoute('app_admin_users');
        }

        if ($user === $this->getUser()) {
            $this->addFlash('error', 'Tu ne peux pas modifier ton propre rôle.');

            return $this->redirectToRoute('app_admin_users');
        }

        if ($user->isSuppressionDemandee()) {
            $this->addFlash('error', 'Ce compte est en cours de suppression : son rôle ne peut plus être modifié.');

            return $this->redirectToRoute('app_admin_users');
        }

        $ancien = $user->isAdmin() ? 'admin' : 'user';
        if ($ancien === $role) {
            $this->addFlash('error', 'Ce compte a déjà ce rôle.');

            return $this->redirectToRoute('app_admin_users');
        }

        $libelles = ['admin' => 'administrateur', 'user' => 'client'];

        // Le compte modifié est déconnecté automatiquement (User::isEqualTo détecte le changement de rôle)
        $user->setRole($role);
        $em->persist(new JournalAdmin(
            $admin,
            JournalAdmin::ACTION_ROLE_MODIFIE,
            \sprintf('%s (%s) : %s → %s', $user->getNomComplet(), $user->getEmail(), $libelles[$ancien], $libelles[$role]),
            JournalAdmin::CIBLE_COMPTE,
            $user->getId()
        ));
        $em->flush();

        $this->addFlash('success', \sprintf('%s est maintenant %s.', $user->getNomComplet() ?: $user->getEmail(), $libelles[$role]));

        return $this->redirectToRoute('app_admin_users');
    }

    /** Page « Journal d'activité ». */
    public function journal(JournalAdminRepository $journalRepository): Response
    {
        return $this->render('dashboard_admin/journal.html.twig', [
            'entrees' => $journalRepository->findRecents(),
        ]);
    }
}
