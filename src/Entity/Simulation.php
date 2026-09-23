<?php

namespace App\Entity;

use App\Repository\SimulationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\JoinColumn;
use Doctrine\ORM\Mapping\JoinTable;

/**
 * Aligné sur la table `simulation` de docs/database/agence_voyage.sql (base officielle du projet).
 *
 * Champs qui n'ont pas de colonne dans ce schéma et qui ne sont donc plus persistés en l'état :
 * - composition détaillée bébés/enfants/adultes/seniors (nombre exact) : seule la présence de
 *   chaque catégorie est conservée, via la relation `voyageursList` (table `inclu_voyageur`) ;
 * - animaux, rythme du voyage : aucune colonne correspondante ; le rythme est réutilisé comme
 *   `theme` (voir plus bas), le champ "animaux" n'est pas conservé ;
 * - téléphone par simulation : il n'existe qu'un téléphone par compte utilisateur (table
 *   `utilisateur`, colonne `Telephone`) — c'est celui-ci qui est mis à jour par le contrôleur.
 * - le texte libre du champ "besoins spécifiques" : la colonne `Besoin_Specifique` est un
 *   booléen ; le texte, quand il existe, est ajouté à `Attentes` pour ne pas le perdre.
 *
 * Le champ `theme` (table `theme`, colonne NOT NULL) n'a pas d'équivalent direct dans le
 * formulaire actuel : on y stocke le rythme de voyage choisi (tranquille/modéré/soutenu), qui
 * est la donnée la plus proche d'une catégorisation globale du séjour.
 */
