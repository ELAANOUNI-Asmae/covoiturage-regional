<?php

namespace App\Entity;

use App\Repository\EtapeTrajetRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EtapeTrajetRepository::class)]
class EtapeTrajet
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $villeDepart = null;

    #[ORM\Column(length: 100)]
    private ?string $villeArrivee = null;

    #[ORM\Column]
    private ?int $ordre = null;

    #[ORM\ManyToOne(inversedBy: 'etapes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Trajet $trajet = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $heureDepart = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $heureArrivee = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $prixParPlace = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getVilleDepart(): ?string
    {
        return $this->villeDepart;
    }

    public function setVilleDepart(string $villeDepart): static
    {
        $this->villeDepart = $villeDepart;

        return $this;
    }

    public function getVilleArrivee(): ?string
    {
        return $this->villeArrivee;
    }

    public function setVilleArrivee(string $villeArrivee): static
    {
        $this->villeArrivee = $villeArrivee;

        return $this;
    }

    public function getOrdre(): ?int
    {
        return $this->ordre;
    }

    public function setOrdre(int $ordre): static
        {
            if ($ordre <= 0) {
                throw new \InvalidArgumentException(
                    "L'ordre de l'étape doit être supérieur à zéro."
                );
            }

            $this->ordre = $ordre;

            return $this;
        }

    public function getTrajet(): ?Trajet
    {
        return $this->trajet;
    }

    public function setTrajet(Trajet $trajet): static
    {
        $this->trajet = $trajet;

        return $this;
    }

    public function getHeureDepart(): ?\DateTimeImmutable
    {
        return $this->heureDepart;
    }

    public function setHeureDepart(\DateTimeImmutable $heureDepart): static
        {
            if (
                $this->heureArrivee !== null
                && $heureDepart >= $this->heureArrivee
            ) {
                throw new \InvalidArgumentException(
                    "L'heure de départ doit être antérieure à l'heure d'arrivée."
                );
            }

            $this->heureDepart = $heureDepart;

            return $this;
        }

    public function getHeureArrivee(): ?\DateTimeImmutable
    {
        return $this->heureArrivee;
    }

    public function setHeureArrivee(\DateTimeImmutable $heureArrivee): static
        {
            if (
                $this->heureDepart !== null
                && $heureArrivee <= $this->heureDepart
            ) {
                throw new \InvalidArgumentException(
                    "L'heure d'arrivée doit être postérieure à l'heure de départ."
                );
            }

            $this->heureArrivee = $heureArrivee;

            return $this;
        }

    public function getPrixParPlace(): ?string
    {
        return $this->prixParPlace;
    }

    public function setPrixParPlace(string $prixParPlace): static
        {
            if (!is_numeric($prixParPlace) || (float) $prixParPlace < 0) {
                throw new \InvalidArgumentException(
                    'Le prix par place doit être un nombre positif ou nul.'
                );
            }

            $this->prixParPlace = $prixParPlace;

            return $this;
        }
    
}
