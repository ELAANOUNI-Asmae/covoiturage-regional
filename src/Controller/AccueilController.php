<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AccueilController
{
    #[Route('/', name: 'accueil', methods: ['GET'])]
    public function index(): Response
    {
        return new Response(
            '<h1>Bienvenue sur notre plateforme de covoiturage !</h1>
             <p>Voyagez ensemble, économisez ensemble.</p>'
        );
    }
}