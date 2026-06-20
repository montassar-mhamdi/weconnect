<?php
$currentAdminPage = 'gestion_utilisateurs_activite';
include 'views/BackOffice/layouts/header.php';
?>

<header class="admin-topbar">
    <div>
        <p class="topbar-meta">Gestion des Utilisateurs</p>
        <h1>Activité & Statistiques</h1>
    </div>
    <div class="topbar-actions">
        <label class="search-field">
            <i class="fas fa-search"></i>
            <input type="search" placeholder="Rechercher un utilisateur" id="search-users">
        </label>
    </div>
</header>

<?php if(isset($_SESSION['success'])): ?>
    <div class="admin-panel" id="flash-success">
        <span class="stat-trend positive">
            <i class="fas fa-check-circle"></i>
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </span>
    </div>
<?php endif; ?>

<?php if(isset($_SESSION['error'])): ?>
    <div class="admin-panel" id="flash-error">
        <span class="stat-trend negative">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </span>
    </div>
<?php endif; ?>

<!-- Statistiques Globales -->
<section class="admin-stats-grid" id="stats-panel">
    <article class="admin-stat-card" style="border-left-color: var(--pistachio); animation: fadeInUp 0.6s ease-out 0.1s both;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <span>Total Utilisateurs</span>
                <strong style="font-size: 2.5rem; display: block; margin: 10px 0;"><?php echo $total_users; ?></strong>
            </div>
            <div style="width: 60px; height: 60px; background: var(--pistachio-soft); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-users" style="font-size: 1.8rem; color: var(--pistachio);"></i>
            </div>
        </div>
        <div class="stat-trend positive">
            <i class="fas fa-check-circle"></i> Utilisateurs actifs
        </div>
    </article>
    
    <article class="admin-stat-card" style="border-left-color: #2ed573; animation: fadeInUp 0.6s ease-out 0.2s both;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <span>Total Publications</span>
                <strong style="font-size: 2.5rem; display: block; margin: 10px 0;"><?php echo $total_posts_all; ?></strong>
            </div>
            <div style="width: 60px; height: 60px; background: #e8f5e8; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-comments" style="font-size: 1.8rem; color: #2ed573;"></i>
            </div>
        </div>
        <div class="stat-trend positive">
            <i class="fas fa-arrow-up"></i> Publications actives
        </div>
    </article>
    
    <article class="admin-stat-card" style="border-left-color: #ffa502; animation: fadeInUp 0.6s ease-out 0.3s both;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <span>Total Commentaires</span>
                <strong style="font-size: 2.5rem; display: block; margin: 10px 0;"><?php echo $total_comments_all; ?></strong>
            </div>
            <div style="width: 60px; height: 60px; background: #fff3e0; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-comment-dots" style="font-size: 1.8rem; color: #ffa502;"></i>
            </div>
        </div>
        <div class="stat-trend neutral">
            <i class="fas fa-comments"></i> Interactions totales
        </div>
    </article>
    
    <article class="admin-stat-card" style="border-left-color: #3742fa; animation: fadeInUp 0.6s ease-out 0.4s both;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <span>Total Likes</span>
                <strong style="font-size: 2.5rem; display: block; margin: 10px 0;"><?php echo $total_likes_all; ?></strong>
            </div>
            <div style="width: 60px; height: 60px; background: #e3f2fd; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-heart" style="font-size: 1.8rem; color: #3742fa;"></i>
            </div>
        </div>
        <div class="stat-trend positive">
            <i class="fas fa-heart"></i> Engagements totaux
        </div>
    </article>
</section>

