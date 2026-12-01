<?php

namespace App\Entity;

use App\Repository\TrajetRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TrajetRepository::class)]
class Trajet
{
    // Statuts possibles d'un trajet
    public const STATUT_PUBLIE = 'PUBLIE';
    public const STATUT_EN_COURS = 'EN_COURS';
    public const STATUT_TERMINE = 'TERMINE';
    public const STATUT_ANNULE = 'ANNULE';


    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateHeureDepart = null;

    #[ORM\Column]
    private ?int $nombrePlaces = null;

    #[ORM\Column(length: 30, options: ['default' => 'PUBLIE'])]
    private string $statut = self::STATUT_PUBLIE;

    #[ORM\ManyToOne(inversedBy: 'trajetsConduits')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Utilisateur $conducteur = null;

    #[ORM\ManyToOne(inversedBy: 'trajets')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Vehicule $vehicule = null;

    /**
     * @var Collection<int, EtapeTrajet>
     */
    #[ORM\OneToMany(targetEntity: EtapeTrajet::class, mappedBy: 'trajet')]
    private Collection $etapes;

    public function __construct()
    {
        $this->etapes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateHeureDepart(): ?\DateTimeImmutable
    {
        return $this->dateHeureDepart;
    }

    public function setDateHeureDepart(\DateTimeImmutable $dateHeureDepart): static
        {
            $this->dateHeureDepart = $dateHeureDepart;

            return $this;
        }
    public function getNombrePlaces(): ?int
        {
            return $this->nombrePlaces;
        }

    public function setNombrePlaces(int $nombrePlaces): static
        {
            if ($nombrePlaces <= 0) {
                throw new \InvalidArgumentException(
                    'Le nombre de places doit être supérieur à zéro.'
                );
            }

            if (
                $this->vehicule !== null
                && $nombrePlaces > $this->vehicule->getNombrePlaces()
            ) {
                throw new \InvalidArgumentException(
                    'Le nombre de places proposées dépasse la capacité du véhicule.'
                );
            }

            $this->nombrePlaces = $nombrePlaces;

            return $this;
        }

    public function getStatut(): string
        {
            return $this->statut;
        }

    public function setStatut(string $statut): static
        {
            $statutsAutorises = [
                self::STATUT_PUBLIE,
                self::STATUT_EN_COURS,
                self::STATUT_TERMINE,
                self::STATUT_ANNULE,
            ];

            if (!in_array($statut, $statutsAutorises, true)) {
                throw new \InvalidArgumentException('Statut de trajet invalide.');
            }

            $this->statut = $statut;

            return $this;
        }

    public function getConducteur(): ?Utilisateur
        {
            return $this->conducteur;
        }

    public function setConducteur(?Utilisateur $conducteur): static
        {
            $this->conducteur = $conducteur;

            return $this;
        }

    public function getVehicule(): ?Vehicule
        {
            return $this->vehicule;
        }

    public function setVehicule(?Vehicule $vehicule): static
        {
            if (
                $vehicule !== null
                && $this->nombrePlaces !== null
                && $this->nombrePlaces > $vehicule->getNombrePlaces()
            ) {
                throw new \InvalidArgumentException(
                    'Le nombre de places proposées dépasse la capacité du véhicule.'
                );
            }

            $this->vehicule = $vehicule;

            return $this;
        }

    /**
     * @return Collection<int, EtapeTrajet>
     */
    public function getEtapes(): Collection
        {
            return $this->etapes;
        }

    public function addEtape(EtapeTrajet $etape): static
        {
            if (!$this->etapes->contains($etape)) {
                $this->etapes->add($etape);
                $etape->setTrajet($this);
            }

            return $this;
        }

}
