<?php
require('config.php');

/* =====================================================
   1) FILTRES : CATÉGORIE + RECHERCHE
   ===================================================== */

$categorie_id = null;
$categorie_nom = null;

if (isset($_GET['categorie']) && $_GET['categorie'] !== '') {
    $categorie_id = intval($_GET['categorie']);
    
    // Récupérer le nom de la catégorie
    $stmt_cat_name = $pdo->prepare("SELECT nom_categorie FROM categories WHERE id_categorie = ?");
    $stmt_cat_name->execute([$categorie_id]);
    $categorie_nom = $stmt_cat_name->fetchColumn();
}

$search = '';
if (isset($_GET['search']) && $_GET['search'] !== '') {
    $search = trim($_GET['search']);
}

/* =====================================================
   2) RÉCUPÉRATION DES ARTICLES (AVEC FILTRES + PAGINATION)
   ===================================================== */

$where  = " WHERE b.est_publie_blog = 1 ";
$params = [];

if ($categorie_id) {
    $where .= " AND b.categorie_blog = :cat";
    $params[':cat'] = $categorie_id;
}

if ($search !== '') {
    $where .= " AND (b.titre_blog LIKE :search OR b.contenu_blog LIKE :search)";
    $params[':search'] = "%".$search."%";
}

/* ---- 2.1 Paramètres de pagination ---- */
$articlesParPage = 6;
$page = (isset($_GET['page']) && ctype_digit($_GET['page']) && (int)$_GET['page'] > 0)
    ? (int)$_GET['page']
    : 1;

/* ---- 2.2  compte Nombre total d’articles pour les filtres en cours ---- */
$sqlCount = "
    SELECT COUNT(*) 
    FROM blogs b
    $where
";
$stmtCount = $pdo->prepare($sqlCount);
foreach ($params as $key => $value) {
    if ($key === ':cat') {
        $stmtCount->bindValue($key, $value, PDO::PARAM_INT);
    } else {
        $stmtCount->bindValue($key, $value, PDO::PARAM_STR);
    }
}
$stmtCount->execute();
$totalArticles = (int)$stmtCount->fetchColumn();

$totalPages = $totalArticles > 0 ? (int)ceil($totalArticles / $articlesParPage) : 1;
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $articlesParPage;

/* ---- 2.3 Récupération des articles pour la page courante ---- */
$sql = "
    SELECT b.*, c.nom_categorie 
    FROM blogs b
    INNER JOIN categories c ON b.categorie_blog = c.id_categorie
    $where
    ORDER BY b.date_creation_blog DESC
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

