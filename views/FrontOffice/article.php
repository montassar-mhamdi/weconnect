<?php
require('../../config.php');
// ===========================================
// CONNEXION BDD ET RÉCUPÉRATION DE L'ARTICLE
// ===========================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Récupérer l'ID de l'article depuis l'URL
$article_id = $_GET['id'] ?? 0;

if (!$article_id) {
    header("Location: blog.php");
    exit;
}

try {
    // Récupérer l'article avec sa catégorie
    $stmt = $pdo->prepare("
        SELECT b.*, c.nom_categorie 
        FROM blogs b
        INNER JOIN categories c ON b.categorie_blog = c.id_categorie
        WHERE b.id_blog = ? AND b.est_publie_blog = 1
    ");
    $stmt->execute([$article_id]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$article) {
        die("Article non trouvé ou non publié");
    }

    // ================================
    // MISE À JOUR DU COMPTEUR DE VUES
    // ================================
    try {
        $stmtUpdateView = $pdo->prepare("UPDATE blogs SET vues_blog = vues_blog + 1 WHERE id_blog = ?");
        $stmtUpdateView->execute([$article_id]);

        // Mettre à jour la valeur locale pour l'affichage
        if (!isset($article['vues_blog'])) {
            $article['vues_blog'] = 0;
        }
        $article['vues_blog'] = (int)$article['vues_blog'] + 1;
    } catch (PDOException $e) {
        // Optionnel : logger l'erreur
    }

    // ================================
    // SYSTÈME DE LIKES / J'AIME
    // ================================
    $ip_user = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    // Nombre total de likes pour cet article
    $stmtLikes = $pdo->prepare("SELECT COUNT(*) AS nb FROM blog_likes WHERE id_blog = ?");
    $stmtLikes->execute([$article_id]);
    $likeRow = $stmtLikes->fetch(PDO::FETCH_ASSOC);
    $likesCount = (int) ($likeRow['nb'] ?? 0);

    // Savoir si l'utilisateur actuel a liké cet article
    $stmtUserLike = $pdo->prepare("SELECT id_like FROM blog_likes WHERE id_blog = ? AND ip_user = ?");
    $stmtUserLike->execute([$article_id, $ip_user]);
    $userHasLiked = (bool) $stmtUserLike->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die('Erreur : ' . $e->getMessage());
}

// ===========================================
// TRAITEMENT DU FORMULAIRE DE COMMENTAIRE
// ===========================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Commentaire principal
    if (isset($_POST['submit_comment'])) {
        $nom = htmlspecialchars(trim($_POST['name']));
        $email = htmlspecialchars(trim($_POST['email']));
        $comment_text = htmlspecialchars(trim($_POST['comment']));
        
        // Validation des champs obligatoires
        if (empty($nom) || empty($comment_text)) {
            $error_message = "Erreur : Le nom et le commentaire sont obligatoires.";
        } 
        // Validation de l'email si fourni
        else if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Erreur : Format d'email invalide.";
        }
        // Validation de la longueur du commentaire
        else if (strlen($comment_text) > 500) {
            $error_message = "Erreur : Le commentaire ne peut pas dépasser 500 caractères.";
        }
        else {
            try {
                // Préparation de la requête d'insertion avec modération
                $sql = "INSERT INTO commentaires (
                    id_blog, 
                    auteur_comment, 
                    contenu_comment, 
                    date_creation_comment,
                    est_approuve
                ) VALUES (
                    :id_blog, 
                    :auteur, 
                    :contenu, 
                    NOW(),
                    1
                )";
                
                $stmt = $pdo->prepare($sql);
                
                // Liaison des paramètres
                $stmt->bindParam(':id_blog', $article_id, PDO::PARAM_INT);
                $stmt->bindParam(':auteur', $nom, PDO::PARAM_STR);
                $stmt->bindParam(':contenu', $comment_text, PDO::PARAM_STR);
                
                // Exécution de la requête
                if ($stmt->execute()) {
                    // REDIRECTION POUR ÉVITER LA RE-SOUMISSION
                    header("Location: ?id=" . $article_id . "&success=1");
                    exit;
                } else {
                    $error_message = "Erreur lors de la publication du commentaire.";
                }
                
            } catch(PDOException $e) {
                $error_message = "Erreur d'insertion : " . $e->getMessage();
            }
        }
    }
    
    // Réponse à un commentaire
    if (isset($_POST['submit_reply'])) {
        $reply_nom = htmlspecialchars(trim($_POST['reply_name']));
        $reply_comment_text = htmlspecialchars(trim($_POST['reply_comment']));
        $parent_id = intval($_POST['parent_id']);
        
        if (empty($reply_nom) || empty($reply_comment_text)) {
            $error_message = "Erreur : Le nom et la réponse sont obligatoires.";
        } 
        // Validation de la longueur de la réponse
        else if (strlen($reply_comment_text) > 500) {
            $error_message = "Erreur : La réponse ne peut pas dépasser 500 caractères.";
        }
        else {
            try {
                $sql = "INSERT INTO commentaires (
                    id_blog, 
                    auteur_comment, 
                    contenu_comment, 
                    date_creation_comment,
                    parent_id,
                    est_approuve
                ) VALUES (
                    :id_blog, 
                    :auteur, 
                    :contenu, 
                    NOW(),
                    :parent_id,
                    1
                )";
                
                $stmt = $pdo->prepare($sql);
                $stmt->bindParam(':id_blog', $article_id, PDO::PARAM_INT);
                $stmt->bindParam(':auteur', $reply_nom, PDO::PARAM_STR);
                $stmt->bindParam(':contenu', $reply_comment_text, PDO::PARAM_STR);
                $stmt->bindParam(':parent_id', $parent_id, PDO::PARAM_INT);
                
                if ($stmt->execute()) {
                    // REDIRECTION POUR ÉVITER LA RE-SOUMISSION
                    header("Location: ?id=" . $article_id . "&success=1");
                    exit;
                }
                
            } catch(PDOException $e) {
                $error_message = "Erreur d'insertion de la réponse : " . $e->getMessage();
            }
        }
    }
}

