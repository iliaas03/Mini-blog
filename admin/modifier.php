<?php
require_once 'auth_check.php';
require_once '../config/database.php';

if (!isset($_GET['id'])) { header('Location: index.php'); exit; }
$id = (int)$_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ? AND user_id = ?");
$stmt->execute([$id, (int)$_SESSION['user_id']]);
$article = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$article) { header('Location: index.php'); exit; }

$categories = $pdo->query("SELECT * FROM categories ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre        = trim($_POST['titre'] ?? '');
    $extrait      = trim($_POST['extrait'] ?? '');
    $contenu      = $_POST['contenu'] ?? '';
    $categorie_id = (int)($_POST['categorie_id'] ?? 0);
    $statut       = $_POST['statut'] === 'publie' ? 'publie' : 'brouillon';

    // Nouvelle catégorie à créer à la volée
    $nouvelle_cat = trim($_POST['nouvelle_categorie'] ?? '');
    if (!empty($nouvelle_cat)) {
        $cat_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $nouvelle_cat)));
        $ins = $pdo->prepare("INSERT INTO categories (nom, slug) VALUES (?, ?)");
        $ins->execute([$nouvelle_cat, $cat_slug]);
        $categorie_id = (int)$pdo->lastInsertId();
    } else {
        $categorie_id = (int)($_POST['categorie_id'] ?? 0);
    }

    if (empty($extrait)) {
        $extrait = mb_substr(strip_tags($contenu), 0, 160);
    }

    $tags_val = trim($_POST['tags'] ?? '');

    $update = $pdo->prepare(
        "UPDATE articles SET titre=?, contenu=?, extrait=?, categorie_id=?, statut=?, tags=? WHERE id=?"
    );
    if ($update->execute([$titre, $contenu, $extrait, $categorie_id, $statut, $tags_val, $id])) {
        $redirect = $statut === 'brouillon' ? 'index.php?filtre=brouillon' : 'index.php';
        header('Location: ' . $redirect);
        exit;
    }
}

$statut_actuel = $article['statut'] === 'publie' ? 'Publié' : 'Brouillon';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier l'article — monblog</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="/mini-blog/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'].'/mini-blog/css/style.css') ?>" rel="stylesheet">
</head>
<body class="editor-page">

