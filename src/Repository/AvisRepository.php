<?php

namespace App\Repository;

use App\Entity\Avis;
use App\Entity\Trajet;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Avis>
 */
class AvisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Avis::class);
    }

    /**
     * Vérifie si un utilisateur a déjà évalué un destinataire
     * pour un trajet donné.
     */
    public function existeDeja(
        Utilisateur $auteur,
        Utilisateur $destinataire,
        Trajet $trajet
    ): bool {
        $nombre = $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->andWhere('a.auteur = :auteur')
            ->andWhere('a.destinataire = :destinataire')
            ->andWhere('a.trajet = :trajet')
            ->setParameter('auteur', $auteur)
            ->setParameter('destinataire', $destinataire)
            ->setParameter('trajet', $trajet)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $nombre > 0;
    }

    /**
     * Récupère les avis reçus par un utilisateur.
     */
    public function trouverAvisRecus(Utilisateur $utilisateur): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.destinataire = :utilisateur')
            ->setParameter('utilisateur', $utilisateur)
            ->orderBy('a.dateAvis', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les avis associés à un trajet.
     */
    public function trouverAvisDuTrajet(Trajet $trajet): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.trajet = :trajet')
            ->setParameter('trajet', $trajet)
            ->orderBy('a.dateAvis', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule la moyenne des notes reçues par un utilisateur.
     */
    public function calculerNoteMoyenne(Utilisateur $utilisateur): ?float
    {
        $moyenne = $this->createQueryBuilder('a')
            ->select('AVG(a.note)')
            ->andWhere('a.destinataire = :utilisateur')
            ->setParameter('utilisateur', $utilisateur)
            ->getQuery()
            ->getSingleScalarResult();

        return $moyenne !== null ? round((float) $moyenne, 1) : null;
    }
}