<!-- Liste des Utilisateurs avec Activité -->
<section class="admin-panels">
    <article class="admin-panel">
        <div class="panel-header">
            <div>
                <p class="topbar-meta">Détails par utilisateur</p>
                <h3>Utilisateurs & Activité</h3>
            </div>
        </div>

        <div class="table-responsive">
            <?php if(empty($users)): ?>
                <div class="empty-state" style="text-align: center; padding: 40px;">
                    <i class="fas fa-users" style="font-size: 3rem; color: var(--gray); margin-bottom: 15px;"></i>
                    <p style="color: var(--gray);">Aucun utilisateur pour l'instant</p>
                </div>
            <?php else: ?>
                <?php foreach($users as $user_data): 
                    $user = $user_data['user'];
                ?>
                    <div class="user-activity-card" style="background: var(--white); border-radius: 16px; padding: 25px; margin-bottom: 25px; box-shadow: var(--shadow); border: 1px solid rgba(147, 197, 114, 0.1); animation: fadeInRow 0.4s ease-out;">
                        <!-- En-tête Utilisateur -->
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; padding-bottom: 20px; border-bottom: 2px solid var(--pistachio-soft);">
                            <div style="display: flex; align-items: center; gap: 15px;">
                                <?php if($user['profile_picture']): ?>
                                    <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" 
                                         alt="Avatar" 
                                         style="width: 60px; height: 60px; border-radius: 50%; object-fit: cover; border: 3px solid var(--pistachio-soft);">
                                <?php else: ?>
                                    <div style="width: 60px; height: 60px; border-radius: 50%; background: var(--gradient-primary); display: flex; align-items: center; justify-content: center; color: var(--white); font-weight: 700; font-size: 1.5rem; border: 3px solid var(--pistachio-soft);">
                                        <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <h4 style="font-size: 1.3rem; font-weight: 700; color: var(--dark); margin-bottom: 5px;">
                                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                    </h4>
                                    <p style="color: var(--gray); font-size: 0.9rem; margin-bottom: 3px;">
                                        <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?>
                                    </p>
                                    <p style="color: var(--gray); font-size: 0.85rem;">
                                        <i class="fas fa-user-tag"></i> <?php echo ucfirst($user['user_type']); ?>
                                        <span style="margin-left: 15px;">
                                            <i class="fas fa-calendar"></i> Inscrit le <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                                        </span>
                                    </p>
                                </div>
                            </div>
                            <div>
                                <?php $statusClass = strtolower($user['status']) === 'active' ? 'active' : 'blocked'; ?>
                                <span class="status-pill <?php echo $statusClass; ?>" style="font-size: 0.85rem; padding: 8px 16px;">
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                            </div>
                        </div>

                        <!-- Statistiques Utilisateur -->
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 25px;">
                            <div style="background: var(--pistachio-soft); padding: 15px; border-radius: 12px; text-align: center;">
                                <div style="font-size: 1.8rem; font-weight: 700; color: var(--pistachio-dark); margin-bottom: 5px;">
                                    <?php echo $user_data['posts_count']; ?>
                                </div>
                                <div style="font-size: 0.85rem; color: var(--gray);">
                                    <i class="fas fa-comments"></i> Publications
                                </div>
                            </div>
                            <div style="background: #e8f5e8; padding: 15px; border-radius: 12px; text-align: center;">
                                <div style="font-size: 1.8rem; font-weight: 700; color: #2e7d32; margin-bottom: 5px;">
                                    <?php echo $user_data['comments_count']; ?>
                                </div>
                                <div style="font-size: 0.85rem; color: var(--gray);">
                                    <i class="fas fa-comment-dots"></i> Commentaires
                                </div>
                            </div>
                            <div style="background: #fff3e0; padding: 15px; border-radius: 12px; text-align: center;">
                                <div style="font-size: 1.8rem; font-weight: 700; color: #ef6c00; margin-bottom: 5px;">
                                    <?php echo $user_data['likes_given']; ?>
                                </div>
                                <div style="font-size: 0.85rem; color: var(--gray);">
                                    <i class="fas fa-heart"></i> Likes donnés
                                </div>
                            </div>
                            <div style="background: #e3f2fd; padding: 15px; border-radius: 12px; text-align: center;">
                                <div style="font-size: 1.8rem; font-weight: 700; color: #1976d2; margin-bottom: 5px;">
                                    <?php echo $user_data['likes_received']; ?>
                                </div>
                                <div style="font-size: 0.85rem; color: var(--gray);">
                                    <i class="fas fa-heart"></i> Likes reçus
                                </div>
                            </div>
                        </div>

                        <!-- Commentaires Récents -->
                        <?php if(!empty($user_data['recent_comments'])): ?>
                            <div style="margin-bottom: 20px;">
                                <h5 style="font-size: 1rem; font-weight: 600; color: var(--dark); margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-comments" style="color: var(--pistachio);"></i>
                                    Commentaires récents (<?php echo count($user_data['recent_comments']); ?>)
                                </h5>
                                <div style="display: flex; flex-direction: column; gap: 12px;">
                                    <?php foreach($user_data['recent_comments'] as $comment): ?>
                                        <div style="background: var(--gray-light); padding: 15px; border-radius: 10px; border-left: 4px solid var(--pistachio);">
                                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 8px;">
                                                <div style="flex: 1;">
                                                    <p style="font-weight: 600; color: var(--dark); margin-bottom: 5px; font-size: 0.95rem;">
                                                        <i class="fas fa-file-alt" style="color: var(--pistachio); margin-right: 5px;"></i>
                                                        Sur la publication de <?php echo htmlspecialchars($comment['post_author_first'] . ' ' . $comment['post_author_last']); ?>
                                                    </p>
                                                    <p style="color: var(--gray); font-size: 0.85rem; margin-bottom: 8px; font-style: italic;">
                                                        "<?php echo htmlspecialchars(substr($comment['post_content'], 0, 100)); ?><?php echo strlen($comment['post_content']) > 100 ? '...' : ''; ?>"
                                                    </p>
                                                </div>
                                                <div style="text-align: right;">
                                                    <span style="background: #e3f2fd; color: #1976d2; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600;">
                                                        <i class="fas fa-heart"></i> <?php echo $comment['post_likes']; ?> likes
                                                    </span>
                                                </div>
                                            </div>
                                            <p style="color: var(--dark); line-height: 1.6; margin-bottom: 8px;">
                                                <?php echo nl2br(htmlspecialchars($comment['content'])); ?>
                                            </p>
                                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; color: var(--gray);">
                                                <span>
                                                    <i class="fas fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($comment['created_at'])); ?>
                                                </span>
                                                <span>
                                                    Publication #<?php echo $comment['post_id']; ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Actions -->
                        <div style="display: flex; gap: 10px; padding-top: 15px; border-top: 1px solid var(--pistachio-soft);">
                            <?php if($user['status'] == 'active'): ?>
                                <a href="index.php?action=block_user&id=<?php echo $user['id']; ?>&from=activite"
                                   class="action-chip"
                                   onclick="return confirm('Bloquer cet utilisateur ?')">
                                    <i class="fas fa-user-lock"></i> Bloquer
                                </a>
                            <?php else: ?>
                                <a href="index.php?action=unblock_user&id=<?php echo $user['id']; ?>&from=activite"
                                   class="action-chip"
                                   onclick="return confirm('Débloquer cet utilisateur ?')">
                                    <i class="fas fa-user-check"></i> Débloquer
                                </a>
                            <?php endif; ?>
                            <a href="index.php?action=view_user_profile&id=<?php echo $user['id']; ?>"
                               class="action-chip">
                                <i class="fas fa-eye"></i> Voir Profil
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </article>
</section>

<script>
    // Recherche en temps réel
    document.getElementById('search-users')?.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const cards = document.querySelectorAll('.user-activity-card');
        
        cards.forEach(function(card) {
            const text = card.textContent.toLowerCase();
            if(text.includes(searchTerm)) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    });
</script>

<?php include 'views/BackOffice/layouts/footer.php'; ?>