<form action="modifier.php?id=<?= $id ?>" method="POST" id="article-form">
    <input type="hidden" name="statut" id="statut-input" value="<?= htmlspecialchars($article['statut']) ?>">

    <!-- ── Barre supérieure ──────────────────────────────── -->
    <div class="editor-topbar">
        <div class="editor-topbar-left">
            <a href="index.php" class="btn-back">
                <i class="fa-solid fa-chevron-left" style="font-size:.7rem;"></i> Retour
            </a>
            <span class="editor-page-label">Édition du post</span>
            <span class="editor-status-badge" id="status-badge"><?= $statut_actuel ?></span>
        </div>
        <div class="editor-topbar-right">
            <button type="button" class="btn-enregister" onclick="submitForm('brouillon')">Enregistrer</button>
            <button type="button" class="btn-publier"    onclick="submitForm('publie')">Publier</button>
        </div>
    </div>

    <!-- ── Mise en page deux colonnes ───────────────────── -->
    <div class="editor-layout">

        <!-- Colonne principale : éditeur -->
        <div class="editor-main">

            <!-- Titre -->
            <input
                type="text"
                name="titre"
                id="titre-input"
                class="editor-title-input"
                value="<?= htmlspecialchars($article['titre']) ?>"
                placeholder="Titre du post..."
                required
                autocomplete="off"
            >

            <!-- Méta : date + temps de lecture -->
            <div class="editor-meta">
                <span>
                    <i class="fa-regular fa-calendar"></i>
                    <span id="date-display"><?= date('d M Y', strtotime($article['date_publication'])) ?></span>
                </span>
                <span>
                    <i class="fa-regular fa-clock"></i>
                    <span id="reading-time">— min de lecture</span>
                </span>
            </div>

            <!-- Éditeur TinyMCE (contenu pré-rempli) -->
            <textarea name="contenu" id="contenu-editor"><?= htmlspecialchars($article['contenu']) ?></textarea>
        </div>

        <!-- Sidebar : configuration -->
        <div class="editor-sidebar">

            <p class="section-label">Configuration</p>

            <!-- Catégorie -->
            <div class="sidebar-field">
                <label>Catégorie</label>
                <select name="categorie_id" id="categorie-select" class="sf-select">
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"
                            <?= $c['id'] == $article['categorie_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="__new__">＋ Nouvelle catégorie...</option>
                </select>
                <div id="nouvelle-cat-wrap" class="new-cat-wrap" style="display:none;">
                    <input type="text" name="nouvelle_categorie" id="nouvelle-cat-input"
                        class="new-cat-input" placeholder="Nom de la catégorie..." maxlength="60" autocomplete="off">
                    <button type="button" id="nouvelle-cat-confirm" class="btn-cat-confirm">Ajouter</button>
                </div>
            </div>

            <!-- Étiquettes -->
            <div class="sidebar-field">
                <label>Étiquettes</label>
                <div class="tags-wrap" id="tags-wrap">
                    <button type="button" class="btn-add-tag" id="btn-add-tag">+ ajouter</button>
                </div>
                <input type="hidden" name="tags" id="tags-input">
            </div>

            <!-- Slug -->
            <div class="sidebar-field">
                <label>Slug</label>
                <input type="text" name="slug_custom" id="slug-display" class="sf-input"
                    value="<?= htmlspecialchars($article['slug']) ?>" autocomplete="off">
            </div>

            <!-- Aperçu de la carte -->
            <p class="section-label" style="margin-top:24px;">Aperçu de la carte</p>
            <div class="card-preview-box">
                <div class="preview-card-title"  id="preview-title"><?= htmlspecialchars($article['titre']) ?></div>
                <div class="preview-card-excerpt" id="preview-excerpt"><?= htmlspecialchars(mb_substr($article['extrait'], 0, 120)) ?>...</div>
            </div>

        </div>
    </div><!-- /editor-layout -->
</form>

<script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/4.9.11/tinymce.min.js"></script>
<script>
// ── Init TinyMCE ────────────────────────────────────────────
tinymce.init({
    selector: '#contenu-editor',
    language: 'fr_FR',
    menubar: false,
    statusbar: false,
    plugins: 'link lists code',
    toolbar: 'bold italic underline | h2 h3 | bullist numlist | blockquote | link | code',
    height: 480,
    skin: 'lightgray',
    content_css: false,
    content_style: 'body { font-family: Inter, Segoe UI, sans-serif; font-size: 15px; color: #111827; line-height: 1.7; padding: 16px; }',
    setup: function(editor) {
        editor.on('init', function() {
            updateReadingTime();
            updatePreview();
        });
        editor.on('keyup change', function() {
            updateReadingTime();
            updatePreview();
        });
    }
});

// ── Temps de lecture ────────────────────────────────────────
function updateReadingTime() {
    var ed = tinymce.get('contenu-editor');
    if (!ed) return;
    var text  = ed.getContent({format: 'text'}).trim();
    var words = text.split(/\s+/).filter(function(w) { return w.length > 0; }).length;
    var mins  = Math.max(1, Math.ceil(words / 200));
    document.getElementById('reading-time').textContent = mins + ' min de lecture';
}

// ── Aperçu de la carte ─────────────────────────────────────
document.getElementById('titre-input').addEventListener('input', updatePreview);
function updatePreview() {
    var titre = document.getElementById('titre-input').value || 'Titre du post...';
    var ed    = tinymce.get('contenu-editor');
    var text  = ed ? ed.getContent({format: 'text'}).trim() : '';
    var excerpt = text.substring(0, 120) || 'L\'extrait apparaîtra ici...';
    if (text.length > 120) excerpt += '...';
    document.getElementById('preview-title').textContent   = titre;
    document.getElementById('preview-excerpt').textContent = excerpt;
}

// ── Système de tags inline ──────────────────────────────────
var tags = [];

function renderTags() {
    var wrap = document.getElementById('tags-wrap');
    wrap.innerHTML = '';
    tags.forEach(function(tag) {
        var chip = document.createElement('span');
        chip.className = 'tag-chip';
        chip.innerHTML = htmlEscape(tag) + ' <span class="tag-remove" data-tag="' + htmlEscape(tag) + '">×</span>';
        wrap.appendChild(chip);
    });
    var btn = document.createElement('button');
    btn.type = 'button'; btn.className = 'btn-add-tag'; btn.id = 'btn-add-tag';
    btn.textContent = '+ ajouter';
    btn.addEventListener('click', showTagInput);
    wrap.appendChild(btn);
    wrap.querySelectorAll('.tag-remove').forEach(function(el) {
        el.addEventListener('click', function() {
            tags = tags.filter(function(t) { return t !== el.dataset.tag; });
            renderTags(); saveTags();
        });
    });
}

function showTagInput() {
    var wrap = document.getElementById('tags-wrap');
    var btn  = document.getElementById('btn-add-tag');
    if (document.getElementById('tag-inline-input')) return;
    btn.style.display = 'none';
    var input = document.createElement('input');
    input.type = 'text'; input.id = 'tag-inline-input';
    input.className = 'tag-inline-field';
    input.placeholder = 'Étiquette...';
    input.maxLength = 30;
    wrap.insertBefore(input, btn);
    input.focus();

    function confirmTag() {
        var val = input.value.trim();
        if (val && !tags.includes(val)) { tags.push(val); saveTags(); }
        renderTags();
    }
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Enter')  { e.preventDefault(); confirmTag(); }
        if (e.key === 'Escape') { renderTags(); }
    });
    input.addEventListener('blur', function() { setTimeout(confirmTag, 150); });
}

