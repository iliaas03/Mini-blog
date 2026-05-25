<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['is_admin'])) {
    header('Location: admin/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password =      $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['mot_de_passe'])) {
        $_SESSION['is_admin']    = true;
        $_SESSION['user_id']     = $user['id'];
        $_SESSION['user_pseudo'] = $user['pseudo'];
        header('Location: admin/index.php');
        exit;
    } else {
        $error = 'Identifiants incorrects.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — monblog</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/mini-blog/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'].'/mini-blog/css/style.css') ?>">
</head>
<body>

<nav class="top-navbar">
    <a href="/mini-blog/index.php" class="navbar-logo">monblog</a>
    <div class="navbar-actions">
        <a href="/mini-blog/register.php" class="btn-nav">Créer un compte</a>
    </div>
</nav>

<div class="main-content">
    <div class="login-wrap" style="min-height:calc(100vh - 130px);">
        <div class="login-card">
            <h2>Connexion</h2>

            <?php if ($error): ?>
                <div class="auth-alert error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="auth-field">
                    <label>Adresse e-mail</label>
                    <input type="email" name="email" class="auth-input"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           placeholder="vous@exemple.com" required autofocus>
                </div>
                <div class="auth-field">
                    <label>Mot de passe</label>
                    <input type="password" name="password" class="auth-input"
                           placeholder="••••••••" required>
                </div>
                <button type="submit" class="auth-submit">Se connecter</button>
            </form>

            <p class="auth-switch">
                Pas encore de compte ? <a href="/mini-blog/register.php">Créer un compte</a>
            </p>
        </div>
    </div>
</div>

</body>
</html>
