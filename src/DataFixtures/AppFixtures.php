<?php

namespace App\DataFixtures;

use App\Entity\Avis;
use App\Entity\EtapeTrajet;
use App\Entity\Paiement;
use App\Entity\Reservation;
use App\Entity\Trajet;
use App\Entity\Utilisateur;
use App\Entity\Vehicule;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // =========================================
        // 1. UTILISATEURS
        // =========================================

        $conducteur1 = $this->creerUtilisateur(
            'youssef@example.com',
            'Youssef',
            'Amrani',
            '0611111111'
        );

        $conducteur2 = $this->creerUtilisateur(
            'salma@example.com',
            'Salma',
            'Bennani',
            '0622222222'
        );

        $passager1 = $this->creerUtilisateur(
            'amine@example.com',
            'Amine',
            'Alaoui',
            '0633333333'
        );

        $passager2 = $this->creerUtilisateur(
            'nour@example.com',
            'Nour',
            'Idrissi',
            '0644444444'
        );

        foreach ([$conducteur1, $conducteur2, $passager1, $passager2] as $utilisateur) {
            $manager->persist($utilisateur);
        }

        // =========================================
        // 2. VEHICULES
        // =========================================

        $vehicule1 = (new Vehicule())
            ->setMarque('Dacia')
            ->setModele('Logan')
            ->setImmatriculation('12345-A-6')
            ->setCouleur('Blanc')
            ->setNombrePlaces(4);

        $conducteur1->addVehicule($vehicule1);

        $vehicule2 = (new Vehicule())
            ->setMarque('Renault')
            ->setModele('Clio')
            ->setImmatriculation('67890-B-6')
            ->setCouleur('Gris')
            ->setNombrePlaces(5);

        $conducteur2->addVehicule($vehicule2);

        $manager->persist($vehicule1);
        $manager->persist($vehicule2);

        // =========================================
        // 3. TRAJET TERMINE
        // =========================================

        $datePasse = (new \DateTimeImmutable('yesterday'))->setTime(8, 0);

        $trajetTermine = (new Trajet())
            ->setDateHeureDepart($datePasse)
            ->setStatut(Trajet::STATUT_TERMINE);

        $conducteur1->addTrajetsConduit($trajetTermine);
        $vehicule1->addTrajet($trajetTermine);
        $trajetTermine->setNombrePlaces(3);

        $manager->persist($trajetTermine);

        $etape1 = $this->creerEtape(
            $trajetTermine,
            'Agadir',
            'Taroudant',
            1,
            $datePasse,
            '08:00',
            '09:00',
            '50.00'
        );

        $etape2 = $this->creerEtape(
            $trajetTermine,
            'Taroudant',
            'Marrakech',
            2,
            $datePasse,
            '09:00',
            '12:00',
            '100.00'
        );

        $manager->persist($etape1);
        $manager->persist($etape2);

        // =========================================
        // 4. TRAJET A VENIR
        // =========================================

        $dateFuture = (new \DateTimeImmutable('+2 days'))->setTime(8, 0);

        $trajetFutur = (new Trajet())
            ->setDateHeureDepart($dateFuture)
            ->setStatut(Trajet::STATUT_PUBLIE);

        $conducteur2->addTrajetsConduit($trajetFutur);
        $vehicule2->addTrajet($trajetFutur);
        $trajetFutur->setNombrePlaces(4);

        $manager->persist($trajetFutur);

        $etape3 = $this->creerEtape(
            $trajetFutur,
            'Agadir',
            'Essaouira',
            1,
            $dateFuture,
            '08:00',
            '10:00',
            '70.00'
        );

        $etape4 = $this->creerEtape(
            $trajetFutur,
            'Essaouira',
            'Safi',
            2,
            $dateFuture,
            '10:00',
            '12:00',
            '90.00'
        );

        $etape5 = $this->creerEtape(
            $trajetFutur,
            'Safi',
            'Casablanca',
            3,
            $dateFuture,
            '12:00',
            '14:00',
            '110.00'
        );

        $manager->persist($etape3);
        $manager->persist($etape4);
        $manager->persist($etape5);

        // =========================================
        // 5. RESERVATION TERMINEE
        // =========================================

        $reservationTerminee = (new Reservation())
            ->setPassager($passager1)
            ->setEtapeDepart($etape1)
            ->setEtapeArrivee($etape2)
            ->setNombrePlaces(1)
            ->setStatut(Reservation::STATUT_TERMINE);

        $reservationTerminee->calculerPrixTotal();

        $passager1->addReservation($reservationTerminee);

        $manager->persist($reservationTerminee);

        // =========================================
        // 6. RESERVATIONS DU TRAJET FUTUR
        // =========================================

        // Passager 1 : Agadir -> Safi
        $reservation1 = (new Reservation())
            ->setPassager($passager1)
            ->setEtapeDepart($etape3)
            ->setEtapeArrivee($etape4)
            ->setNombrePlaces(1)
            ->setStatut(Reservation::STATUT_CONFIRME);

        $reservation1->calculerPrixTotal();

        $passager1->addReservation($reservation1);

        $manager->persist($reservation1);

        // Passager 2 : Essaouira -> Casablanca
        $reservation2 = (new Reservation())
            ->setPassager($passager2)
            ->setEtapeDepart($etape4)
            ->setEtapeArrivee($etape5)
            ->setNombrePlaces(1)
            ->setStatut(Reservation::STATUT_EN_ATTENTE);

        $reservation2->calculerPrixTotal();

        $passager2->addReservation($reservation2);

        $manager->persist($reservation2);

        // =========================================
        // 7. PAIEMENTS
        // =========================================

        $paiementTermine = (new Paiement())
            ->setMontant($reservationTerminee->getPrixTotal())
            ->setModePaiement('SIMULATION')
            ->setStatut(Paiement::STATUT_REUSSI)
            ->setDatePaiement(new \DateTimeImmutable());

        $reservationTerminee->setPaiement($paiementTermine);

        $manager->persist($paiementTermine);

        $paiement1 = (new Paiement())
            ->setMontant($reservation1->getPrixTotal())
            ->setModePaiement('SIMULATION')
            ->setStatut(Paiement::STATUT_REUSSI)
            ->setDatePaiement(new \DateTimeImmutable());

        $reservation1->setPaiement($paiement1);

        $manager->persist($paiement1);

        $paiement2 = (new Paiement())
            ->setMontant($reservation2->getPrixTotal())
            ->setModePaiement('SIMULATION')
            ->setStatut(Paiement::STATUT_EN_ATTENTE);

        $reservation2->setPaiement($paiement2);

        $manager->persist($paiement2);

        // =========================================
        // 8. AVIS
        // =========================================

        $avis = (new Avis())
            ->setNote(5)
            ->setCommentaire('Très bon trajet, conducteur ponctuel et agréable.')
            ->setAuteur($passager1)
            ->setDestinataire($conducteur1)
            ->setTrajet($trajetTermine);

        $manager->persist($avis);

        // =========================================
        // 9. ENREGISTREMENT
        // =========================================

        $manager->flush();
    }

    private function creerUtilisateur(
        string $email,
        string $prenom,
        string $nom,
        string $telephone
    ): Utilisateur {
        $utilisateur = (new Utilisateur())
            ->setEmail($email)
            ->setPrenom($prenom)
            ->setNom($nom)
            ->setTelephone($telephone)
            ->setRoles(['ROLE_USER']);

        $motDePasseHache = $this->passwordHasher->hashPassword(
            $utilisateur,
            'Password123!'
        );

        $utilisateur->setPassword($motDePasseHache);

        return $utilisateur;
    }

    private function creerEtape(
        Trajet $trajet,
        string $villeDepart,
        string $villeArrivee,
        int $ordre,
        \DateTimeImmutable $date,
        string $heureDepart,
        string $heureArrivee,
        string $prix
    ): EtapeTrajet {
        $etape = (new EtapeTrajet())
            ->setVilleDepart($villeDepart)
            ->setVilleArrivee($villeArrivee)
            ->setOrdre($ordre)
            ->setHeureDepart($date->setTime(
                (int) substr($heureDepart, 0, 2),
                (int) substr($heureDepart, 3, 2)
            ))
            ->setHeureArrivee($date->setTime(
                (int) substr($heureArrivee, 0, 2),
                (int) substr($heureArrivee, 3, 2)
            ))
            ->setPrixParPlace($prix);

        $trajet->addEtape($etape);

        return $etape;
    }
}