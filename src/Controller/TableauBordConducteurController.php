<?php

namespace App\Controller;

use App\Entity\Trajet;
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

        $trajets = $trajetRepository->trouverTrajetsDuConducteur($conducteur);

        $trajetsActifs = [];
        $historique = [];

        foreach ($trajets as $trajet) {
            $etapes = $etapeTrajetRepository->findBy(
                ['trajet' => $trajet],
                ['ordre' => 'ASC']
            );

            $reservations = $reservationRepository
                ->trouverReservationsDuTrajet($trajet);

            $tableau = [
                'trajet' => $trajet,
                'etapes' => $etapes,
                'reservations' => $reservations,
            ];

            if (in_array($trajet->getStatut(), [
                Trajet::STATUT_TERMINE,
                Trajet::STATUT_ANNULE,
            ], true)) {
                $historique[] = $tableau;
            } else {
                $trajetsActifs[] = $tableau;
            }
        }

        return $this->render('conducteur/tableau_bord.html.twig', [
            'tableaux' => $trajetsActifs,
            'historique' => $historique,
        ]);
    }
}