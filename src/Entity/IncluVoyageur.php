<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Table de liaison `inclu_voyageur` : nombre de voyageurs d'une catégorie (bébé, enfant,
 * adulte, senior) pour une simulation. Entité à part entière (et non un simple ManyToMany)
 * car la liaison porte une donnée : `nbre_voyageur`.
 */
#[ORM\Entity]
#[ORM\Table(name: 'inclu_voyageur')]
class IncluVoyageur
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Simulation::class, inversedBy: 'voyageursList')]
    #[ORM\JoinColumn(name: 'IdSimulation', referencedColumnName: 'IdSimulation', nullable: false, onDelete: 'CASCADE')]
    private Simulation $simulation;

    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: TypeVoyageur::class)]
    #[ORM\JoinColumn(name: 'IdVoyageur', referencedColumnName: 'IdVoyageur', nullable: false, onDelete: 'CASCADE')]
    private TypeVoyageur $voyageur;

    #[ORM\Column(name: 'nbre_voyageur', type: Types::INTEGER)]
    private int $nbreVoyageur;

    public function __construct(Simulation $simulation, TypeVoyageur $voyageur, int $nbreVoyageur)
    {
        $this->simulation = $simulation;
        $this->voyageur = $voyageur;
        $this->nbreVoyageur = $nbreVoyageur;
    }

    public function getSimulation(): Simulation
    {
        return $this->simulation;
    }

    public function getVoyageur(): TypeVoyageur
    {
        return $this->voyageur;
    }

    public function getNbreVoyageur(): int
    {
        return $this->nbreVoyageur;
    }

    public function setNbreVoyageur(int $nbreVoyageur): static
    {
        $this->nbreVoyageur = $nbreVoyageur;

        return $this;
    }
}
