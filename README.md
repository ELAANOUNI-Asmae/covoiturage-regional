# Plateforme de covoiturage régional

## Sujet choisi

**Sujet 3 — Plateforme de covoiturage régional**, dans le cadre du PFE Challenge EMC.

L'application permet de publier des trajets entre des villes marocaines, de rechercher des trajets et de réserver tout ou partie d'un parcours. Elle prend également en charge la gestion des réservations, les annulations, les avis et les profils des utilisateurs.

## État d'avancement et niveaux atteints

Le projet couvre principalement les **niveaux 1, 2 et 3**, avec une mise en place de l'environnement Docker du niveau 5.

| Niveau | État | Réalisation |
|---|---|---|
| 1 — Modéliser | Réalisé dans le périmètre développé | Entités métier, relations, persistance et gestion des principales données. |
| 2 — Règles métier | Réalisé en grande partie | Gestion des réservations par portions, contrôles de capacité, annulations, avis après trajet et tests automatisés. |
| 3 — Produit | Réalisé dans le périmètre développé | Authentification, recherche, réservation, espace conducteur, historique et profils avec avis. |
| 4 — API externe | Non réalisé | Nominatim, OSRM et affichage cartographique restent à intégrer. |
| 5 — Livraison | Partiellement réalisé | Application conteneurisée avec Docker Compose. Le guide d'installation doit être validé sur une machine propre. |

## Fonctionnalités disponibles

- Création de compte et connexion.
- Un même compte peut agir comme conducteur et passager.
- Gestion et consultation des trajets et de leurs étapes.
- Recherche de trajets selon le départ, l'arrivée et la date.
- Réservation de tout ou partie d'un trajet.
- Paiement simulé, sans transaction bancaire réelle.
- Annulation d'une réservation par le passager selon les règles métier.
- Annulation d'un trajet par son conducteur, avec traitement des réservations concernées.
- Dépôt d'avis après un trajet terminé, avec contrôles métier.
- Consultation des profils et des avis reçus.
- Espace conducteur : trajets publiés, réservations/passagers et historique.
- Tests automatisés portant notamment sur les services de réservation et d'avis.

## Ce qui reste à faire

- Intégrer Nominatim pour le géocodage des villes/adresses.
- Intégrer OSRM pour calculer les distances routières et afficher un itinéraire sur une carte.
- Renforcer les tests de concurrence pour démontrer l'absence de surréservation lors de réservations simultanées.
- Vérifier l'ensemble du back-office et des données de démonstration.
- Tester la procédure d'installation sur une machine propre et finaliser, si nécessaire, les documents de livraison.
- Compléter et vérifier les décisions métier avec les choix effectivement retenus dans le code.

## Technologies principales

- PHP 8.3
- Symfony
- Doctrine ORM et migrations
- MySQL 8
- Twig
- Docker et Docker Compose
- PHPUnit

## Lancer le projet

Prérequis : Docker et Docker Compose installés et démarrés.

Depuis la racine du dépôt :

```bash
docker compose up -d --build
```

Puis appliquer les migrations :

```bash
docker compose exec application php bin/console doctrine:migrations:migrate
```

Ouvrir ensuite l'application :

- Application : http://localhost:8081/
- Connexion : http://localhost:8081/connexion

Pour les détails, consulter [`INSTALL.md`](INSTALL.md).

## Tests

Lancer les tests depuis le conteneur applicatif :

```bash
docker compose exec application php bin/phpunit
```

Si l'environnement de test n'est pas encore initialisé, vérifier la configuration de `DATABASE_URL` dans `.env.test` / `.env.test.local` avant de lancer les tests.

## Structure documentaire

- [`docs/MODELE.md`](docs/MODELE.md) : modèle conceptuel et choix de conception.
- [`docs/DECISIONS.md`](docs/DECISIONS.md) : décisions et hypothèses métier.
- [`INSTALL.md`](INSTALL.md) : installation et démarrage.
- `trace-ia/` : prompts génériques utilisés pendant le développement, si ce dossier est présent.

## Dépôt

Dépôt GitHub : https://github.com/ELAANOUNI-Asmae/covoiturage-regional