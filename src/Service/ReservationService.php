<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Entity\Trajet;
use App\Repository\ReservationRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;

class ReservationService
{
    public function __construct(
        private ReservationRepository $reservationRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Vérifie les places disponibles sur toutes les portions réservées.
     */
    public function verifierDisponibilite(Reservation $reservation): void
    {
        $depart = $reservation->getEtapeDepart();
        $arrivee = $reservation->getEtapeArrivee();
        $nombrePlacesDemandees = $reservation->getNombrePlaces();

        if (
            $depart === null
            || $arrivee === null
            || $nombrePlacesDemandees === null
        ) {
            throw new DomainException(
                'Les informations de réservation sont incomplètes.'
            );
        }

        $trajet = $depart->getTrajet();

        if (
            $trajet === null
            || $arrivee->getTrajet() !== $trajet
        ) {
            throw new DomainException(
                'Les étapes sélectionnées ne correspondent pas au même trajet.'
            );
        }

        if ($trajet->getStatut() !== Trajet::STATUT_PUBLIE) {
            throw new DomainException(
                'Seuls les trajets publiés peuvent être réservés.'
            );
        }

        $ordreDepart = $depart->getOrdre();
        $ordreArrivee = $arrivee->getOrdre();

        if (
            $ordreDepart === null
            || $ordreArrivee === null
            || $ordreDepart >= $ordreArrivee
        ) {
            throw new DomainException(
                'Les étapes de départ et d’arrivée sont invalides.'
            );
        }

        $capacite = $trajet->getNombrePlaces();

        if ($capacite === null || $capacite <= 0) {
            throw new DomainException(
                'La capacité du trajet est invalide.'
            );
        }

        foreach ($trajet->getEtapes() as $portion) {
            $ordre = $portion->getOrdre();

            if (
                $ordre >= $ordreDepart
                && $ordre <= $ordreArrivee
            ) {
                $placesReservees = $this->reservationRepository
                    ->compterPlacesReserveesSurPortion($portion);

                $placesDisponibles = $capacite - $placesReservees;

                if ($nombrePlacesDemandees > $placesDisponibles) {
                    throw new DomainException(
                        sprintf(
                            'Places insuffisantes entre %s et %s. Places disponibles : %d.',
                            $portion->getVilleDepart(),
                            $portion->getVilleArrivee(),
                            max(0, $placesDisponibles)
                        )
                    );
                }
            }
        }
    }

    /**
     * Vérifie la disponibilité puis enregistre la réservation.
     */
    public function creerReservation(Reservation $reservation): void
    {
        $connexion = $this->entityManager->getConnection();

        $connexion->beginTransaction();

        try {
            $depart = $reservation->getEtapeDepart();

            if ($depart === null || $depart->getTrajet() === null) {
                throw new DomainException(
                    'Le trajet de cette réservation est introuvable.'
                );
            }

            $trajet = $depart->getTrajet();

            // Verrouille le trajet jusqu'à la fin de la transaction.
            $this->entityManager->lock(
                $trajet,
                LockMode::PESSIMISTIC_WRITE
            );

            // La vérification intervient après l'obtention du verrou.
            $this->verifierDisponibilite($reservation);

            $reservation->calculerPrixTotal();

            $this->entityManager->persist($reservation);
            $this->entityManager->flush();

            $connexion->commit();
        } catch (\Throwable $exception) {
            if ($connexion->isTransactionActive()) {
                $connexion->rollBack();
            }

            throw $exception;
        }
    }
}