// ===========================================
// AFFICHAGE DU MESSAGE DE SUCCÈS APRÈS REDIRECTION
// ===========================================
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success_message = "Votre commentaire a été publié avec succès !";
}

// ===========================================
// PAGINATION ET RÉCUPÉRATION DES COMMENTAIRES
// ===========================================
$comments_per_page = 3;
$current_page = $_GET['page'] ?? 1;
$offset = ($current_page - 1) * $comments_per_page;

try {
    // VÉRIFIER SI LES NOUVEAUX CHAMPS EXISTENT
    $test_columns = $pdo->query("SHOW COLUMNS FROM commentaires LIKE 'est_approuve'")->fetch();
    
    if ($test_columns) {
        // AVEC les nouveaux champs
        $count_sql = "SELECT COUNT(*) as total 
                      FROM commentaires 
                      WHERE id_blog = ? 
                        AND (parent_id IS NULL OR parent_id = 0) 
                        AND est_approuve = 1";
        $select_sql = "SELECT id_commentaire, auteur_comment, contenu_comment, date_creation_comment 
                       FROM commentaires 
                       WHERE id_blog = ? 
                         AND (parent_id IS NULL OR parent_id = 0) 
                         AND est_approuve = 1 
                       ORDER BY date_creation_comment DESC 
                       LIMIT ? OFFSET ?";
    } else {
        // SANS les nouveaux champs (version simple)
        $count_sql = "SELECT COUNT(*) as total FROM commentaires WHERE id_blog = ?";
        $select_sql = "SELECT id_commentaire, auteur_comment, contenu_comment, date_creation_comment 
                       FROM commentaires 
                       WHERE id_blog = ? 
                       ORDER BY date_creation_comment DESC 
                       LIMIT ? OFFSET ?";
    }
    
    // Compter le nombre total de commentaires
    $stmt_count = $pdo->prepare($count_sql);
    $stmt_count->execute([$article_id]);
    $total_comments = $stmt_count->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_comments / $comments_per_page);
    
    // Corriger la page actuelle si elle dépasse le total
    if ($current_page > $total_pages && $total_pages > 0) {
        $current_page = 1;
        $offset = 0;
    }
    
    // Récupérer les commentaires parents AVEC PAGINATION
    $stmt_parents = $pdo->prepare($select_sql);
    $stmt_parents->bindValue(1, $article_id, PDO::PARAM_INT);
    $stmt_parents->bindValue(2, $comments_per_page, PDO::PARAM_INT);
    $stmt_parents->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt_parents->execute();
    
    $commentaires_parents = $stmt_parents->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les réponses (version simplifiée)
    $replies_by_parent = [];
    
} catch(PDOException $e) {
    $commentaires_parents = [];
    $replies_by_parent = [];
    $total_pages = 1;
    $total_comments = 0;
}

