<?php
require_once 'config/database.php';

// ── Paramètres ────────────────────────────────────────────────
$search       = isset($_GET['q'])     ? trim($_GET['q'])     : '';
$annee_filtre = isset($_GET['annee']) ? (int)$_GET['annee']  : null;
$mois_filtre  = isset($_GET['mois'])  ? (int)$_GET['mois']   : null;

// ── Article en vedette (plus récent publié) ───────────────────
$featured = null;
if (empty($search) && !$annee_filtre) {
    $feat_stmt = $pdo->query(
        "SELECT a.*, c.nom AS categorie_nom
         FROM articles a
         LEFT JOIN categories c ON a.categorie_id = c.id
         WHERE a.statut = 'publie'
         ORDER BY a.date_publication DESC
         LIMIT 1"
    );
    $featured = $feat_stmt->fetch(PDO::FETCH_ASSOC);
}

// ── Articles du grid ──────────────────────────────────────────
$conditions = ["a.statut = 'publie'"];
$params     = [];

if (!empty($search)) {
    $conditions[] = "(LOWER(a.titre) LIKE LOWER(:q) OR LOWER(a.extrait) LIKE LOWER(:q) OR LOWER(a.contenu) LIKE LOWER(:q))";
    $params['q']  = "%$search%";
} elseif ($annee_filtre && $mois_filtre) {
    $conditions[] = "YEAR(a.date_publication) = :annee AND MONTH(a.date_publication) = :mois";
    $params['annee'] = $annee_filtre;
    $params['mois']  = $mois_filtre;
} elseif ($featured) {
    $conditions[] = "a.id != :feat_id";
    $params['feat_id'] = (int)$featured['id'];
}

$sql = "SELECT a.*, c.nom AS categorie_nom
        FROM articles a
        LEFT JOIN categories c ON a.categorie_id = c.id
        WHERE " . implode(" AND ", $conditions) . "
        ORDER BY a.date_publication DESC";

$stmt     = $pdo->prepare($sql);
$stmt->execute($params);
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Palette de couleurs par catégorie ─────────────────────────
$palette   = ['badge-cat-1','badge-cat-2','badge-cat-3','badge-cat-4','badge-cat-5'];
$cat_color = [];
$ci        = 0;
foreach ($pdo->query("SELECT id FROM categories ORDER BY id") as $row) {
    $cat_color[$row['id']] = $palette[$ci++ % count($palette)];
}

// ── Archives disponibles (mois/année) ─────────────────────────
$archives_stmt = $pdo->query(
    "SELECT YEAR(date_publication) AS annee, MONTH(date_publication) AS mois, COUNT(*) AS nb
     FROM articles
     WHERE statut = 'publie'
     GROUP BY annee, mois
     ORDER BY annee DESC, mois DESC"
);
$archives = $archives_stmt->fetchAll(PDO::FETCH_ASSOC);
$mois_fr  = [1=>'Jan',2=>'Fév',3=>'Mar',4=>'Avr',5=>'Mai',6=>'Juin',
             7=>'Juil',8=>'Août',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Déc'];

include 'includes/header.php';
?>

<!-- ── Barre de recherche ─────────────────────────────────── -->
<form method="GET" action="index.php" style="margin-bottom:0;">
    <div class="search-filter-bar">
        <div class="search-input-wrap">
            <i class="fa-solid fa-magnifying-glass search-icon"></i>
            <input
                type="text"
                name="q"
                class="search-input"
                placeholder="Rechercher des posts..."
                value="<?= htmlspecialchars($search) ?>"
            >
        </div>
    </div>
</form>

<!-- ── Filtre par date (archives) ────────────────────────── -->
<?php if (!empty($archives)): ?>
<div class="archives-filter-bar">
    <a href="/mini-blog/index.php<?= !empty($search) ? '?q='.urlencode($search) : '' ?>"
       class="archive-pill <?= !$annee_filtre ? 'active' : '' ?>">Tous</a>
    <?php foreach ($archives as $arc): ?>
        <?php
        $url = '/mini-blog/index.php?annee='.$arc['annee'].'&mois='.$arc['mois'];
        if (!empty($search)) $url .= '&q='.urlencode($search);
        $is_active = ($annee_filtre == $arc['annee'] && $mois_filtre == $arc['mois']);
        ?>
        <a href="<?= $url ?>" class="archive-pill <?= $is_active ? 'active' : '' ?>">
            <?= $mois_fr[(int)$arc['mois']] ?> <?= $arc['annee'] ?>
            <span class="archive-pill-count"><?= $arc['nb'] ?></span>
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($search)): ?>
    <p class="section-label">Résultats pour « <?= htmlspecialchars($search) ?> »</p>
