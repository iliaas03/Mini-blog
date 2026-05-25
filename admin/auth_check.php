<?php
session_start();

// Si la session "is_admin" n'est pas présente ou n'est pas vraie
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    // On redirige vers la page de login (on remonte d'un dossier avec ../)
    header('Location: ../login.php');
    exit;
}
?>