<?php
require_once 'auth_check.php';
require_once '../config/database.php';

// ── Paramètres de filtrage ────────────────────────────────────
$filtre      = isset($_GET['filtre']) ? $_GET['filtre'] : 'tous';
$search      = isset($_GET['q'])      ? trim($_GET['q']) : '';
$annee_filtre = isset($_GET['annee']) ? (int)$_GET['annee'] : null;
$mois_filtre  = isset($_GET['mois'])  ? (int)$_GET['mois']  : null;

$current_user_id = (int)$_SESSION['user_id'];

// ── Article en vedette (plus récent publié, de cet utilisateur) ──
$feat_stmt = $pdo->prepare(
    "SELECT a.*, c.nom AS categorie_nom
     FROM articles a
     LEFT JOIN categories c ON a.categorie_id = c.id
     WHERE a.statut = 'publie' AND a.user_id = ?
     ORDER BY a.date_publication DESC
     LIMIT 1"
);
$feat_stmt->execute([$current_user_id]);
$featured = $feat_stmt->fetch(PDO::FETCH_ASSOC);

// ── Tous les articles avec filtres ────────────────────────────
$conditions = ['a.user_id = :uid'];
$params     = ['uid' => $current_user_id];

if ($filtre === 'publie') {
    $conditions[] = "a.statut = 'publie'";
} elseif ($filtre === 'brouillon') {
    $conditions[] = "a.statut = 'brouillon'";
}

if (!empty($search)) {
    $conditions[] = "(LOWER(a.titre) LIKE LOWER(:q) OR LOWER(a.extrait) LIKE LOWER(:q))";
    $params['q']  = "%$search%";
}

if ($annee_filtre && $mois_filtre) {
    $conditions[] = "YEAR(a.date_publication) = :annee AND MONTH(a.date_publication) = :mois";
    $params['annee'] = $annee_filtre;
    $params['mois']  = $mois_filtre;
} elseif ($annee_filtre) {
    $conditions[] = "YEAR(a.date_publication) = :annee";
    $params['annee'] = $annee_filtre;
}

// Exclure le featured du grid (seulement si on voit tout)
$show_featured = $featured && in_array($filtre, ['tous', 'publie']) && empty($search) && !$annee_filtre;
if ($show_featured) {
    $conditions[] = "a.id != :feat_id";
    $params['feat_id'] = (int)$featured['id'];
}

$sql = "SELECT a.*, c.nom AS categorie_nom
        FROM articles a
        LEFT JOIN categories c ON a.categorie_id = c.id";
if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY a.date_creation DESC";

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

