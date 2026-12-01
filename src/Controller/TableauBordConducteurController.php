<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Repository\EtapeTrajetRepository;
use App\Repository\ReservationRepository;
use App\Repository\TrajetRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TableauBordConducteurController extends AbstractController
{
    #[Route(
        '/conducteur/tableau-de-bord',
        name: 'tableau_bord_conducteur',
        methods: ['GET']
    )]
    public function index(
        TrajetRepository $trajetRepository,
        EtapeTrajetRepository $etapeTrajetRepository,
        ReservationRepository $reservationRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $conducteur = $this->getUser();

        if (!$conducteur instanceof Utilisateur) {
            throw $this->createAccessDeniedException();
        }

        // Récupérer uniquement les trajets de l'utilisateur connecté.
        $trajets = $trajetRepository->trouverTrajetsDuConducteur($conducteur);

        $tableaux = [];

        foreach ($trajets as $trajet) {
            $etapes = $etapeTrajetRepository->findBy(
                ['trajet' => $trajet],
                ['ordre' => 'ASC']
            );

            $reservations = $reservationRepository
                ->trouverReservationsDuTrajet($trajet);

            $tableaux[] = [
                'trajet' => $trajet,
                'etapes' => $etapes,
                'reservations' => $reservations,
            ];
        }

        return $this->render('conducteur/tableau_bord.html.twig', [
            'tableaux' => $tableaux,
        ]);
    }
}