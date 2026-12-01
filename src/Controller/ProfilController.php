<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Repository\AvisRepository;
use App\Repository\UtilisateurRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProfilController extends AbstractController
{
    #[Route(
        '/utilisateur/{id}/profil',
        name: 'utilisateur_profil',
        requirements: ['id' => '\d+'],
        methods: ['GET']
    )]
    public function afficher(
        int $id,
        UtilisateurRepository $utilisateurRepository,
        AvisRepository $avisRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $utilisateur = $utilisateurRepository->find($id);

        if (!$utilisateur instanceof Utilisateur) {
            throw $this->createNotFoundException(
                'Le profil demandé n’existe pas.'
            );
        }

        $avis = $avisRepository->trouverAvisRecus($utilisateur);
        $noteMoyenne = $avisRepository->calculerNoteMoyenne($utilisateur);

        return $this->render('profil/afficher.html.twig', [
            'utilisateur' => $utilisateur,
            'avis' => $avis,
            'noteMoyenne' => $noteMoyenne,
        ]);
    }
}