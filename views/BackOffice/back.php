<?php
// CONFIG PHP / BDD
require('../../config.php');

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ✅ ID d'article pour filtrer les commentaires (si présent dans l'URL)
$comment_article_id = isset($_GET['article_id']) ? (int)$_GET['article_id'] : null;

// DEBUG TEMPORAIRE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("=== DEBUG FORMULAIRE ===");
    error_log("POST reçu à: " . date('Y-m-d H:i:s')); 
    error_log("Données POST: " . print_r($_POST, true));
    error_log("FILES: " . print_r($_FILES, true));
}

/// SUPPRESSION ARTICLE (DELETE) - CORRIGÉ
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    
    try {
        // D'abord supprimer les commentaires associés
        $stmt = $pdo->prepare("DELETE FROM commentaires WHERE id_blog = ?");
        $stmt->execute([$id]);
        
        // Ensuite supprimer l'article
        $stmt = $pdo->prepare("DELETE FROM blogs WHERE id_blog = ?");
        $stmt->execute([$id]);
        
        header("Location: back.php?tab=articles&success=1");
        exit;
        
    } catch (PDOException $e) {
        // En cas d'erreur, rediriger avec message d'erreur
        header("Location: back.php?tab=articles&error=delete_failed");
        exit;
    }
}

// GESTION DES COMMENTAIRES
// Suppression d'un commentaire
if (isset($_GET['delete_comment'])) {
    $comment_id = (int) $_GET['delete_comment'];
    $stmt = $pdo->prepare("DELETE FROM commentaires WHERE id_commentaire = ?");
    $stmt->execute([$comment_id]);
    // ✅ Retourner vers la vue commentaires, en gardant éventuellement le filtre article
    $extra = $comment_article_id ? '&article_id='.$comment_article_id : '';
    header("Location: back.php?tab=comments".$extra);
    exit;
}

// Mettre un commentaire en brouillon/actif
if (isset($_GET['toggle_comment'])) {
    $comment_id = (int) $_GET['toggle_comment'];
    $stmt = $pdo->prepare("UPDATE commentaires SET est_approuve = NOT est_approuve WHERE id_commentaire = ?");
    $stmt->execute([$comment_id]);
    // ✅ Garder le filtre article si présent
    $extra = $comment_article_id ? '&article_id='.$comment_article_id : '';
    header("Location: back.php?tab=comments".$extra);
    exit;
}

// RÉCUPÉRATION ARTICLE À MODIFIER (edit)
$editing = false;
$article_edit = [
    'id_blog'        => '',
    'titre_blog'     => '',
    'contenu_blog'   => '',
    'categorie_blog' => '',
    'est_publie_blog'=> 1,
    'image_blog'     => ''
];

if (isset($_GET['edit'])) {
    $editing = true;
    $id = (int) $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM blogs WHERE id_blog = ?");
    $stmt->execute([$id]);
    $article_edit = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$article_edit) {
        $editing = false;
        $article_edit = [
            'id_blog'        => '',
            'titre_blog'     => '',
            'contenu_blog'   => '',
            'categorie_blog' => '',
            'est_publie_blog'=> 1,
            'image_blog'     => ''
        ];
    }
}

// SAUVEGARDE ARTICLE (CREATE / UPDATE)
$errors = [];

