<?php
// Requête pour compter les articles publiés, groupés par mois et année
$sql_archives = "SELECT 
                    YEAR(date_publication) as annee, 
                    MONTH(date_publication) as mois, 
                    COUNT(*) as total 
                 FROM articles 
                 WHERE statut = 'publie' 
                 GROUP BY annee, mois 
                 ORDER BY annee DESC, mois DESC";

$stmt_archives = $pdo->query($sql_archives);
$archives = $stmt_archives->fetchAll();

// Traduction des mois en français
$mois_fr = [
    1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril', 
    5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août', 
    9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
];
?>

<div class="card shadow-sm mt-4">
    <div class="card-body">
        <h5 class="card-title">Archives</h5>
        <ul class="list-unstyled mb-0">
            <?php foreach($archives as $a): ?>
                <li class="mb-2">
                    <a href="index.php?annee=<?= $a['annee'] ?>&mois=<?= $a['mois'] ?>" class="text-decoration-none d-flex justify-content-between align-items-center">
                        <?= $mois_fr[$a['mois']] . ' ' . $a['annee'] ?> 
                        <span class="badge bg-secondary rounded-pill"><?= $a['total'] ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<div class="mt-3 text-center">
    <a href="/mini-blog/feed.php" class="btn btn-outline-warning btn-sm" target="_blank">
     <i class="bi bi-rss"></i> Génerer le Flux RSS </a>
</div>