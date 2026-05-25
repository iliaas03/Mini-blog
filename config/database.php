<?php
// Les données du server local
define('DB_HOST', 'localhost');
define('DB_NAME', 'mini_blog'); // Asegúrate que coincida con el nombre en HeidiSQL
define('DB_USER', 'root');
define('DB_PASS', ''); // En Laragon suele estar vacío

try {
    // creation du conexion avec PDO
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
   
} catch(PDOException $e) {
    // affichage d´erreur
    die("Erreur de connexion: " . $e->getMessage());
}