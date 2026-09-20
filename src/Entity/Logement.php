<?php

namespace App\Entity;

use App\Repository\LogementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LogementRepository::class)]
#[ORM\Table(name: 'logement')]
class Logement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'IdLogement')]
    private ?int $id = null;

    #[ORM\Column(name: 'Type_Logement', length: 100)]
    private string $typeLogement = '';

    #[ORM\OneToMany(mappedBy: 'logement', targetEntity: Simulation::class)]
    private Collection $simulations;

    public function __construct()
    {
        $this->simulations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTypeLogement(): string
    {
        return $this->typeLogement;
    }

    public function setTypeLogement(string $typeLogement): static
    {
        $this->typeLogement = $typeLogement;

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
