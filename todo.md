# TODO : construction pas à pas du projet Ecole FlightPHP

Structure Flight (Composer, bootstrap, config, Phinx, `public/index.php`) : déjà installée, non listée.
Légende : `[x]` fait (constaté dans le code et l'historique Git), `[ ]` reste à faire.

## Étape 1 : Base de données

- [x] Migration `personne` (identité, infos scolaires, champs d'authentification)
- [x] Migration `role`
- [x] Migration `role_personne`
- [x] Migration `matiere`
- [x] Migration `classe`
- [x] Migration `personne_classe`
- [x] Migration `personne_matiere`
- [x] Migration `classe_matiere`
- [x] Migration `emploidutemps` (contraintes anti-chevauchement classe et professeur)
- [x] Migration `note` (valeur entre 0 et 20, types Devoir, Examen, Controle, Projet)
- [x] Migration `email_verification_tokens`
- [x] Migration `password_reset_tokens`
- [x] Migration `auth_attempts`
- [x] Migration `revoked_tokens`
- [x] Seeds : personnes, classes, matières, liaisons, emplois du temps, notes
- [x] `db/schema.sql`
- [x] Base `db/ecole.db` reconstructible (rollback, migrate, seed:run)
- [ ] `db/seed.sql` (demandé par la fiche, les seeds actuels sont en PHP Phinx)

## Étape 2 : Modèles

- [x] `PersonneModel` (personnes, authentification)
- [x] `RoleModel` (catalogue des rôles et affectations)
- [x] `AuthTokenModel`, `AuthAttemptModel`, `RevokedTokenModel`
- [x] `ClasseModel`
- [x] `MatiereModel`
- [x] `NoteModel`
- [x] `EmploiDuTempsModel`

## Étape 3 : Outils transverses

- [x] `Session`, `Csrf`, `Flash`, `Token`, `Validator`, `View`
- [x] `SecurityHeadersMiddleware`

## Étape 4 : Services d'authentification

- [x] `JwtService`
- [x] `MailService` (transport log vers `app/log/mail.log`)
- [x] `AuthService` (inscription, connexion, verrouillage, vérification d'e-mail, réinitialisation)
- [x] `AuthorizationService` (rôles admin, prof, eleve)
- [x] `ApiAuthGuard`

## Étape 5 : Authentification web

- [x] `AuthController`
- [x] Vues : connexion, inscription, mot de passe oublié, réinitialisation, vérification d'e-mail, partials
- [x] Routes : inscription, connexion, déconnexion, mot de passe oublié, réinitialisation, vérification et renvoi
- [x] Protection des routes par rôle

## Étape 6 : API d'authentification

- [x] `ApiAuthController`
- [x] Routes `/api/auth/login`, `/api/auth/me`, `/api/auth/logout`

## Étape 7 : Tableau de bord et profil

- [x] `Controller` de base du domaine School
- [x] Tableau de bord par rôle
- [x] Consultation du profil
- [x] Modification du profil

## Étape 8 : Gestion des utilisateurs (admin)

- [x] Liste des utilisateurs
- [x] Création et modification (formulaire)
- [x] Suppression avec confirmation
- [x] Suppression en cascade des données liées

## Étape 9 : Gestion des élèves

- [x] Liste des élèves
- [x] Création et modification
- [x] Suppression

## Étape 10 : Gestion des classes

- [x] Liste et détail d'une classe
- [x] Création et modification
- [x] Suppression

## Étape 11 : Gestion des matières

- [x] Liste et détail d'une matière
- [x] Création et modification
- [x] Suppression

## Étape 12 : Emploi du temps

- [x] Affichage du planning (tableau par jour)
- [x] Création et modification d'un créneau
- [x] Suppression
- [x] Correction de l'affichage de la page

## Étape 13 : Notes

- [x] Liste des notes selon le rôle (admin : toutes, prof : ses matières, élève : les siennes)
- [x] Saisie et modification
- [x] Suppression

## Étape 14 : API école

- [x] `ApiSchoolController`
- [x] Routes `/api/users`, `/api/students`, `/api/profils/@id`

## Étape 15 : Finitions de l'interface

- [x] Pagination des listes
- [x] Page 404
- [x] Page d'erreur
- [ ] Supprimer la route de démonstration `/hello-world/@name` et `app/Views/hello.php`

## Étape 16 : Documentation et dépôt

- [x] README (installation, base, lancement)
- [x] Comptes de démonstration et rôles dans le README
- [ ] Remplir la fiche `Flightphp-Avancement-20261208.md`
- [x] Tests manuels des droits (élève, prof, admin) sur chaque route

## Étape 17 : Niveau 2, livres et catégories

Contexte du niveau 2 : vente de livres avec réservation seulement. Le client réserve en ligne, l'achat et le paiement se font en physique, au retrait.

- [x] Migration `categorie_livre` (nom unique)
- [x] Migration `livre` (titre, auteur, ISBN unique, prix positif ou nul, stock positif ou nul, clé étrangère vers la catégorie)
- [x] Seeds : catégories et livres de démonstration
- [x] Liste des livres avec leur catégorie
- [x] Détail d'un livre (prix, stock disponible)
- [x] Création et modification d'un livre (admin)
- [x] Droits : lecture pour tout utilisateur connecté, écriture pour l'admin
- [x] Justifier les choix de modélisation dans la fiche (clés étrangères, contraintes prix et stock)

## Étape 18 : Niveau 2, réservations et lignes de réservation

- [x] Migration `reservation` (personne, statut, total, date de réservation, date limite de retrait)
- [x] Migration `reservation_ligne` (réservation, livre, quantité, `prix_unitaire`)
- [x] Création d'une réservation avec plusieurs livres et quantités
- [x] Prix du livre copié dans la ligne (`prix_unitaire`)
- [x] Total recalculé à chaque modification des lignes
- [x] Refus si la quantité demandée dépasse le stock
- [x] Stock réduit à la confirmation de la réservation, remis en stock à l'annulation ou à l'expiration
- [x] Statuts : brouillon, confirmée, retirée, annulée, avec les changements autorisés
- [ ] Liste et détail d'une réservation avec le client et les lignes
- [ ] Un utilisateur ne modifie et n'annule que ses propres réservations, tant qu'elles ne sont pas retirées
- [ ] L'admin marque une réservation comme "retirée" quand l'achat est fait en physique
- [x] Annulation d'une réservation par l'admin
- [ ] Test des droits : un utilisateur ouvre la réservation d'un autre (noter le résultat)

## Étape 19 : Niveau 2, tri, recherche et filtres

- [x] Tri par colonne côté serveur (titre, auteur, prix, date)
- [x] Recherche par titre, auteur ou ISBN avec délai de déclenchement
- [x] Filtres livres : catégorie, disponibilité en stock
- [ ] Filtres réservations : statut, date
- [x] Paramètres de tri, recherche et filtre conservés dans l'adresse, compatibles avec la pagination
- [x] Message "aucun résultat"
- [x] Test avec un grand nombre de livres, noter le nombre et le temps

## Étape 20 : Niveau 2, formulaires complets

- [x] Erreur affichée près du champ, saisie conservée
- [x] Protection contre le double envoi (réservation envoyée deux fois)
- [x] Validation serveur au moins aussi stricte que côté client (prix, stock, quantité, ISBN)
- [x] Tableau des règles de validation rempli dans la fiche

## Étape 21 : Niveau 2, suppression logique et définitive

- [x] `deleted_at` sur `livre` et `reservation` (une migration par table)
- [x] La suppression normale remplit `deleted_at`
- [x] Les listes et recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'admin
- [x] Règle sur les données liées : un livre déjà présent dans des réservations ne peut pas être supprimé définitivement (blocage), à documenter avec justification

## Étape 22 : Niveau 2, tableau de bord

- [ ] Réservations du jour
- [ ] Réservations en attente de retrait
- [ ] Montant réservé et montant encaissé en magasin (réservations retirées)
- [ ] Livres en rupture ou à stock faible
- [ ] Choix de la période
- [ ] Graphique d'évolution des réservations (courbe dans le temps), type justifié dans la fiche
- [ ] Totaux identiques à ceux des listes
- [ ] Requête SQL principale collée dans la fiche

## Étape 23 : Niveau 2, profil et paramètres

- [x] Modification du nom et de l'e-mail (nouvelle vérification de l'e-mail)
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Refus de tout champ `role` dans une requête de profil
- [x] Test : tenter de modifier son rôle depuis le profil, noter le résultat

## Étape 24 : Niveau 2, navigation et retours

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Messages de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] Liste vide avec consigne (catalogue vide, aucune réservation)
- [x] Aucune trace technique affichée
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

## Étape 25 : Niveau 2, design

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (3 niveaux de boutons maximum)
- [ ] Contraste vérifié avec un outil, noter la valeur
- [x] Affichage correct sur téléphone
- [x] Parcours "réserver un livre" testé auprès d'une personne extérieure au binôme, remarques notées

## Étape 26 : Niveau 3, partie 2 — Corbeille et restauration

- [ ] Écran de la corbeille avec les éléments supprimés (`deleted_at` rempli)
- [ ] Restauration d'un élément depuis la corbeille
- [ ] Suppression définitive depuis la corbeille réservée à l'administrateur
- [ ] Restauration et suppression définitive enregistrées dans le journal d'audit
- [ ] Règles appliquées aux données liées lors d'une restauration
- [ ] Décision documentée sur le vidage automatique de la corbeille

## Étape 27 : Niveau 3, partie 2 — Alertes du tableau de bord

- [x] Alerte de stock bas pour les livres avec seuil configurable
- [ ] Alerte de commandes en retard
- [ ] Alertes affichées avec un texte et une icône, pas uniquement avec une couleur
- [ ] Lien de chaque alerte vers la liste correspondante déjà filtrée
- [x] Calcul du stock faible réalisé par requête SQL côté base
- [x] Seuil modifiable depuis le tableau de bord administrateur

**Règle actuelle :** un livre est considéré en stock faible lorsque son stock est inférieur ou égal au seuil choisi. Le seuil par défaut est de 5 exemplaires.

**Requête SQL actuelle :**

```sql
SELECT id_produit, titre, auteur, stock
FROM produit
WHERE stock <= :threshold
ORDER BY stock ASC, titre ASC;
```

## Étape 28 : Niveau 3, partie 2 — Préférences utilisateur

- [ ] Table des préférences utilisateur ajoutée au schéma
- [ ] Choix de la langue avec au moins deux langues
- [ ] Activation et désactivation des notifications
- [ ] Préférences enregistrées côté serveur
- [ ] Préférences conservées après déconnexion et reconnexion depuis un autre navigateur
- [ ] Organisation des traductions documentée

## Étape 29 : Niveau 3, partie 2 — Perte de connexion

- [ ] Message clair lorsqu'une requête échoue à cause du réseau
- [ ] Données du formulaire conservées après l'échec
- [ ] Bouton pour réessayer
- [ ] Détection de l'état en ligne ou hors ligne
- [ ] Aucun doublon créé lors d'une nouvelle tentative
- [ ] Test réalisé avec une coupure réseau simulée

## Étape 30 : Niveau 3, partie 2 — Contrôle qualité final

- [ ] Aucun secret dans le dépôt Git
- [ ] Droits vérifiés sur toutes les routes
- [ ] Base SQLite recréée de zéro sans erreur
- [ ] Parcours principaux testés sur téléphone et ordinateur
- [ ] Fonctions non terminées documentées dans le README
- [ ] Tests automatisés ajoutés pour les parcours critiques si possible

## Étape 31 : Niveau 3, partie 2 — Jalon final

- [ ] Dépôt Git propre et historique lisible
- [ ] README à jour
- [ ] `schema.sql` et les seeds à jour
- [ ] Note de recherche complète
- [ ] Réinitialisation de mot de passe testée
- [ ] Vérification d'e-mail testée
- [ ] Historique des changements de statut testé
- [ ] Suppression, corbeille et restauration testées
- [x] Alerte de stock bas présentée depuis le tableau de bord
- [ ] Préférences et changement de langue testés
- [ ] Journal d'audit consulté par un administrateur
- [ ] Perte de connexion simulée pendant l'envoi d'un formulaire
