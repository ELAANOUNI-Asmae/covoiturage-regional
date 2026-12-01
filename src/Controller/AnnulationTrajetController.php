<?php

namespace App\Controller;

use App\Entity\Trajet;
use App\Entity\Utilisateur;
use App\Repository\TrajetRepository;
use App\Service\ReservationService;
use DomainException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AnnulationTrajetController extends AbstractController
{
    #[Route(
        '/conducteur/trajet/{id}/annuler',
        name: 'conducteur_trajet_annuler',
        methods: ['POST']
    )]
    public function annuler(
        int $id,
        Request $request,
        TrajetRepository $trajetRepository,
        ReservationService $reservationService
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $trajet = $trajetRepository->find($id);

        if (!$trajet instanceof Trajet) {
            throw $this->createNotFoundException('Trajet introuvable.');
        }

        $conducteur = $this->getUser();

        if (!$conducteur instanceof Utilisateur) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid(
            'annuler_trajet_' . $trajet->getId(),
            $request->request->get('_token')
        )) {
            $this->addFlash('danger', 'Le formulaire a expiré. Réessayez.');

            return $this->redirectToRoute('tableau_bord_conducteur');
        }

        try {
            $reservationService->annulerTrajetParConducteur(
                $trajet,
                $conducteur
            );

            $this->addFlash(
                'success',
                'Le trajet a été annulé. Les réservations actives ont également été annulées.'
            );
        } catch (DomainException $exception) {
            $this->addFlash('danger', $exception->getMessage());
        }

        return $this->redirectToRoute('tableau_bord_conducteur');
    }
}