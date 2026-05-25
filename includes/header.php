<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Mini-Blog</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/mini-blog/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'].'/mini-blog/css/style.css') ?>">
</head>
<body>

<nav class="top-navbar">
    <a href="<?= isset($_SESSION['is_admin']) ? '/mini-blog/admin/index.php' : '/mini-blog/index.php' ?>" class="navbar-logo">monblog</a>
    <div class="navbar-actions">
        <?php if (isset($_SESSION['is_admin'])): ?>
            <span class="navbar-pseudo"><?= htmlspecialchars($_SESSION['user_pseudo'] ?? '') ?></span>
            <a href="/mini-blog/admin/index.php?filtre=brouillon" class="btn-nav">Mes brouillons</a>
            <a href="/mini-blog/admin/ajouter.php" class="btn-nav">+ Nouvel article</a>
            <a href="/mini-blog/admin/logout.php" class="btn-nav danger">Déconnexion</a>
        <?php else: ?>
            <a href="/mini-blog/login.php" class="btn-nav">Connexion</a>
            <a href="/mini-blog/register.php" class="btn-nav">Créer un compte</a>
        <?php endif; ?>
    </div>
</nav>

<div class="main-content">
