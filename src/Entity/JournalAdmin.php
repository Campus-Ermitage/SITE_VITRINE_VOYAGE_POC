<?php

namespace App\Entity;

use App\Repository\JournalAdminRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Journal d'activité des administrateurs : « qui a fait quoi, et quand ».
 *
 * Les informations (nom de l'admin, description de la cible) sont copiées au moment de l'action :
 * le journal reste lisible même si le compte admin ou le compte client est supprimé ensuite.
 */
#[ORM\Entity(repositoryClass: JournalAdminRepository::class)]
#[ORM\Table(name: 'journal_admin')]
class JournalAdmin
{
    public const ACTION_DEMANDE_VALIDEE = 'demande_validee';
    public const ACTION_DEMANDE_REFUSEE = 'demande_refusee';
    public const ACTION_COMPTE_SUPPRIME = 'compte_supprime';
    public const ACTION_ROLE_MODIFIE = 'role_modifie';

    public const LIBELLES = [
        self::ACTION_DEMANDE_VALIDEE => 'Demande validée',
        self::ACTION_DEMANDE_REFUSEE => 'Demande refusée',
        self::ACTION_COMPTE_SUPPRIME => 'Suppression de compte',
        self::ACTION_ROLE_MODIFIE => 'Changement de rôle',
    ];

    public const CIBLE_DEMANDE = 'demande';
    public const CIBLE_COMPTE = 'compte';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'IdJournal', type: Types::INTEGER)]
    private ?int $id = null;

    /** Admin auteur de l'action (null si son compte a été supprimé depuis). */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'IdAdmin', referencedColumnName: 'IdUser', nullable: true, onDelete: 'SET NULL')]
    private ?User $admin = null;

    /** Nom de l'admin au moment de l'action. */
    #[ORM\Column(name: 'Admin_nom', length: 200)]
    private string $adminNom;

    #[ORM\Column(name: 'Action', length: 30)]
    private string $action;

    /** Description lisible de la cible (ex. « Demande n°12 – Paris (Jean Dupont) »). */
    #[ORM\Column(name: 'Cible', length: 255)]
    private string $cible;

    /** 'demande' ou 'compte'. */
    #[ORM\Column(name: 'Cible_type', length: 20)]
    private string $cibleType;

    /** Identifiant de la demande ou du compte visé (sans clé étrangère : l'élément peut disparaître). */
    #[ORM\Column(name: 'Cible_id', type: Types::INTEGER, nullable: true)]
    private ?int $cibleId = null;

    #[ORM\Column(name: 'Date_action', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateAction;

    public function __construct(User $admin, string $action, string $cible, string $cibleType, ?int $cibleId)
    {
        $this->admin = $admin;
        $this->adminNom = '' !== $admin->getNomComplet() ? $admin->getNomComplet() : $admin->getEmail();
        $this->action = $action;
        $this->cible = mb_substr($cible, 0, 255);
        $this->cibleType = $cibleType;
        $this->cibleId = $cibleId;
        $this->dateAction = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAdmin(): ?User
    {
        return $this->admin;
    }

    public function getAdminNom(): string
    {
        return $this->adminNom;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getActionLibelle(): string
    {
        return self::LIBELLES[$this->action] ?? $this->action;
    }

    public function getCible(): string
    {
        return $this->cible;
    }

    public function getCibleType(): string
    {
        return $this->cibleType;
    }

    public function getCibleId(): ?int
    {
        return $this->cibleId;
    }

    public function getDateAction(): \DateTimeImmutable
    {
        return $this->dateAction;
    }
}
