<?php

return [
    'paths' => [
        'migrations' => '%%PHINX_CONFIG_DIR%%/db/migrations',
        'seeds'      => '%%PHINX_CONFIG_DIR%%/db/seeds',
    ],
    'environments' => [
        'default_migration_table' => 'phinxlog',
        'default_environment'     => 'development',
        'development' => [
            'adapter' => 'sqlite',
            // fichier genere : db/ecole.db
            'name'    => '%%PHINX_CONFIG_DIR%%/db/ecole',
            'suffix'  => '.db',
        ],
    ],
    'version_order' => 'creation',
];
