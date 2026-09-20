<?php

namespace App\Entity;

use App\Repository\TypeVoyageurRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TypeVoyageurRepository::class)]
#[ORM\Table(name: 'voyageur')]
class TypeVoyageur
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'IdVoyageur')]
    private ?int $id = null;

    #[ORM\Column(name: 'Type_Voyageur', length: 100)]
    private string $typeVoyageur = '';

    #[ORM\ManyToMany(targetEntity: Simulation::class, mappedBy: 'voyageursList')]
    private Collection $simulations;

    public function __construct()
    {
        $this->simulations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTypeVoyageur(): string
    {
        return $this->typeVoyageur;
    }

    public function setTypeVoyageur(string $typeVoyageur): static
    {
        $this->typeVoyageur = $typeVoyageur;

        return $this;
    }

    /**
     * @return Collection<int, Simulation>
     */
    public function getSimulations(): Collection
    {
        return $this->simulations;
    }
}
