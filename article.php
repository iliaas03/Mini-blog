<?php
require_once 'config/database.php';

$slug    = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$id      = isset($_GET['id'])   ? (int)$_GET['id']   : 0;
$article = null;

if ($id) {
    $stmt = $pdo->prepare("SELECT a.*, c.nom AS categorie_nom FROM articles a LEFT JOIN categories c ON a.categorie_id = c.id WHERE a.id = :id LIMIT 1");
    $stmt->execute(['id' => $id]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);
} elseif ($slug) {
    $stmt = $pdo->prepare("SELECT a.*, c.nom AS categorie_nom FROM articles a LEFT JOIN categories c ON a.categorie_id = c.id WHERE a.slug = :slug LIMIT 1");
    $stmt->execute(['slug' => $slug]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (session_status() === PHP_SESSION_NONE) session_start();

if (!$article) {
    include 'includes/header.php';
    echo '<div style="max-width:600px;margin:60px auto;text-align:center;">
        <p style="color:var(--text-muted);font-size:0.95rem;margin-bottom:16px;">Désolé, cet article n\'existe pas ou a été supprimé.</p>
        <a href="/mini-blog/index.php" class="btn-action">← Retour à l\'accueil</a>
    </div>';
    include 'includes/footer.php';
    exit;
}

if ($article['statut'] === 'brouillon' && !isset($_SESSION['is_admin'])) {
    include 'includes/header.php';
    echo '<div style="max-width:600px;margin:60px auto;text-align:center;">
        <p style="color:var(--text-muted);font-size:0.95rem;margin-bottom:16px;">Cet article n\'est pas encore publié.</p>
        <a href="/mini-blog/index.php" class="btn-action">← Retour à l\'accueil</a>
    </div>';
    include 'includes/footer.php';
    exit;
}

if ($article['statut'] === 'publie') {
    $pdo->prepare("UPDATE articles SET vues = vues + 1 WHERE id = ?")->execute([$article['id']]);
}

$word_count   = str_word_count(strip_tags($article['contenu']));
$reading_time = max(1, ceil($word_count / 200));

// Dates en français
$mois_fr = [1=>'janvier',2=>'février',3=>'mars',4=>'avril',5=>'mai',6=>'juin',
            7=>'juillet',8=>'août',9=>'septembre',10=>'octobre',11=>'novembre',12=>'décembre'];
$ts = strtotime($article['date_publication']);
$date_fr = date('j', $ts) . ' ' . $mois_fr[(int)date('n', $ts)] . ' ' . date('Y', $ts);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($article['titre']) ?> — monblog</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/mini-blog/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'].'/mini-blog/css/style.css') ?>">
</head>
<body class="article-page">

<!-- Barre de navigation minimale -->
<nav class="article-navbar">
    <a href="<?= isset($_SESSION['is_admin']) ? '/mini-blog/admin/index.php' : '/mini-blog/index.php' ?>" class="article-navbar-logo">monblog</a>
    <div style="display:flex;align-items:center;gap:10px;">
        <?php if (isset($_SESSION['is_admin'])): ?>
            <?php if ($article['statut'] === 'brouillon'): ?>
                <span class="article-nav-status">Brouillon</span>
            <?php endif; ?>
            <a href="/mini-blog/admin/modifier.php?id=<?= (int)$article['id'] ?>" class="article-nav-btn">Modifier</a>
        <?php endif; ?>
        <a href="javascript:history.back()" class="article-nav-back">← Retour</a>
    </div>
</nav>

<!-- Contenu de l'article -->
<main class="article-main">
    <div class="article-card">

        <!-- Catégorie -->
        <?php if (!empty($article['categorie_nom'])): ?>
            <div class="article-category"><?= htmlspecialchars(strtoupper($article['categorie_nom'])) ?></div>
        <?php endif; ?>

        <!-- Titre -->
        <h1 class="article-title"><?= htmlspecialchars($article['titre']) ?></h1>

        <!-- Méta -->
        <div class="article-meta">
            <span><?= $date_fr ?></span>
            <span class="article-meta-sep">·</span>
            <span><?= $reading_time ?> min de lecture</span>
        </div>

        <!-- Contenu -->
        <div class="article-content">
            <?= $article['contenu'] ?>
        </div>

        <!-- Tags (si disponibles) -->
        <?php
        $tags_raw = $article['tags'] ?? '';
        $tags_list = array_filter(array_map('trim', explode(',', $tags_raw)));
        if (!empty($tags_list)):
        ?>
        <div class="article-tags">
            <?php foreach ($tags_list as $tag): ?>
                <span class="article-tag"><?= htmlspecialchars($tag) ?></span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div>
</main>

</body>
</html>
