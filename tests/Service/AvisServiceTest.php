<?php

namespace App\Tests\Service;

use App\Entity\Avis;
use App\Entity\EtapeTrajet;
use App\Entity\Reservation;
use App\Entity\Trajet;
use App\Entity\Utilisateur;
use App\Entity\Vehicule;
use App\Service\AvisService;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class AvisServiceTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private AvisService $avisService;

    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel();

        $this->entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $this->avisService = static::getContainer()
            ->get(AvisService::class);

        // Isoler chaque test dans une transaction.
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

    public function testPassagerPeutEvaluerConducteurApresTrajetTermine(): void
    {
        [$trajet, $etapes, $conducteur, $passager] =
            $this->creerContexte();

        $trajet->setStatut(Trajet::STATUT_TERMINE);

        $reservation = $this->creerReservation(
            $passager,
            $etapes[0],
            $etapes[2]
        );

        $reservation->setStatut(Reservation::STATUT_TERMINE);

        $this->entityManager->persist($reservation);
        $this->entityManager->flush();

        $avis = $this->avisService->creerAvis(
            $trajet,
            $passager,
            $conducteur,
            5,
            'Très bon conducteur.'
        );

        self::assertNotNull($avis->getId());
        self::assertSame(5, $avis->getNote());
        self::assertSame('Très bon conducteur.', $avis->getCommentaire());
        self::assertSame($passager->getId(), $avis->getAuteur()->getId());
        self::assertSame($conducteur->getId(), $avis->getDestinataire()->getId());
    }

    public function testAvisSurTrajetNonTermineEstRefuse(): void
    {
        [$trajet, $etapes, $conducteur, $passager] =
            $this->creerContexte();

        $reservation = $this->creerReservation(
            $passager,
            $etapes[0],
            $etapes[2]
        );

        $reservation->setStatut(Reservation::STATUT_TERMINE);

        $this->entityManager->persist($reservation);
        $this->entityManager->flush();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(
            'Vous pouvez laisser un avis uniquement après la réalisation du trajet.'
        );

        $this->avisService->creerAvis(
            $trajet,
            $passager,
            $conducteur,
            5
        );
    }

    public function testNoteHorsIntervalleEstRefusee(): void
    {
        [$trajet, $etapes, $conducteur, $passager] =
            $this->creerContexte();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(
            'La note doit être comprise entre 1 et 5.'
        );

        $this->avisService->creerAvis(
            $trajet,
            $passager,
            $conducteur,
            6
        );
    }

    public function testAutoEvaluationEstRefusee(): void
    {
        [$trajet, $etapes, $conducteur] =
            $this->creerContexte();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(
            'Vous ne pouvez pas vous attribuer un avis.'
        );

        $this->avisService->creerAvis(
            $trajet,
            $conducteur,
            $conducteur,
            5
        );
    }

    public function testAvisEnDoubleEstRefuse(): void
    {
        [$trajet, $etapes, $conducteur, $passager] =
            $this->creerContexte();

        $trajet->setStatut(Trajet::STATUT_TERMINE);

        $reservation = $this->creerReservation(
            $passager,
            $etapes[0],
            $etapes[2]
        );

        $reservation->setStatut(Reservation::STATUT_TERMINE);

        $this->entityManager->persist($reservation);
        $this->entityManager->flush();

        // Premier avis accepté.
        $this->avisService->creerAvis(
            $trajet,
            $passager,
            $conducteur,
            5,
            'Très bon trajet.'
        );

        // Deuxième avis identique refusé.
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(
            'Vous avez déjà laissé un avis pour cette personne sur ce trajet.'
        );

        $this->avisService->creerAvis(
            $trajet,
            $passager,
            $conducteur,
            4,
            'Deuxième avis.'
        );
    }

    public function testAvisParUtilisateurNonParticipantEstRefuse(): void
    {
        [$trajet, $etapes, $conducteur] =
            $this->creerContexte();

        // Créer un utilisateur qui n'a pas participé au trajet.
        $utilisateurExterne = (new Utilisateur())
            ->setEmail('externe-'.bin2hex(random_bytes(6)).'@example.com')
            ->setNom('Test')
            ->setPrenom('Externe')
            ->setTelephone('0677777777')
            ->setPassword('mot-de-passe-test')
            ->setRoles(['ROLE_USER']);

        $this->entityManager->persist($utilisateurExterne);

        $trajet->setStatut(Trajet::STATUT_TERMINE);

        $this->entityManager->flush();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(
            'Seuls le conducteur et les passagers ayant terminé ce trajet peuvent s’évaluer mutuellement.'
        );

        $this->avisService->creerAvis(
            $trajet,
            $utilisateurExterne,
            $conducteur,
            5
        );
    }

    private function creerContexte(): array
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
            ->setNombrePlaces(3);

        $conducteur->addVehicule($vehicule);

        $trajet = (new Trajet())
            ->setDateHeureDepart(
                (new \DateTimeImmutable('+2 days'))->setTime(8, 0)
            )
            ->setStatut(Trajet::STATUT_PUBLIE);

        $conducteur->addTrajetsConduit($trajet);
        $vehicule->addTrajet($trajet);
        $trajet->setNombrePlaces(3);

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

        return [$trajet, $etapes, $conducteur, $passager];
    }

    private function creerReservation(
    Utilisateur $passager,
    EtapeTrajet $depart,
    EtapeTrajet $arrivee
): Reservation {
    $reservation = (new Reservation())
        ->setPassager($passager)
        ->setEtapeDepart($depart)
        ->setEtapeArrivee($arrivee)
        ->setNombrePlaces(1);

    $reservation->calculerPrixTotal();

    return $reservation;
}
}
