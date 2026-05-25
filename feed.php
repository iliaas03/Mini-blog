<?php
// 1. Connexion à la base de données
require_once 'config/database.php';

// 2. Définir le type de contenu en XML pour le navigateur
header("Content-Type: application/rss+xml; charset=UTF-8");

// 3. Récupérer les 20 derniers articles publiés
$stmt = $pdo->query("SELECT * FROM articles WHERE statut = 'publie' ORDER BY date_publication DESC LIMIT 20");
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Début de la structure RSS
echo '<?xml version="1.0" encoding="UTF-8" ?>';
?>
<rss version="2.0">
    <channel>
        <title>Mon Mini-Blog PHP</title>
        <link>http://localhost/mini-blog</link>
        <description>Flux RSS des derniers articles de mon blog personnel</description>
        <language>fr</language>
        <lastBuildDate><?php echo date(DATE_RSS); ?></lastBuildDate>

        <?php foreach ($articles as $a): ?>
        <item>
            <title><?php echo htmlspecialchars($a['titre']); ?></title>
            <link>http://localhost/mini-blog/article.php?slug=<?php echo $a['slug']; ?></link>
            <description><?php echo htmlspecialchars($a['extrait']); ?></description>
            <pubDate><?php echo date(DATE_RSS, strtotime($a['date_publication'])); ?></pubDate>
            <guid isPermaLink="false">http://localhost/mini-blog/article.php?slug=<?php echo $a['slug']; ?></guid>
        </item>
        <?php endforeach; ?>
    </channel>
</rss>