// CORRECTION : Vérifier spécifiquement si le formulaire article a été soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['titre_blog'])) {
    
    // VALIDATION DES CHAMPS
    $titre   = trim($_POST['titre_blog'] ?? '');
    $contenu = trim($_POST['contenu_blog'] ?? '');
    $cat     = trim($_POST['categorie_blog'] ?? '');
    
    // Validation du titre
    if (empty($titre)) {
        $errors['titre_blog'] = "Le titre est obligatoire";
    } elseif (strlen($titre) < 3) {
        $errors['titre_blog'] = "Le titre doit contenir au moins 3 caractères";
    }
    
    // Validation de la catégorie
    if (empty($cat)) {
        $errors['categorie_blog'] = "La catégorie est obligatoire";
    }
    
    // Validation du contenu
    if (empty($contenu)) {
        $errors['contenu_blog'] = "Le contenu est obligatoire";
    } elseif (strlen($contenu) < 10) {
        $errors['contenu_blog'] = "Le contenu doit contenir au moins 10 caractères";
    }

    // RÉCUPÉRATION DE L'ID ET DU STATUT
    $id        = !empty($_POST['id_blog']) ? (int) $_POST['id_blog'] : null;
    $publie    = isset($_POST['est_publie_blog']) ? 1 : 0;
    $cree_par  = 1;

    //  On considère qu'on est en édition si un id existe
    $editing = !empty($id);

    //  GESTION DE L'IMAGE
    // On récupère le nom de l'ancienne image envoyé en hidden
    $oldImage   = $_POST['old_image_blog'] ?? '';
    // Par défaut, on garde la même image (ancienne ou vide si nouvel article sans image)
    $imageName  = $oldImage;

    // Seulement si une nouvelle image est vraiment uploadée, on change
    if (!empty($_FILES['image_blog']['name']) && $_FILES['image_blog']['error'] === UPLOAD_ERR_OK) {
        $tmp  = $_FILES['image_blog']['tmp_name'];
        $name = time() . "_" . basename($_FILES['image_blog']['name']);
        $uploadDir = "../frontoffice/assets/";
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Vérifier le type de fichier
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $fileType = mime_content_type($tmp);
        
        if (in_array($fileType, $allowedTypes)) {
            if (move_uploaded_file($tmp, $uploadDir . $name)) {
                // On utilise la nouvelle image
                $imageName = $name;

                // Optionnel : supprimer l'ancienne image du disque
                if (!empty($oldImage) && file_exists($uploadDir . $oldImage)) {
                    unlink($uploadDir . $oldImage);
                }
            } else {
                $errors['image_blog'] = "Erreur lors de l'upload de l'image";
            }
        } else {
            $errors['image_blog'] = "Type de fichier non autorisé. Formats acceptés: JPEG, PNG, GIF, WebP";
        }
    }

    // Si pas d'erreurs, on sauvegarde
    if (empty($errors)) {
        try {
            if ($id) {
                // MODIFICATION - image_blog toujours mise à jour avec $imageName
                $sql = "UPDATE blogs
                        SET titre_blog = :t,
                            contenu_blog = :c,
                            categorie_blog = :cat,
                            est_publie_blog = :p,
                            image_blog = :img,
                            date_modification_blog = NOW()
                        WHERE id_blog = :id";
                
                $stmt = $pdo->prepare($sql);
                $params = [
                    ':t'   => $titre,
                    ':c'   => $contenu,
                    ':cat' => $cat,
                    ':p'   => $publie,
                    ':img' => $imageName,
                    ':id'  => $id
                ];
                
                $stmt->execute($params);
                
            } else {
                // NOUVEL ARTICLE - CORRIGÉ avec modifie_par_blog
                $sql = "INSERT INTO blogs
                        (titre_blog, contenu_blog, categorie_blog,
                         date_creation_blog, image_blog, est_publie_blog, cree_par_blog, modifie_par_blog)
                        VALUES (:t, :c, :cat, NOW(), :img, :p, :cree_par, :modifie_par)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':t'           => $titre,
                    ':c'           => $contenu,
                    ':cat'         => $cat,
                    ':img'         => $imageName,
                    ':p'           => $publie,
                    ':cree_par'    => $cree_par,
                    ':modifie_par' => $cree_par
                ]);
            }

            // CORRECTION : Redirection avec form=ouvert pour garder le formulaire ouvert
            $redirect_url = "back.php?success=1&tab=articles&form=ouvert";
            if (isset($_GET['page_articles'])) {
                $redirect_url .= "&page_articles=" . $_GET['page_articles'];
            }
            header("Location: " . $redirect_url);
            exit;
            
        } catch (PDOException $e) {
            $errors['general'] = "Erreur lors de la sauvegarde: " . $e->getMessage();
            error_log("Erreur BDD: " . $e->getMessage());
        }
    } else {
        error_log("Erreurs de validation: " . print_r($errors, true));
    }
}

// PAGINATION ARTICLES
$articles_par_page = 5;
$page_articles = isset($_GET['page_articles']) ? max(1, (int)$_GET['page_articles']) : 1;
$offset_articles = ($page_articles - 1) * $articles_par_page;

// Compter le nombre total d'articles
$stmt = $pdo->query("SELECT COUNT(*) as total FROM blogs");
$total_articles = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages_articles = ceil($total_articles / $articles_par_page);

// LISTE DES ARTICLES avec pagination
$stmt = $pdo->prepare("
    SELECT b.*, c.nom_categorie 
    FROM blogs b 
    LEFT JOIN categories c ON b.categorie_blog = c.id_categorie 
    ORDER BY b.date_creation_blog DESC 
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $articles_par_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset_articles, PDO::PARAM_INT);
$stmt->execute();
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compter les commentaires par article
$comment_counts = [];
if (!empty($articles)) {
    $article_ids = array_column($articles, 'id_blog');
    $placeholders = str_repeat('?,', count($article_ids) - 1) . '?';
    $stmt = $pdo->prepare("SELECT id_blog, COUNT(*) as count FROM commentaires WHERE id_blog IN ($placeholders) GROUP BY id_blog");
    $stmt->execute($article_ids);
    $comment_counts_result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($comment_counts_result as $row) {
        $comment_counts[$row['id_blog']] = $row['count'];
    }
}

