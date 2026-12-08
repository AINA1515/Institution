
```bash
vendor/bin/phinx seed:run -s PersonneSeeder   # un seul seed (et ses dépendances)
vendor/bin/phinx rollback                      # annule la dernière migration
vendor/bin/phinx rollback -t 0                 # annule toutes les migrations
vendor/bin/phinx create NomMigration           # nouvelle migration
vendor/bin/phinx seed:create NomSeeder         # nouveau seed


vendor/bin/phinx migrate          # applique les migrations
vendor/bin/phinx seed:run         # insère les données de démonstration
vendor/bin/phinx status           # état des migrations
```