<?php

namespace App\Controller;

use App\Entity\Destination;
use App\Entity\Logement;
use App\Entity\Simulation;
use App\Entity\Theme;
use App\Entity\Transport;
use App\Entity\TypeActivite;
use App\Entity\TypeVoyageur;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

// Routes déclarées dans config/routes.yaml
class SimulateurController extends AbstractController
{
    /** Régions autorisées (liste blanche, identique à l'ancien projet). */
    private const REGIONS = [
        'provence' => 'Provence',
        'cote-azur' => "Côte d'Azur",
        'pays-basque' => 'Pays Basque',
        'occitanie' => 'Occitanie',
        'corse' => 'Corse',
    ];

    private const TYPES_SEJOUR = ['aventure', 'nature', 'sportif', 'itinerance'];
    private const TRANSPORTS = ['avion', 'voiture', 'train', 'velo'];
    private const HEBERGEMENTS = ['hotel', 'camping_luxe', 'tente', 'maison'];
    private const RYTHMES = ['tranquille', 'modere', 'soutenu'];
    private const INTERETS = ['gastronomie', 'culture', 'nature', 'plage', 'sport', 'vie-nocturne'];
    /** Villes d'arrivée proposées selon la région choisie à l'étape 1. */
    private const VILLES_PAR_REGION = [
        'provence' => ['Aix-en-Provence', 'Marseille', 'Avignon', 'Gordes', 'Arles'],
        'cote-azur' => ['Nice', 'Cannes', 'Antibes', 'Saint-Tropez', 'Menton'],
        'pays-basque' => ['Biarritz', 'Bayonne', 'Saint-Jean-de-Luz', 'Anglet', 'Hendaye'],
        'occitanie' => ['Montpellier', 'Toulouse', 'Carcassonne', 'Nîmes', 'Perpignan'],
        'corse' => ['Ajaccio', 'Bastia', 'Bonifacio', 'Porto-Vecchio', 'Calvi'],
    ];

    // -----------------------------------------------------------------
    // Étape 1 : simulateur rapide
    // -----------------------------------------------------------------
    public function rapide(Request $request, CsrfTokenManagerInterface $csrfTokenManager): Response
    {
        $erreur = null;
        $resume = null;

        if ($request->isMethod('POST')) {
            $token = new CsrfToken('simulation_rapide', (string) $request->request->get('csrf_token'));

            if (!$csrfTokenManager->isTokenValid($token)) {
                $erreur = 'Session expirée ou requête invalide. Merci de réessayer.';
            } elseif (!$request->request->getBoolean('rgpd')) {
                $erreur = "Merci d'accepter le traitement de vos données pour continuer.";
            } else {
                [$erreur, $resume] = $this->traiterEtapeRapide($request);
            }
        }

        return $this->render('simulateur/rapide.html.twig', [
            'erreur' => $erreur,
            'resume' => $resume,
            'regions' => self::REGIONS,
        ]);
    }

    /** @return array{0: ?string, 1: ?array} [erreur, résumé] */
    private function traiterEtapeRapide(Request $request): array
    {
        $region = (string) $request->request->get('region', '');
        if (!\array_key_exists($region, self::REGIONS)) {
            return ['Merci de choisir une destination valide.', null];
        }
        $destination = self::REGIONS[$region];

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

        if ($request->isMethod('POST')) {
            $token = new CsrfToken('simulation_complete', (string) $request->request->get('csrf_token'));

            if (!$csrfTokenManager->isTokenValid($token)) {
                $erreur = 'Session expirée ou requête invalide. Merci de réessayer.';
            } else {
                $erreur = $this->traiterEtapeComplete($request, $simuPrelim, $em);
                if (null === $erreur) {
                    $session->remove('simulation_preliminaire');

                    return $this->redirectToRoute('app_simulateur_envoyee');
                }
            }
        }

        return $this->render('simulateur/complet.html.twig', [
            'erreur' => $erreur,
            'simuPrelim' => $simuPrelim,
            'typesSejour' => self::TYPES_SEJOUR,
            'transports' => self::TRANSPORTS,
            'hebergements' => self::HEBERGEMENTS,
            'rythmes' => self::RYTHMES,
            'interetsDisponibles' => self::INTERETS,
            'villesDisponibles' => self::VILLES_PAR_REGION[$simuPrelim['region']] ?? [],
        ]);
    }

    private function traiterEtapeComplete(Request $request, array $simuPrelim, EntityManagerInterface $em): ?string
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

        $typeSejour = (string) $request->request->get('type_sejour', '');
        $transport = (string) $request->request->get('transport', '');
        $hebergement = (string) $request->request->get('hebergement', '');

        if (!\in_array($typeSejour, self::TYPES_SEJOUR, true)) {
            return 'Type de séjour invalide.';
        }
        if (!\in_array($transport, self::TRANSPORTS, true)) {
            return 'Type de transport invalide.';
        }
        if (!\in_array($hebergement, self::HEBERGEMENTS, true)) {
            return "Type d'hébergement invalide.";
        }

