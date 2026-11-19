<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Aligné sur la table `utilisateur` de docs/database/agence_voyage.sql (base officielle du projet).
 * Le login/identifiant (une adresse email côté formulaire) est stocké dans la colonne `Login`,
 * pas `email` : la propriété PHP s'appelle `email` pour ne pas casser security.yaml
 * (providers.app_user_provider.property: email) ni les contrôleurs existants, mais elle est
 * mappée sur la colonne réelle `Login`.
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'utilisateur')]
#[ORM\UniqueConstraint(name: 'login_unique', columns: ['Login'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface, EquatableInterface
{
    /** Valeurs alignées sur l'ENUM `Role` de la table `utilisateur`. */
    public const ROLES = ['admin', 'user'];

    /** Délai (en jours) entre la demande de suppression et l'effacement définitif du compte. */
    public const DELAI_SUPPRESSION_JOURS = 2;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'IdUser', type: Types::INTEGER)]
    private ?int $id = null;

    /** Prénom (colonne `Prenom`, ajoutée par la migration Version20261119100000). */
    #[ORM\Column(name: 'Prenom', length: 100, options: ['default' => ''])]
    private string $prenom = '';

    #[ORM\Column(name: 'Nom', length: 100)]
    private string $nom = '';

    /** Stocké dans la colonne `Login` (varchar(50)) ; utilisé comme identifiant de connexion. */
    #[ORM\Column(name: 'Login', length: 50, unique: true)]
    private string $email = '';

    /** Mot de passe hashé (jamais le mot de passe en clair). */
    #[ORM\Column(name: 'Password', length: 255)]
    private string $password = '';

    /** 'user' ou 'admin' - reflété dans getRoles(). */
    #[ORM\Column(name: 'Role', length: 20)]
    private string $role = 'user';

    /** Administrateur principal (un seul) : seul à pouvoir gérer les rôles et supprimer les autres admins. */
    #[ORM\Column(name: 'Admin_principal', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $adminPrincipal = false;

    #[ORM\Column(name: 'Date_inscription', type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $dateInscription;

    #[ORM\Column(name: 'Contact', length: 150, nullable: true)]
    private ?string $contact = null;

    #[ORM\Column(name: 'Telephone', length: 20, nullable: true)]
    private ?string $telephone = null;

    /** Date de demande de suppression (NULL = compte actif). Effacement définitif 2 jours après. */
    #[ORM\Column(name: 'Date_suppression', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateSuppression = null;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: Simulation::class, orphanRemoval: true)]
    private Collection $simulations;

    public function __construct()
    {
        $this->dateInscription = new \DateTimeImmutable();
        $this->simulations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPrenom(): string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;

        return $this;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    /** « Prénom Nom » (le prénom peut être vide pour les anciens comptes). */
    public function getNomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /** Utilisé par le composant Security comme identifiant unique (équivalent de l'email en session). */
    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function isAdmin(): bool
    {
        return 'admin' === $this->role;
    }

    public function isAdminPrincipal(): bool
    {
        return $this->adminPrincipal && $this->isAdmin();
    }

    public function setAdminPrincipal(bool $adminPrincipal): static
    {
        $this->adminPrincipal = $adminPrincipal;

        return $this;
    }

    /** @return string[] */
    public function getRoles(): array
    {
        $roles = ['ROLE_USER'];
        if ($this->isAdmin()) {
            $roles[] = 'ROLE_ADMIN';
        }

        return array_unique($roles);
    }

    public function getDateInscription(): \DateTimeImmutable
    {
        return $this->dateInscription;
    }

    public function getContact(): ?string
    {
        return $this->contact;
    }

    public function setContact(?string $contact): static
    {
        $this->contact = $contact;

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): static
    {
        $this->telephone = $telephone;

        return $this;
    }

    public function eraseCredentials(): void
    {
        // Rien de sensible à effacer : aucun mot de passe en clair n'est stocké sur l'objet.
    }

    /** Marque le compte à supprimer : il est bloqué tout de suite, effacé de la base 2 jours plus tard. */
    public function demanderSuppression(): static
    {
        $this->dateSuppression = new \DateTimeImmutable();

        return $this;
    }

    public function isSuppressionDemandee(): bool
    {
        return null !== $this->dateSuppression;
    }

    public function getDateSuppression(): ?\DateTimeImmutable
    {
        return $this->dateSuppression;
    }

    /** Date à partir de laquelle le compte sera effacé de la base. */
    public function getDateSuppressionDefinitive(): ?\DateTimeImmutable
    {
        return $this->dateSuppression?->modify('+'.self::DELAI_SUPPRESSION_JOURS.' days');
    }

    /** Ferme la session ouverte dès que le compte est marqué à supprimer. */
    public function isEqualTo(UserInterface $user): bool
    {
        if (!$user instanceof self || $user->isSuppressionDemandee()) {
            return false;
        }

        return $this->email === $user->getEmail()
            && $this->password === $user->getPassword()
            && $this->getRoles() === $user->getRoles();
    }

    public function isNouveau(): bool
    {
        return $this->dateInscription > new \DateTimeImmutable('today -2 days');
    }
}
