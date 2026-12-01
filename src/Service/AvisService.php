<?php

namespace App\Service;

use App\Entity\Avis;
use App\Entity\Reservation;
use App\Entity\Trajet;
use App\Entity\Utilisateur;
use App\Repository\AvisRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;

class AvisService
{
    public function __construct(
        private AvisRepository $avisRepository,
        private ReservationRepository $reservationRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Crée un avis entre deux participants d'un trajet terminé.
     */
    public function creerAvis(
        Trajet $trajet,
        Utilisateur $auteur,
        Utilisateur $destinataire,
        int $note,
        ?string $commentaire = null
    ): Avis {
        // Vérifier la note.
        if ($note < 1 || $note > 5) {
            throw new DomainException('La note doit être comprise entre 1 et 5.');
        }

        // Vérifier le commentaire.
        if (
            $commentaire !== null
            && preg_match_all('/./us', $commentaire) > 1000
        ) {
            throw new DomainException('Le commentaire ne peut pas dépasser 1000 caractères.');
        }

        // Un utilisateur ne peut pas s'évaluer lui-même.
        if ($auteur->getId() === $destinataire->getId()) {
            throw new DomainException('Vous ne pouvez pas vous attribuer un avis.');
        }

        // Le trajet doit être terminé.
        if ($trajet->getStatut() !== Trajet::STATUT_TERMINE) {
            throw new DomainException('Vous pouvez laisser un avis uniquement après la réalisation du trajet.');
        }

        // Vérifier que l'auteur et le destinataire ont réellement participé.
        $reservations = $this->reservationRepository
            ->trouverReservationsDuTrajet($trajet);

        $auteurEstConducteur = $trajet->getConducteur()?->getId() === $auteur->getId();
        $destinataireEstConducteur = $trajet->getConducteur()?->getId() === $destinataire->getId();

        $participationValide = false;

        foreach ($reservations as $reservation) {
            if ($reservation->getStatut() !== Reservation::STATUT_TERMINE) {
                continue;
            }

            $passager = $reservation->getPassager();

            if ($passager === null) {
                continue;
            }

            // Le passager évalue le conducteur.
            if (
                !$auteurEstConducteur
                && $destinataireEstConducteur
                && $passager->getId() === $auteur->getId()
            ) {
                $participationValide = true;
                break;
            }

            // Le conducteur évalue un passager.
            if (
                $auteurEstConducteur
                && !$destinataireEstConducteur
                && $passager->getId() === $destinataire->getId()
            ) {
                $participationValide = true;
                break;
            }
        }

        if (!$participationValide) {
            throw new DomainException(
                'Seuls le conducteur et les passagers ayant terminé ce trajet peuvent s’évaluer mutuellement.'
            );
        }

        // Empêcher les avis en double.
        if ($this->avisRepository->existeDeja($auteur, $destinataire, $trajet)) {
            throw new DomainException('Vous avez déjà laissé un avis pour cette personne sur ce trajet.');
        }

        // Créer et enregistrer l'avis.
        $avis = new Avis();
        $avis
            ->setNote($note)
            ->setCommentaire($commentaire)
            ->setAuteur($auteur)
            ->setDestinataire($destinataire)
            ->setTrajet($trajet);

        $this->entityManager->persist($avis);
        $this->entityManager->flush();

        return $avis;
    }
}