#[ORM\Entity(repositoryClass: SimulationRepository::class)]
#[ORM\Table(name: 'simulation')]
class Simulation
{
    /** Valeurs alignées sur l'ENUM `Statut` de la table `simulation` (avec accents). */
    public const STATUTS = ['en_attente', 'validé', 'refusé'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'IdSimulation', type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'simulations')]
    #[ORM\JoinColumn(name: 'IdUser', referencedColumnName: 'IdUser', nullable: true, onDelete: 'SET NULL')]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: Destination::class)]
    #[ORM\JoinColumn(name: 'IdDestination', referencedColumnName: 'IdDestination', nullable: false)]
    private ?Destination $destinationRef = null;

    #[ORM\ManyToOne(targetEntity: Theme::class)]
    #[ORM\JoinColumn(name: 'IdTheme', referencedColumnName: 'IdTheme', nullable: false)]
    private ?Theme $theme = null;

    #[ORM\ManyToOne(targetEntity: Logement::class)]
    #[ORM\JoinColumn(name: 'IdLogement', referencedColumnName: 'IdLogement', nullable: false)]
    private ?Logement $logement = null;

    #[ORM\ManyToOne(targetEntity: Transport::class)]
    #[ORM\JoinColumn(name: 'IdTransport', referencedColumnName: 'IdTransport', nullable: false)]
    private ?Transport $transportRef = null;

    #[ORM\ManyToMany(targetEntity: TypeActivite::class)]
    #[ORM\JoinTable(
        name: 'inclu_type',
        joinColumns: [new JoinColumn(name: 'IdSimulation', referencedColumnName: 'IdSimulation')],
        inverseJoinColumns: [new JoinColumn(name: 'IdType', referencedColumnName: 'IdType')]
    )]
    private Collection $typeActivites;

    #[ORM\ManyToMany(targetEntity: TypeVoyageur::class)]
    #[ORM\JoinTable(
        name: 'inclu_voyageur',
        joinColumns: [new JoinColumn(name: 'IdSimulation', referencedColumnName: 'IdSimulation')],
        inverseJoinColumns: [new JoinColumn(name: 'IdVoyageur', referencedColumnName: 'IdVoyageur')]
    )]
    private Collection $voyageursList;

    #[ORM\Column(name: 'Date_soumission', type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $dateSoumission;

    #[ORM\Column(name: 'Date_Depart', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateDepart = null;

    #[ORM\Column(name: 'Date_Retour', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateRetour = null;

    #[ORM\Column(name: 'Budget', type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $budget = null;

    #[ORM\Column(name: 'Type_Sejour', length: 100, nullable: true)]
    private ?string $typeSejour = null;

    #[ORM\Column(name: 'Ville_Depart', length: 100, nullable: true)]
    private ?string $villeDepart = null;

    /** Colonne DB `Ville_Retour` = ville d'arrivée choisie par le voyageur. */
    #[ORM\Column(name: 'Ville_Retour', length: 100, nullable: true)]
    private ?string $villeArrivee = null;

    #[ORM\Column(name: 'Besoin_Specifique', type: Types::BOOLEAN, nullable: true)]
    private ?bool $besoinsSpecifiques = null;

    #[ORM\Column(name: 'Attentes', type: Types::TEXT, nullable: true)]
    private ?string $attentes = null;

    #[ORM\Column(name: 'Statut', length: 20)]
    private string $statut = 'en_attente';

    #[ORM\Column(name: 'Date_Envoie', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateEnvoi = null;

    public function __construct()
    {
        $this->dateSoumission = new \DateTimeImmutable();
        $this->dateEnvoi = new \DateTimeImmutable();
        $this->typeActivites = new ArrayCollection();
        $this->voyageursList = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getDestinationRef(): ?Destination
    {
        return $this->destinationRef;
    }

    public function setDestinationRef(?Destination $destinationRef): static
    {
        $this->destinationRef = $destinationRef;

        return $this;
    }

    public function getTheme(): ?Theme
    {
        return $this->theme;
    }

    public function setTheme(?Theme $theme): static
    {
        $this->theme = $theme;

        return $this;
    }

    public function getLogement(): ?Logement
    {
        return $this->logement;
    }

    public function setLogement(?Logement $logement): static
    {
        $this->logement = $logement;

        return $this;
    }

    public function getTransportRef(): ?Transport
    {
        return $this->transportRef;
    }

    public function setTransportRef(?Transport $transportRef): static
    {
        $this->transportRef = $transportRef;

        return $this;
    }

    public function getDateSoumission(): \DateTimeImmutable
    {
        return $this->dateSoumission;
    }

    public function setDateSoumission(\DateTimeImmutable $dateSoumission): static
    {
        $this->dateSoumission = $dateSoumission;

        return $this;
    }

    public function getDateDepart(): ?\DateTimeImmutable
    {
        return $this->dateDepart;
    }

    public function setDateDepart(?\DateTimeImmutable $dateDepart): static
    {
        $this->dateDepart = $dateDepart;

        return $this;
    }

    public function getDateRetour(): ?\DateTimeImmutable
    {
        return $this->dateRetour;
    }

    public function setDateRetour(?\DateTimeImmutable $dateRetour): static
    {
        $this->dateRetour = $dateRetour;

        return $this;
    }

    public function getBudget(): ?string
    {
        return $this->budget;
    }

    public function setBudget(int|string|null $budget): static
    {
        $this->budget = null === $budget ? null : (string) $budget;

        return $this;
    }

    public function getTypeSejour(): ?string
    {
        return $this->typeSejour;
    }

    public function setTypeSejour(?string $typeSejour): static
    {
        $this->typeSejour = $typeSejour;

        return $this;
    }

    public function getVilleDepart(): ?string
    {
        return $this->villeDepart;
    }

    public function setVilleDepart(?string $villeDepart): static
    {
        $this->villeDepart = $villeDepart;

        return $this;
    }

    public function getVilleArrivee(): ?string
    {
        return $this->villeArrivee;
    }

    public function setVilleArrivee(?string $villeArrivee): static
    {
        $this->villeArrivee = $villeArrivee;

        return $this;
    }

    public function getBesoinsSpecifiques(): ?bool
    {
        return $this->besoinsSpecifiques;
    }

    public function setBesoinsSpecifiques(?bool $besoinsSpecifiques): static
    {
        $this->besoinsSpecifiques = $besoinsSpecifiques;

        return $this;
    }

    public function getAttentes(): ?string
    {
        return $this->attentes;
    }

    public function setAttentes(?string $attentes): static
    {
        $this->attentes = $attentes;

        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getDateEnvoi(): ?\DateTimeImmutable
    {
        return $this->dateEnvoi;
    }

    public function setDateEnvoi(?\DateTimeImmutable $dateEnvoi): static
    {
        $this->dateEnvoi = $dateEnvoi;

        return $this;
    }

    /**
     * @return Collection<int, TypeActivite>
     */
    public function getTypeActivites(): Collection
    {
        return $this->typeActivites;
    }

    public function addTypeActivite(TypeActivite $typeActivite): static
    {
        if (!$this->typeActivites->contains($typeActivite)) {
            $this->typeActivites->add($typeActivite);
        }

        return $this;
    }

    public function removeTypeActivite(TypeActivite $typeActivite): static
    {
        $this->typeActivites->removeElement($typeActivite);

        return $this;
    }

    /**
     * @return Collection<int, TypeVoyageur>
     */
    public function getVoyageursList(): Collection
    {
        return $this->voyageursList;
    }

    public function addVoyageur(TypeVoyageur $typeVoyageur): static
    {
        if (!$this->voyageursList->contains($typeVoyageur)) {
            $this->voyageursList->add($typeVoyageur);
        }

        return $this;
    }

    public function removeVoyageur(TypeVoyageur $typeVoyageur): static
    {
        $this->voyageursList->removeElement($typeVoyageur);

        return $this;
    }
}
