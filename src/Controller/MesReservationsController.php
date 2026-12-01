<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\Utilisateur;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MesReservationsController extends AbstractController
{
    #[Route('/mes-reservations', name: 'mes_reservations', methods: ['GET'])]
    public function index(
        ReservationRepository $reservationRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $utilisateur = $this->getUser();

        if (!$utilisateur instanceof Utilisateur) {
            throw $this->createAccessDeniedException();
        }

        $reservations = $reservationRepository->findBy(
            ['passager' => $utilisateur],
            ['dateReservation' => 'DESC']
        );

        return $this->render('reservation/mes_reservations.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route(
        '/mes-reservations/{id}/annuler',
        name: 'reservation_annuler',
        methods: ['POST']
    )]
    public function annuler(
        int $id,
        Request $request,
        ReservationRepository $reservationRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $utilisateur = $this->getUser();

        if (!$utilisateur instanceof Utilisateur) {
            throw $this->createAccessDeniedException();
        }

        $reservation = $reservationRepository->find($id);

        if ($reservation === null) {
            throw $this->createNotFoundException(
                'La réservation est introuvable.'
            );
        }

        // Vérifier que la réservation appartient au passager connecté.
        if ($reservation->getPassager() !== $utilisateur) {
            throw $this->createAccessDeniedException(
                'Vous ne pouvez pas annuler cette réservation.'
            );
        }

        // Vérifier le jeton CSRF.
        if (!$this->isCsrfTokenValid(
            'annuler_reservation_' . $id,
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton de sécurité invalide.'
            );
        }

        // Seules les réservations actives peuvent être annulées.
        if (!in_array($reservation->getStatut(), [
            Reservation::STATUT_EN_ATTENTE,
            Reservation::STATUT_CONFIRME,
        ], true)) {
            $this->addFlash(
                'error',
                'Cette réservation ne peut plus être annulée.'
            );

            return $this->redirectToRoute('mes_reservations');
        }

        $reservation->setStatut(Reservation::STATUT_ANNULE);

        $entityManager->flush();

        $this->addFlash(
            'success',
            'Votre réservation a été annulée avec succès.'
        );

        return $this->redirectToRoute('mes_reservations');
    }
}