// Bind des filtres
foreach ($params as $key => $value) {
    if ($key === ':cat') {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    } else {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
}

// Bind pagination
$stmt->bindValue(':limit', $articlesParPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =====================================================
   2 bis) URL de base pour la pagination (garde les filtres)
   ===================================================== */
$queryParams = [];
if ($categorie_id) {
    $queryParams['categorie'] = $categorie_id;
}
if ($search !== '') {
    $queryParams['search'] = $search;
}
$basePaginationUrl = 'index.php?action=blog';

/* =====================================================
   3) COMMENTAIRES, LIKES & DONS PAR ARTICLE
   ===================================================== */

$comment_counts = [];
$like_counts    = [];
$user_likes     = [];
$don_counts     = []; // nb de dons par article
$don_sums       = []; // total € par article

if (!empty($articles)) {
    $article_ids  = array_column($articles, 'id_blog');
    $placeholders = implode(',', array_fill(0, count($article_ids), '?'));

    /* ---- 3.1 Nombre de commentaires approuvés par article ---- */
    $sqlComments = "
        SELECT id_blog, COUNT(*) AS nb
        FROM commentaires
        WHERE est_approuve = 1
          AND id_blog IN ($placeholders)
        GROUP BY id_blog
    ";
    $stmtCom = $pdo->prepare($sqlComments);
    $stmtCom->execute($article_ids);
    foreach ($stmtCom->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $comment_counts[$row['id_blog']] = (int)$row['nb'];
    }

    /* ---- 3.2 Nombre de likes par article ---- */
    $sqlLikes = "
        SELECT id_blog, COUNT(*) AS nb
        FROM blog_likes
        WHERE id_blog IN ($placeholders)
        GROUP BY id_blog
    ";
    $stmtLikes = $pdo->prepare($sqlLikes);
    $stmtLikes->execute($article_ids);
    foreach ($stmtLikes->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $like_counts[$row['id_blog']] = (int)$row['nb'];
    }

    /* ---- 3.3 Articles déjà likés par l'utilisateur (IP) ---- */
    $ip_user = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $sqlUserLikes = "
        SELECT id_blog
        FROM blog_likes
        WHERE ip_user = ?
          AND id_blog IN ($placeholders)
    ";
    $stmtUserLikes = $pdo->prepare($sqlUserLikes);
    $paramsUser = array_merge([$ip_user], $article_ids);
    $stmtUserLikes->execute($paramsUser);
    foreach ($stmtUserLikes->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $user_likes[$row['id_blog']] = true;
    }

    /* ---- 3.4 Dons par article (table dons) ---- */
    $sqlDons = "
        SELECT id_blog, COUNT(*) AS nb_dons, SUM(montant_don) AS total_dons
        FROM dons
        WHERE id_blog IN ($placeholders)
          AND (etat_don = 'valide' OR etat_don IS NULL)
        GROUP BY id_blog
    ";
    $stmtDons = $pdo->prepare($sqlDons);
    $stmtDons->execute($article_ids);

    foreach ($stmtDons->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $don_counts[$row['id_blog']] = (int)$row['nb_dons'];
        $don_sums[$row['id_blog']]   = (float)$row['total_dons'];
    }
}

/* =====================================================
   4) CATÉGORIES & ARTICLES RÉCENTS
   ===================================================== */

$stmt_cat = $pdo->query("SELECT * FROM categories ORDER BY nom_categorie");
$categories = $stmt_cat->fetchAll(PDO::FETCH_ASSOC);

$stmt_recent = $pdo->query("
    SELECT b.*, c.nom_categorie 
    FROM blogs b
    INNER JOIN categories c ON b.categorie_blog = c.id_categorie
    WHERE b.est_publie_blog = 1
    ORDER BY b.date_creation_blog DESC
    LIMIT 3
");
$articles_recents = $stmt_recent->fetchAll(PDO::FETCH_ASSOC);

/* =====================================================
   5) FONCTIONS UTILITAIRES
   ===================================================== */

function tronquer($texte, $longueur = 100) {
    if (strlen($texte) > $longueur) {
        return substr($texte, 0, $longueur) . '...';
    }
    return $texte;
}

function dateEnFrancais($date) {
    $mois = [
        1 => 'jan.', 2 => 'fév.', 3 => 'mars', 4 => 'avr.',
        5 => 'mai', 6 => 'juin', 7 => 'juil.', 8 => 'août',
        9 => 'sept.', 10 => 'oct.', 11 => 'nov.', 12 => 'déc.'
    ];
    $timestamp = strtotime($date);
    $jour = date('d', $timestamp);
    $moisNum = date('n', $timestamp);
    $annee = date('Y', $timestamp);
    return $jour . ' ' . $mois[$moisNum] . ' ' . $annee;
}

// Couleurs des badges par catégorie
$badge_colors = [
    'primary'   => 'bg-primary',
    'success'   => 'bg-success',
    'warning'   => 'bg-warning',
    'info'      => 'bg-info',
    'danger'    => 'bg-danger',
    'secondary' => 'bg-secondary'
];

// Données pour l'assistant IA
$articles_titres = array_map(function($article) {
    return [
        'titre'     => $article['titre_blog'],
        'categorie' => $article['nom_categorie'],
        'id'        => $article['id_blog']
    ];
}, $articles);

$categories_noms = array_map(function($cat) {
    return $cat['nom_categorie'];
}, $categories);

?>
<?php require_once 'views/FrontOffice/layouts/header.php'; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="views/FrontOffice/blog.css">
<link href="views/style/style.css" rel="stylesheet">
<style>
        /* Blog page specific overrides */
        .bg-primary {
            background: linear-gradient(135deg, #a0ff2bff, #005105ff) !important;
            color: white !important;
        }
        .btn-outline-danger {
            --bs-btn-color:#a0ff2bff;
            --bs-btn-border-color:#a0ff2bff;
            --bs-btn-hover-color: #fff;
            --bs-btn-hover-bg: #a0ff2bff;
            --bs-btn-hover-border-color: #22bc65ff;
            --bs-btn-focus-shadow-rgb: 255, 75, 43;
            --bs-btn-active-color: #2bff5dff;
            --bs-btn-active-bg:#a0ff2bff;
            --bs-btn-active-border-color: #41ff6aff;
            --bs-btn-active-shadow: inset 0 3px 5px rgba(0, 0, 0, 0.125);
            --bs-btn-disabled-color: #2bff32ff;
            --bs-btn-disabled-bg: transparent;
            --bs-btn-disabled-border-color:#a0ff2bff;
            --bs-gradient: none;
        }
        .btn-outline-primary {
            border: 2px solid #a0ff2bff !important;
            color: #a0ff2bff !important;
            background: transparent !important;
        }
        .dropdown-item.active, .dropdown-item:active {
            color: white;
            text-decoration: none;
            background-color: #a0ff2bff;
        }
        .tag.active {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(43, 255, 61, 0.3);
        }
        .blog-card {
            transition: all 0.3s ease;
        }
        .blog-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(43, 255, 135, 0.2);
        }
        .navbar .badge {
            font-size: 0.6em;
            vertical-align: super;
        }
        .categorie-active {
            background: linear-gradient(135deg, #a0ff2bff, #406e4fff);
            color: white;
            border: none;
        }
        .categorie-active:hover {
            background: linear-gradient(135deg, #004007ff, #a0ff2bff);
            color: white;
        }
        /* Styles assistant (comme avant) */
        .assistant-fab {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: linear-gradient(135deg, #a0ff2bff, #41ff4bff);
            color: white;
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            box-shadow: 0 6px 20px rgba(13, 152, 57, 0.4);
            transition: all 0.3s ease;
            z-index: 1001;
            cursor: pointer;
            border: 3px solid white;
        }
        .assistant-fab:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(43, 255, 153, 0.6);
        }
        .assistant-fab i { font-size:24px; }
        .assistant-modal {
            position: fixed;
            bottom: 120px;
            right: 30px;
            width: 350px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            z-index: 1002;
            display: none;
            overflow: hidden;
            border: 1px solid #e8f5e8;
        }
        .assistant-modal.open { display:block; animation: fadeInUp 0.3s ease; }
        @keyframes fadeInUp {
            from { opacity:0; transform: translateY(20px); }
            to { opacity:1; transform: translateY(0); }
        }
        .assistant-header {
            background: linear-gradient(135deg, #a0ff2bff, #168200ff);
            color: white;
            padding: 15px;
            display:flex;
            justify-content:space-between;
            align-items:center;
        }
        .assistant-avatar {
            width: 40px; height:40px;
            background: rgba(255,255,255,0.25);
            border-radius:50%;
            display:flex; align-items:center; justify-content:center;
            font-size:18px; margin-right:12px;
            border:2px solid rgba(255,255,255,0.3);
        }
        .assistant-body { padding:0; max-height:400px; overflow:hidden; }
        .assistant-messages {
            padding:15px; min-height:200px; max-height:250px;
            overflow-y:auto; background:#fafefa;
        }
        .message { margin:8px 0; padding:10px 12px; border-radius:15px;
            max-width:90%; line-height:1.4; animation:fadeIn 0.3s ease; font-size:13px;}
        @keyframes fadeIn {
            from { opacity:0; transform:translateY(5px);}
            to { opacity:1; transform:translateY(0);}
        }
        .bot-message {
            background:white; border:1px solid #e8f5e8;
            border-bottom-left-radius:5px; align-self:flex-start;
            box-shadow:0 1px 4px rgba(147,233,190,0.1);
        }
        .user-message {
            background: linear-gradient(135deg, #a0ff2bff, #036006ff);
            color:white;
            border-bottom-right-radius:5px;
            margin-left:auto;
            box-shadow:0 1px 4px rgba(6, 189, 6, 0.3);
        }
        .quick-actions {
            display:flex; flex-wrap:wrap; gap:6px;
            padding:12px 15px;
            border-top:1px solid #ffe8e8;
            background:#fff8f8;
        }
        .quick-btn {
            background:white; border:1px solid #a0ff2bff;
            border-radius:15px; padding:6px 12px; font-size:10px;
            cursor:pointer; transition:all 0.3s ease;
            color:#d63a2a; font-weight:500;
        }
        .quick-btn:hover {
            background:#a0ff2bff; color:white; border-color:#ff416c;
            transform:translateY(-1px);
        }
        .assistant-input {
            padding:12px 15px; border-top:1px solid #ffe8e8;
            display:flex; gap:8px; align-items:center; background:white;
        }
        .assistant-input .form-control {
            border:1px solid #ffe8e8; border-radius:15px;
            padding:8px 12px; font-size:13px; height:38px;
        }
        .assistant-input .form-control:focus {
            border-color: #a0ff2bff;
            box-shadow:0 0 0 0.2rem rgba(255, 75, 43,0.25);
        }
        .assistant-input .btn {
            background:#a0ff2bff; border:none; border-radius:50%;
            width:36px; height:36px; display:flex;
            align-items:center; justify-content:center;
            transition:all 0.3s ease; font-size:12px;
        }
        .assistant-input .btn:hover { background:#ff416c; transform:scale(1.05);}
        .assistant-overlay {
            position:fixed; top:0; left:0; width:100%; height:100%;
            background:transparent; z-index:1000; display:none;
        }
        .assistant-overlay.active { display:block; }
        /* Indicateur de frappe */
        .typing-dots {
            display: inline-flex;
            gap: 4px;
        }
        .typing-dots span {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #a0ff2bff;
            animation: typing 1.4s infinite;
        }
        .typing-dots span:nth-child(2) {
            animation-delay: 0.2s;
        }
        .typing-dots span:nth-child(3) {
            animation-delay: 0.4s;
        }
        @keyframes typing {
            0%, 60%, 100% {
                transform: translateY(0);
                opacity: 0.7;
            }
            30% {
                transform: translateY(-10px);
                opacity: 1;
            }
        }
        /* Styles pour les suggestions d'articles */
        .article-suggestion {
            background: white;
            border: 1px solid #e8f5e8;
            border-radius: 10px;
            padding: 12px;
            margin: 8px 0;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(147, 197, 114, 0.1);
        }
        .article-suggestion:hover {
            background: #fff8f8;
            border-color: #a0ff2bff;
            transform: translateX(5px);
            box-shadow: 0 4px 8px rgba(255, 75, 43, 0.2);
        }
        .suggestion-title {
            font-weight: 600;
            color: #0b5a04ff;
            font-size: 13px;
            margin-bottom: 5px;
        }
        .suggestion-category {
            font-size: 11px;
            color: #a0ff2bff;
        }
        /* Styles pour les boutons d'action */
        .assistant-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 15px;
        }
        .assistant-action-btn {
            background: #a0ff2bff;
            color: white;
            border: none;
            border-radius: 20px;
            padding: 8px 16px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        .assistant-action-btn:hover {
            background: #04490eff;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(255, 75, 43, 0.3);
        }
    </style>
</head>
<body>

<!-- Assistant IA flottant -->
<!-- <div class="assistant-fab" id="assistantFab" title="Assistant WeConnect">
    <i class="fas fa-robot"></i>
</div> -->
<div class="assistant-modal" id="assistantModal">
    <div class="assistant-header">
        <div class="d-flex align-items-center">
            <div class="assistant-avatar">
                <i class="fas fa-robot"></i>
            </div>
            <div>
                <h6 class="mb-0" style="font-size: 14px;">Assistant WeConnect</h6>
                <small style="font-size: 11px;">Spécialiste en solidarité</small>
            </div>
        </div>
        <button class="close-assistant" onclick="closeAssistant()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div class="assistant-body">
        <div class="assistant-messages" id="assistantMessages">
            <div class="message bot-message">
                👋 Bonjour ! Je peux vous aider à trouver des articles ou répondre à vos questions sur la solidarité !
            </div>
            <div id="typingIndicator" style="display: none;" class="message bot-message">
                <span class="typing-dots">
                    <span>.</span><span>.</span><span>.</span>
                </span>
            </div>
        </div>
        <div class="quick-actions">
            
            <button class="quick-btn" onclick="quickAction('Comment faire un don ?')">💰 Dons</button>
            <button class="quick-btn" onclick="quickAction('articles récents')">📰 Articles</button>
            <button class="quick-btn" onclick="quickAction('catégories')">📂 Catégories</button>
            <button class="quick-btn" onclick="quickAction('solidarité')">🤝 Solidarité</button>
            <button class="quick-btn" onclick="quickAction('bénévolat')">👥 Bénévolat</button>
            <button class="quick-btn" onclick="quickAction('culture')">Culture</button>
        </div>
        <div class="assistant-input">
            <input type="text" class="form-control" placeholder="Posez votre question..." id="assistantInput">
            <button class="btn btn-primary" onclick="sendAssistantMessage()">
                <i class="fas fa-paper-plane"></i>
            </button>
        </div>
    </div>
</div>
<div class="assistant-overlay" id="assistantOverlay" onclick="closeAssistant()"></div>

<!-- Blog Header -->
<div class="container mt-5 pt-4">
    <div class="text-center py-5 mb-4" style="background: linear-gradient(135deg, #a0ff2bff, #006a10ff); border-radius:20px; color:white;">
        <h1 class="display-4 fw-bold mb-3">Blog de solidarité</h1>
        <p class="lead mb-0">Découvrez les initiatives de paix et d'inclusion de notre communauté 🌍</p>
    </div>
</div>

<!-- Main Content -->
<main class="py-5">
    <div class="container">
        <div class="row">
            <!-- Articles -->
            <div class="col-lg-8">

                <!-- Indicateur de filtres actifs -->
                <?php if ($categorie_id || $search !== ''): ?>
                    <div class="alert alert-info mb-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <?php
                                $infos = [];
                                if ($categorie_id && $categorie_nom) {
                                    $infos[] = 'catégorie : <strong>'.htmlspecialchars($categorie_nom).'</strong>';
                                }
                                if ($search !== '') {
                                    $infos[] = 'recherche : <strong>'.htmlspecialchars($search).'</strong>';
                                }
                                ?>
                                Affichage des articles filtrés par
                                <?= implode(' &nbsp;|&nbsp; ', $infos); ?>
                                <span class="badge bg-primary ms-2">
                                    <?= $totalArticles ?> article<?= $totalArticles > 1 ? 's' : '' ?>
                                </span>
                            </div>
                            <div>
                                <a href="index.php?action=blog" class="btn btn-sm btn-outline-primary">
                                    Réinitialiser les filtres
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (empty($articles)): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>
                        Aucun article ne correspond à vos critères pour le moment.
                    </div>
                <?php else: ?>
                <div class="row g-4">
                    <?php 
                    $colors = array_values($badge_colors);
                    foreach ($articles as $index => $article): 
                        $color_class = $colors[$index % count($colors)];
                        $nbComments  = $comment_counts[$article['id_blog']] ?? 0;
                        $nbLikes     = $like_counts[$article['id_blog']]    ?? 0;
                        $liked       = !empty($user_likes[$article['id_blog']]);

                        $nbDons   = $don_counts[$article['id_blog']] ?? 0;
                        $totalDon = $don_sums[$article['id_blog']]   ?? 0.0;
                    ?>
                    <div class="col-md-6">
                        <div class="blog-card border rounded shadow-sm h-100">
                            <?php if (!empty($article['image_blog']) && strlen($article['image_blog'])): ?>
                            <img src="<?= htmlspecialchars($article['image_blog']) ?>" alt="<?= htmlspecialchars($article['titre_blog']) ?>" class="img-fluid rounded-top">
                            <?php else: ?>
                            <img src="https://via.placeholder.com/400x200?text=<?= urlencode($article['titre_blog']) ?>" alt="<?= htmlspecialchars($article['titre_blog']) ?>" class="img-fluid rounded-top">
                            <?php endif; ?>
                            <div class="p-3">
                                <span class="badge <?= $color_class ?> mb-2"><?= htmlspecialchars($article['nom_categorie']) ?></span>
                                <h4 class="mb-2"><?= htmlspecialchars($article['titre_blog']) ?></h4>
                                <p class="text-muted"><?= tronquer(strip_tags($article['contenu_blog']), 120) ?></p>
                                <small class="text-muted d-block mb-1"><?= dateEnFrancais($article['date_creation_blog']) ?></small>

                                <?php if ($nbDons > 0): ?>
                                    <small class="text-success d-block">
                                        <i class="fas fa-hand-holding-heart me-1"></i>
                                        <?= $nbDons ?> don<?= $nbDons > 1 ? 's' : '' ?> —
                                        <?= number_format($totalDon, 2, ',', ' ') ?> €
                                    </small>
                                <?php endif; ?>

                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <div class="d-flex align-items-center">
                                        <!-- 💬 commentaires -->
                                        <span>
                                            <i class="far fa-comment"></i>
                                            <?= $nbComments ?>
                                        </span>
                                        <!-- ❤️ likes -->
                                        <a href="views/FrontOffice/like.php?id=<?= $article['id_blog'] ?>&from=blog"
                                           class="ms-3 text-decoration-none">
                                            <i class="<?= $liked ? 'fas' : 'far' ?> fa-heart"></i>
                                            <?= $nbLikes ?>
                                        </a>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="views/FrontOffice/donate.php?id_blog=<?= $article['id_blog'] ?>" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-hand-holding-heart me-1"></i> Faire un don
                                        </a>
                                        <a href="views/FrontOffice/article.php?id=<?= $article['id_blog'] ?>" class="btn btn-primary btn-sm">
                                            Lire la suite
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Pagination des articles">
                        <ul class="pagination justify-content-center mt-4">
                            <!-- Précédent -->
                            <?php
                            $prevPage = $page - 1;
                            $nextPage = $page + 1;
                            $qs = $queryParams;
                            ?>
                            
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <?php if ($page <= 1): ?>
                                    <span class="page-link">&laquo;</span>
                                <?php else: ?>
                                    <?php
                                    $qs['page'] = $prevPage;
                                    $prevUrl = $basePaginationUrl . '?' . http_build_query($qs);
                                    ?>
                                    <a class="page-link" href="<?= htmlspecialchars($prevUrl) ?>" aria-label="Page précédente">&laquo;</a>
                                <?php endif; ?>
                            </li>

                            <!-- Numéros de pages -->
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php
                                $qs['page'] = $i;
                                $pageUrl = $basePaginationUrl . '?' . http_build_query($qs);
                                ?>
                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= htmlspecialchars($pageUrl) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>

                            <!-- Suivant -->
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <?php if ($page >= $totalPages): ?>
                                    <span class="page-link">&raquo;</span>
                                <?php else: ?>
                                    <?php
                                    $qs['page'] = $nextPage;
                                    $nextUrl = $basePaginationUrl . '?' . http_build_query($qs);
                                    ?>
                                    <a class="page-link" href="<?= htmlspecialchars($nextUrl) ?>" aria-label="Page suivante">&raquo;</a>
                                <?php endif; ?>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>

                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">

                <!-- FILTRE CATÉGORIE + RECHERCHE -->
                <div class="sidebar-widget mb-4 p-3 border rounded shadow-sm">
                    <h4>Filtrer les articles</h4>
                    <form method="get" action="index.php">
                        <input type="hidden" name="action" value="blog">
                        <div class="mb-2">
                            <label for="categorie" class="form-label mb-1">Catégorie</label>
                            <select name="categorie" id="categorie" class="form-select form-select-sm">
                                <option value="">Toutes les catégories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id_categorie'] ?>"
                                        <?= ($categorie_id == $cat['id_categorie']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['nom_categorie']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-2">
                            <label for="search" class="form-label mb-1">Recherche</label>
                            <input type="text"
                                   name="search"
                                   id="search"
                                   class="form-control form-control-sm"
                                   placeholder="Titre, contenu..."
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm w-100 mt-2">
                            <i class="fas fa-filter me-1"></i> Appliquer les filtres
                        </button>

                        <?php if ($categorie_id || $search !== ''): ?>
                            <a href="index.php?action=blog" class="btn btn-link btn-sm w-100 mt-1">
                                Réinitialiser
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- À propos -->
                <div class="sidebar-widget mb-4 p-3 border rounded shadow-sm">
                    <h4>À propos de WeConnect</h4>
                    <p>WeConnect met en relation bénévoles et associations pour créer un impact positif.</p>
                    <button class="btn btn-outline-primary w-100" id="sidebarJoinBtn">Rejoindre notre communauté</button>
                </div>

                <!-- Articles récents -->
                <div class="sidebar-widget mb-4 p-3 border rounded shadow-sm">
                    <h4>Articles récents</h4>
                    <?php foreach ($articles_recents as $recent): ?>
                    <div class="recent-post d-flex mb-3">
                        <?php if (!empty($recent['image_blog'])): ?>
                        <img src="<?= htmlspecialchars($recent['image_blog']) ?>" alt="<?= htmlspecialchars($recent['titre_blog']) ?>" class="me-2 img-fluid" style="width:60px; height:60px; object-fit:cover;">
                        <?php else: ?>
                        <img src="https://via.placeholder.com/60?text=Blog" alt="<?= htmlspecialchars($recent['titre_blog']) ?>" class="me-2 img-fluid" style="width:60px; height:60px; object-fit:cover;">
                        <?php endif; ?>
                        <div>
                            <a href="views/FrontOffice/article.php?id=<?= $recent['id_blog'] ?>" class="text-decoration-none text-dark">
                                <h6 class="mb-0"><?= htmlspecialchars(tronquer($recent['titre_blog'], 50)) ?></h6>
                            </a>
                            <small class="text-muted"><?= dateEnFrancais($recent['date_creation_blog']) ?></small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Événements -->
                <div class="sidebar-widget mb-4 p-3 border rounded shadow-sm">
                    <h4>Événements à venir</h4>
                    <div class="mb-3 border-bottom pb-2">
                        <h5 class="mb-1">Collecte de vêtements d'hiver</h5>
                        <small><i class="far fa-calendar me-1"></i>15 janvier 2026</small><br>
                        <small><i class="fas fa-map-marker-alt me-1"></i>Centre communautaire WeConnect</small>
                    </div>
                    <div class="mb-3 border-bottom pb-2">
                        <h5 class="mb-1">Atelier jardinage urbain</h5>
                        <small><i class="far fa-calendar me-1"></i>22 novembre 2025</small><br>
                        <small><i class="fas fa-map-marker-alt me-1"></i>Jardin partagé du quartier</small>
                    </div>
                    <div>
                        <h5 class="mb-1">Forum de l'emploi solidaire</h5>
                        <small><i class="far fa-calendar me-1"></i>5 décembre 2025</small><br>
                        <small><i class="fas fa-map-marker-alt me-1"></i>Espace WeConnect</small>
                    </div>
                </div>

                <!-- Newsletter -->
                <div class="sidebar-widget p-3 border rounded shadow-sm mb-4">
                    <h4>Restez informé</h4>
                    <div class="input-group">
                        <input type="email" class="form-control" placeholder="Votre email" id="newsletterEmail">
                        <button class="btn btn-primary" id="subscribeBtn">S'abonner</button>
                    </div>
                </div>

                Assistant depuis la sidebar
                <div class="sidebar-widget p-3 border rounded shadow-sm">
                    <h4>💡 Besoin d'aide ?</h4>
                    <p class="small mb-2">Notre assistant IA est là pour vous aider à naviguer dans le blog !</p>
                    <button class="btn btn-outline-primary btn-sm w-100" onclick="openAssistant()">
                        <i class="fas fa-robot me-1"></i> Ouvrir l'assistant
                    </button>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- JavaScript for blog page -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

<script>
  // Données du blog pour l'assistant
  const blogData = {
      articles: <?= json_encode($articles_titres) ?>,
      categories: <?= json_encode($categories_noms) ?>,
      recentArticles: <?= json_encode(array_slice($articles_titres, 0, 3)) ?>
  };
</script>
<script src="views/FrontOffice/blog.js"></script>
<script>// === NOUVELLES FONCTIONS POUR L'ASSISTANT IA ===

// Fonction pour envoyer un message à l'IA
async function sendAssistantMessage() {
    const input = document.getElementById('assistantInput');
    const question = input.value.trim();
    
    if (!question) return;
    
    // Afficher la question de l'utilisateur
    addMessage(question, 'user');
    input.value = '';
    
    // Montrer "l'assistant tape..."
    showTyping(true);
    
    try {
        // Envoyer à notre API
        const response = await fetch('assistant-api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                question: question
            })
        });
        
        const data = await response.json();
        showTyping(false);
        
        // Afficher la réponse
        addMessage(data.reponse, 'bot');
        
    } catch (error) {
        showTyping(false);
        addMessage("Désolé, une erreur s'est produite. Vérifiez votre connexion.", 'bot');
    }
}

// Fonction pour montrer/cacher "typing..."
function showTyping(show) {
    const typing = document.getElementById('typingIndicator');
    if (typing) {
        typing.style.display = show ? 'block' : 'none';
    }
}

// Fonction pour ajouter un message
function addMessage(text, type) {
    const messages = document.getElementById('assistantMessages');
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${type}-message`;
    messageDiv.textContent = text;
    messages.appendChild(messageDiv);
    messages.scrollTop = messages.scrollHeight;
}

// Modifiez aussi la fonction quickAction
function quickAction(action) {
    const input = document.getElementById('assistantInput');
    input.value = action;
    sendAssistantMessage();
}
    </script>

<?php require_once 'views/FrontOffice/layouts/footer.php'; ?>