<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\Utilisateur;
use App\Repository\EtapeTrajetRepository;
use App\Repository\TrajetRepository;
use App\Service\ReservationService;
use DomainException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ReservationController extends AbstractController
{
    #[Route(
        '/reservation/{trajetId}/{etapeDepartId}/{etapeArriveeId}',
        name: 'reservation_nouvelle',
        methods: ['GET', 'POST']
    )]
    public function reserver(
        int $trajetId,
        int $etapeDepartId,
        int $etapeArriveeId,
        Request $request,
        TrajetRepository $trajetRepository,
        EtapeTrajetRepository $etapeRepository,
        ReservationService $reservationService
    ): Response {
        // Vérifier que l'utilisateur est connecté.
        $this->denyAccessUnlessGranted('ROLE_USER');

        $utilisateur = $this->getUser();

        if (!$utilisateur instanceof Utilisateur) {
            throw $this->createAccessDeniedException();
        }

        // Récupérer le trajet et les deux étapes.
        $trajet = $trajetRepository->find($trajetId);
        $depart = $etapeRepository->find($etapeDepartId);
        $arrivee = $etapeRepository->find($etapeArriveeId);

        if (
            $trajet === null
            || $depart === null
            || $arrivee === null
            || $depart->getTrajet() !== $trajet
            || $arrivee->getTrajet() !== $trajet
        ) {
            throw $this->createNotFoundException(
                'Le trajet ou les étapes demandées sont introuvables.'
            );
        }

        // Empêcher le conducteur de réserver son propre trajet.
        if ($trajet->getConducteur() === $utilisateur) {
            throw $this->createAccessDeniedException(
                'Vous ne pouvez pas réserver votre propre trajet.'
            );
        }

        // Préparer la réservation.
        $reservation = (new Reservation())
            ->setPassager($utilisateur)
            ->setEtapeDepart($depart)
            ->setEtapeArrivee($arrivee);

        $erreur = null;
        $nombrePlaces = 1;

        if ($request->isMethod('POST')) {
            // Vérifier le jeton CSRF.
            if (!$this->isCsrfTokenValid(
                'reservation_' . $trajetId,
                $request->request->getString('_token')
            )) {
                throw $this->createAccessDeniedException(
                    'Jeton de sécurité invalide.'
                );
            }

            $nombrePlaces = $request->request->getInt('nombrePlaces');

            try {
                $reservation->setNombrePlaces($nombrePlaces);

                // Vérification, calcul du prix et enregistrement.
                $reservationService->creerReservation($reservation);

                $this->addFlash(
                    'success',
                    sprintf(
                        'Réservation enregistrée avec succès. Prix total : %s DH.',
                        $reservation->getPrixTotal()
                    )
                );

                return $this->redirectToRoute('accueil');

            } catch (DomainException | \InvalidArgumentException $exception) {
                $erreur = $exception->getMessage();
            }
        }

        // Calculer le prix estimatif pour l'afficher.
        $prixEstime = null;

        if ($nombrePlaces > 0) {
            try {
                $reservation->setNombrePlaces($nombrePlaces);
                $reservation->calculerPrixTotal();
                $prixEstime = $reservation->getPrixTotal();
            } catch (\InvalidArgumentException | \LogicException $exception) {
                $erreur ??= $exception->getMessage();
            }
        }

        return $this->render('reservation/nouvelle.html.twig', [
            'trajet' => $trajet,
            'depart' => $depart,
            'arrivee' => $arrivee,
            'nombrePlaces' => $nombrePlaces,
            'prixEstime' => $prixEstime,
            'erreur' => $erreur,
        ]);
    }
}