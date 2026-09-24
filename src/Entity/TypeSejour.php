<?php

namespace App\Entity;

use App\Repository\TypeSejourRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Correspond à la table `type_sejour` (aventure, nature, sportif, itinérance...). */
#[ORM\Entity(repositoryClass: TypeSejourRepository::class)]
#[ORM\Table(name: 'type_sejour')]
class TypeSejour
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'IdTypeSejour', type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(name: 'Type_Sejour', length: 100)]
    private string $libelle = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function setLibelle(string $libelle): static
    {
        $this->libelle = $libelle;

        return $this;
    }
}
