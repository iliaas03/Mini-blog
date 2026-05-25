<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['is_admin'])) {
    header('Location: admin/index.php');
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pseudo   = trim($_POST['pseudo']   ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password =      $_POST['password'] ?? '';
    $confirm  =      $_POST['confirm']  ?? '';

    if (empty($pseudo) || empty($email) || empty($password)) {
        $error = 'Tous les champs sont obligatoires.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse e-mail invalide.';
    } elseif (strlen($password) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } elseif ($password !== $confirm) {
        $error = 'Les mots de passe ne correspondent pas.';
    } else {
        $check = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'Cette adresse e-mail est déjà utilisée.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = $pdo->prepare("INSERT INTO utilisateurs (pseudo, email, mot_de_passe) VALUES (?, ?, ?)");
            $ins->execute([$pseudo, $email, $hash]);
            // Auto-login
            $new_id = (int)$pdo->lastInsertId();
            $_SESSION['is_admin']    = true;
            $_SESSION['user_id']     = $new_id;
            $_SESSION['user_pseudo'] = $pseudo;
            header('Location: admin/index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte — monblog</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/mini-blog/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'].'/mini-blog/css/style.css') ?>">
</head>
<body>

<nav class="top-navbar">
    <a href="/mini-blog/index.php" class="navbar-logo">monblog</a>
    <div class="navbar-actions">
        <a href="/mini-blog/login.php" class="btn-nav">Connexion</a>
    </div>
</nav>

<div class="main-content">
    <div class="login-wrap" style="min-height:calc(100vh - 130px);">
        <div class="login-card">
            <h2>Créer un compte</h2>

            <?php if ($error): ?>
                <div class="auth-alert error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="auth-field">
                    <label>Pseudo</label>
                    <input type="text" name="pseudo" class="auth-input"
                           value="<?= htmlspecialchars($_POST['pseudo'] ?? '') ?>"
                           placeholder="Votre pseudo" maxlength="50" required>
                </div>
                <div class="auth-field">
                    <label>Adresse e-mail</label>
                    <input type="email" name="email" class="auth-input"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           placeholder="vous@exemple.com" required>
                </div>
                <div class="auth-field">
                    <label>Mot de passe <span class="auth-hint">(6 caractères min.)</span></label>
                    <input type="password" name="password" class="auth-input"
                           placeholder="••••••••" required>
                </div>
                <div class="auth-field">
                    <label>Confirmer le mot de passe</label>
                    <input type="password" name="confirm" class="auth-input"
                           placeholder="••••••••" required>
                </div>
                <button type="submit" class="auth-submit">Créer mon compte</button>
            </form>

            <p class="auth-switch">
                Déjà un compte ? <a href="/mini-blog/login.php">Se connecter</a>
            </p>
        </div>
    </div>
</div>

</body>
</html>
