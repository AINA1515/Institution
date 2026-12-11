# Ecole FlightPHP

Application de gestion scolaire réalisée avec FlightPHP, SQLite et Phinx.

## Prérequis

- PHP 7.4 ou supérieur (PHP 8 recommandé)
- Composer
- SQLite 3
- Extensions PHP : `pdo_sqlite`, `sqlite3`, `json`, `mbstring`, `openssl`
- Git, si le projet est récupéré depuis un dépôt

Vérifier l’installation :

```bash
php -v
composer --version
php -m | grep -E 'pdo_sqlite|sqlite3|json|mbstring|openssl'
```

## Installation

Depuis le dossier du projet :

```bash
composer install
cp app/config/config_sample.php app/config/config.php
```

Sous Windows, copiez manuellement `app/config/config_sample.php` vers
`app/config/config.php`.

Le fichier `db/ecole.db` est la base SQLite utilisée par l'application. La
configuration de la base se trouve dans `app/config/config.php`.

## Base de données

Pour créer ou mettre à jour la structure avec les migrations Phinx :

```bash
vendor/bin/phinx migrate -e development
```

Pour charger les données de test :

```bash
vendor/bin/phinx seed:run -e development
```

Pour voir l'état des migrations :

```bash
vendor/bin/phinx status -e development
```

Le schéma SQL correspondant à la base actuelle est disponible dans
`db/schema.sql`.

## Configuration recommandée

En développement, définir au minimum un secret JWT :

```bash
export JWT_SECRET="une-cle-secrete-d-au-moins-32-caracteres"
export APP_URL="http://localhost:8000"
```

Le courrier électronique utilise par défaut le transport `log`. Les messages
sont écrits dans `app/log/mail.log`.

## Lancer l'application

Avec Composer :

```bash
composer start
```

Ou directement avec PHP :

```bash
php -S localhost:8000 -t public
```

Ouvrir ensuite [http://localhost:8000](http://localhost:8000).

Pour arrêter le serveur, appuyer sur `Ctrl+C`.

## Répertoires importants

```text
app/                 Code PHP, contrôleurs, modèles et vues
db/ecole.db          Base de données SQLite
db/migrations/       Migrations Phinx
db/seeds/            Données de test
public/              Point d'entrée web
app/config/           Configuration de l'application
app/log/              Journaux, notamment les e-mails en développement
```

## Dépannage

- Si `composer` est introuvable, installer Composer puis relancer `composer install`.
- Si SQLite n'est pas disponible, activer `pdo_sqlite` et `sqlite3` dans `php.ini`.
- Si le port 8000 est déjà utilisé, lancer `php -S localhost:8081 -t public`.
- Vérifier que le processus PHP possède les droits de lecture et d'écriture sur `db/` et `app/log/`.


## CDC

Le cahier de charge se trouve dans le fichier CahierDeCharge.md
## Préférences utilisateur

La page `/preferences` permet de choisir le français ou l’anglais et d’activer ou
désactiver les notifications. Les préférences sont enregistrées dans la table
`preference`, liée au compte dans `personne` : elles sont donc conservées après
déconnexion et restent disponibles depuis un autre navigateur. Les libellés des
choix sont actuellement gérés directement dans le formulaire avec les deux langues;
des fichiers de traduction pourront être ajoutés si la traduction de toute
l’interface devient nécessaire.

