# Journal des décisions métier

Ce document consigne les décisions retenues pour lever les ambiguïtés du sujet. Les dates indiquées correspondent à la période de réalisation du projet en décembre 2026. Les règles décrivent la conception retenue ; vérifier leur correspondance exacte avec le code avant toute évolution.

## 30 nouvembre 2026 — Une place libérée à une étape intermédiaire

**Décision :** une place libérée peut être proposée à un autre passager pour une portion compatible du trajet.

**Justification :** la disponibilité doit être calculée par segment et non uniquement à l'échelle de tout le trajet. Un passager qui descend à une étape intermédiaire libère sa place pour les segments suivants, sans libérer cette place pour les segments déjà parcourus.

**Conséquence :** le contrôle de capacité doit prendre en compte le chevauchement des portions réservées. Il faut éviter qu'une réservation sur une portion soit bloquée par une réservation qui ne couvre pas les mêmes segments.

## 1 décembre 2026 — Calcul du prix d'une portion

**Décision :** le prix d'une réservation partielle doit être proportionnel à la distance correspondant à la portion réservée par rapport à la distance totale du trajet.

**Justification :** cette méthode est plus équitable qu'un prix identique quelle que soit la distance parcourue.

**Limite actuelle :** l'intégration de Nominatim et OSRM, prévue pour obtenir la distance routière réelle, n'a pas été réalisée. Le calcul fondé sur les distances routières réelles reste donc une évolution à finaliser et à valider avec le calcul effectivement présent dans le code.

## 1 décembre 2026 — Modification d'un horaire ou suppression d'une étape après réservation

**Décision :** une modification qui change le parcours ou les horaires ne doit pas être appliquée silencieusement lorsqu'il existe des réservations actives.

**Justification :** les passagers ont réservé sur la base d'un départ, d'une arrivée et d'horaires annoncés. Une modification non contrôlée pourrait rendre leur réservation incorrecte.

**Règle proposée :** bloquer la modification ou la suppression des étapes concernées tant que des réservations actives existent. Si une modification exceptionnelle est nécessaire, elle doit être traitée explicitement avec les passagers concernés et leurs réservations.

## 1 décembre 2026 — Réservation de plusieurs places

**Décision :** un passager peut demander plusieurs places dans une même réservation, dans la limite des places disponibles sur chaque segment concerné.

**Justification :** cette possibilité permet de réserver pour plusieurs personnes sans créer artificiellement plusieurs comptes passagers.

**Conséquence :** le nombre de places demandé doit être pris en compte dans le calcul de capacité et dans le prix total.

## 1 décembre 2026 — Qui note qui, et quand ?

**Décision :** après un trajet terminé, le passager peut noter le conducteur et le conducteur peut noter un passager ayant effectivement participé au trajet.

**Justification :** l'évaluation réciproque favorise la confiance entre les membres de la plateforme.

**Contrôles :** le trajet doit être terminé ; l'auteur et le destinataire doivent être des participants concernés ; l'utilisateur ne peut pas se noter lui-même ; un même auteur ne peut pas déposer plusieurs avis pour le même destinataire et le même trajet.

## Décisions techniques complémentaires

- **Compte utilisateur unique :** une personne peut être conducteur et passager avec le même compte.
- **Paiement :** paiement simulé uniquement, sans prestataire bancaire.
- **Annulation :** les règles du conducteur et du passager sont distinctes. L'annulation d'un trajet par son conducteur traite également les réservations concernées et les paiements simulés associés.
- **Historique :** les trajets terminés et annulés sont séparés des trajets encore actifs dans l'espace conducteur.