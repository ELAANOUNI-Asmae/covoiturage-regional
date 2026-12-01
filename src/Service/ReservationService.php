<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Entity\Trajet;
use App\Repository\ReservationRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;
use App\Entity\Utilisateur;
use App\Entity\Paiement;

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
            || $ordreDepart > $ordreArrivee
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
    public function annulerTrajetParConducteur(
    Trajet $trajet,
    Utilisateur $conducteur
): void {
    $connexion = $this->entityManager->getConnection();

    $connexion->beginTransaction();

    try {
        // Verrouiller le trajet pour éviter les modifications concurrentes.
        $this->entityManager->lock($trajet, LockMode::PESSIMISTIC_WRITE);

        // Vérifier que le conducteur connecté est propriétaire du trajet.
        if (
            $trajet->getConducteur() === null
            || $trajet->getConducteur()->getId() !== $conducteur->getId()
        ) {
            throw new DomainException(
                'Vous ne pouvez pas annuler un trajet qui ne vous appartient pas.'
            );
        }

        // Seul un trajet publié peut être annulé.
        if ($trajet->getStatut() !== Trajet::STATUT_PUBLIE) {
            throw new DomainException(
                'Seul un trajet publié peut être annulé.'
            );
        }

        // Annuler le trajet.
        $trajet->setStatut(Trajet::STATUT_ANNULE);

        // Annuler toutes les réservations encore actives.
        $reservations = $this->reservationRepository
            ->trouverReservationsActivesDuTrajet($trajet);

        foreach ($reservations as $reservation) {
            $reservation->setStatut(Reservation::STATUT_ANNULE);

            // Simuler le remboursement des paiements réussis.
            $paiement = $reservation->getPaiement();

            if (
                $paiement !== null
                && $paiement->getStatut() === Paiement::STATUT_REUSSI
            ) {
                $paiement->setStatut(Paiement::STATUT_REMBOURSE);
            }
        }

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