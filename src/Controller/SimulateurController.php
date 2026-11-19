<?php

namespace App\Controller;

use App\Entity\Destination;
use App\Entity\Logement;
use App\Entity\Simulation;
use App\Entity\Theme;
use App\Entity\Transport;
use App\Entity\TypeActivite;
use App\Entity\TypeSejour;
use App\Entity\TypeVoyageur;
use App\Entity\User;
use App\Repository\DestinationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

// Routes déclarées dans config/routes.yaml
class SimulateurController extends AbstractController
{
    // -----------------------------------------------------------------
    // Étape 1 : simulateur rapide
    // -----------------------------------------------------------------
    public function rapide(
        Request $request,
        CsrfTokenManagerInterface $csrfTokenManager,
        DestinationRepository $destinationRepository,
    ): Response {
        // Régions proposées = régions présentes dans la table `destination` (liste blanche).
        $regions = $destinationRepository->findRegions();
        $erreur = null;
        $resume = null;

        if ($request->isMethod('POST')) {
            $token = new CsrfToken('simulation_rapide', (string) $request->request->get('csrf_token'));

            if (!$csrfTokenManager->isTokenValid($token)) {
                $erreur = 'Session expirée ou requête invalide. Merci de réessayer.';
            } elseif (!$request->request->getBoolean('rgpd')) {
                $erreur = "Merci d'accepter le traitement de vos données pour continuer.";
            } else {
                [$erreur, $resume] = $this->traiterEtapeRapide($request, $regions);
            }
        }

        return $this->render('simulateur/rapide.html.twig', [
            'erreur' => $erreur,
            'resume' => $resume,
            'regions' => $regions,
        ]);
    }

    /**
     * @param string[] $regions régions autorisées (issues de la table `destination`)
     *
     * @return array{0: ?string, 1: ?array} [erreur, résumé]
     */
    private function traiterEtapeRapide(Request $request, array $regions): array
    {
        $region = (string) $request->request->get('region', '');
        if (!\in_array($region, $regions, true)) {
            return ['Merci de choisir une destination valide.', null];
        }
        $destination = $region;

        $dateDepartStr = (string) $request->request->get('date-dep', '');
        $dateRetourStr = (string) $request->request->get('date-ret', '');
        $d1 = \DateTimeImmutable::createFromFormat('Y-m-d', $dateDepartStr);
        $d2 = \DateTimeImmutable::createFromFormat('Y-m-d', $dateRetourStr);

        if (!$d1 || !$d2 || $d1->format('Y-m-d') !== $dateDepartStr || $d2->format('Y-m-d') !== $dateRetourStr) {
            return ['Les dates doivent être valides.', null];
        }

        $aujourdHui = new \DateTimeImmutable('today');
        if ($d1 < $aujourdHui) {
            return ['La date de départ ne peut pas être dans le passé.', null];
        }
        if ($d2 < $d1) {
            return ['La date de retour doit être postérieure à la date de départ.', null];
        }
        if ($d1->diff($d2)->days > 90) {
            return ['La durée du séjour ne peut pas dépasser 90 jours.', null];
        }

        $budget = filter_var($request->request->get('budget'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 100, 'max_range' => 50000],
        ]);
        if (false === $budget) {
            return ['Le budget doit être un nombre entre 100 et 50 000 €.', null];
        }