// Statistiques articles
$articles_publies = $pdo->query("SELECT COUNT(*) as count FROM blogs WHERE est_publie_blog = 1")->fetch(PDO::FETCH_ASSOC)['count'];
$articles_brouillon = $total_articles - $articles_publies;

// ✅ PAGINATION COMMENTAIRES (avec filtre éventuel sur un article)
$commentaires_par_page = 6;
$page_comments = isset($_GET['page_comments']) ? max(1, (int)$_GET['page_comments']) : 1;
$offset_comments = ($page_comments - 1) * $commentaires_par_page;

// ✅ Compter le nombre total de commentaires (tous ou seulement article X)
if ($comment_article_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM commentaires WHERE id_blog = :bid");
    $stmt->execute([':bid' => $comment_article_id]);
} else {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM commentaires");
}
$total_commentaires = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages_comments = max(1, ceil($total_commentaires / $commentaires_par_page));

// ✅ Récupérer les commentaires avec informations des articles (filtrés ou non)
$sql_comments = "
    SELECT c.*, b.titre_blog
    FROM commentaires c 
    LEFT JOIN blogs b ON c.id_blog = b.id_blog 
";
$params_comments = [];

if ($comment_article_id) {
    $sql_comments .= " WHERE c.id_blog = :bid";
    $params_comments[':bid'] = $comment_article_id;
}

$sql_comments .= " ORDER BY c.date_creation_comment DESC 
                   LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql_comments);

foreach ($params_comments as $key => $val) {
    $stmt->bindValue($key, $val, PDO::PARAM_INT);
}
$stmt->bindValue(':limit', $commentaires_par_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset_comments, PDO::PARAM_INT);
$stmt->execute();
$commentaires = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ✅ Statistiques des commentaires (approuvés/en attente) en respectant le filtre
if ($comment_article_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM commentaires WHERE est_approuve = 1 AND id_blog = :bid");
    $stmt->execute([':bid' => $comment_article_id]);
} else {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM commentaires WHERE est_approuve = 1");
}
$commentaires_approuves = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
$commentaires_en_attente = $total_commentaires - $commentaires_approuves;

// LISTE DES CATEGORIES
$stmt = $pdo->query("SELECT * FROM categories ORDER BY nom_categorie");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// État du formulaire
$form_ouvert = isset($_GET['form']) && $_GET['form'] === 'ouvert';
if ($editing) {
    $form_ouvert = true;
}

// Déterminer l'onglet actif
$current_tab = isset($_GET['tab']) ? $_GET['tab'] : 'articles';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Gestion des Blogs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
    --primary-color: #2f5130;      /* vert foncé pour les titres / texte important */
    --secondary-color: #93c572;    /* vert principal */
    --accent-color: #7fb55d;       /* vert hover / accent */
    --light-color: #f5f9f3;        /* arrière-plan général */
    --dark-color: #1d2d1e;
    --success-color: #4caf50;
    --danger-color: #dc3545;
    --warning-color: #ffc107;
    --info-color: #93c572;         /* on reste dans les verts */
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body {
    background: radial-gradient(circle at top left, #e7f4dd, #f7fbf3);
    color: #333;
    display: flex;
    min-height: 100vh;
}

/* Sidebar */
.sidebar {
    width: 250px;
    background: #ffffff;
    color: var(--dark-color);
    height: 100vh;
    position: fixed;
    overflow-y: auto;
    box-shadow: 4px 0 15px rgba(0, 0, 0, 0.04);
}

.sidebar-header {
    padding: 20px;
    text-align: center;
    border-bottom: 1px solid rgba(0, 0, 0, 0.05);
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--primary-color);
}

.sidebar-menu {
    padding: 20px 0;
}

.menu-item {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    color: var(--dark-color);
    text-decoration: none;
    transition: all 0.25s ease;
    border-left: 3px solid transparent;
    font-size: 0.95rem;
}

.menu-item i {
    margin-right: 10px;
    width: 20px;
    text-align: center;
}

.menu-item:hover,
.menu-item.active {
    background: linear-gradient(90deg, rgba(147,197,114,0.12), rgba(147,197,114,0.02));
    color: var(--primary-color);
    border-left-color: var(--secondary-color);
}

/* Main Content */
.main-content {
    flex: 1;
    margin-left: 250px;
    padding: 24px;
}

.page-header {
    margin-bottom: 24px;
}

.page-header h1 {
    color: var(--primary-color);
    font-size: 1.9rem;
    font-weight: 700;
}

