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
- [ ] Stock réduit à la confirmation de la réservation, remis en stock à l'annulation ou à l'expiration
- [ ] Statuts : brouillon, confirmée, retirée, annulée, avec les changements autorisés
- [ ] Aucun paiement en ligne : message "paiement et retrait en magasin" sur la confirmation
- [ ] Liste et détail d'une réservation avec le client et les lignes
- [ ] Un utilisateur ne modifie et n'annule que ses propres réservations, tant qu'elles ne sont pas retirées
- [ ] L'admin marque une réservation comme "retirée" quand l'achat est fait en physique
- [ ] Annulation d'une réservation par l'admin
- [ ] Test des droits : un utilisateur ouvre la réservation d'un autre (noter le résultat)

## Étape 19 : Niveau 2, tri, recherche et filtres

- [ ] Tri par colonne côté serveur (titre, auteur, prix, date)
- [ ] Recherche par titre, auteur ou ISBN avec délai de déclenchement
- [ ] Filtres livres : catégorie, disponibilité en stock
- [ ] Filtres réservations : statut, date
- [ ] Paramètres de tri, recherche et filtre conservés dans l'adresse, compatibles avec la pagination
- [ ] Message "aucun résultat"
- [ ] Test avec un grand nombre de livres, noter le nombre et le temps

## Étape 20 : Niveau 2, formulaires complets

- [ ] Erreur affichée près du champ, saisie conservée
- [ ] Protection contre le double envoi (réservation envoyée deux fois)
- [ ] Validation serveur au moins aussi stricte que côté client (prix, stock, quantité, ISBN)
- [ ] Tableau des règles de validation rempli dans la fiche

## Étape 21 : Niveau 2, suppression logique et définitive

- [ ] `deleted_at` sur `livre` et `reservation` (une migration par table)
- [ ] La suppression normale remplit `deleted_at`
- [ ] Les listes et recherches ignorent les lignes supprimées
- [ ] Suppression définitive réservée à l'admin
- [ ] Règle sur les données liées : un livre déjà présent dans des réservations ne peut pas être supprimé définitivement (blocage), à documenter avec justification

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

- [ ] Modification du nom et de l'e-mail (nouvelle vérification de l'e-mail)
- [ ] Changement de mot de passe avec saisie de l'ancien
- [ ] Refus de tout champ `role` dans une requête de profil
- [ ] Test : tenter de modifier son rôle depuis le profil, noter le résultat

## Étape 24 : Niveau 2, navigation et retours

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Messages de succès et d'erreur après chaque action
- [ ] Indicateur de chargement ou retour visuel après une action
- [ ] Liste vide avec consigne (catalogue vide, aucune réservation)
- [ ] Aucune trace technique affichée
- [ ] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

## Étape 25 : Niveau 2, design

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (3 niveaux de boutons maximum)
- [ ] Contraste vérifié avec un outil, noter la valeur
- [ ] Affichage correct sur téléphone
- [ ] Parcours "réserver un livre" testé auprès d'une personne extérieure au binôme, remarques notées

## Étape 26 : Jalon final

- [ ] README, `schema.sql`, `seed.sql` à jour (comptes de démonstration inclus)
- [ ] Maquettes, charte et note de recherche dans le dépôt
- [ ] Scénario de démonstration sans erreur : s'inscrire et se connecter, créer un client avec une erreur volontaire puis la corriger, réserver deux livres, filtrer et trier les réservations, tenter une action interdite, supprimer avec confirmation, consulter le tableau de bord, changer son mot de passe
- [ ] Historique Git lisible
- [ ] Merge de `dev` dans `main`
