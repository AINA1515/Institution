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
- [ ] Comptes de démonstration et rôles dans le README
- [ ] Remplir la fiche `Flightphp-Avancement-20261208.md`
- [ ] Sortir `app/config/config.php`, `db/ecole.db` et les zips du suivi Git, les ajouter au `.gitignore`
- [ ] Tests manuels des droits (élève, prof, admin) sur chaque route

## Étape 17 : Niveau 2, catégories et produits (filières et cours)

- [ ] Migrations `filiere` et `cours`
- [ ] Liste avec catégorie, détail
- [ ] Création et modification
- [ ] Droits : lecture pour l'utilisateur, écriture pour l'admin

## Étape 18 : Niveau 2, commandes et lignes (inscriptions)

- [ ] Migrations `inscription` et `inscription_ligne`
- [ ] Création avec plusieurs lignes, frais copié, total recalculé
- [ ] Statuts et changements de statut
- [ ] Liste et détail
- [ ] Un utilisateur ne modifie que ses propres inscriptions
- [ ] Annulation par l'admin

## Étape 19 : Niveau 2, tri, recherche et filtres

- [ ] Tri par colonne côté serveur
- [ ] Recherche avec délai de déclenchement
- [ ] Filtres (statut, date, catégorie)
- [ ] Paramètres conservés dans l'adresse
- [ ] Message "aucun résultat"

## Étape 20 : Niveau 2, formulaires complets

- [ ] Erreur près du champ, saisie conservée
- [ ] Protection contre le double envoi
- [ ] Validation serveur au moins aussi stricte que côté client

## Étape 21 : Niveau 2, suppression logique et définitive

- [ ] `deleted_at` sur les entités concernées
- [ ] Les listes et recherches ignorent les lignes supprimées
- [ ] Suppression définitive réservée à l'admin
- [ ] Règle sur les données liées documentée (aujourd'hui `ON DELETE CASCADE`)

## Étape 22 : Niveau 2, tableau de bord

- [ ] Inscriptions du jour, chiffre d'affaires, inscriptions en attente
- [ ] Choix de la période
- [ ] Graphique d'évolution
- [ ] Totaux identiques à ceux des listes

## Étape 23 : Niveau 2, profil et paramètres

- [ ] Modification du nom et de l'e-mail
- [ ] Changement de mot de passe avec l'ancien
- [ ] Refus de tout champ `role` dans le profil, avec test

## Étape 24 : Niveau 2, navigation et retours

- [ ] Fil d'Ariane
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Messages de succès et d'erreur, indicateur de chargement
- [ ] Listes vides avec consigne, aucune trace technique

## Étape 25 : Niveau 2, design

- [ ] Charte d'une page
- [ ] Composants cohérents
- [ ] Contraste vérifié, affichage téléphone
- [ ] Test auprès d'une personne extérieure

## Étape 26 : Jalon final

- [ ] README, `schema.sql`, `seed.sql` à jour
- [ ] Maquettes, charte et note de recherche dans le dépôt
- [ ] Scénario de démonstration sans erreur
- [ ] Historique Git lisible
- [ ] Merge de `dev` dans `main`