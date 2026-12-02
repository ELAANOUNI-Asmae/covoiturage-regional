# Installation et lancement

## 1. Prérequis

- Linux, Windows avec WSL2 ou macOS.
- Docker Engine ou Docker Desktop démarré.
- Docker Compose (commande `docker compose`).
- Git pour récupérer le dépôt.

Le projet utilise des conteneurs pour l'application PHP/Symfony et la base MySQL. L'environnement de développement utilisé pendant la réalisation comprend PHP 8.3 et MySQL 8.

## 2. Récupérer le projet

```bash
git clone https://github.com/ELAANOUNI-Asmae/covoiturage-regional.git
cd covoiturage-regional
```

## 3. Préparer les variables d'environnement

Vérifier la présence de `.env`. Si le dépôt contient `.env.example`, copier ce fichier selon les conventions du projet :

```bash
cp .env.example .env.local
```

Adapter les variables de connexion à la base selon le service MySQL défini dans `compose.yaml` ou `docker-compose.yml`. Ne jamais publier les mots de passe ou secrets de `.env.local`.

La base de développement utilisée pendant le projet est `covoiturage`. La base de test est `covoiturage_test`.

## 4. Construire et démarrer les conteneurs

Depuis la racine du projet :

```bash
docker compose up -d --build
```

Vérifier l'état des services :

```bash
docker compose ps
```

Consulter les journaux en cas de problème :

```bash
docker compose logs -f
```

## 5. Préparer la base de données

Appliquer les migrations Doctrine :

```bash
docker compose exec application php bin/console doctrine:migrations:migrate
```

Si le projet contient des fixtures et que le bundle correspondant est installé, les données de démonstration peuvent être chargées avec la commande prévue par le projet. Vérifier les fixtures disponibles avant d'exécuter une commande de chargement, car cette opération peut réinitialiser des données.

## 6. Accéder à l'application

- Accueil : http://localhost:8081/
- Connexion : http://localhost:8081/connexion

Le port publié peut être vérifié dans le fichier Docker Compose.

## 7. Exécuter les tests

```bash
docker compose exec application php bin/phpunit
```

Pour lancer un test précis :

```bash
docker compose exec application php bin/phpunit tests/Service/AvisServiceTest.php
```

La base de test doit être configurée séparément de la base de développement. Ne jamais exécuter les tests sur une base contenant des données à conserver.

## 8. Commandes utiles

Arrêter les conteneurs sans supprimer les données :

```bash
docker compose down
```

Redémarrer les conteneurs :

```bash
docker compose up -d
```

Voir les conteneurs actifs :

```bash
docker compose ps
```

Voir les journaux de l'application :

```bash
docker compose logs -f application
```

## 9. Dépannage

### L'application ne répond pas sur le port 8081

- Vérifier que les conteneurs sont démarrés avec `docker compose ps`.
- Vérifier les journaux avec `docker compose logs -f application`.
- Vérifier le mapping de ports dans le fichier Docker Compose.

### Erreur de connexion MySQL

- Vérifier que le conteneur MySQL est démarré.
- Vérifier le nom d'hôte de la base : dans Docker Compose, il correspond généralement au nom du service MySQL, pas à `localhost`.
- Vérifier le nom de la base, l'utilisateur et le mot de passe dans les variables d'environnement.
- Attendre que MySQL ait terminé son initialisation avant de lancer les migrations.

### Les migrations échouent

- Vérifier la variable `DATABASE_URL`.
- Vérifier que le service MySQL est prêt.
- Lire le message d'erreur complet avant de relancer la migration.

### Les tests échouent à cause de la base de données

- Vérifier que `DATABASE_URL` pointe vers `covoiturage_test`.
- Vérifier que le schéma de test est à jour.
- Ne pas remplacer la base de développement par la base de test.

## 10. Sécurité

- Ne pas versionner `.env.local`, `.env.test.local` ni aucun fichier contenant des secrets.
- Ne pas inclure de vrais mots de passe dans la documentation publique.
- Le paiement est simulé : aucune donnée bancaire réelle ne doit être saisie.