// ── Archives disponibles ──────────────────────────────────────
$arch_stmt = $pdo->prepare(
    "SELECT YEAR(date_publication) AS annee, MONTH(date_publication) AS mois, COUNT(*) AS nb
     FROM articles WHERE statut = 'publie' AND user_id = ?
     GROUP BY annee, mois ORDER BY annee DESC, mois DESC"
);
$arch_stmt->execute([$current_user_id]);
$archives = $arch_stmt->fetchAll(PDO::FETCH_ASSOC);
$mois_fr  = [1=>'Jan',2=>'Fév',3=>'Mar',4=>'Avr',5=>'Mai',6=>'Juin',
             7=>'Juil',8=>'Août',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Déc'];

include '../includes/header.php';
?>

<!-- ── Barre recherche + filtres ─────────────────────────── -->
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
        <div class="filter-tabs">
            <?php
            $qs_base = function($filtre_val) use ($search, $annee_filtre, $mois_filtre) {
                $p = 'filtre='.$filtre_val;
                if (!empty($search))  $p .= '&q='.urlencode($search);
                if ($annee_filtre)    $p .= '&annee='.$annee_filtre;
                if ($mois_filtre)     $p .= '&mois='.$mois_filtre;
                return '?'.$p;
            };
            ?>
            <a href="<?= $qs_base('tous') ?>"
               class="filter-tab <?= $filtre === 'tous' ? 'active' : '' ?>">Tous</a>
            <a href="<?= $qs_base('publie') ?>"
               class="filter-tab <?= $filtre === 'publie' ? 'active' : '' ?>">Publiés</a>
            <a href="<?= $qs_base('brouillon') ?>"
               class="filter-tab <?= $filtre === 'brouillon' ? 'active' : '' ?>">Brouillons</a>
        </div>
    </div>
</form>

<!-- ── Filtre par date (archives publiées) ───────────────── -->
<?php if (!empty($archives)): ?>
<div class="archives-filter-bar">
    <?php
    $qs_arch = function($a = null, $m = null) use ($filtre, $search) {
        $p = 'filtre='.$filtre;
        if (!empty($search)) $p .= '&q='.urlencode($search);
        if ($a) { $p .= '&annee='.$a; if ($m) $p .= '&mois='.$m; }
        return '?'.$p;
    };
    ?>
    <a href="<?= $qs_arch() ?>" class="archive-pill <?= !$annee_filtre ? 'active' : '' ?>">Tous</a>
    <?php foreach ($archives as $arc):
        $is_active = ($annee_filtre == $arc['annee'] && $mois_filtre == $arc['mois']);
    ?>
        <a href="<?= $qs_arch($arc['annee'], $arc['mois']) ?>"
           class="archive-pill <?= $is_active ? 'active' : '' ?>">
            <?= $mois_fr[(int)$arc['mois']] ?> <?= $arc['annee'] ?>
            <span class="archive-pill-count"><?= $arc['nb'] ?></span>
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ── Post en vedette ───────────────────────────────────── -->
<?php if ($show_featured): ?>
<p class="section-label">Post en vedette</p>
<div class="featured-card">
    <div class="featured-body">
        <span class="badge-featured">+ En vedette</span>
        <div class="featured-title"><?= htmlspecialchars($featured['titre']) ?></div>
        <div class="featured-excerpt"><?= htmlspecialchars($featured['extrait']) ?></div>
    </div>
    <div class="featured-actions">
        <a href="/mini-blog/admin/modifier.php?id=<?= (int)$featured['id'] ?>" class="btn-action modifier">Modifier</a>
        <a href="/mini-blog/article.php?id=<?= (int)$featured['id'] ?>" class="btn-action voir">Voir</a>
        <button class="btn-action supprimer" onclick="confirmerSuppression(<?= (int)$featured['id'] ?>)">Supprimer</button>
    </div>
</div>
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
        $cat_class   = $cat_color[$a['categorie_id']] ?? 'badge-cat-1';
        $is_publie   = $a['statut'] === 'publie';
        $date_label  = $is_publie
            ? date('d M Y', strtotime($a['date_publication']))
            : 'Brouillon';
    ?>
    <div class="post-card">
        <?php if (!empty($a['categorie_nom'])): ?>
            <span class="badge-cat <?= $cat_class ?>"><?= htmlspecialchars($a['categorie_nom']) ?></span>
        <?php endif; ?>

        <div class="post-card-title"><?= htmlspecialchars($a['titre']) ?></div>
        <div class="post-card-excerpt"><?= htmlspecialchars($a['extrait']) ?></div>

        <div class="post-card-footer">
            <span class="post-card-date"><?= $date_label ?></span>
            <span class="status-dot <?= $is_publie ? '' : 'draft' ?>"></span>
        </div>

        <div class="post-card-actions">
            <a href="/mini-blog/admin/modifier.php?id=<?= (int)$a['id'] ?>" class="btn-action modifier">Modifier</a>
            <a href="/mini-blog/article.php?id=<?= (int)$a['id'] ?>" class="btn-action voir">Voir</a>
            <button class="btn-action supprimer" onclick="confirmerSuppression(<?= (int)$a['id'] ?>)">Supprimer</button>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ── Modal de confirmation de suppression ───────────────── -->
<div id="modal-supprimer" class="modal-overlay">
    <div class="modal-box">
        <p class="modal-title">Supprimer l'article</p>
        <p class="modal-message">Cette action est irréversible. Voulez-vous vraiment supprimer cet article ?</p>
        <div class="modal-actions">
            <button class="modal-btn cancel" onclick="fermerModal()">Annuler</button>
            <a id="modal-confirm-link" href="#" class="modal-btn confirm">Supprimer</a>
        </div>
    </div>
</div>

<script>
var modalEl = document.getElementById('modal-supprimer');
function confirmerSuppression(id) {
    document.getElementById('modal-confirm-link').href = '/mini-blog/admin/supprimer.php?id=' + id;
    modalEl.classList.add('modal-open');
}
function fermerModal() {
    modalEl.classList.remove('modal-open');
}
modalEl.addEventListener('click', function(e) {
    if (e.target === this) fermerModal();
});
window.addEventListener('pageshow', fermerModal);
</script>

<?php include '../includes/footer.php'; ?>