/* Stats cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
    margin-bottom: 28px;
}

.stat-card {
    background: linear-gradient(135deg, #ffffff, #f2f9ee);
    padding: 18px 20px;
    border-radius: 14px;
    box-shadow: 0 8px 18px rgba(147, 197, 114, 0.18);
    border: 1px solid rgba(147, 197, 114, 0.3);
    text-align: left;
}

.stat-label {
    font-size: 0.9rem;
    color: #6c757d;
    margin-bottom: 6px;
}

.stat-value {
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--primary-color);
}

/* Tables / blocs */
.table-section {
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
    overflow: hidden;
    border: 1px solid rgba(147, 197, 114, 0.18);
}

.table-header {
    padding: 18px 20px;
    border-bottom: 1px solid #edf3ea;
    background: linear-gradient(90deg, rgba(147,197,114,0.18), rgba(255,255,255,1));
}

.table-header h2 {
    color: var(--primary-color);
    font-size: 1.2rem;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th,
td {
    padding: 12px 14px;
    text-align: left;
    border-bottom: 1px solid #f1f5ef;
    font-size: 0.9rem;
}

th {
    background-color: #f7fbf4;
    font-weight: 600;
    color: var(--primary-color);
}

tr:hover {
    background-color: #f8fbf6;
}

/* Badges */
.badge {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 600;
}

.badge-publié {
    background: #e6f4e2;
    color: #2e7d32;
}

.badge-brouillon {
    background: #fff4d9;
    color: #b76a00;
}

/* Boutons généraux */
.btn {
    display: inline-flex;
    align-items: center;
    padding: 7px 12px;
    border-radius: 999px;
    text-decoration: none;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.2s ease;
    border: none;
    gap: 6px;
}

.btn-modifier {
    background: var(--secondary-color);
    color: #ffffff;
}

.btn-modifier:hover {
    background: var(--accent-color);
}

.btn-supprimer {
    background: var(--danger-color);
    color: #ffffff;
}

.btn-supprimer:hover {
    background: #c82333;
}

.btn-comment {
    background: #e8f3df;
    color: var(--primary-color);
}

.btn-comment:hover {
    background: #dbeed0;
    color: var(--primary-color);
}

.comment-badge {
    background: #ffffff;
    color: var(--secondary-color);
    border-radius: 999px;
    min-width: 20px;
    height: 20px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
}

/* Formulaire */
.form-section {
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
    padding: 20px 22px;
    margin-bottom: 28px;
    border: 1px solid rgba(147, 197, 114, 0.18);
    display: <?= $form_ouvert ? 'block' : 'none' ?>;
}

.form-section h2 {
    color: var(--primary-color);
    margin-bottom: 18px;
    font-size: 1.2rem;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    font-weight: 600;
    color: var(--primary-color);
    font-size: 0.9rem;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 10px 11px;
    border: 1px solid #d7e3cf;
    border-radius: 10px;
    font-size: 0.9rem;
    background: #fbfdf9;
    transition: all 0.2s ease;
}

.form-group textarea {
    min-height: 120px;
    resize: vertical;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--secondary-color);
    box-shadow: 0 0 0 2px rgba(147, 197, 114, 0.25);
    background: #ffffff;
}

.checkbox-container {
    display: flex;
    align-items: center;
    margin-bottom: 18px;
    font-size: 0.9rem;
}

.checkbox-container input {
    margin-right: 8px;
}

.button-group {
    display: flex;
    gap: 10px;
}

.button-group button {
    background: var(--secondary-color);
    color: #ffffff;
    border: none;
    padding: 9px 20px;
    border-radius: 999px;
    cursor: pointer;
    font-size: 0.95rem;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: background 0.2s ease, transform 0.1s ease;
}

.button-group button:hover {
    background: var(--accent-color);
    transform: translateY(-1px);
}

.cancel-link {
    display: inline-flex;
    align-items: center;
    padding: 9px 16px;
    background: #f3f7ef;
    color: #6b7570;
    border-radius: 999px;
    text-decoration: none;
    font-size: 0.9rem;
}

.cancel-link:hover {
    background: #e4efe0;
}

/* Bouton ouvrir/fermer formulaire */
.toggle-form-btn {
    background: var(--secondary-color);
    color: #ffffff;
    border: none;
    padding: 10px 18px;
    border-radius: 999px;
    cursor: pointer;
    font-size: 0.95rem;
    margin-bottom: 18px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: background 0.2s ease, transform 0.1s ease;
}

.toggle-form-btn:hover {
    background: var(--accent-color);
    transform: translateY(-1px);
}

/* Alerts */
.alert-success {
    background: #e3f4de;
    color: #275a2b;
    padding: 10px 14px;
    border-radius: 10px;
    margin-bottom: 18px;
    border: 1px solid #c8e6c9;
    font-size: 0.9rem;
}

