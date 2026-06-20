<?php include 'layouts/header.php'; ?>
<link rel="stylesheet" href="assets/css/forum.css">
<script>
    // Passer l'ID de l'utilisateur actuel au JavaScript
    window.currentUserId = <?php echo $_SESSION['user_id']; ?>;
</script>

<div class="container">
    <div class="page-header">
        <h2><i class="fas fa-stream"></i> Fil d'Actualité</h2>
    </div>

    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Formulaire de création de publication -->
    <div class="post-create-card">
        <form action="index.php?action=create_post" method="post" enctype="multipart/form-data" class="post-form">
            <div class="post-form-header">
                <div class="post-author-avatar">
                    <?php if(isset($_SESSION['user_picture']) && file_exists($_SESSION['user_picture'])): ?>
                        <img src="<?php echo $_SESSION['user_picture']; ?>" alt="Avatar">
                    <?php else: ?>
                        <div class="avatar-circle">
                            <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="post-form-content">
                    <textarea name="content" id="post-content" class="post-textarea" placeholder="Quoi de neuf ? Partagez vos pensées..." required></textarea>
                    <div class="post-form-actions">
                        <label for="post-image" class="btn-icon-label">
                            <i class="fas fa-image"></i>
                            <input type="file" name="image" id="post-image" accept="image/*" style="display:none;">
                        </label>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-paper-plane"></i> Publier
                        </button>
                    </div>
                    <div id="image-preview" class="image-preview"></div>
                </div>
            </div>
        </form>
    </div>

    <!-- Liste des publications -->
    <div class="posts-container" id="posts-container">
        <?php if(!empty($this->posts_data)): ?>
            <?php foreach($this->posts_data as $post): ?>
                <div class="post-card" data-post-id="<?php echo $post['id']; ?>">
                    <div class="post-header">
                        <div class="post-author">
                            <div class="post-author-avatar">
                                <?php if($post['profile_picture'] && file_exists($post['profile_picture'])): ?>
                                    <img src="<?php echo $post['profile_picture']; ?>" alt="Avatar">
                                <?php else: ?>
                                    <div class="avatar-circle">
                                        <?php echo strtoupper(substr($post['first_name'], 0, 1) . substr($post['last_name'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="post-author-info">
                                <a href="index.php?action=profil_forum&id=<?php echo $post['user_id']; ?>" class="post-author-name">
                                    <?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?>
                                </a>
                                <span class="post-author-type"><?php echo ucfirst($post['user_type']); ?></span>
                                <span class="post-time"><?php echo timeAgo($post['created_at']); ?></span>
                            </div>
                        </div>
                        <?php if($post['user_id'] == $_SESSION['user_id']): ?>
                            <div class="post-actions-menu">
                                <button class="btn-icon" onclick="deletePost(<?php echo $post['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="post-content">
                        <p><?php echo nl2br(htmlspecialchars($post['content'])); ?></p>
                        <?php if($post['image']): ?>
                            <div class="post-image-container">
                                <img src="<?php echo $post['image']; ?>" alt="Post image" class="post-image">
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="post-stats">
                        <span class="post-stat-item">
                            <i class="fas fa-comment"></i> <?php echo $post['comments_count']; ?>
                        </span>
                        <span class="post-stat-item">
                            <i class="fas fa-retweet"></i> <?php echo $post['retweets_count']; ?>
                        </span>
                        <span class="post-stat-item">
                            <i class="fas fa-heart"></i> <?php echo $post['likes_count']; ?>
                        </span>
                    </div>
                    
                    <div class="post-interactions">
                        <button class="post-action-btn comment-btn" onclick="toggleComments(<?php echo $post['id']; ?>)">
                            <i class="fas fa-comment"></i> Commenter
                        </button>
                        <button class="post-action-btn retweet-btn <?php echo $post['is_retweeted'] ? 'active' : ''; ?>" 
                                onclick="toggleRetweet(<?php echo $post['id']; ?>)">
                            <i class="fas fa-retweet"></i> Retweeter
                        </button>
                        <button class="post-action-btn like-btn <?php echo $post['is_liked'] ? 'active' : ''; ?>" 
                                onclick="toggleLike(<?php echo $post['id']; ?>)">
                            <i class="fas fa-heart"></i> J'aime
                        </button>
                    </div>
                    
                    <!-- Section des commentaires -->
                    <div class="comments-section" id="comments-<?php echo $post['id']; ?>" style="display:none;">
                        <div class="comments-list" id="comments-list-<?php echo $post['id']; ?>">
                            <!-- Les commentaires seront chargés ici via AJAX -->
                        </div>
                        <form class="comment-form" onsubmit="addComment(event, <?php echo $post['id']; ?>)">
                            <div class="comment-input-group">
                                <input type="text" name="comment" class="comment-input" placeholder="Écrivez un commentaire..." required>
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>Aucune publication pour le moment</h3>
                <p>Soyez le premier à partager quelque chose!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/forum.js"></script>
<?php include 'layouts/footer.php'; ?>

<?php
// Fonction helper pour afficher le temps écoulé
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if($diff < 60) {
        return "Il y a quelques secondes";
    } elseif($diff < 3600) {
        return "Il y a " . floor($diff/60) . " minute(s)";
    } elseif($diff < 86400) {
        return "Il y a " . floor($diff/3600) . " heure(s)";
    } elseif($diff < 2592000) {
        return "Il y a " . floor($diff/86400) . " jour(s)";
    } else {
        return date('d/m/Y', $timestamp);
    }
}
?>

