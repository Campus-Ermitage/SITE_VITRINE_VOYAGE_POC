<?php

namespace App\Entity;

use App\Repository\TypeActiviteRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Correspond à la table `type_activite` de docs/database/agence_voyage.sql (centres d'intérêt). */
#[ORM\Entity(repositoryClass: TypeActiviteRepository::class)]
#[ORM\Table(name: 'type_activite')]
class TypeActivite
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'IdType', type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(name: 'Type', length: 100)]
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
