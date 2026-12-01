<?php

namespace App\Repository;

use App\Entity\EtapeTrajet;
use App\Entity\Reservation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Trajet;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * Calcule le nombre de places réservées sur une portion précise.
     */
    public function compterPlacesReserveesSurPortion(
        EtapeTrajet $portion
    ): int {
        return (int) $this->createQueryBuilder('r')
            ->select('COALESCE(SUM(r.nombrePlaces), 0)')
            ->innerJoin('r.etapeDepart', 'depart')
            ->innerJoin('r.etapeArrivee', 'arrivee')
            ->andWhere('depart.trajet = :trajet')
            ->andWhere('arrivee.trajet = :trajet')
            ->andWhere('depart.ordre <= :ordre')
            ->andWhere('arrivee.ordre >= :ordre')
            ->andWhere('r.statut IN (:statuts)')
            ->setParameter('trajet', $portion->getTrajet())
            ->setParameter('ordre', $portion->getOrdre())
            ->setParameter('statuts', [
                Reservation::STATUT_EN_ATTENTE,
                Reservation::STATUT_CONFIRME,
            ])
            ->getQuery()
            ->getSingleScalarResult();
    }
    /**
 * Récupère les réservations associées à un trajet.
 *
 * @return Reservation[]
 */
public function trouverReservationsDuTrajet(
    \App\Entity\Trajet $trajet
): array {
    return $this->createQueryBuilder('r')
        ->innerJoin('r.etapeDepart', 'depart')
        ->addSelect('depart')
        ->innerJoin('r.etapeArrivee', 'arrivee')
        ->addSelect('arrivee')
        ->innerJoin('r.passager', 'passager')
        ->addSelect('passager')
        ->where('depart.trajet = :trajet')
        ->setParameter('trajet', $trajet)
        ->orderBy('r.dateReservation', 'DESC')
        ->getQuery()
        ->getResult();
}
public function trouverReservationsActivesDuTrajet(Trajet $trajet): array
{
    return $this->createQueryBuilder('r')
        ->join('r.etapeDepart', 'depart')
        ->andWhere('depart.trajet = :trajet')
        ->andWhere('r.statut IN (:statuts)')
        ->setParameter('trajet', $trajet)
        ->setParameter('statuts', [
            Reservation::STATUT_EN_ATTENTE,
            Reservation::STATUT_CONFIRME,
        ])
        ->getQuery()
        ->getResult();
}
}