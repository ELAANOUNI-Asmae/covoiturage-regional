<?php

namespace App\Tests\Service;

use App\Entity\EtapeTrajet;
use App\Entity\Reservation;
use App\Entity\Trajet;
use App\Entity\Utilisateur;
use App\Entity\Vehicule;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class ReservationServiceTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private ReservationService $reservationService;

    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel();

        $this->entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $this->reservationService = static::getContainer()
            ->get(ReservationService::class);

        // Transaction externe pour isoler chaque test.
        $this->entityManager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $connexion = $this->entityManager->getConnection();

        if ($connexion->isTransactionActive()) {
            $connexion->rollBack();
        }

        parent::tearDown();
    }

    public function testReservationValideEstAcceptee(): void
    {
        [$trajet, $etapes, $passager] = $this->creerContexte(2);

        $reservation = $this->creerReservation(
            $passager,
            $etapes[0],
            $etapes[1],
            1
        );

        $this->reservationService->creerReservation($reservation);

        self::assertNotNull($reservation->getId());
        self::assertSame('150.00', $reservation->getPrixTotal());
        self::assertSame(
            Reservation::STATUT_EN_ATTENTE,
            $reservation->getStatut()
        );
    }

    public function testReservationDepassantCapaciteEstRefusee(): void
    {
        [$trajet, $etapes, $passager] = $this->creerContexte(2);

        // Première réservation : les deux places disponibles.
        $premiereReservation = $this->creerReservation(
            $passager,
            $etapes[0],
            $etapes[1],
            2
        );

        $this->reservationService->creerReservation(
            $premiereReservation
        );

        // Deuxième réservation : une place supplémentaire.
        $deuxiemeReservation = $this->creerReservation(
            $passager,
            $etapes[0],
            $etapes[1],
            1
        );

        $this->expectException(\DomainException::class);

        $this->reservationService->creerReservation(
            $deuxiemeReservation
        );
    }
    public function testAnnulationReservationLibereLesPlaces(): void
{
    [$trajet, $etapes, $passager] = $this->creerContexte(2);

    // 1. Le premier passager réserve les deux places.
    $premiereReservation = $this->creerReservation(
        $passager,
        $etapes[0],
        $etapes[1],
        2
    );

    $this->reservationService->creerReservation($premiereReservation);

    // 2. La réservation est annulée.
    $premiereReservation->setStatut(
        Reservation::STATUT_ANNULE
    );

    $this->entityManager->flush();

    // 3. Un nouveau passager demande les deux places.
    $nouveauPassager = (new Utilisateur())
        ->setEmail('nouveau-'.bin2hex(random_bytes(6)).'@example.com')
        ->setNom('Test')
        ->setPrenom('Nouveau')
        ->setTelephone('0677777777')
        ->setPassword('mot-de-passe-test')
        ->setRoles(['ROLE_USER']);

    $this->entityManager->persist($nouveauPassager);
    $this->entityManager->flush();

    $deuxiemeReservation = $this->creerReservation(
        $nouveauPassager,
        $etapes[0],
        $etapes[1],
        2
    );

    // 4. La réservation doit être acceptée.
    $this->reservationService->creerReservation($deuxiemeReservation);

    self::assertSame(
        Reservation::STATUT_ANNULE,
        $premiereReservation->getStatut()
    );

    self::assertNotNull($deuxiemeReservation->getId());

    self::assertSame(
        Reservation::STATUT_EN_ATTENTE,
        $deuxiemeReservation->getStatut()
    );
}
    public function testReservationsSurPortionsQuiSeChevauchentRespectentLaCapacite(): void
    {
        [$trajet, $etapes, $passager] = $this->creerContexte(2);

        // Première réservation : portions 1 et 2.
        $reservation1 = $this->creerReservation(
            $passager,
            $etapes[0],
            $etapes[1],
            1
        );

        $this->reservationService->creerReservation($reservation1);

        // Deuxième réservation : portions 2 et 3.
        $reservation2 = $this->creerReservation(
            $passager,
            $etapes[1],
            $etapes[2],
            1
        );

        $this->reservationService->creerReservation($reservation2);

        // Les deux réservations utilisent déjà les deux places
        // disponibles sur la portion 2.
        $reservation3 = $this->creerReservation(
            $passager,
            $etapes[0],
            $etapes[2],
            1
        );

        $this->expectException(\DomainException::class);

        $this->reservationService->creerReservation($reservation3);
    }
    public function testReservationsSurPortionsNonChevauchantesSontAcceptees(): void
    {
        [$trajet, $etapes, $passager] = $this->creerContexte(1);

        // Première réservation : portion 1.
        $reservation1 = $this->creerReservation(
            $passager,
            $etapes[0],
            $etapes[1],
            1
        );

        $this->reservationService->creerReservation($reservation1);

        // Deuxième réservation : portion 3.
        // On ajoute une quatrième étape pour disposer d'une portion distincte.
        $etape4 = (new EtapeTrajet())
            ->setVilleDepart('Casablanca')
            ->setVilleArrivee('Rabat')
            ->setOrdre(4)
            ->setHeureDepart((new \DateTimeImmutable('+2 days'))->setTime(14, 0))
            ->setHeureArrivee((new \DateTimeImmutable('+2 days'))->setTime(16, 0))
            ->setPrixParPlace('80.00');

        $trajet->addEtape($etape4);
        $this->entityManager->persist($etape4);
        $this->entityManager->flush();

        $reservation2 = $this->creerReservation(
            $passager,
            $etapes[2],
            $etape4,
            1
        );

        $this->reservationService->creerReservation($reservation2);

        self::assertNotNull($reservation1->getId());
        self::assertNotNull($reservation2->getId());
    }