// ===========================================
// URLS DE PARTAGE
// ===========================================
$current_url = "https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
$article_title = htmlspecialchars($article['titre_blog']);
$article_description = "Découvrez cet article de notre communauté solidaire WeConnect";

// URLs de partage
$twitter_url = "https://twitter.com/intent/tweet?text=" . urlencode($article_title) . "&url=" . urlencode($current_url);
$facebook_url = "https://www.facebook.com/sharer/sharer.php?u=" . urlencode($current_url);
$linkedin_url = "https://www.linkedin.com/sharing/share-offsite/?url=" . urlencode($current_url);
$whatsapp_url = "https://api.whatsapp.com/send?text=" . urlencode($article_title . " " . $current_url);
$email_url = "mailto:?subject=" . urlencode($article_title) . "&body=" . urlencode("Je vous partage cet article intéressant: " . $current_url);

// Fonction pour formater la date en français
function dateEnFrancais($date) {
    $mois = [
        1 => 'janv.', 2 => 'fév.', 3 => 'mars', 4 => 'avr.',
        5 => 'mai', 6 => 'juin', 7 => 'juil.', 8 => 'août',
        9 => 'sept.', 10 => 'oct.', 11 => 'nov.', 12 => 'déc.'
    ];
    $timestamp = strtotime($date);
    $jour = date('d', $timestamp);
    $moisNum = date('n', $timestamp);
    $annee = date('Y', $timestamp);
    return $jour . ' ' . $mois[$moisNum] . ' ' . $annee;
}

// Fonction pour formater la date relative (il y a...)
function dateRelative($date) {
    $now = new DateTime();
    $dateComment = new DateTime($date);
    $interval = $now->diff($dateComment);
    
    if ($interval->y > 0) {
        return "Il y a " . $interval->y . " an" . ($interval->y > 1 ? "s" : "");
    } elseif ($interval->m > 0) {
        return "Il y a " . $interval->m . " mois";
    } elseif ($interval->d > 0) {
        return "Il y a " . $interval->d . " jour" . ($interval->d > 1 ? "s" : "");
    } elseif ($interval->h > 0) {
        return "Il y a " . $interval->h . " heure" . ($interval->h > 1 ? "s" : "");
    } elseif ($interval->i > 0) {
        return "Il y a " . $interval->i . " minute" . ($interval->i > 1 ? "s" : "");
    } else {
        return "À l'instant";
    }
}