function saveTags() { document.getElementById('tags-input').value = tags.join(','); }
function htmlEscape(s) { return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

document.getElementById('btn-add-tag').addEventListener('click', showTagInput);

// ── Nouvelle catégorie inline ───────────────────────────────
document.getElementById('categorie-select').addEventListener('change', function() {
    var wrap  = document.getElementById('nouvelle-cat-wrap');
    var input = document.getElementById('nouvelle-cat-input');
    if (this.value === '__new__') {
        wrap.style.display = 'flex';
        input.focus();
    } else {
        wrap.style.display = 'none';
        input.value = '';
    }
});

function confirmerNouvelleCategorie() {
    var input  = document.getElementById('nouvelle-cat-input');
    var select = document.getElementById('categorie-select');
    var val    = input.value.trim();
    if (!val) return;
    var opt = select.querySelector('option[value="__new__"]');
    opt.textContent = '✓ ' + val;
    opt.selected = true;
    document.getElementById('nouvelle-cat-wrap').style.display = 'none';
}

document.getElementById('nouvelle-cat-confirm').addEventListener('click', confirmerNouvelleCategorie);
document.getElementById('nouvelle-cat-input').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); confirmerNouvelleCategorie(); }
    if (e.key === 'Escape') {
        document.getElementById('categorie-select').value =
            document.getElementById('categorie-select').options[0].value;
        document.getElementById('nouvelle-cat-wrap').style.display = 'none';
        this.value = '';
    }
});

// ── Soumission du formulaire ────────────────────────────────
function submitForm(statut) {
    document.getElementById('statut-input').value = statut;
    document.getElementById('status-badge').textContent =
        statut === 'publie' ? 'Publication...' : 'Enregistrement...';
    tinymce.triggerSave(); // synchronise le contenu TinyMCE → textarea
    document.getElementById('article-form').submit();
}
</script>
</body>
</html>
