<?php
/**
 * Uber-Cueillette — Configuration de la base de données
 * Connexion MySQLi pour WAMP Server
 */

// Paramètres de connexion (WAMP par défaut)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // WAMP: mot de passe vide par défaut
define('DB_NAME', 'uber_cueillette');
define('DB_CHARSET', 'utf8mb4');

// Établir la connexion
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Vérifier la connexion
if ($conn->connect_error) {
    die('<div style="text-align:center;padding:50px;font-family:sans-serif;">
         <h2 style="color:#dc3545;">Erreur de connexion à la base de données</h2>
         <p>Veuillez vérifier que WAMP est démarré et que la base <strong>' . DB_NAME . '</strong> existe.</p>
         <p><small>' . $conn->connect_error . '</small></p>
         </div>');
}

// Définir le jeu de caractères
$conn->set_charset(DB_CHARSET);

// Démarrer la session si pas encore active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
