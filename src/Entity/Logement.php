<?php

namespace App\Entity;

use App\Repository\LogementRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Correspond à la table `logement` de docs/database/agence_voyage.sql. */
#[ORM\Entity(repositoryClass: LogementRepository::class)]
#[ORM\Table(name: 'logement')]
class Logement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'IdLogement', type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(name: 'Type_Logement', length: 100)]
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
