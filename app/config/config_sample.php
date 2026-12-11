<?php

/**********************************************
 *      FlightPHP Skeleton Sample Config      *
 **********************************************
 *
 * Copy this file to config.php and update values as needed.
 * All settings are required unless marked as optional.
 *
 * Example:
 *   cp app/config/config_sample.php app/config/config.php
 *
 * This file is NOT tracked by git. Store sensitive credentials here.
 **********************************************/

/**********************************************
 *         Application Environment            *
 **********************************************/
// Set your timezone (e.g., 'America/New_York', 'UTC')
date_default_timezone_set('UTC');

// Error reporting level (E_ALL recommended for development)
error_reporting(E_ALL);

// Character encoding
if (function_exists('mb_internal_encoding') === true) {
	mb_internal_encoding('UTF-8');
}

// Default Locale Change as needed or feel free to remove.
if (function_exists('setlocale') === true) {
	setlocale(LC_ALL, 'en_US.UTF-8');
}

/**********************************************
 *           FlightPHP Core Settings          *
 **********************************************/

// Get the $app var to use below
if (empty($app) === true) {
	$app = Flight::app();
}

// This autoloads your code in the app directory so you don't have to require_once everything
// You'll need to namespace your classes with "app\folder\" to include them properly
$ds = DIRECTORY_SEPARATOR;
$app->path(__DIR__ . $ds . '..' . $ds . '..');

// Core config variables
$app->set('flight.base_url', '/',);           // Base URL for your app. Change if app is in a subdirectory (e.g., '/myapp/')
$app->set('flight.case_sensitive', false);    // Set true for case sensitive routes. Default: false
$app->set('flight.log_errors', true);         // Log errors to file. Recommended: true in production
$app->set('flight.handle_errors', false);     // Let Tracy handle errors if false. Set true to use Flight's error handler
$app->set('flight.views.path', __DIR__ . $ds . '..'); // Path to views/templates
$app->set('flight.views.extension', '.php');  // View file extension (e.g., '.php', '.latte')
$app->set('flight.content_length', false);    // Send content length header. Usually false unless required by proxy

// Generate a CSP nonce for each request and store in $app
$nonce = bin2hex(random_bytes(16));
$app->set('csp_nonce', $nonce);

/**********************************************
 *           User Configuration               *
 **********************************************/
return [
	/**************************************
	 *         Database Settings          *
	 **************************************/
	'database' => [
		// SQLite : le fichier est créé/géré par Phinx (db/ecole.db).
		'file_path' => __DIR__ . $ds . '..' . $ds . '..' . $ds . 'db' . $ds . 'ecole.db',
	],

	/**************************************
	 *        Application Settings        *
	 **************************************/
	'app' => [
		'name' => 'Ecole Flight',
		'low_stock_threshold' => 5,
		// Utilisé pour construire les liens de vérification / réinitialisation.
		'url'  => getenv('APP_URL') ?: 'http://localhost:8000',
		'env'  => getenv('APP_ENV') ?: 'development',
	],

	/**************************************
	 *           JWT Settings             *
	 **************************************/
	'jwt' => [
		// Ne JAMAIS committer un secret réel. En production, utilisez la variable
		// d'environnement JWT_SECRET (32 caractères minimum).
		'secret' => getenv('JWT_SECRET') ?: '',
		'issuer' => getenv('JWT_ISSUER') ?: 'ecole-flight',
		'ttl'    => 900,  // 15 minutes
		'leeway' => 30,   // tolérance d'horloge en secondes
	],

	/**************************************
	 *            Mail Settings           *
	 **************************************/
	'mail' => [
		// "log" : écrit dans app/log/mail.log (développement)
		// "mail" : utilise la fonction mail() de PHP (production)
		'transport' => getenv('MAIL_TRANSPORT') ?: 'log',
		'from'      => getenv('MAIL_FROM') ?: 'no-reply@ecole.mg',
		'log_file'  => __DIR__ . $ds . '..' . $ds . 'log' . $ds . 'mail.log',
	],

	/**************************************
	 *         Security Settings          *
	 **************************************/
	'security' => [
		'login_max_attempts'       => 5,   // échecs autorisés par e-mail
		'login_window_minutes'     => 15,  // fenêtre de comptage
		'login_ip_max_attempts'    => 30,  // échecs autorisés par IP
		'lock_minutes'             => 15,  // durée du verrouillage du compte
		'verification_ttl_minutes' => 1440, // lien de vérification : 24 h
		'reset_ttl_minutes'        => 30,  // lien de réinitialisation : 30 min
		'reset_max_per_hour'       => 3,
		'reset_max_per_day'        => 3,
		'reset_ip_max_per_hour'    => 10,
		'resend_max_per_hour'      => 3,
		'resend_ip_max_per_hour'   => 10,
		'register_max_per_hour'    => 5,
		'register_ip_max_per_hour' => 20,
		'session_idle_minutes'     => 30,
	],

	// Google OAuth Credentials
	// 'google_oauth' => [
	//     'client_id'     => 'your_client_id',     // Google API client ID
	//     'client_secret' => 'your_client_secret', // Google API client secret
	//     'redirect_uri'  => 'your_redirect_uri',  // Redirect URI for OAuth callback
	// ],

	// Add more configuration sections below as needed
];
