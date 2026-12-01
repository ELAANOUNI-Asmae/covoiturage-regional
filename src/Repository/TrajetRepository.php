<?php

namespace App\Repository;

use App\Entity\Trajet;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Utilisateur;

/**
 * @extends ServiceEntityRepository<Trajet>
 */
class TrajetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Trajet::class);
    }

    /**
     * Recherche les trajets entre deux villes.
     *
     * @return array<int, array<string, mixed>>
     */
    public function rechercherTrajets(
        string $villeDepart,
        string $villeArrivee,
        ?\DateTimeImmutable $dateDepart = null
    ): array {
        $queryBuilder = $this->createQueryBuilder('t')
            ->select(
                't.id AS trajetId',
                't.nombrePlaces AS capacite',
                't.dateHeureDepart AS dateHeureDepart',
                'depart.id AS etapeDepartId',
                'depart.villeDepart AS villeDepart',
                'depart.heureDepart AS heureDepart',
                'depart.ordre AS ordreDepart',
                'arrivee.id AS etapeArriveeId',
                'arrivee.villeArrivee AS villeArrivee',
                'arrivee.heureArrivee AS heureArrivee',
                'arrivee.ordre AS ordreArrivee',
                'conducteur.nom AS conducteurNom',
                'conducteur.prenom AS conducteurPrenom'
            )
            ->innerJoin('t.etapes', 'depart')
            ->innerJoin('t.etapes', 'arrivee')
            ->innerJoin('t.conducteur', 'conducteur')
            ->andWhere('t.statut = :statut')
            ->andWhere('LOWER(depart.villeDepart) = LOWER(:villeDepart)')
            ->andWhere('LOWER(arrivee.villeArrivee) = LOWER(:villeArrivee)')
            ->andWhere('depart.ordre < arrivee.ordre')
            ->setParameter('statut', Trajet::STATUT_PUBLIE)
            ->setParameter('villeDepart', trim($villeDepart))
            ->setParameter('villeArrivee', trim($villeArrivee))
            ->orderBy('depart.heureDepart', 'ASC');

        if ($dateDepart !== null) {
            $debutJournee = $dateDepart->setTime(0, 0, 0);
            $lendemain = $debutJournee->modify('+1 day');

            $queryBuilder
                ->andWhere('depart.heureDepart >= :debutJournee')
                ->andWhere('depart.heureDepart < :lendemain')
                ->setParameter('debutJournee', $debutJournee)
                ->setParameter('lendemain', $lendemain);
        }

        return $queryBuilder
            ->getQuery()
            ->getScalarResult();
    }

        /**
     * Récupère les trajets d'un conducteur.
     *
     * @return Trajet[]
     */
    public function trouverTrajetsDuConducteur(Utilisateur $conducteur): array
    {
        return $this->createQueryBuilder('t')
            ->where('t.conducteur = :conducteur')
            ->setParameter('conducteur', $conducteur)
            ->orderBy('t.dateHeureDepart', 'DESC')
            ->getQuery()
            ->getResult();
    }
}