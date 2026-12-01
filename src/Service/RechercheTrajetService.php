<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Repository\EtapeTrajetRepository;
use App\Repository\ReservationRepository;
use App\Repository\TrajetRepository;

class RechercheTrajetService
{
    public function __construct(
        private TrajetRepository $trajetRepository,
        private EtapeTrajetRepository $etapeTrajetRepository,
        private ReservationRepository $reservationRepository
    ) {
    }

    /**
     * Recherche les trajets disposant du nombre de places demandé.
     *
     * @return array<int, array<string, mixed>>
     */
    public function rechercher(
        string $villeDepart,
        string $villeArrivee,
        ?\DateTimeImmutable $dateDepart = null,
        int $nombrePlaces = 1
    ): array {
        if ($nombrePlaces <= 0) {
            throw new \InvalidArgumentException(
                'Le nombre de places doit être supérieur à zéro.'
            );
        }

        $trajets = $this->trajetRepository->rechercherTrajets(
            $villeDepart,
            $villeArrivee,
            $dateDepart
        );

        $trajetsDisponibles = [];

        foreach ($trajets as $trajet) {
            $ordreDepart = (int) $trajet['ordreDepart'];
            $ordreArrivee = (int) $trajet['ordreArrivee'];

            $etapes = $this->etapeTrajetRepository->findBy(
                ['trajet' => $trajet['trajetId']],
                ['ordre' => 'ASC']
            );

            $placesDisponibles = true;
            $minimumPlacesDisponibles = (int) $trajet['capacite'];

            foreach ($etapes as $etape) {
                $ordre = $etape->getOrdre();

                if (
                    $ordre < $ordreDepart
                    || $ordre > $ordreArrivee
                ) {
                    continue;
                }

                $placesReservees = $this->reservationRepository
                    ->compterPlacesReserveesSurPortion($etape);

                $placesRestantes =
                    (int) $trajet['capacite'] - $placesReservees;

                $minimumPlacesDisponibles = min(
                    $minimumPlacesDisponibles,
                    $placesRestantes
                );

                if ($placesRestantes < $nombrePlaces) {
                    $placesDisponibles = false;
                    break;
                }
            }

            if ($placesDisponibles) {
                $trajet['placesDisponibles'] = $minimumPlacesDisponibles;
                $trajetsDisponibles[] = $trajet;
            }
        }

        return $trajetsDisponibles;
    }
}