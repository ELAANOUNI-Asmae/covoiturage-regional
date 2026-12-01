<?php

namespace App\Controller;

use App\Entity\Trajet;
use App\Entity\Utilisateur;
use App\Repository\TrajetRepository;
use App\Repository\UtilisateurRepository;
use App\Service\AvisService;
use DomainException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AvisController extends AbstractController
{
    #[Route(
        '/trajet/{id}/avis/{destinataireId}',
        name: 'trajet_avis_nouveau',
        methods: ['GET', 'POST']
    )]
    public function nouveau(
        int $id,
        int $destinataireId,
        Request $request,
        TrajetRepository $trajetRepository,
        UtilisateurRepository $utilisateurRepository,
        AvisService $avisService
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $auteur = $this->getUser();

        if (!$auteur instanceof Utilisateur) {
            throw $this->createAccessDeniedException();
        }

        $trajet = $trajetRepository->find($id);
        $destinataire = $utilisateurRepository->find($destinataireId);

        if (!$trajet instanceof Trajet || !$destinataire instanceof Utilisateur) {
            throw $this->createNotFoundException('Trajet ou utilisateur introuvable.');
        }

        $tokenId = 'avis_' . $trajet->getId() . '_' . $destinataire->getId();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid($tokenId, $request->request->get('_token'))) {
                $this->addFlash('danger', 'Le formulaire a expiré. Veuillez réessayer.');

                return $this->redirectToRoute('trajet_avis_nouveau', [
                    'id' => $trajet->getId(),
                    'destinataireId' => $destinataire->getId(),
                ]);
            }

            $note = filter_var(
                $request->request->get('note'),
                FILTER_VALIDATE_INT
            );

            $commentaire = trim((string) $request->request->get('commentaire', ''));

            if ($note === false || $note < 1 || $note > 5) {
                $this->addFlash('danger', 'Veuillez sélectionner une note entre 1 et 5.');
            } else {
                try {
                    $avisService->creerAvis(
                        $trajet,
                        $auteur,
                        $destinataire,
                        $note,
                        $commentaire !== '' ? $commentaire : null
                    );

                    $this->addFlash('success', 'Votre avis a été publié avec succès.');

                    return $this->redirectToRoute('trajet_avis_nouveau', [
                        'id' => $trajet->getId(),
                        'destinataireId' => $destinataire->getId(),
                    ]);
                } catch (DomainException $exception) {
                    $this->addFlash('danger', $exception->getMessage());
                }
            }
        }

        return $this->render('avis/nouveau.html.twig', [
            'trajet' => $trajet,
            'destinataire' => $destinataire,
        ]);
    }
}