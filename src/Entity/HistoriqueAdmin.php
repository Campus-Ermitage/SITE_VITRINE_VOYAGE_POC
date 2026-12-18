<?php

namespace App\Entity;

use App\Repository\HistoriqueAdminRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Entité = une classe PHP qui représente UNE LIGNE de la table `historique_admin`.
 *
 * Rôle : garder la trace de chaque changement de statut fait par un administrateur
 * sur une simulation (qui, quand, ancien statut, nouveau statut, commentaire).
 * Une ligne est ajoutée à chaque modification ; on ne modifie jamais une ligne existante.
 *
 * Doctrine ORM fait le lien entre cette classe et la table grâce aux attributs #[ORM\...].
 */

// Cette classe est une entité Doctrine ; son repository (classe de requêtes) est indiqué ici.
#[ORM\Entity(repositoryClass: HistoriqueAdminRepository::class)]
// Nom exact de la table dans MySQL.
#[ORM\Table(name: 'historique_admin')]
class HistoriqueAdmin
{
    // Clé primaire de la table : identifiant unique de la ligne d'historique.
    #[ORM\Id]
    // La valeur est générée automatiquement par MySQL (AUTO_INCREMENT).
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'IdHistorique', type: Types::INTEGER)]
    private ?int $id = null;

    /**
     * Admin qui a modifié le statut.
     * ManyToOne = plusieurs lignes d'historique peuvent venir du même admin.
     * C'est une CLÉ ÉTRANGÈRE : la colonne IdAdmin pointe vers utilisateur.IdUser.
     * nullable + SET NULL : si le compte admin est supprimé, IdAdmin devient NULL
     * (l'historique n'est pas perdu, le nom reste dans $nomAdmin).
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'IdAdmin', referencedColumnName: 'IdUser', nullable: true, onDelete: 'SET NULL')]
    private ?User $admin = null;

    /**
     * Simulation concernée par la modification.
     * CLÉ ÉTRANGÈRE vers simulation.IdSimulation, obligatoire (nullable: false).
     * CASCADE : si la simulation est supprimée, son historique l'est aussi.
     */
    #[ORM\ManyToOne(targetEntity: Simulation::class)]
    #[ORM\JoinColumn(name: 'IdSimulation', referencedColumnName: 'IdSimulation', nullable: false, onDelete: 'CASCADE')]
    private ?Simulation $simulation = null;

    /**
     * Copie du nom de l'admin AU MOMENT de la modification.
     * Pourquoi : si le compte est supprimé plus tard, on sait toujours qui a décidé.
     */
    #[ORM\Column(name: 'Nom_Admin', length: 100)]
    private string $nomAdmin = '';

    // Statut de la simulation AVANT la modification (en_attente, validé ou refusé).
    #[ORM\Column(name: 'Ancien_Statut', length: 20)]
    private string $ancienStatut = '';

    // Statut de la simulation APRÈS la modification.
    #[ORM\Column(name: 'Nouveau_Statut', length: 20)]
    private string $nouveauStatut = '';

    // Motif de la décision saisi par l'admin. Facultatif en base (NULL possible).
    #[ORM\Column(name: 'Commentaire', type: Types::TEXT, nullable: true)]
    private ?string $commentaire = null;

    // Date ET heure de la modification. "Immutable" = l'objet date ne peut pas être modifié par erreur.
    #[ORM\Column(name: 'Date_Modif', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateModif;

    /**
     * Le constructeur s'exécute à la création d'un nouvel objet :
     * la date et l'heure sont donc enregistrées automatiquement au moment de la modification.
     */
    public function __construct()
    {
        $this->dateModif = new \DateTimeImmutable();
    }

    // ---- Getters / setters : méthodes pour lire (get) et écrire (set) chaque champ ----
    // Les attributs sont privés (encapsulation) : on y accède uniquement par ces méthodes.
    // Les setters renvoient $this pour pouvoir les enchaîner : $h->setX(...)->setY(...).

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAdmin(): ?User
    {
        return $this->admin;
    }

    public function setAdmin(?User $admin): static
    {
        $this->admin = $admin;

        return $this;
    }

    public function getSimulation(): ?Simulation
    {
        return $this->simulation;
    }

    public function setSimulation(?Simulation $simulation): static
    {
        $this->simulation = $simulation;

        return $this;
    }

    public function getNomAdmin(): string
    {
        return $this->nomAdmin;
    }

    public function setNomAdmin(string $nomAdmin): static
    {
        $this->nomAdmin = $nomAdmin;

        return $this;
    }

    public function getAncienStatut(): string
    {
        return $this->ancienStatut;
    }

    public function setAncienStatut(string $ancienStatut): static
    {
        $this->ancienStatut = $ancienStatut;

        return $this;
    }

    public function getNouveauStatut(): string
    {
        return $this->nouveauStatut;
    }

    public function setNouveauStatut(string $nouveauStatut): static
    {
        $this->nouveauStatut = $nouveauStatut;

        return $this;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function setCommentaire(?string $commentaire): static
    {
        $this->commentaire = $commentaire;

        return $this;
    }

    // Pas de setDateModif : la date est fixée à la création et ne doit plus changer.
    public function getDateModif(): \DateTimeImmutable
    {
        return $this->dateModif;
    }
}