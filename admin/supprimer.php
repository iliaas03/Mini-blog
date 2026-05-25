<?php
require_once 'auth_check.php';
require_once '../config/database.php';

// 2. Vérifier si l'ID est présent dans l'URL
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$id, (int)$_SESSION['user_id']])) {
        // Redirection vers la liste après la suppression
        header('Location: index.php?message=supprime');
        exit;
    }
} else {
    // Si pas d'ID, on retourne à la liste
    header('Location: index.php');
    exit;
}
?>