# Cahier des charges : Ecole FlightPHP (Institution)

Document rédigé à partir de `README.md`, `Flightphp-Avancement-20261208.md`, `.windsurfrules`, du schéma SQL, des routes et de l'historique Git (dépôt `AINA1515/Institution`).

## 1. Présentation

| Champ | Valeur |
|---|---|
| Nom du projet | Institution / Ecole FlightPHP |
| Contexte choisi | Autre : gestion scolaire (ni gargote ni papeterie) |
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

## 5. Fonctionnalités : niveau 2 (étapes 1 à 10 de la fiche)

La fiche d'avancement est écrite pour un contexte commercial (produits, commandes). Pour le contexte scolaire, la correspondance suivante est proposée. **À faire valider par l'enseignant avant de développer.**

| Notion de la fiche | Équivalent proposé pour l'école |
|---|---|
| Client | Élève |
| Catégorie | Filière ou niveau (6e, 5e, Licence 1, ...) |
| Produit (prix, stock) | Matière ou cours (frais, nombre de places) |
| Commande | Inscription d'un élève pour une année scolaire |
| Ligne de commande (`unit_price`) | Matière choisie dans l'inscription, avec le frais copié au moment de l'inscription |
| Statuts draft, validated, delivered, cancelled | brouillon, validée, terminée, annulée |
| Utilisateur / gestionnaire | Élève ou professeur / administrateur |

### Étape 1 : catégories et produits
- Tables `filiere` (ou `niveau`) et `cours` avec clés étrangères et contraintes sur frais et places (valeurs positives).
- Liste avec la catégorie, détail, création et modification.
- Lecture pour l'utilisateur, écriture pour l'administrateur.

### Étape 2 : commandes et lignes
- Tables `inscription` et `inscription_ligne`.
- Création d'une inscription avec plusieurs lignes, frais copié dans la ligne, total recalculé à chaque modification.
- Statuts et changements de statut, liste et détail avec élève et lignes.
- Un utilisateur ne modifie que ses propres inscriptions. Annulation par l'administrateur.

### Étape 3 : tri, recherche, filtres
- Tri par colonne côté serveur, recherche textuelle avec délai de déclenchement.
- Filtres (statut, date, catégorie), paramètres conservés dans l'adresse.
- Message clair quand il n'y a aucun résultat.

### Étape 4 : formulaires complets
- Erreur près du champ, saisie conservée, protection contre le double envoi.
- Validation serveur au moins aussi stricte que côté client, règles listées dans la fiche.

### Étape 5 : suppression logique et définitive
- Champ `deleted_at` sur les entités concernées, listes et recherches qui ignorent les lignes supprimées.
- Suppression définitive réservée à l'administrateur, règle sur les données liées documentée. Aujourd'hui les clés étrangères sont en `ON DELETE CASCADE` : à justifier ou à remplacer par un blocage.

### Étape 6 : tableau de bord
- Inscriptions du jour, chiffre d'affaires (frais), inscriptions en attente, choix de la période.
- Graphique d'évolution adapté, totaux identiques à ceux des listes, requête SQL principale collée dans la fiche.

### Étape 7 : profil et paramètres
- Modification du nom et de l'e-mail, changement de mot de passe avec l'ancien.
- Aucun champ rôle accepté depuis le profil, test à documenter.

### Étape 8 : navigation et retours
- Fil d'Ariane, retour arrière et rafraîchissement sans perte de contexte.
- Messages de succès et d'erreur, indicateur de chargement, liste vide avec consigne.
- Aucune trace technique visible, messages accompagnés d'un texte ou d'une icône.

### Étape 9 : design
- Charte d'une page, composants cohérents (3 niveaux de boutons maximum).
- Contraste vérifié avec un outil, affichage téléphone, test auprès d'une personne extérieure.

### Étape 10 : jalon final
- Dépôt propre avec historique lisible, README à jour, `schema.sql` et `seed.sql` à jour.
- Maquettes et charte dans le dépôt, note de recherche avec sources.
- Scénario de démonstration complet (8 points de la fiche) sans erreur.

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