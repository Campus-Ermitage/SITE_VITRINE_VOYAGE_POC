<?php

namespace App\Entity;

use App\Repository\SimulationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\JoinColumn;
use Doctrine\ORM\Mapping\JoinTable;

#[ORM\Entity(repositoryClass: SimulationRepository::class)]
#[ORM\Table(name: 'simulation')]
class Simulation
{
    public const STATUTS = ['en_attente', 'validee', 'refusee'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'IdSimulation')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'simulations')]
    #[ORM\JoinColumn(name: 'IdUser', referencedColumnName: 'IdUser', nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: Destination::class, inversedBy: 'simulations')]
    #[ORM\JoinColumn(name: 'IdDestination', referencedColumnName: 'IdDestination', nullable: false)]
    private ?Destination $destinationRef = null;

    #[ORM\ManyToOne(targetEntity: Theme::class, inversedBy: 'simulations')]
    #[ORM\JoinColumn(name: 'IdTheme', referencedColumnName: 'IdTheme', nullable: false)]
    private ?Theme $theme = null;

    #[ORM\ManyToOne(targetEntity: Logement::class, inversedBy: 'simulations')]
    #[ORM\JoinColumn(name: 'IdLogement', referencedColumnName: 'IdLogement', nullable: false)]
    private ?Logement $logement = null;

    #[ORM\ManyToOne(targetEntity: Transport::class, inversedBy: 'simulations')]
    #[ORM\JoinColumn(name: 'IdTransport', referencedColumnName: 'IdTransport', nullable: false)]
    private ?Transport $transportRef = null;

    #[ORM\ManyToMany(targetEntity: TypeActivite::class, inversedBy: 'simulations')]
    #[ORM\JoinTable(
        name: 'inclu_type',
        joinColumns: [new JoinColumn(name: 'IdSimulation', referencedColumnName: 'IdSimulation')],
        inverseJoinColumns: [new JoinColumn(name: 'IdType', referencedColumnName: 'IdType')]
    )]
    private Collection $typeActivites;

    #[ORM\ManyToMany(targetEntity: TypeVoyageur::class, inversedBy: 'simulations')]
    #[ORM\JoinTable(
        name: 'inclu_voyageur',
        joinColumns: [new JoinColumn(name: 'IdSimulation', referencedColumnName: 'IdSimulation')],
        inverseJoinColumns: [new JoinColumn(name: 'IdVoyageur', referencedColumnName: 'IdVoyageur')]
    )]
    private Collection $voyageursList;

    // --- Étape 1 : simulateur rapide ---
    #[ORM\Column(name: 'Region', length: 30)]
    private string $region = '';

    #[ORM\Column(name: 'Destination', length: 150)]
    private string $destination = '';

    #[ORM\Column(name: 'Date_Depart', type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $dateDepart = null;

    #[ORM\Column(name: 'Date_Retour', type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $dateRetour = null;

    #[ORM\Column(name: 'Budget')]
    private int $budget = 0;

    #[ORM\Column(name: 'Voyageurs')]
    private int $voyageurs = 0;

    #[ORM\Column(name: 'Duree')]
    private int $duree = 0;

    // --- Étape 2 : simulateur complet ---
    #[ORM\Column(name: 'Type_Sejour', length: 50)]
    private string $typeSejour = '';

    #[ORM\Column(name: 'Transport', length: 50)]
    private string $transport = '';

    #[ORM\Column(name: 'Ville_Depart', length: 100)]
    private string $villeDepart = '';

    #[ORM\Column(name: 'Ville_Retour', length: 100)]
    private string $villeArrivee = '';

    #[ORM\Column(name: 'Bebes')]
    private int $bebes = 0;

    #[ORM\Column(name: 'Enfants')]
    private int $enfants = 0;

    #[ORM\Column(name: 'Adultes')]
    private int $adultes = 0;

    #[ORM\Column(name: 'Seniors')]
    private int $seniors = 0;

    #[ORM\Column(name: 'Animaux', length: 100, nullable: true)]
    private ?string $animaux = null;

    #[ORM\Column(name: 'Hebergement', length: 50)]
    private string $hebergement = '';

    #[ORM\Column(name: 'Rythme', length: 20)]
    private string $rythme = 'modere';

    /** Stocké en CSV, comme dans le projet d'origine. */
    #[ORM\Column(name: 'Interets', length: 255, nullable: true)]
    private ?string $interets = null;

    #[ORM\Column(name: 'Besoin_Specifique', type: Types::BOOLEAN, nullable: true)]
    private ?bool $besoinsSpecifiques = null;

    #[ORM\Column(name: 'Attentes', type: Types::TEXT, nullable: true)]
    private ?string $attentes = null;

    #[ORM\Column(name: 'Telephone', length: 30)]
    private string $telephone = '';

    #[ORM\Column(name: 'Statut', length: 20)]
    private string $statut = 'en_attente';

    #[ORM\Column(name: 'Date_Envoie', type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $dateEnvoi;

    public function __construct()
    {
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

    public function getRegion(): string
    {
        return $this->region;
    }

    public function setRegion(string $region): static
    {
        $this->region = $region;

        return $this;
    }

    public function getDestination(): string
    {
        return $this->destination;
    }

    public function setDestination(string $destination): static
    {
        $this->destination = $destination;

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

    public function getDateDepart(): ?\DateTimeImmutable
    {
        return $this->dateDepart;
    }

    public function setDateDepart(\DateTimeImmutable $dateDepart): static
    {
        $this->dateDepart = $dateDepart;

        return $this;
    }

    public function getDateRetour(): ?\DateTimeImmutable
    {
        return $this->dateRetour;
    }

    public function setDateRetour(\DateTimeImmutable $dateRetour): static
    {
        $this->dateRetour = $dateRetour;

        return $this;
    }

    public function getBudget(): int
    {
        return $this->budget;
    }

    public function setBudget(int $budget): static
    {
        $this->budget = $budget;

        return $this;
    }

    public function getVoyageurs(): int
    {
        return $this->voyageurs;
    }

    public function setVoyageurs(int $voyageurs): static
    {
        $this->voyageurs = $voyageurs;

        return $this;
    }

    public function getDuree(): int
    {
        return $this->duree;
    }

    public function setDuree(int $duree): static
    {
        $this->duree = $duree;

        return $this;
    }

    public function getTypeSejour(): string
    {
        return $this->typeSejour;
    }

    public function setTypeSejour(string $typeSejour): static
    {
        $this->typeSejour = $typeSejour;

        return $this;
    }

    public function getTransport(): string
    {
        return $this->transport;
    }

    public function setTransport(string $transport): static
    {
        $this->transport = $transport;

        return $this;
    }

    public function getVilleDepart(): string
    {
        return $this->villeDepart;
    }

    public function setVilleDepart(string $villeDepart): static
    {
        $this->villeDepart = $villeDepart;

        return $this;
    }

    public function getVilleArrivee(): string
    {
        return $this->villeArrivee;
    }

    public function setVilleArrivee(string $villeArrivee): static
    {
        $this->villeArrivee = $villeArrivee;

        return $this;
    }

    public function getBebes(): int
    {
        return $this->bebes;
    }

    public function setBebes(int $bebes): static
    {
        $this->bebes = $bebes;

        return $this;
    }

    public function getEnfants(): int
    {
        return $this->enfants;
    }

    public function setEnfants(int $enfants): static
    {
        $this->enfants = $enfants;

        return $this;
    }

    public function getAdultes(): int
    {
        return $this->adultes;
    }

    public function setAdultes(int $adultes): static
    {
        $this->adultes = $adultes;

        return $this;
    }

    public function getSeniors(): int
    {
        return $this->seniors;
    }

    public function setSeniors(int $seniors): static
    {
        $this->seniors = $seniors;

        return $this;
    }

    public function getAnimaux(): ?string
    {
        return $this->animaux;
    }

    public function setAnimaux(?string $animaux): static
    {
        $this->animaux = $animaux;

        return $this;
    }

    public function getHebergement(): string
    {
        return $this->hebergement;
    }

    public function setHebergement(string $hebergement): static
    {
        $this->hebergement = $hebergement;

        return $this;
    }

    public function getRythme(): string
    {
        return $this->rythme;
    }

    public function setRythme(string $rythme): static
    {
        $this->rythme = $rythme;

        return $this;
    }

    public function getInterets(): ?string
    {
        return $this->interets;
    }

    public function setInterets(?string $interets): static
    {
        $this->interets = $interets;

        return $this;
    }

    /** @return string[] */
    public function getInteretsArray(): array
    {
        return $this->interets ? explode(',', $this->interets) : [];
    }

    public function getBesoinsSpecifiques(): ?string
    {
        return $this->besoinsSpecifiques;
    }

    public function setBesoinsSpecifiques(?string $besoinsSpecifiques): static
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

    public function getTelephone(): string
    {
        return $this->telephone;
    }

    public function setTelephone(string $telephone): static
    {
        $this->telephone = $telephone;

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

    public function getDateEnvoi(): \DateTimeImmutable
    {
        return $this->dateEnvoi;
    }

    public function setDateEnvoi(\DateTimeImmutable $dateEnvoi): static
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