<?php elseif ($annee_filtre): ?>
    <?php
    $mois_fr_full = [1=>'Janvier',2=>'Février',3=>'Mars',4=>'Avril',5=>'Mai',6=>'Juin',
                     7=>'Juillet',8=>'Août',9=>'Septembre',10=>'Octobre',11=>'Novembre',12=>'Décembre'];
    $label = $mois_filtre ? ($mois_fr_full[$mois_filtre].' '.$annee_filtre) : 'Archives '.$annee_filtre;
    ?>
    <p class="section-label">Archives — <?= $label ?></p>
<?php else: ?>

    <!-- ── Post en vedette ──────────────────────────────────── -->
    <?php if ($featured): ?>
    <p class="section-label">Post en vedette</p>
    <div class="featured-card">
        <div class="featured-body">
            <span class="badge-featured">+ En vedette</span>
            <div class="featured-title"><?= htmlspecialchars($featured['titre']) ?></div>
            <div class="featured-excerpt"><?= htmlspecialchars($featured['extrait']) ?></div>
        </div>
        <div class="featured-actions">
            <?php if (isset($_SESSION['is_admin'])): ?>
                <a href="/mini-blog/admin/modifier.php?id=<?= (int)$featured['id'] ?>" class="btn-action">Modifier</a>
            <?php endif; ?>
            <a href="/mini-blog/article.php?slug=<?= htmlspecialchars($featured['slug']) ?>" class="btn-action primary">Lire</a>
        </div>
    </div>
    <?php endif; ?>

<?php endif; ?>

<!-- ── Tous les posts ─────────────────────────────────────── -->
<p class="section-label">Tous les posts</p>

<?php if (empty($articles)): ?>
    <div class="empty-state">
        <i class="fa-regular fa-file-lines" style="font-size:2rem; margin-bottom:12px; display:block; color:var(--text-light);"></i>
        Aucun article trouvé.
    </div>
<?php else: ?>
<div class="posts-grid">
    <?php foreach ($articles as $a):
        $cat_class = $cat_color[$a['categorie_id']] ?? 'badge-cat-1';
    ?>
    <div class="post-card">
        <?php if (!empty($a['categorie_nom'])): ?>
            <span class="badge-cat <?= $cat_class ?>"><?= htmlspecialchars($a['categorie_nom']) ?></span>
        <?php endif; ?>

        <div class="post-card-title"><?= htmlspecialchars($a['titre']) ?></div>
        <div class="post-card-excerpt"><?= htmlspecialchars($a['extrait']) ?></div>

        <div class="post-card-footer">
            <span class="post-card-date"><?= date('d M Y', strtotime($a['date_publication'])) ?></span>
            <span class="status-dot"></span>
        </div>

        <div class="post-card-actions">
            <?php if (isset($_SESSION['is_admin'])): ?>
                <a href="/mini-blog/admin/modifier.php?id=<?= (int)$a['id'] ?>" class="btn-action">Modifier</a>
            <?php endif; ?>
            <a href="/mini-blog/article.php?slug=<?= htmlspecialchars($a['slug']) ?>" class="btn-action primary">Lire</a>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