        $voyageurs = filter_var($request->request->get('voyageurs'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 50],
        ]);
        if (false === $voyageurs) {
            return ['Le nombre de voyageurs doit être entre 1 et 50.', null];
        }

        $duree = $d1->diff($d2)->days;

        $preliminaire = [
            'region' => $region,
            'destination' => $destination,
            'dateDepart' => $dateDepartStr,
            'dateRetour' => $dateRetourStr,
            'budget' => $budget,
            'voyageurs' => $voyageurs,
            'duree' => $duree,
        ];

        $request->getSession()->set('simulation_preliminaire', $preliminaire);

        $resume = $preliminaire + [
            'dateDepartFr' => $d1->format('d/m/Y'),
            'dateRetourFr' => $d2->format('d/m/Y'),
            'budgetFormate' => number_format($budget, 0, ',', ' '),
        ];

        return [null, $resume];
    }

    // -----------------------------------------------------------------
    // Étape 2 : simulateur complet (utilisateur connecté requis)
    // -----------------------------------------------------------------
    public function complet(
        Request $request,
        CsrfTokenManagerInterface $csrfTokenManager,
        EntityManagerInterface $em,
        DestinationRepository $destinationRepository,
    ): Response {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login', ['continue' => 1]);
        }
        $session = $request->getSession();
        $simuPrelim = $session->get('simulation_preliminaire');

        if (!$simuPrelim) {
            return $this->redirectToRoute('app_simulateur_rapide');
        }

        $erreur = null;
        // Villes d'arrivée proposées = destinations de la région choisie à l'étape 1.
        $destinationsDisponibles = $destinationRepository->findBy(
            ['region' => (string) $simuPrelim['region']],
            ['ville' => 'ASC'],
        );

        if ($request->isMethod('POST')) {
            $token = new CsrfToken('simulation_complete', (string) $request->request->get('csrf_token'));

            if (!$csrfTokenManager->isTokenValid($token)) {
                $erreur = 'Session expirée ou requête invalide. Merci de réessayer.';
            } else {
                $erreur = $this->traiterEtapeComplete($request, $simuPrelim, $destinationsDisponibles, $em);
                if (null === $erreur) {
                    $session->remove('simulation_preliminaire');

                    return $this->redirectToRoute('app_simulateur_envoyee');
                }
            }
        }

        return $this->render('simulateur/complet.html.twig', [
            'erreur' => $erreur,
            'simuPrelim' => $simuPrelim,
            // Listes proposées = contenu des tables de référence, dans l'ordre d'insertion.
            'typesSejour' => $em->getRepository(TypeSejour::class)->findBy([], ['id' => 'ASC']),
            'transports' => $em->getRepository(Transport::class)->findBy([], ['id' => 'ASC']),
            'hebergements' => $em->getRepository(Logement::class)->findBy([], ['id' => 'ASC']),
            'rythmes' => $em->getRepository(Theme::class)->findBy([], ['id' => 'ASC']),
            'interetsDisponibles' => $em->getRepository(TypeActivite::class)->findBy([], ['id' => 'ASC']),
            'destinationsDisponibles' => $destinationsDisponibles,
        ]);
    }

    /** @param Destination[] $destinationsDisponibles destinations de la région choisie (table `destination`) */
    private function traiterEtapeComplete(Request $request, array $simuPrelim, array $destinationsDisponibles, EntityManagerInterface $em): ?string
    {
        $bebes = filter_var($request->request->get('bebes'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 20]]);
        $enfants = filter_var($request->request->get('enfants'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 20]]);
        $adultes = filter_var($request->request->get('adultes'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 20]]);
        $seniors = filter_var($request->request->get('seniors'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 20]]);

        if (false === $bebes || false === $enfants || false === $adultes || false === $seniors) {
            return 'Merci de renseigner correctement la composition du groupe.';
        }

        $totalGroupe = $bebes + $enfants + $adultes + $seniors;
        if ($totalGroupe !== (int) $simuPrelim['voyageurs']) {
            return "Le total des voyageurs ({$totalGroupe}) ne correspond pas au nombre annoncé initialement ({$simuPrelim['voyageurs']}).";
        }

        if (($adultes + $seniors) < 1) {
            return 'Le groupe doit compter au moins un adulte ou un senior (personne responsable).';
        }

        // Les listes déroulantes envoient l'identifiant de la ligne choisie dans chaque table.
        $typeSejourRef = $em->find(TypeSejour::class, $request->request->getInt('type_sejour'));
        $transportRef = $em->find(Transport::class, $request->request->getInt('transport'));
        $logementRef = $em->find(Logement::class, $request->request->getInt('hebergement'));

        if (null === $typeSejourRef) {
            return 'Type de séjour invalide.';
        }
        if (null === $transportRef) {
            return 'Type de transport invalide.';
        }
        if (null === $logementRef) {
            return "Type d'hébergement invalide.";
        }

        $villeDepart = trim((string) $request->request->get('ville_depart', ''));
        $regexVille = '/^[A-Za-zÀ-ÿ\s\-\']{2,100}$/u';

        if (!preg_match($regexVille, $villeDepart)) {
            return 'Ville de départ invalide.';
        }

        // La liste déroulante envoie l'IdDestination : il doit appartenir à la région choisie.
        $idDestination = $request->request->getInt('destination');
        $destinationRef = null;
        foreach ($destinationsDisponibles as $destination) {
            if ($destination->getId() === $idDestination) {
                $destinationRef = $destination;
                break;
            }
        }
        if (null === $destinationRef) {
            return "Merci de choisir une ville d'arrivée parmi la liste proposée.";
        }

        $animaux = trim((string) $request->request->get('animaux', ''));
        if (mb_strlen($animaux) > 100) {
            return 'Le champ animaux est trop long.';
        }

        // Pas de notion de "thème" dans le formulaire actuel : on y stocke le rythme de voyage,
        // qui est la donnée la plus proche d'une catégorisation globale du séjour (voir Simulation.php).
        $themeRef = $em->find(Theme::class, $request->request->getInt('rythme'));
        if (null === $themeRef) {
            return 'Merci de choisir un rythme de voyage valide.';
        }

        // Centres d'intérêt cochés (IdType) : seuls ceux présents dans `type_activite` sont gardés.
        $idsInterets = array_map('intval', $request->request->all('interets'));
        $interets = $idsInterets ? $em->getRepository(TypeActivite::class)->findBy(['id' => $idsInterets]) : [];

        $attentes = trim((string) $request->request->get('attentes', ''));
        if (mb_strlen($attentes) > 500) {
            return 'Le champ attentes est trop long (500 caractères max).';
        }

        $aBesoinsSpecifiques = $request->request->getBoolean('a_besoins_specifiques');
        $besoinsSpecifiques = trim((string) $request->request->get('besoins_specifiques', ''));
        $consentementBesoins = $request->request->getBoolean('consentement_besoins');

        if ($aBesoinsSpecifiques && '' !== $besoinsSpecifiques) {
            if (mb_strlen($besoinsSpecifiques) > 1000) {
                return 'Le champ besoins spécifiques est trop long (1000 caractères max).';
            }
            if (!$consentementBesoins) {
                return 'Merci de cocher la case de consentement pour transmettre vos besoins spécifiques.';
            }
        } else {
            $besoinsSpecifiques = '';
        }

        $telephone = trim((string) $request->request->get('telephone', ''));
        if (!preg_match('/^(0|\+33)[1-9](\s?\d{2}){4}$/', $telephone)) {
            return 'Merci de saisir un numéro de téléphone français valide.';
        }

        /** @var User $user */
        $user = $this->getUser();

        // Le téléphone n'existe qu'une fois par compte (table `utilisateur`), pas par simulation :
        // on met à jour celui du compte plutôt que de le perdre.
        $user->setTelephone($telephone);

        $simulation = new Simulation();
        $simulation->setUser($user)
            ->setDestinationRef($destinationRef)
            ->setTheme($themeRef)
            ->setLogement($logementRef)
            ->setTransportRef($transportRef)
            ->setDateSoumission(new \DateTimeImmutable())
            ->setDateDepart(new \DateTimeImmutable($simuPrelim['dateDepart']))
            ->setDateRetour(new \DateTimeImmutable($simuPrelim['dateRetour']))
            ->setBudget((int) $simuPrelim['budget'])
            ->setTypeSejour($typeSejourRef)
            ->setVilleDepart($villeDepart)
            ->setVilleArrivee($destinationRef->getVille())
            ->setAttentes('' !== $attentes ? $attentes : null)
            ->setBesoinsSpecifiques('' !== $besoinsSpecifiques ? $besoinsSpecifiques : null)
            ->setAnimaux('' !== $animaux ? $animaux : null)
            ->setStatut('en_attente')
            ->setDateEnvoi(new \DateTimeImmutable());

        // Centres d'intérêt choisis -> table de liaison `inclu_type`.
        foreach ($interets as $typeActivite) {
            $simulation->addTypeActivite($typeActivite);
        }

        // Composition du groupe -> table de liaison `inclu_voyageur` (nombre par catégorie
        // dans `nbre_voyageur`).
        $composition = [
            'Bébé' => $bebes,
            'Enfant' => $enfants,
            'Adulte' => $adultes,
            'Senior' => $seniors,
        ];

        $em->wrapInTransaction(function () use ($em, $simulation, $composition): void {
            // La clé primaire de `inclu_voyageur` contient IdSimulation et IdVoyageur :
            // ils doivent exister avant d'insérer la composition, d'où ce premier flush.
            $typesVoyageur = [];
            foreach ($composition as $libelle => $nombre) {
                if ($nombre > 0) {
                    $typesVoyageur[$libelle] = $em->getRepository(TypeVoyageur::class)->findOneOrCreate($em, $libelle);
                }
            }
            $em->persist($simulation);
            $em->flush();

            foreach ($typesVoyageur as $libelle => $typeVoyageur) {
                $simulation->addVoyageur($typeVoyageur, $composition[$libelle]);
            }
            $em->flush();
        });

        // --- Email de confirmation (désactivé temporairement, comme dans l'ancien projet) ---
        // Pour réactiver : injecter MailerInterface et envoyer un message ici.

        return null;
    }

    public function envoyee(): Response
    {
        // Page de confirmation réservée aux membres connectés
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        return $this->render('simulateur/envoyee.html.twig');
    }
}
