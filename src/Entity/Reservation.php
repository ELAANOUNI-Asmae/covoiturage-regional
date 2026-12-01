<?php

namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
class Reservation
{
    public const STATUT_EN_ATTENTE = 'EN_ATTENTE';
    public const STATUT_CONFIRME = 'CONFIRMEE';
    public const STATUT_ANNULE = 'ANNULEE';
    public const STATUT_TERMINE = 'TERMINEE';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $nombrePlaces = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $prixTotal = null;

    #[ORM\Column(length: 30)]
    private ?string $statut = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateReservation = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Utilisateur $passager = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?EtapeTrajet $etapeDepart = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?EtapeTrajet $etapeArrivee = null;

    #[ORM\OneToOne(mappedBy: 'reservation', cascade: ['persist', 'remove'])]
    private ?Paiement $paiement = null;

    public function __construct()
    {
        $this->dateReservation = new \DateTimeImmutable();
        $this->statut = self::STATUT_EN_ATTENTE;
    }

    public function getId(): ?int
    {
        return $this->id;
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

            $this->nombrePlaces = $nombrePlaces;

            return $this;
        }

    public function getPrixTotal(): ?string
    {
        return $this->prixTotal;
    }

    public function setPrixTotal(string $prixTotal): static
    {
        $this->prixTotal = $prixTotal;

        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $statutsAutorises = [
            self::STATUT_EN_ATTENTE,
            self::STATUT_CONFIRME,
            self::STATUT_ANNULE,
            self::STATUT_TERMINE,
        ];

        if (!in_array($statut, $statutsAutorises, true)) {
            throw new \InvalidArgumentException(
                'Statut de réservation invalide.'
            );
        }

        $this->statut = $statut;

        return $this;
    }

    public function getDateReservation(): ?\DateTimeImmutable
    {
        return $this->dateReservation;
    }

    public function setDateReservation(\DateTimeImmutable $dateReservation): static
    {
        $this->dateReservation = $dateReservation;

        return $this;
    }

    public function getPassager(): ?Utilisateur
    {
        return $this->passager;
    }

    public function setPassager(Utilisateur $passager): static
    {
        $this->passager = $passager;

        return $this;
    }

    public function getEtapeDepart(): ?EtapeTrajet
    {
        return $this->etapeDepart;
    }

    public function setEtapeDepart(EtapeTrajet $etapeDepart): static
    {
        $ancienneEtape = $this->etapeDepart;
        $this->etapeDepart = $etapeDepart;

        try {
            $this->verifierCoherenceEtapes();
        } catch (\InvalidArgumentException $exception) {
            $this->etapeDepart = $ancienneEtape;
            throw $exception;
        }

        return $this;
    }

    public function getEtapeArrivee(): ?EtapeTrajet
    {
        return $this->etapeArrivee;
    }

    public function setEtapeArrivee(EtapeTrajet $etapeArrivee): static
    {
        $ancienneEtape = $this->etapeArrivee;
        $this->etapeArrivee = $etapeArrivee;

        try {
            $this->verifierCoherenceEtapes();
        } catch (\InvalidArgumentException $exception) {
            $this->etapeArrivee = $ancienneEtape;
            throw $exception;
        }

        return $this;
    }

    public function getPaiement(): ?Paiement
    {
        return $this->paiement;
    }

    public function setPaiement(Paiement $paiement): static
    {
        // set the owning side of the relation if necessary
        if ($paiement->getReservation() !== $this) {
            $paiement->setReservation($this);
        }

        $this->paiement = $paiement;

        return $this;
    }

    private function verifierCoherenceEtapes(): void
    {
        if ($this->etapeDepart === null || $this->etapeArrivee === null) {
            return;
        }

        $trajetDepart = $this->etapeDepart->getTrajet();
        $trajetArrivee = $this->etapeArrivee->getTrajet();

        if ($trajetDepart !== $trajetArrivee) {
            throw new \InvalidArgumentException(
                'Les deux étapes doivent appartenir au même trajet.'
            );
        }
        if (
            $this->etapeDepart->getOrdre() === null
            || $this->etapeArrivee->getOrdre() === null
        ) {
            throw new \InvalidArgumentException(
                "L'ordre des deux étapes doit être renseigné."
            );
        }
        if ($this->etapeDepart->getOrdre() > $this->etapeArrivee->getOrdre()) {
            throw new \InvalidArgumentException(
                "L'étape de départ doit précéder l'étape d'arrivée."
            );
        }

        if ($trajetDepart->getStatut() === Trajet::STATUT_ANNULE) {
            throw new \InvalidArgumentException(
                'Impossible de réserver un trajet annulé.'
            );
        }
    }

    public function calculerPrixTotal(): static
    {
        $this->verifierCoherenceEtapes();

        if ($this->etapeDepart === null || $this->etapeArrivee === null) {
            throw new \LogicException(
                'Les étapes de départ et d’arrivée doivent être renseignées.'
            );
        }

        if ($this->nombrePlaces === null || $this->nombrePlaces <= 0) {
            throw new \LogicException(
                'Le nombre de places doit être renseigné.'
            );
        }

        $trajet = $this->etapeDepart->getTrajet();

        if ($trajet === null) {
            throw new \LogicException('Le trajet est introuvable.');
        }

        $ordreDepart = $this->etapeDepart->getOrdre();
        $ordreArrivee = $this->etapeArrivee->getOrdre();

        $totalCentimes = 0;

        foreach ($trajet->getEtapes() as $etape) {
            $ordre = $etape->getOrdre();

            if ($ordre >= $ordreDepart && $ordre <= $ordreArrivee) {
                $prix = $etape->getPrixParPlace();

                if ($prix === null || !is_numeric($prix) || (float) $prix < 0) {
                    throw new \LogicException(
                        'Une étape possède un prix invalide.'
                    );
                }

                $prixFormate = number_format((float) $prix, 2, '.', '');
                $partiesPrix = explode('.', $prixFormate);

                $totalCentimes += ((int) $partiesPrix[0] * 100)
                    + (int) $partiesPrix[1];
            }
        }

        $prixTotalCentimes = $totalCentimes * $this->nombrePlaces;

        $this->prixTotal = number_format(
            $prixTotalCentimes / 100,
            2,
            '.',
            ''
        );

        return $this;
    }
}