public function testReservationSurTrajetAnnuleeEstRefusee(): void
{
    [$trajet, $etapes, $passager] = $this->creerContexte(2);

    $trajet->setStatut(Trajet::STATUT_ANNULE);

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('Impossible de réserver un trajet annulé.');

    $this->creerReservation(
        $passager,
        $etapes[0],
        $etapes[1],
        1
    );
}

    public function testReservationSurTrajetNonPublieEstRefusee(): void
    {
        [$trajet, $etapes, $passager] = $this->creerContexte(2);

        $trajet->setStatut(Trajet::STATUT_EN_COURS);

        $reservation = $this->creerReservation(
            $passager,
            $etapes[0],
            $etapes[1],
            1
        );

        $this->expectException(\DomainException::class);

        $this->reservationService->creerReservation($reservation);
    }

    public function testReservationAvecZeroPlaceEstRefusee(): void
{
    $reservation = new Reservation();

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage(
        'Le nombre de places doit être supérieur à zéro.'
    );

    $reservation->setNombrePlaces(0);
}

public function testReservationAvecNombreNegatifDePlacesEstRefusee(): void
{
    $reservation = new Reservation();

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage(
        'Le nombre de places doit être supérieur à zéro.'
    );

    $reservation->setNombrePlaces(-1);
}
public function testReservationAvecEtapesDeTrajetsDifferentsEstRefusee(): void
{
    [$trajet1, $etapes1, $passager] = $this->creerContexte(2);
    [$trajet2, $etapes2] = $this->creerContexte(2);

    $reservation = new Reservation();
    $reservation->setPassager($passager);
    $reservation->setEtapeDepart($etapes1[0]);

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage(
        'Les deux étapes doivent appartenir au même trajet.'
    );

    $reservation->setEtapeArrivee($etapes2[1]);
}

public function testReservationAvecOrdreInverseEstRefusee(): void
{
    [$trajet, $etapes, $passager] = $this->creerContexte(2);

    $reservation = new Reservation();
    $reservation->setPassager($passager);
    $reservation->setEtapeDepart($etapes[1]);

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage(
        "L'étape de départ doit précéder l'étape d'arrivée."
    );

    $reservation->setEtapeArrivee($etapes[0]);
}
    public function testCalculPrixTotalPourPlusieursPortionsEtPlaces(): void
{
    [$trajet, $etapes, $passager] = $this->creerContexte(2);

    $reservation = $this->creerReservation(
        $passager,
        $etapes[0],
        $etapes[2],
        2
    );

    $reservation->calculerPrixTotal();

    // (50 + 100 + 120) × 2 = 540 DH
    self::assertSame('540.00', $reservation->getPrixTotal());
}

    private function creerContexte(int $capacite): array
    {
        $identifiant = bin2hex(random_bytes(6));

        $conducteur = (new Utilisateur())
            ->setEmail('conducteur-'.$identifiant.'@example.com')
            ->setNom('Test')
            ->setPrenom('Conducteur')
            ->setTelephone('0612345678')
            ->setPassword('mot-de-passe-test')
            ->setRoles(['ROLE_USER']);

        $passager = (new Utilisateur())
            ->setEmail('passager-'.$identifiant.'@example.com')
            ->setNom('Test')
            ->setPrenom('Passager')
            ->setTelephone('0698765432')
            ->setPassword('mot-de-passe-test')
            ->setRoles(['ROLE_USER']);

        $vehicule = (new Vehicule())
            ->setMarque('Dacia')
            ->setModele('Logan')
            ->setImmatriculation('11111-A-1')
            ->setCouleur('Blanc')
            ->setNombrePlaces($capacite);

        $conducteur->addVehicule($vehicule);

        $trajet = (new Trajet())
            ->setDateHeureDepart(
                (new \DateTimeImmutable('+2 days'))->setTime(8, 0)
            )
            ->setStatut(Trajet::STATUT_PUBLIE);

        $conducteur->addTrajetsConduit($trajet);
        $vehicule->addTrajet($trajet);
        $trajet->setNombrePlaces($capacite);

        $date = (new \DateTimeImmutable('+2 days'))->setTime(8, 0);

        $etapes = [];

        $villes = [
            ['Agadir', 'Taroudant', '50.00'],
            ['Taroudant', 'Marrakech', '100.00'],
            ['Marrakech', 'Casablanca', '120.00'],
        ];

        foreach ($villes as $index => $ville) {
            $ordre = $index + 1;

            $etape = (new EtapeTrajet())
                ->setVilleDepart($ville[0])
                ->setVilleArrivee($ville[1])
                ->setOrdre($ordre)
                ->setHeureDepart(
                    $date->modify('+' . (($ordre - 1) * 2) . ' hours')
                )
                ->setHeureArrivee(
                    $date->modify('+' . ($ordre * 2) . ' hours')
                )
                ->setPrixParPlace($ville[2]);

            $trajet->addEtape($etape);

            $etapes[] = $etape;
        }

        $this->entityManager->persist($conducteur);
        $this->entityManager->persist($passager);
        $this->entityManager->persist($vehicule);
        $this->entityManager->persist($trajet);

        foreach ($etapes as $etape) {
            $this->entityManager->persist($etape);
        }

        $this->entityManager->flush();

        return [$trajet, $etapes, $passager];
    }

    private function creerReservation(
        Utilisateur $passager,
        EtapeTrajet $depart,
        EtapeTrajet $arrivee,
        int $nombrePlaces
    ): Reservation {
        return (new Reservation())
            ->setPassager($passager)
            ->setEtapeDepart($depart)
            ->setEtapeArrivee($arrivee)
            ->setNombrePlaces($nombrePlaces);
    }
}