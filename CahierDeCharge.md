# Cahier des charges : Ecole FlightPHP (Institution)

Document rédigé à partir de `README.md`, `Flightphp-Avancement-20261208.md`, `.windsurfrules`, du schéma SQL, des routes et de l'historique Git (dépôt `AINA1515/Institution`).

## 1. Présentation

| Champ | Valeur |
|---|---|
| Nom du projet | Institution / Ecole FlightPHP |
| Contexte choisi | Autre : gestion scolaire, avec vente de livres en réservation au niveau 2 |
| Binôme | aina (membre 1), AndriantsehenoAnja (membre 2) |
| Dépôt | https://github.com/AINA1515/Institution (branches `main` et `dev`) |
| Niveau visé | Niveau 2 (le niveau 1 doit être validé d'abord) |
| Rendu | Dépôt Git propre + fiche `Flightphp-Avancement-20261208.md` remplie + démonstration |

Application web de gestion d'un établissement scolaire : élèves, professeurs, classes, matières, notes et emplois du temps, avec authentification et gestion des rôles.

## 2. Contraintes techniques

- Framework : Flight PHP 3, PHP 7.4 minimum (PHP 8 recommandé).
- Base : SQLite (`db/ecole.db`), migrations et seeds avec Phinx.
- Dépendances : Composer. Extensions PHP : `pdo_sqlite`, `sqlite3`, `json`, `mbstring`, `openssl`.
- Authentification : session pour le web, JWT pour l'API (`/api/...`).
- Courrier : transport `log` en développement (`app/log/mail.log`).
- Organisation du code : par couche puis par domaine (`Controllers/Auth`, `Models/School`, `Services/Auth`, ...). Ne pas recréer `app/Auth`, `app/School`, `app/Core`.
- Une seule table `personne` pour l'identité, le scolaire et l'authentification. Rôles via `role` et `role_personne` (admin, prof, eleve).
- Une migration Phinx par table. Pas de `.env`. `app/config/config.php` est local et non versionné.
- Sécurité : requêtes PDO préparées, mots de passe hachés, CSRF vérifié avec `hash_equals()`, sortie échappée, messages d'erreur génériques à la connexion, protection des routes par rôle.

## 3. Acteurs et droits

| Rôle | Droits |
|---|---|
| Visiteur | Inscription, connexion, vérification d'e-mail, mot de passe oublié |
| Élève | Consulte son profil, ses notes, son emploi du temps, ses classes et matières. Modifie son propre profil |
| Professeur | Consulte ses classes, élèves et matières. Saisit et modifie les notes de ses matières. Consulte son emploi du temps |
| Administrateur | Tous les droits : utilisateurs, élèves, classes, matières, notes, emplois du temps, suppression définitive |

## 4. Fonctionnalités : niveau 1 (socle)

| Réf | Fonction | État constaté dans le code |
|---|---|---|
| N1-1 | Inscription, connexion, déconnexion, mot de passe haché | Fait |
| N1-2 | Vérification d'e-mail, mot de passe oublié et réinitialisation | Fait |
| N1-3 | Verrouillage après échecs de connexion, jetons révoqués | Fait (`auth_attempts`, `revoked_tokens`) |
| N1-4 | Rôles et protection des routes | Fait (`AuthorizationService`) |
| N1-5 | CRUD utilisateurs (admin) avec confirmation de suppression | Fait |
| N1-6 | CRUD élèves | Fait |
| N1-7 | CRUD classes, détail d'une classe | Fait |
| N1-8 | CRUD matières, détail d'une matière | Fait |
| N1-9 | CRUD notes (0 à 20, types Devoir, Examen, Controle, Projet) | Fait |
| N1-10 | CRUD emploi du temps (sans chevauchement classe ou professeur) | Fait |
| N1-11 | Tableau de bord par rôle, profil et modification du profil | Fait (version de base) |
| N1-12 | API JSON : login, me, logout, users, students, profils | Fait |
| N1-13 | Pagination des listes, page 404 | Fait |
| N1-14 | Base recréable depuis migrations et seeds, README de lancement | Partiel (voir section 7) |

## 5. Fonctionnalités : niveau 2 (vente de livres avec réservation)

Le niveau 2 porte sur la vente de livres, **en réservation seulement** : le client réserve en ligne, l'achat et le paiement se font en physique, au retrait. Il n'y a ni panier de paiement, ni paiement en ligne, ni livraison.

Correspondance avec les notions de la fiche d'avancement :

| Notion de la fiche | Équivalent retenu |
|---|---|
| Client | Utilisateur connecté (élève, professeur) |
| Catégorie | Catégorie de livre (roman, manuel, jeunesse, ...) |
| Produit (prix, stock) | Livre (titre, auteur, ISBN, prix, stock) |
| Commande | Réservation |
| Ligne de commande (`unit_price`) | Ligne de réservation (livre, quantité, `prix_unitaire` copié) |
| Statuts draft, validated, delivered, cancelled | brouillon, confirmée, retirée (achat fait en magasin), annulée |
| Gestionnaire / administrateur | Administrateur (gère le catalogue et marque les retraits) |

Règles de gestion :
- Une réservation confirmée réduit le stock ; une annulation ou une expiration le remet.
- Une réservation a une date limite de retrait.
- Le prix du livre est copié dans la ligne au moment de la réservation, le total est recalculé à chaque modification des lignes.
- Le montant "encaissé" ne compte que les réservations retirées (paiement fait en magasin).
- Un utilisateur ne voit et ne modifie que ses propres réservations ; l'administrateur voit tout.

### Étape 17 : livres et catégories
- Tables `categorie_livre` et `livre` avec clés étrangères et contraintes (prix et stock positifs, ISBN unique).
- Liste avec catégorie, détail, création et modification. Lecture pour l'utilisateur, écriture pour l'administrateur.

### Étape 18 : réservations et lignes
- Tables `reservation` et `reservation_ligne`.
- Création avec plusieurs livres, prix copié, total recalculé, contrôle du stock, statuts et changements de statut.
- Liste et détail avec client et lignes, droits par propriétaire, annulation, passage à "retirée" par l'administrateur.

### Étape 19 : tri, recherche, filtres
- Tri côté serveur, recherche par titre, auteur ou ISBN avec délai de déclenchement.
- Filtres (catégorie, stock, statut, date), paramètres conservés dans l'adresse, message si aucun résultat.

### Étape 20 : formulaires complets
- Erreur près du champ, saisie conservée, protection contre le double envoi, validation serveur au moins aussi stricte que côté client.

### Étape 21 : suppression logique et définitive
- `deleted_at` sur `livre` et `reservation`, listes qui ignorent les lignes supprimées.
- Suppression définitive réservée à l'administrateur. Un livre présent dans des réservations ne peut pas être supprimé définitivement. Aujourd'hui les clés étrangères du schéma école sont en `ON DELETE CASCADE` : la règle choisie pour les livres est à documenter.

### Étape 22 : tableau de bord
- Réservations du jour, en attente de retrait, montant réservé, montant encaissé, livres en rupture ou à stock faible.
- Choix de la période, courbe d'évolution, totaux identiques à ceux des listes, requête SQL principale dans la fiche.

### Étape 23 : profil et paramètres
- Modification du nom et de l'e-mail, changement de mot de passe avec l'ancien, aucun champ rôle accepté, test à documenter.

### Étape 24 : navigation et retours
- Fil d'Ariane, retour arrière et rafraîchissement sans perte de contexte, messages de succès et d'erreur, indicateur de chargement, listes vides avec consigne, aucune trace technique.

### Étape 25 : design
- Charte d'une page, composants cohérents, contraste vérifié, affichage téléphone, parcours "réserver un livre" testé par une personne extérieure.

### Étape 26 : jalon final
- Dépôt propre, README, `schema.sql` et `seed.sql` à jour, maquettes, charte et note de recherche.
- Démonstration : inscription et connexion, création d'un client avec erreur volontaire corrigée, réservation de deux livres, filtre et tri des réservations, action interdite refusée, suppression avec confirmation, tableau de bord cohérent, changement de mot de passe.

## 6. Exigences non fonctionnelles

- Sécurité : voir section 2. Un test doit prouver qu'un utilisateur ne peut pas lire ou modifier les données d'un autre.
- Performance : tri, recherche et filtres côté serveur, test avec un grand nombre de lignes (nombre et temps à noter dans la fiche).
- Accessibilité : contraste suffisant, informations jamais portées par la couleur seule.
- Maintenabilité : structure par couche respectée, contrôleurs fins, logique métier dans les services.
- Usage de l'IA : autorisé, mais chaque usage est déclaré dans la fiche et chaque code généré est compris, testé et expliqué par les deux membres.

## 7. Constat sur l'existant (écarts avec le cahier des charges)

| Écart | Détail | Gravité |
|---|---|---|
| Fiche d'avancement vide | Tous les champs `…` et cases non cochées, identité du binôme non remplie | Haute |
| `db/ecole.db` versionné | Contredit `.windsurfrules`, risque de conflits binaires entre les deux membres | Haute |
| `app/config/config.php` versionné | Doit rester local (le commit `c640041` l'a ajouté, 2331 lignes) | Haute |
| Zips versionnés | `Personne1-Auth.zip` et `Personne2-School-Test.zip` sont des copies du code, à retirer | Moyenne |
| `seed.sql` absent | La fiche demande `schema.sql` + `seed.sql`, le projet utilise des seeds Phinx | Moyenne |
| Suppression logique absente | Aucun `deleted_at` dans le schéma | Moyenne (étape 5) |
| Route `/hello-world/@name` | Reste de démonstration à supprimer | Basse |
| `main` en retard | `main` s'arrête à `427466c`, `dev` contient tout le reste | Moyenne |
| README | À compléter avec comptes de démonstration et rôles | Moyenne |

## 8. Livrables

- Code source sur Git (branche `main` à jour au rendu).
- `README.md` (installation, lancement, comptes de démonstration).
- `db/schema.sql`, `db/seed.sql`, migrations et seeds Phinx.
- `Flightphp-Avancement-20261208.md` rempli.
- Maquettes, charte graphique et note de recherche.
- Démonstration du scénario final.

## 9. Comptes de démonstration (seeds actuels)

| E-mail | Rôle |
|---|---|
| admin@ecole.mg, jean.rakoto@ecole.mg, marie.rabe@ecole.mg | admin |
| paul.randria@ecole.mg, hanta.rasoa@ecole.mg, tojo.andry@ecole.mg | prof |
| etudiant@ecole.mg, aina.r@mail.mg, mamy.r@mail.mg, lalaina.r@mail.mg | eleve |
| nonverifie@ecole.mg | eleve (e-mail non vérifié, pour tester le blocage) |

Le mot de passe de démonstration est défini dans `db/seeds/PersonneSeeder.php`.