.alert-error {
    background: #fde4e7;
    color: #7a1a21;
    padding: 10px 14px;
    border-radius: 10px;
    margin-bottom: 18px;
    border: 1px solid #f5c6cb;
    font-size: 0.9rem;
}

/* Empty state */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #7c8478;
}

.empty-state i {
    font-size: 2.4rem;
    margin-bottom: 12px;
    color: #dbe7d3;
}

/* Tabs */
.tabs {
    display: flex;
    margin-bottom: 18px;
    border-bottom: 1px solid #dfe9d8;
}

.tab {
    padding: 10px 20px;
    background: none;
    border: none;
    cursor: pointer;
    font-size: 0.95rem;
    border-bottom: 3px solid transparent;
    transition: all 0.2s ease;
    color: #7a8475;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.tab.active {
    border-bottom-color: var(--secondary-color);
    color: var(--primary-color);
    font-weight: 600;
}

.tab:hover {
    background: #f5faf1;
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
}

/* Commentaires */
.comment-item {
    border: 1px solid #e0ebd7;
    border-radius: 12px;
    padding: 14px 16px;
    margin: 12px 16px;
    background: #ffffff;
}

.comment-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 6px;
}

.comment-author {
    font-weight: 600;
    color: var(--primary-color);
}

.comment-date {
    color: #889482;
    font-size: 0.85rem;
}

.comment-article {
    color: #5c7a4f;
    font-size: 0.85rem;
    margin-bottom: 6px;
}

.comment-content {
    color: #3e4a3d;
    line-height: 1.5;
    margin-bottom: 10px;
    font-size: 0.9rem;
}

.comment-actions {
    display: flex;
    gap: 8px;
}

.btn-moderation {
    padding: 6px 12px;
    border-radius: 999px;
    border: none;
    cursor: pointer;
    font-size: 0.8rem;
    transition: background 0.2s ease, transform 0.1s ease;
}

.btn-approve {
    background: #e0f3dd;
    color: #2e7d32;
}

.btn-approve:hover {
    background: #c7eac3;
    transform: translateY(-1px);
}

.btn-reject {
    background: #fde4e7;
    color: #c62828;
}

.btn-reject:hover {
    background: #f8ccd1;
    transform: translateY(-1px);
}

.comment-status {
    display: inline-block;
    padding: 3px 9px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 600;
    margin-left: 6px;
}

.status-approved {
    background: #e3f4de;
    color: #275a2b;
}

.status-pending {
    background: #fff4d9;
    color: #8a5a00;
}

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 20px 0;
    gap: 8px;
}

.pagination a,
.pagination span {
    padding: 7px 12px;
    border: 1px solid #dde7d4;
    border-radius: 999px;
    text-decoration: none;
    color: #55614f;
    font-size: 0.85rem;
    transition: all 0.2s ease;
}

.pagination a:hover {
    background: #eef6e7;
}

.pagination .current {
    background: var(--secondary-color);
    color: #ffffff;
    border-color: var(--secondary-color);
}

.pagination .disabled {
    color: #c3c9be;
    pointer-events: none;
}

/* Erreurs formulaire */
.error-message {
    color: var(--danger-color);
    font-size: 0.8rem;
    margin-top: 3px;
    display: block;
}

.input-error {
    border-color: var(--danger-color) !important;
    background: #fff8f8;
}
    </style>
