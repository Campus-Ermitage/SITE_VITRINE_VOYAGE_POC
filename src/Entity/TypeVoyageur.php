<?php

namespace App\Entity;

use App\Repository\TypeVoyageurRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Correspond à la table `voyageur` de docs/database/agence_voyage.sql (catégories : bébé, enfant, adulte, senior...). */
#[ORM\Entity(repositoryClass: TypeVoyageurRepository::class)]
#[ORM\Table(name: 'voyageur')]
class TypeVoyageur
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'IdVoyageur', type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(name: 'Type_Voyageur', length: 100)]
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
