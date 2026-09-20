<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'utilisateur')]
#[ORM\UniqueConstraint(name: 'Login', columns: ['Login'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'IdUser')]
    private ?int $id = null;

    #[ORM\Column(name: 'Nom', length: 100)]
    private string $nom = '';

    #[ORM\Column(name: 'Login', length: 150, unique: true)]
    private string $login = '';

    /** Mot de passe hashé (jamais le mot de passe en clair). */
    #[ORM\Column(name: 'Password', length: 255)]
    private string $password = '';

    #[ORM\Column(name: 'Contact', length: 150, nullable: true)]
    private ?string $contact = null;

    #[ORM\Column(name: 'Telephone', length: 20, nullable: true)]
    private ?string $telephone = null;

    /** 'user' ou 'admin' - reflété dans getRoles(). */
    #[ORM\Column(name: 'Role', length: 20)]
    private string $role = 'user';

    #[ORM\Column(name: 'Date_inscription', type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $dateInscription;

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

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getLogin(): string
    {
        return $this->login;
    }

    public function setLogin(string $login): static
    {
        $this->login = $login;

        return $this;
    }

    public function getEmail(): string
    {
        return $this->getLogin();
    }

    public function setEmail(string $email): static
    {
        return $this->setLogin($email);
    }

    /** Utilisé par le composant Security comme identifiant unique (équivalent de l'email en session). */
    public function getUserIdentifier(): string
    {
        return $this->getLogin();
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

    public function eraseCredentials(): void
    {
        // Rien de sensible à effacer : aucun mot de passe en clair n'est stocké sur l'objet.
    }
}