</head>
<body>
    
    <div class="sidebar">
        <div class="sidebar-header">
            Admin Panel
        </div>
        <nav class="sidebar-menu">
            <a href="backoffice.html" class="menu-item">
                <i class="fas fa-chart-line"></i>
                <span>Tableau de Bord</span>
            </a>
            <a href="#" class="menu-item ">
                <i class="fas fa-users"></i>
                <span>Participants</span>
            </a>
            <a href="#" class="menu-item">
                <i class="fas fa-project-diagram"></i>
                <span>Projects</span>
            </a>
            <a href="#" class="menu-item active">
                <i class="fas fa-building"></i>
                <span>Blogs</span>
            </a>
            <a href="#" class="menu-item">
                <i class="fas fa-users"></i>
                <span>Associations</span>
            </a>
            <a href="#" class="menu-item">
                <i class="fas fa-calendar-alt"></i>
                <span>Calendrier</span>
            </a>
            <a href="#" class="menu-item">
                <i class="fas fa-cog"></i>
                <span>Paramètres</span>
            </a>
        </nav>
    </div>

    <div class="main-content">
        <div class="page-header">
            <h1>Gestion des Blogs et Commentaires</h1>
        </div>

        <!-- Messages de succès/erreur -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle"></i> Opération effectuée avec succès !
            </div>
        <?php endif; ?>

        <?php if (isset($errors['general'])): ?>
            <div class="alert-error">
                <i class="fas fa-exclamation-circle"></i> <?= $errors['general'] ?>
            </div>
        <?php endif; ?>

        <!-- Onglets -->
        <div class="tabs">
            <button class="tab <?= $current_tab === 'articles' ? 'active' : '' ?>" onclick="switchTab('articles')">
                <i class="fas fa-newspaper"></i> Articles (<?= $total_articles ?>)
            </button>
            <button class="tab <?= $current_tab === 'comments' ? 'active' : '' ?>" onclick="switchTab('comments')">
                <i class="fas fa-comments"></i> Commentaires (<?= $total_commentaires ?>)
            </button>
        </div>

        <!-- Contenu des onglets -->
        <div id="articles-tab" class="tab-content <?= $current_tab === 'articles' ? 'active' : '' ?>">
            <!-- Stats Cards pour les articles -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Blogs créés</div>
                    <div class="stat-value"><?= $total_articles ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Blogs publiés</div>
                    <div class="stat-value"><?= $articles_publies ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Brouillons</div>
                    <div class="stat-value"><?= $articles_brouillon ?></div>
                </div>
            </div>

            <!-- Bouton pour ouvrir/fermer le formulaire -->
            <button class="toggle-form-btn" onclick="toggleForm()">
                <i class="fas fa-<?= $form_ouvert ? 'minus' : 'plus' ?>"></i>
                <?= $form_ouvert ? 'Fermer le formulaire' : 'Nouvel article' ?>
            </button>

            <div class="form-section" id="formSection">
                <h2>
                    <i class="fas fa-<?= $editing ? 'edit' : 'plus-circle' ?>"></i> 
                    <?= $editing ? 'Modifier un article' : 'Nouvel article' ?>
                </h2>
                <!-- CORRECTION : Ajout de form=ouvert dans l'action -->
                <form method="post" action="back.php?tab=articles<?= isset($_GET['page_articles']) ? '&page_articles=' . $_GET['page_articles'] : '' ?><?= $form_ouvert ? '&form=ouvert' : '' ?>" enctype="multipart/form-data">
                    <input type="hidden" name="id_blog" value="<?= htmlspecialchars($article_edit['id_blog']) ?>">

                    <div class="form-group">
                        <label>Titre de l'article *</label>
                        <input type="text" name="titre_blog"
                               placeholder="Entrez le titre de votre article"
                               value="<?= htmlspecialchars($_POST['titre_blog'] ?? $article_edit['titre_blog']) ?>"
                               class="<?= isset($errors['titre_blog']) ? 'input-error' : '' ?>">
                        <?php if (isset($errors['titre_blog'])): ?>
                            <span class="error-message"><?= $errors['titre_blog'] ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label>Catégorie *</label>
                        <select name="categorie_blog" class="<?= isset($errors['categorie_blog']) ? 'input-error' : '' ?>">
                            <option value="">Choisir une catégorie</option>
                            <?php foreach ($categories as $categorie): ?>
                            <option value="<?= $categorie["id_categorie"] ?>" 
                                    <?= ($categorie["id_categorie"] == ($_POST['categorie_blog'] ?? $article_edit['categorie_blog'])) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($categorie["nom_categorie"]) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['categorie_blog'])): ?>
                            <span class="error-message"><?= $errors['categorie_blog'] ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label>Contenu de l'article *</label>
                        <textarea name="contenu_blog"
                                  placeholder="Rédigez le contenu de votre article..."
                                  class="<?= isset($errors['contenu_blog']) ? 'input-error' : '' ?>"><?= htmlspecialchars($_POST['contenu_blog'] ?? $article_edit['contenu_blog']) ?></textarea>
                        <?php if (isset($errors['contenu_blog'])): ?>
                            <span class="error-message"><?= $errors['contenu_blog'] ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="checkbox-container">
                        <input type="checkbox" name="est_publie_blog" id="publier"
                               <?= !empty($_POST['est_publie_blog'] ?? $article_edit['est_publie_blog']) ? 'checked' : '' ?>>
                        <label for="publier">Publier immédiatement cet article</label>
                    </div>

                    <div class="form-group mb-3">
                        <label>Image du blog</label>

                        <!-- On garde toujours le nom de l'ancienne image -->
                        <input type="hidden" name="old_image_blog"
                               value="<?= htmlspecialchars($_POST['old_image_blog'] ?? ($article_edit['image_blog'] ?? '')) ?>">

                        <input type="file" name="image_blog" accept="image/*" class="form-control">
                       
                        <?php if (isset($errors['image_blog'])): ?>
                            <span class="error-message"><?= $errors['image_blog'] ?></span>
                        <?php endif; ?>

                        <?php if (!empty($article_edit['image_blog'])): ?>
                            <div style="margin-top: 10px;">
                                <img src="../frontoffice/assets/<?= htmlspecialchars($article_edit['image_blog']) ?>" 
                                    style="max-width:150px; border-radius:6px;">
                                <p style="font-size: 12px; color: #666;">Image actuelle</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="button-group">
                        <button type="submit">
                            <i class="fas fa-save"></i> <?= $editing ? 'Mettre à jour' : 'Créer' ?>
                        </button>
                        <?php if ($editing): ?>
                        <a href="back.php?tab=articles" class="cancel-link">
                            <i class="fas fa-times"></i> Annuler
                        </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Table Section -->
            <div class="table-section">
                <div class="table-header">
                    <h2>Liste des Blogs (Page <?= $page_articles ?> sur <?= $total_pages_articles ?>)</h2>
                </div>

                <?php if (empty($articles)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Aucun blog pour l'instant</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>ID</th>
                                <th>Nom du blog</th>
                                <th>Catégorie</th>
                                <th>Date création</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($articles as $a): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($a['image_blog'])): ?>
                                        <img src="../frontoffice/assets/<?= htmlspecialchars($a['image_blog']) ?>" 
                                            style="width:70px; height:50px; object-fit:cover; border-radius:6px;">
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td><?= $a['id_blog'] ?></td>
                                <td><?= htmlspecialchars($a['titre_blog']) ?></td>
                                <td><?= htmlspecialchars($a['nom_categorie']) ?></td>
                                <td><?= date('d/m/Y', strtotime($a['date_creation_blog'])) ?></td>
                                <td>
                                    <span class="badge badge-<?= $a['est_publie_blog'] ? 'publié' : 'brouillon' ?>">
                                        <?= $a['est_publie_blog'] ? 'Publié' : 'Brouillon' ?>
                                    </span>
                                </td>
                                <td>
                                    <a class="btn btn-modifier" href="back.php?edit=<?= $a['id_blog'] ?>&page_articles=<?= $page_articles ?>&tab=articles">
                                        <i class="fas fa-edit"></i> Modifier
                                    </a>
                                    <a class="btn btn-supprimer"
                                       href="back.php?delete=<?= $a['id_blog'] ?>&page_articles=<?= $page_articles ?>&tab=articles"
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet article ?');">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                    <!-- Bouton qui passe l'article dans l'onglet commentaires -->
                                    <a class="btn btn-comment" href="back.php?tab=comments&article_id=<?= $a['id_blog'] ?>" title="Voir les commentaires">
                                        <i class="fas fa-comments"></i>
                                        <?php if (isset($comment_counts[$a['id_blog']]) && $comment_counts[$a['id_blog']] > 0): ?>
                                            <span class="comment-badge"><?= $comment_counts[$a['id_blog']] ?></span>
                                        <?php endif; ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Pagination -->
                    <?php if ($total_pages_articles > 1): ?>
                    <div class="pagination">
                        <?php if ($page_articles > 1): ?>
                            <a href="back.php?tab=articles&page_articles=<?= $page_articles - 1 ?><?= $form_ouvert ? '&form=ouvert' : '' ?>">
                                <i class="fas fa-chevron-left"></i> Précédent
                            </a>
                        <?php else: ?>
                            <span class="disabled"><i class="fas fa-chevron-left"></i> Précédent</span>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages_articles; $i++): ?>
                            <?php if ($i == $page_articles): ?>
                                <span class="current"><?= $i ?></span>
                            <?php else: ?>
                                <a href="back.php?tab=articles&page_articles=<?= $i ?><?= $form_ouvert ? '&form=ouvert' : '' ?>"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page_articles < $total_pages_articles): ?>
                            <a href="back.php?tab=articles&page_articles=<?= $page_articles + 1 ?><?= $form_ouvert ? '&form=ouvert' : '' ?>">
                                Suivant <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php else: ?>
                            <span class="disabled">Suivant <i class="fas fa-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div id="comments-tab" class="tab-content <?= $current_tab === 'comments' ? 'active' : '' ?>">

            <?php if ($comment_article_id): ?>
                <!--  Bandeau d'info quand on filtre par article -->
                
            <?php endif; ?>

            <!-- Stats Cards pour les commentaires -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Total commentaires</div>
                    <div class="stat-value"><?= $total_commentaires ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Commentaires approuvés</div>
                    <div class="stat-value"><?= $commentaires_approuves ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">En attente</div>
                    <div class="stat-value"><?= $commentaires_en_attente ?></div>
                </div>
            </div>

            <!-- Liste des commentaires -->
            <div class="table-section">
                <div class="table-header">
                    <h2>Gestion des Commentaires (Page <?= $page_comments ?> sur <?= $total_pages_comments ?>)</h2>
                </div>

                <?php if (empty($commentaires)): ?>
                    <div class="empty-state">
                        <i class="fas fa-comments"></i>
                        <p>Aucun commentaire pour l'instant</p>
                    </div>
                <?php else: ?>
                    <div class="comments-list">
                        <?php foreach ($commentaires as $comment): ?>
                            <div class="comment-item">
                                <div class="comment-header">
                                    <div class="comment-author">
                                        <?= htmlspecialchars($comment['auteur_comment'] ?? 'Anonyme') ?>
                                        <span class="comment-status <?= $comment['est_approuve'] ? 'status-approved' : 'status-pending' ?>">
                                            <?= $comment['est_approuve'] ? 'Approuvé' : 'En attente' ?>
                                        </span>
                                    </div>
                                    <div class="comment-date">
                                        <?= date('d/m/Y H:i', strtotime($comment['date_creation_comment'])) ?>
                                    </div>
                                </div>
                                
                                <?php if (!empty($comment['titre_blog'])): ?>
                                    <div class="comment-article">
                                        <i class="fas fa-file-alt"></i>
                                        Article : <?= htmlspecialchars($comment['titre_blog']) ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="comment-content">
                                    <?= nl2br(htmlspecialchars($comment['contenu_comment'])) ?>
                                </div>
                                
                                <div class="comment-actions">
                                    <button class="btn-moderation btn-approve" 
                                            onclick="toggleComment(<?= $comment['id_commentaire'] ?>)">
                                        <i class="fas fa-<?= $comment['est_approuve'] ? 'ban' : 'check' ?>"></i>
                                        <?= $comment['est_approuve'] ? 'Désapprouver' : 'Approuver' ?>
                                    </button>
                                    
                                    <button class="btn-moderation btn-reject" 
                                            onclick="deleteComment(<?= $comment['id_commentaire'] ?>)">
                                        <i class="fas fa-trash"></i> Supprimer
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination pour les commentaires -->
                    <?php if ($total_pages_comments > 1): ?>
                    <div class="pagination">
                        <?php
                            //  Garder le filtre article dans les liens de pagination s'il est actif
                            $articleFilterParam = $comment_article_id ? '&article_id='.$comment_article_id : '';
                        ?>
                        <?php if ($page_comments > 1): ?>
                            <a href="back.php?tab=comments&page_comments=<?= $page_comments - 1 ?><?= $articleFilterParam ?>">
                                <i class="fas fa-chevron-left"></i> Précédent
                            </a>
                        <?php else: ?>
                            <span class="disabled"><i class="fas fa-chevron-left"></i> Précédent</span>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages_comments; $i++): ?>
                            <?php if ($i == $page_comments): ?>
                                <span class="current"><?= $i ?></span>
                            <?php else: ?>
                                <a href="back.php?tab=comments&page_comments=<?= $i ?><?= $articleFilterParam ?>"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page_comments < $total_pages_comments): ?>
                            <a href="back.php?tab=comments&page_comments=<?= $page_comments + 1 ?><?= $articleFilterParam ?>">
                                Suivant <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php else: ?>
                            <span class="disabled">Suivant <i class="fas fa-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // transmettre les variables PHP vers JS
        window.currentTab = '<?= $current_tab ?>';
        window.editing = <?= $editing ? 'true' : 'false' ?>;
        
        function switchTab(tabName) {
            // Masquer tous les contenus d'onglets
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Désactiver tous les onglets
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Activer l'onglet sélectionné
            document.getElementById(tabName + '-tab').classList.add('active');
            document.querySelector('.tab[onclick="switchTab(\'' + tabName + '\')"]').classList.add('active');
            
            // Mettre à jour l'URL sans recharger la page
            const url = new URL(window.location);
            url.searchParams.set('tab', tabName);
            window.history.pushState({}, '', url);
        }
        
        function toggleForm() {
            const formSection = document.getElementById('formSection');
            const toggleBtn = document.querySelector('.toggle-form-btn');
            
            if (formSection.style.display === 'none' || formSection.style.display === '') {
                formSection.style.display = 'block';
                toggleBtn.innerHTML = '<i class="fas fa-minus"></i> Fermer le formulaire';
            } else {
                formSection.style.display = 'none';
                toggleBtn.innerHTML = '<i class="fas fa-plus"></i> Nouvel article';
            }
        }
        
        function toggleComment(commentId) {
            window.location.href = 'back.php?toggle_comment=' + commentId + '&tab=comments<?= $comment_article_id ? '&article_id='.$comment_article_id : '' ?>';
        }
        
        function deleteComment(commentId) {
            if (confirm('Êtes-vous sûr de vouloir supprimer ce commentaire ?')) {
                window.location.href = 'back.php?delete_comment=' + commentId + '&tab=comments<?= $comment_article_id ? '&article_id='.$comment_article_id : '' ?>';
            }
        }
    </script>

</body>
</html>