# Modèle de données — Plateforme de covoiturage régional

## 1. Vue d'ensemble

Le modèle représente les utilisateurs, les véhicules, les trajets, leurs étapes, les réservations, les paiements simulés et les avis. Une personne est représentée par un seul compte `Utilisateur` et peut intervenir comme conducteur ou comme passager selon l'opération.

## 2. Diagramme conceptuel

Le diagramme Mermaid ci-dessous présente les principales entités et leurs associations fonctionnelles. Il s'agit d'une vue conceptuelle : les noms exacts des colonnes et les contraintes physiques sont définis dans les entités Doctrine et les migrations du projet.

Lien diagramme en mermaid : https://mermaid.ai/app/projects/8c245eb2-0628-40e3-bedd-b58c04a8193c/diagrams/b14eb00b-a695-4083-8a6f-eb4f66434da9/share/invite/eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJkb2N1bWVudElEIjoiYjE0ZWIwMGItYTY5NS00MDgzLThhNmYtZWI0ZjY2NDM0ZGE5IiwiYWNjZXNzIjoiVmlldyIsInB1cnBvc2UiOiJzaGFyZS1pbnZpdGUiLCJpYXQiOjE3OTYyMzQwNjAsImV4cCI6MTc5ODgyNjA2MH0.tZq4ePlvdMTrMPg6alsE4U_dgdiYoLoUJrPa7g3CSRg?entryPoint=share-modal

```mermaid
erDiagram
    UTILISATEUR ||--o{ TRAJET : "publie comme conducteur"
    UTILISATEUR ||--o{ RESERVATION : "effectue comme passager"
    UTILISATEUR ||--o{ AVIS : "redige"
    UTILISATEUR ||--o{ AVIS : "recoit"
    VEHICULE ||--o{ TRAJET : "est utilise pour"
    TRAJET ||--|{ ETAPE_TRAJET : "comprend"
    TRAJET ||--o{ RESERVATION : "concerne"
    TRAJET ||--o{ AVIS : "est evalue par"
    RESERVATION ||--o| PAIEMENT : "peut avoir"

    UTILISATEUR {
        int id
        string prenom
        string nom
        string email
        string telephone
    }
    VEHICULE {
        int id
        string marque
        string modele
        string immatriculation
        int nombre_places
    }
    TRAJET {
        int id
        datetime date_heure_depart
        string statut
        decimal prix
    }
    ETAPE_TRAJET {
        int id
        int ordre
        string ville_depart
        string ville_arrivee
        datetime horaire
    }
    RESERVATION {
        int id
        int nombre_places
        string statut
        decimal prix_total
    }
    PAIEMENT {
        int id
        decimal montant
        string statut
        datetime date_paiement
    }
    AVIS {
        int id
        int note
        string commentaire
        datetime date_avis
    }
```

## 3. Rôle des entités

- **Utilisateur** : compte commun aux conducteurs et aux passagers. Il peut publier des trajets, réserver et rédiger ou recevoir des avis.
- **Vehicule** : informations sur le véhicule utilisé pour un trajet.
- **Trajet** : annonce publiée par un conducteur, avec une date, un statut et des informations de prix.
- **EtapeTrajet** : représente les étapes ordonnées du parcours. Elles permettent de rechercher et réserver une portion du trajet.
- **Reservation** : relie un passager à un trajet et décrit la portion réservée, le nombre de places, le statut et le prix total.
- **Paiement** : enregistre le paiement simulé associé à une réservation et son état.
- **Avis** : évaluation laissée par un participant à un autre participant après un trajet terminé.

## 4. Principaux choix de conception

### Un compte pour les deux rôles

Le modèle ne crée pas deux comptes distincts pour conducteur et passager. Un même utilisateur peut publier des trajets et réserver ceux d'autres conducteurs. Cela évite les doublons de comptes et simplifie la gestion des profils.

### Trajets avec étapes ordonnées

Un trajet est composé d'étapes ordonnées. Une réservation porte sur une portion comprise entre une étape de départ et une étape d'arrivée. Cette organisation répond au besoin de passagers qui ne parcourent pas nécessairement l'itinéraire complet.

### Règles métier centralisées

Les traitements importants sont placés dans des services métier, notamment la réservation et la création d'avis. Les contrôles de capacité et les règles de participation ne doivent pas dépendre uniquement de l'interface.

### Paiement simulé

L'entité de paiement sert à suivre l'état d'une opération fictive. Aucune intégration bancaire ni collecte de données de carte bancaire n'est prévue.

### Avis liés à un trajet

Un avis est associé à un trajet, à son auteur et à son destinataire. Le service vérifie notamment que le trajet est terminé, que les personnes ont participé au trajet et qu'un avis identique n'a pas déjà été déposé.

## 5. Intégrité et évolutions

Les statuts des trajets, réservations et paiements encadrent leur cycle de vie. Les règles de réservation doivent maintenir une disponibilité cohérente sur chaque portion du parcours. Les transactions et les mécanismes de verrouillage contribuent à éviter les conflits lors de réservations concurrentes.