<?php

namespace App\Entity;

use App\Repository\TransportRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TransportRepository::class)]
#[ORM\Table(name: 'transport')]
class Transport
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'IdTransport')]
    private ?int $id = null;

    #[ORM\Column(name: 'Type_Transport', length: 100)]
    private string $typeTransport = '';

    #[ORM\OneToMany(mappedBy: 'transportRef', targetEntity: Simulation::class)]
    private Collection $simulations;

    public function __construct()
    {
        $this->simulations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTypeTransport(): string
    {
        return $this->typeTransport;
    }

    public function setTypeTransport(string $typeTransport): static
    {
        $this->typeTransport = $typeTransport;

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