        $villeDepart = trim((string) $request->request->get('ville_depart', ''));
        $villeArrivee = trim((string) $request->request->get('ville_arrivee', ''));
        $regexVille = '/^[A-Za-zÀ-ÿ\s\-\']{2,100}$/u';

        if (!preg_match($regexVille, $villeDepart)) {
            return 'Ville de départ invalide.';
        }
        if (!preg_match($regexVille, $villeArrivee)) {
            return "Ville d'arrivée invalide.";
        }

        $villesDisponibles = self::VILLES_PAR_REGION[$simuPrelim['region']] ?? [];
        if ($villesDisponibles && !\in_array($villeArrivee, $villesDisponibles, true)) {
            return "Merci de choisir une ville d'arrivée parmi la liste proposée.";
        }

        $animaux = trim((string) $request->request->get('animaux', ''));
        if (mb_strlen($animaux) > 100) {
            return 'Le champ animaux est trop long.';
        }

        $rythme = (string) $request->request->get('rythme', '');
        if (!\in_array($rythme, self::RYTHMES, true)) {
            return 'Merci de choisir un rythme de voyage valide.';
        }

        $interetsRecus = $request->request->all('interets');
        if (!\is_array($interetsRecus)) {
            $interetsRecus = [];
        }
        $interets = implode(',', array_intersect($interetsRecus, self::INTERETS));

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

        $destination = $em->getRepository(Destination::class)->findOneBy(['ville' => $villeArrivee])
            ?? (new Destination())->setVille($villeArrivee)->setRegion($simuPrelim['region']);

        $theme = $em->getRepository(Theme::class)->findOneBy(['theme' => $simuPrelim['destination']])
            ?? (new Theme())->setTheme($simuPrelim['destination']);

        $transportEntity = $em->getRepository(Transport::class)->findOneBy(['typeTransport' => $transport])
            ?? (new Transport())->setTypeTransport($transport);

        $logementEntity = $em->getRepository(Logement::class)->findOneBy(['typeLogement' => $hebergement])
            ?? (new Logement())->setTypeLogement($hebergement);

        $typeActivites = [];
        foreach ($interetsRecus as $interet) {
            $libelle = (string) $interet;
            if (!\in_array($libelle, self::INTERETS, true)) {
                continue;
            }

            $typeActivite = $em->getRepository(TypeActivite::class)->findOneBy(['type' => $libelle])
                ?? (new TypeActivite())->setType($libelle);

            $em->persist($typeActivite);
            $typeActivites[] = $typeActivite;
        }

        $voyageursTypes = [];
        $typeVoyageurMap = [
            'bebes' => 'Bébé',
            'enfants' => 'Enfant',
            'adultes' => 'Adulte',
            'seniors' => 'Senior',
        ];

        foreach ($typeVoyageurMap as $champion => $libelle) {
            $count = $$champion;
            if ($count <= 0) {
                continue;
            }

            $voyageurType = $em->getRepository(TypeVoyageur::class)->findOneBy(['typeVoyageur' => $libelle])
                ?? (new TypeVoyageur())->setTypeVoyageur($libelle);

            $em->persist($voyageurType);
            $voyageursTypes[] = $voyageurType;
        }

        $em->persist($destination);
        $em->persist($theme);
        $em->persist($transportEntity);
        $em->persist($logementEntity);

        $simulation = new Simulation();
        $simulation->setUser($user)
            ->setDestinationRef($destination)
            ->setTheme($theme)
            ->setLogement($logementEntity)
            ->setTransportRef($transportEntity)
            ->setRegion($simuPrelim['region'])
            ->setDestination($simuPrelim['destination'])
            ->setDateDepart(new \DateTimeImmutable($simuPrelim['dateDepart']))
            ->setDateRetour(new \DateTimeImmutable($simuPrelim['dateRetour']))
            ->setBudget((int) $simuPrelim['budget'])
            ->setVoyageurs((int) $simuPrelim['voyageurs'])
            ->setDuree((int) $simuPrelim['duree'])
            ->setTypeSejour($typeSejour)
            ->setTransport($transport)
            ->setVilleDepart($villeDepart)
            ->setVilleArrivee($villeArrivee)
            ->setBebes($bebes)
            ->setEnfants($enfants)
            ->setAdultes($adultes)
            ->setSeniors($seniors)
            ->setAnimaux($animaux)
            ->setHebergement($hebergement)
            ->setRythme($rythme)
            ->setInterets($interets)
            ->setAttentes($attentes)
            ->setBesoinsSpecifiques($besoinsSpecifiques)
            ->setTelephone($telephone)
            ->setStatut('en_attente')
            ->setDateEnvoi(new \DateTimeImmutable());

        foreach ($typeActivites as $typeActivite) {
            $simulation->addTypeActivite($typeActivite);
        }

        foreach ($voyageursTypes as $voyageurType) {
            $simulation->addVoyageur($voyageurType);
        }

        $em->persist($simulation);
        $em->flush();

        // --- Email de confirmation (désactivé temporairement, comme dans l'ancien projet) ---
        // Pour réactiver : injecter MailerInterface et envoyer un message ici.

        return null;
    }

    public function envoyee(): Response
    {
        return $this->render('simulateur/envoyee.html.twig');
    }
}