// Fonction récursive pour afficher les commentaires et réponses
function displayComment($comment, $replies_by_parent, $level = 0) {
    $margin = $level * 30;
    $border_color = $level == 0 ? 'var(--primary-color)' : '#dee2e6';
    ?>
    <div class="comment-item mb-3 p-3 bg-light rounded" style="margin-left: <?= $margin ?>px; border-left: 3px solid <?= $border_color ?>">
        <div class="d-flex justify-content-between mb-2">
            <strong><?= htmlspecialchars($comment['auteur_comment']) ?></strong>
            <small class="text-muted"><?= dateRelative($comment['date_creation_comment']) ?></small>
        </div>
        <p class="mb-2"><?= nl2br(htmlspecialchars($comment['contenu_comment'])) ?></p>
        
        <!-- Bouton Répondre -->
        <button class="btn btn-sm btn-outline-primary reply-btn" 
                data-comment-id="<?= $comment['id_commentaire'] ?>" 
                data-comment-author="<?= htmlspecialchars($comment['auteur_comment']) ?>">
            <i class="fas fa-reply me-1"></i>Répondre
        </button>
        
        <!-- Formulaire de réponse (caché par défaut) -->
        <div class="reply-form mt-3" id="reply-form-<?= $comment['id_commentaire'] ?>" style="display: none;">
            <form method="POST" class="row g-2">
                <input type="hidden" name="parent_id" value="<?= $comment['id_commentaire'] ?>">
                <div class="col-md-6">
                    <input type="text" name="reply_name" class="form-control form-control-sm" placeholder="Votre nom" maxlength="50">
                </div>
                <div class="col-12">
                    <textarea name="reply_comment" class="form-control form-control-sm" rows="2" placeholder="Votre réponse..." maxlength="500"></textarea>
                    <div class="character-counter text-muted small mt-1">0/500 caractères</div>
                </div>
                <div class="col-12">
                    <button type="submit" name="submit_reply" class="btn btn-primary btn-sm me-2">
                        <i class="fas fa-paper-plane me-1"></i>Publier la réponse
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm cancel-reply">
                        Annuler
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Afficher les réponses -->
        <?php if (isset($replies_by_parent[$comment['id_commentaire']])): ?>
            <div class="replies mt-3">
                <?php foreach ($replies_by_parent[$comment['id_commentaire']] as $reply): ?>
                    <?php displayComment($reply, $replies_by_parent, $level + 1); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($article['titre_blog']) ?> - WeConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="article.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<header>
    <div class="container position-relative">
        <a href="../../index.php?action=blog" class="back-btn">
            <i class="fas fa-arrow-left me-2"></i>Retour au blog
        </a>
        
        <h1><?= htmlspecialchars($article['titre_blog']) ?></h1>
        <p class="lead">Découvrez cet article de notre communauté solidaire</p>
    </div>
</header>

<!-- =========================================== -->
<!-- CONTENU PRINCIPAL -->
<!-- =========================================== -->
<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-10 article-card p-0">
            
           <?php if (!empty($article['image_blog'])): ?>
                <img src="../../<?= htmlspecialchars($article['image_blog']) ?>" 
                     alt="<?= htmlspecialchars($article['titre_blog']) ?>" 
                     class="article-image">
           <?php else: ?>
                <img src="https://via.placeholder.com/800x400?text=WeConnect+Blog" 
                     alt="<?= htmlspecialchars($article['titre_blog']) ?>" 
                     class="article-image">
           <?php endif; ?>

            <div class="p-5">

                <!-- En-tête de l'article -->
                <div class="d-flex justify-content-between align-items-start mb-4">
                    <div>
                        <span class="category-badge">
                            <?= htmlspecialchars($article['nom_categorie']) ?>
                        </span>
                    </div>
                    <div class="text-end text-muted small">
                        Publié le <strong><?= dateEnFrancais($article['date_creation_blog']) ?></strong> • 
                        par <strong>WeConnect</strong>
                    </div>
                </div>

                <!-- Contenu complet de l'article -->
                <div class="article-content">
                    <?= nl2br(htmlspecialchars($article['contenu_blog'])) ?>
                </div>

                <!-- Like / J'aime + vues -->
                <div class="mt-4 d-flex align-items-center gap-3">
                    <a href="like.php?id=<?= (int)$article_id ?>"
                       class="btn btn-sm <?= $userHasLiked ? 'btn-danger' : 'btn-outline-danger' ?> rounded-pill">
                        <?= $userHasLiked ? '❤️' : '🤍' ?>
                        <?= $likesCount ?> j'aime
                    </a>
                    <small class="text-muted">
                        <i class="fas fa-eye me-1"></i><?= (int)$article['vues_blog'] ?> vues
                    </small>
                </div>

                <!-- =========================================== -->
                <!-- SECTION DE PARTAGE AVANCÉE -->
                <!-- =========================================== -->
                <section class="share-section">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">Partager cet article</h5>
                        <button class="btn btn-sm btn-outline-secondary" id="shareMoreBtn">
                            <i class="fas fa-plus me-1"></i>Plus d'options
                        </button>
                    </div>
                    
                    <div class="share-buttons">
                        <a href="<?= $twitter_url ?>" target="_blank" class="share-btn twitter">
                            <i class="fab fa-twitter"></i>Twitter
                        </a>
                        <a href="<?= $facebook_url ?>" target="_blank" class="share-btn facebook">
                            <i class="fab fa-facebook-f"></i>Facebook
                        </a>
                        <a href="<?= $linkedin_url ?>" target="_blank" class="share-btn linkedin">
                            <i class="fab fa-linkedin-in"></i>LinkedIn
                        </a>
                        <a href="<?= $whatsapp_url ?>" target="_blank" class="share-btn whatsapp">
                            <i class="fab fa-whatsapp"></i>WhatsApp
                        </a>
                        <a href="<?= $email_url ?>" class="share-btn email">
                            <i class="fas fa-envelope"></i>Email
                        </a>
                        <button class="share-btn copy" id="copyLinkBtn">
                            <i class="fas fa-link"></i>Copier le lien
                        </button>
                    </div>
                    
                    <!-- Statistiques de partage -->
                    <div class="share-stats">
                        <div class="share-stat" data-type="share">
                            <div class="share-stat-number" id="shareCount">
                                <?= isset($article['partages_blog']) ? (int)$article['partages_blog'] : 0 ?>
                            </div>
                            <div class="share-stat-label">Partages</div>
                        </div>
                        <div class="share-stat" data-type="view">
                            <div class="share-stat-number" id="viewCount">
                                <?= isset($article['vues_blog']) ? (int)$article['vues_blog'] : 0 ?>
                            </div>
                            <div class="share-stat-label">Vues</div>
                        </div>
                        <div class="share-stat" data-type="read">
                            <div class="share-stat-number" id="readCount">
                                <?= isset($article['lectures_blog']) ? (int)$article['lectures_blog'] : 0 ?>
                            </div>
                            <div class="share-stat-label">Lectures</div>
                        </div>
                        <div class="share-stat" data-type="like">
                            <div class="share-stat-number">
                                <?= $likesCount ?>
                            </div>
                            <div class="share-stat-label">J'aime</div>
                        </div>
                    </div>
                </section>

                <!-- Tags -->
                <div class="mt-4">
                    <div class="d-flex flex-wrap gap-2">
                        <span class="tag">#solidarité</span>
                        <span class="tag">#communauté</span>
                        <span class="tag">#weconnect</span>
                        <span class="tag">#<?= htmlspecialchars(strtolower($article['nom_categorie'])) ?></span>
                    </div>
                </div>

                <!-- Auteur -->
                <div class="d-flex align-items-center mt-4 border-top pt-4">
                    <img src="../../assets/halo.jpeg" 
                         alt="Équipe WeConnect" 
                         class="author-avatar me-3">
                    <div>
                        <div class="fw-bold">Équipe WeConnect</div>
                        <div class="text-muted small">Plateforme de solidarité</div>
                    </div>
                </div>

                <!-- =========================================== -->
                <!-- SECTION COMMENTAIRES AVANCÉE -->
                <!-- =========================================== -->
                <section class="mt-5">
                    <h4 class="h5 fw-bold mb-3">Laissez un commentaire</h4>
                    <p class="text-muted small mb-4">
                        <i class="fas fa-info-circle me-1"></i>
                        Ton retour nous intéresse — reste poli et constructif.
                    </p>

                    <!-- Messages d'alerte -->
                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?= $success_message ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?= $error_message ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Formulaire principal de commentaire -->
                    <form id="commentForm" method="POST" class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Nom *</label>
                            <input type="text" id="name" name="name" class="form-control" 
                                   placeholder="Votre nom" value="<?= isset($nom) ? htmlspecialchars($nom) : '' ?>" maxlength="50">
                            <div class="comment-help">2 à 50 caractères</div>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email (optionnel)</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   placeholder="Votre email" value="<?= isset($email) ? htmlspecialchars($email) : '' ?>">
                            <div class="comment-help">Pour les notifications</div>
                        </div>
                        <div class="col-12">
                            <label for="comment" class="form-label">Commentaire *</label>
                            <textarea id="comment" name="comment" class="form-control" rows="4" 
                                      placeholder="Partagez vos pensées..." maxlength="500"><?= isset($comment_text) ? htmlspecialchars($comment_text) : '' ?></textarea>
                            <div class="character-counter text-muted small mt-1">0/500 caractères</div>
                            <div class="comment-help">5 à 500 caractères maximum</div>
                        </div>
                        <div class="col-12 d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                En soumettant, vous acceptez nos 
                                <a href="#" class="text-decoration-none">conditions d'utilisation</a>.
                            </small>
                            <button type="submit" name="submit_comment" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-1"></i>Publier
                            </button>
                        </div>
                    </form>

                    <!-- Liste des commentaires avec pagination -->
                    <div id="commentsList" class="mt-4">
                        <?php if (!empty($commentaires_parents)): ?>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0"><?= $total_comments ?> commentaire(s)</h5>
                                <?php if ($total_pages > 1): ?>
                                    <small class="text-muted">Page <?= $current_page ?> sur <?= $total_pages ?></small>
                                <?php endif; ?>
                            </div>
                            
                            <?php foreach ($commentaires_parents as $comment): ?>
                                <?php displayComment($comment, $replies_by_parent); ?>
                            <?php endforeach; ?>
                            
                            <!-- Pagination -->
                            <?php if ($total_pages > 1): ?>
                                <nav aria-label="Pagination des commentaires">
                                    <ul class="pagination justify-content-center mt-4">
                                        <?php if ($current_page > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?id=<?= $article_id ?>&page=<?= $current_page - 1 ?>">
                                                    <i class="fas fa-chevron-left me-1"></i>Précédent
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        
                                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                            <li class="page-item <?= $i == $current_page ? 'active' : '' ?>">
                                                <a class="page-link" href="?id=<?= $article_id ?>&page=<?= $i ?>"><?= $i ?></a>
                                            </li>
                                        <?php endfor; ?>
                                        
                                        <?php if ($current_page < $total_pages): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?id=<?= $article_id ?>&page=<?= $current_page + 1 ?>">
                                                    Suivant<i class="fas fa-chevron-right ms-1"></i>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                            
                        <?php else: ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-comments fa-2x mb-2"></i>
                                <p>Aucun commentaire pour le moment. Soyez le premier à commenter !</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

            </div>
        </div>
    </div>
</main>

<!-- =========================================== -->
<!-- MODAL DE PARTAGE AVANCÉ -->
<!-- =========================================== -->
<div class="modal fade share-modal" id="shareModal" tabindex="-1" aria-labelledby="shareModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="shareModalLabel">
                    <i class="fas fa-share-alt me-2"></i>Partager cet article
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="share-options">
                    <a href="<?= $twitter_url ?>" target="_blank" class="share-option">
                        <i class="fab fa-twitter text-primary"></i>
                        <span class="share-option-label">Twitter</span>
                    </a>
                    <a href="<?= $facebook_url ?>" target="_blank" class="share-option">
                        <i class="fab fa-facebook-f text-primary"></i>
                        <span class="share-option-label">Facebook</span>
                    </a>
                    <a href="<?= $linkedin_url ?>" target="_blank" class="share-option">
                        <i class="fab fa-linkedin-in text-primary"></i>
                        <span class="share-option-label">LinkedIn</span>
                    </a>
                    <a href="<?= $whatsapp_url ?>" target="_blank" class="share-option">
                        <i class="fab fa-whatsapp text-success"></i>
                        <span class="share-option-label">WhatsApp</span>
                    </a>
                    <a href="<?= $email_url ?>" class="share-option">
                        <i class="fas fa-envelope text-secondary"></i>
                        <span class="share-option-label">Email</span>
                    </a>
                    <a href="https://www.messenger.com" target="_blank" class="share-option">
                        <i class="fab fa-facebook-messenger text-primary"></i>
                        <span class="share-option-label">Messenger</span>
                    </a>
                    <a href="https://telegram.me" target="_blank" class="share-option">
                        <i class="fab fa-telegram text-info"></i>
                        <span class="share-option-label">Telegram</span>
                    </a>
                    <a href="https://pinterest.com" target="_blank" class="share-option">
                        <i class="fab fa-pinterest text-danger"></i>
                        <span class="share-option-label">Pinterest</span>
                    </a>
                </div>
                
                <div class="share-url-container">
                    <input type="text" class="form-control share-url-input" id="shareUrl" value="<?= $current_url ?>" readonly>
                    <button class="btn btn-primary share-url-copy" id="modalCopyLinkBtn">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>
                
                <div class="mt-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="includeDescription">
                        <label class="form-check-label small" for="includeDescription">
                            Inclure la description de l'article
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- =========================================== -->
<!-- MESSAGE DE SUCCÈS DE PARTAGE -->
<!-- =========================================== -->
<div class="share-success" id="shareSuccessMessage">
    <i class="fas fa-check-circle me-2"></i>Lien copié dans le presse-papier !
</div>

<footer class="site-footer mt-5">
    <div class="container">
        <p class="mb-2">© 2025 WeConnect. Tous droits réservés.</p>
        <p class="mb-0">
            Suivez-nous sur 
            <a href="#" class="text-decoration-none text-light mx-2">
                <i class="fab fa-facebook-f"></i>
            </a> 
            <a href="#" class="text-decoration-none text-light mx-2">
                <i class="fab fa-twitter"></i>
            </a> 
            <a href="#" class="text-decoration-none text-light mx-2">
                <i class="fab fa-instagram"></i>
            </a>
        </p>
    </div>
</footer>

<!-- =========================================== -->
<!-- SCRIPTS -->
<!-- =========================================== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<div id="articleData"
     data-id="<?= (int)$article_id ?>"
     data-url="<?= htmlspecialchars($current_url, ENT_QUOTES) ?>"
     data-description="<?= htmlspecialchars($article_description, ENT_QUOTES) ?>">
</div>

<script src="article.js"></script>

</body>
</html>