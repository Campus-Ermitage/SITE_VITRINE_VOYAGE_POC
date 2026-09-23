<?php

namespace App\Entity;

use App\Repository\SimulationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SimulationRepository::class)]
#[ORM\Table(name: 'simulations')]
class Simulation
{
    public const STATUTS = ['en_attente', 'validee', 'refusee'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'simulations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    // --- Étape 1 : simulateur rapide ---
    #[ORM\Column(length: 30)]
    private string $region = '';

    #[ORM\Column(length: 150)]
    private string $destination = '';

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $dateDepart = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $dateRetour = null;

    #[ORM\Column]
    private int $budget = 0;

    #[ORM\Column]
    private int $voyageurs = 0;

    #[ORM\Column]
    private int $duree = 0;

    // --- Étape 2 : simulateur complet ---
    #[ORM\Column(length: 50)]
    private string $typeSejour = '';

    #[ORM\Column(length: 50)]
    private string $transport = '';

    #[ORM\Column(length: 100)]
    private string $villeDepart = '';

    #[ORM\Column(length: 100)]
    private string $villeArrivee = '';

    #[ORM\Column]
    private int $bebes = 0;

    #[ORM\Column]
    private int $enfants = 0;

    #[ORM\Column]
    private int $adultes = 0;

    #[ORM\Column]
    private int $seniors = 0;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $animaux = null;

    #[ORM\Column(length: 50)]
    private string $hebergement = '';

    #[ORM\Column(length: 20)]
    private string $rythme = 'modere';

    /** Stocké en CSV, comme dans le projet d'origine. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $interets = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $besoinsSpecifiques = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $attentes = null;

    #[ORM\Column(length: 30)]
    private string $telephone = '';

    #[ORM\Column(length: 20)]
    private string $statut = 'en_attente';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateEnvoi;

    public function __construct()
    {
        $this->dateEnvoi = new \DateTimeImmutable();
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
}
