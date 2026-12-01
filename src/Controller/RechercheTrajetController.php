<?php

namespace App\Controller;

use App\Service\RechercheTrajetService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RechercheTrajetController extends AbstractController
{
    #[Route('/recherche', name: 'recherche_trajets', methods: ['GET'])]
    public function rechercher(
        Request $request,
        RechercheTrajetService $rechercheTrajetService
    ): Response {
        $villeDepart = trim($request->query->getString('depart'));
        $villeArrivee = trim($request->query->getString('arrivee'));
        $date = $request->query->getString('date');
        $nombrePlaces = $request->query->getInt('places', 1);

        $resultats = [];
        $dateDepart = null;
        $erreur = null;

        if ($villeDepart !== '' && $villeArrivee !== '') {
            if (mb_strtolower($villeDepart) === mb_strtolower($villeArrivee)) {
                $erreur = 'Les villes de départ et d’arrivée doivent être différentes.';
            } elseif ($nombrePlaces <= 0) {
                $erreur = 'Le nombre de places doit être supérieur à zéro.';
            } else {
                try {
                    if ($date !== '') {
                        $dateDepart = \DateTimeImmutable::createFromFormat(
                            '!Y-m-d',
                            $date
                        );

                        if (
                            $dateDepart === false
                            || $dateDepart->format('Y-m-d') !== $date
                        ) {
                            throw new \InvalidArgumentException(
                                'La date de départ est invalide.'
                            );
                        }
                    }

                    $resultats = $rechercheTrajetService->rechercher(
                        $villeDepart,
                        $villeArrivee,
                        $dateDepart,
                        $nombrePlaces
                    );
                } catch (\InvalidArgumentException $exception) {
                    $erreur = $exception->getMessage();
                }
            }
        }

        return $this->render('recherche/index.html.twig', [
            'villeDepart' => $villeDepart,
            'villeArrivee' => $villeArrivee,
            'date' => $date,
            'nombrePlaces' => $nombrePlaces,
            'resultats' => $resultats,
            'rechercheEffectuee' => $villeDepart !== '' && $villeArrivee !== '',
            'erreur' => $erreur,
        ]);
    }
}