<?php
$currentAdminPage = 'gestion_publications';
include 'views/BackOffice/layouts/header.php';
?>

<header class="admin-topbar">
    <div>
        <p class="topbar-meta">Gestion du Forum</p>
        <h1>Publications</h1>
    </div>
    <div class="topbar-actions">
        <label class="search-field">
            <i class="fas fa-search"></i>
            <input type="search" placeholder="Rechercher une publication" id="search-posts">
        </label>
        <button class="admin-btn primary" onclick="showCreateForm()">
            <i class="fas fa-plus"></i> Créer une publication
        </button>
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

<section class="admin-stats-grid" id="stats-panel">
    <article class="admin-stat-card" style="border-left-color: var(--pistachio); animation: fadeInUp 0.6s ease-out 0.1s both;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <span>Total publications</span>
                <strong style="font-size: 2.5rem; display: block; margin: 10px 0;"><?php echo $total_posts; ?></strong>
            </div>
            <div style="width: 60px; height: 60px; background: var(--pistachio-soft); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-comments" style="font-size: 1.8rem; color: var(--pistachio);"></i>
            </div>
        </div>
        <div class="stat-trend positive">
            <i class="fas fa-check-circle"></i> Toutes les publications actives
        </div>
    </article>
    
    <article class="admin-stat-card" style="border-left-color: #2ed573; animation: fadeInUp 0.6s ease-out 0.2s both;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <span>Total commentaires</span>
                <strong style="font-size: 2.5rem; display: block; margin: 10px 0;"><?php echo $total_comments; ?></strong>
            </div>
            <div style="width: 60px; height: 60px; background: #e8f5e8; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-comment-dots" style="font-size: 1.8rem; color: #2ed573;"></i>
            </div>
        </div>
        <div class="stat-trend positive">
            <i class="fas fa-arrow-up"></i> Commentaires actifs
        </div>
    </article>
    
    <article class="admin-stat-card" style="border-left-color: #ffa502; animation: fadeInUp 0.6s ease-out 0.3s both;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <span>Total likes</span>
                <strong style="font-size: 2.5rem; display: block; margin: 10px 0;"><?php echo $total_likes; ?></strong>
            </div>
            <div style="width: 60px; height: 60px; background: #fff3e0; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-heart" style="font-size: 1.8rem; color: #ffa502;"></i>
            </div>
        </div>
        <div class="stat-trend neutral">
            <i class="fas fa-heart"></i> Interactions totales
        </div>
    </article>
    
    <article class="admin-stat-card" style="border-left-color: #3742fa; animation: fadeInUp 0.6s ease-out 0.4s both;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <span>Publications aujourd'hui</span>
                <strong style="font-size: 2.5rem; display: block; margin: 10px 0;"><?php echo $posts_today; ?></strong>
            </div>
            <div style="width: 60px; height: 60px; background: #e3f2fd; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-calendar-day" style="font-size: 1.8rem; color: #3742fa;"></i>
            </div>
        </div>
        <div class="stat-trend positive">
            <i class="fas fa-chart-line"></i> Activité récente
        </div>
    </article>
</section>

<!-- Formulaire de création/édition -->
<section class="admin-panel" id="post-form-panel" style="display: none; animation: slideInDown 0.5s ease-out;">
    <div class="panel-header">
        <div>
            <p class="topbar-meta">Formulaire</p>
            <h3 id="form-title">Créer une publication</h3>
        </div>
        <button class="admin-btn ghost" onclick="hideCreateForm()">
            <i class="fas fa-times"></i> Fermer
        </button>
    </div>
    
        <form id="post-form" method="post" action="index.php?action=create_post_admin" enctype="multipart/form-data" onsubmit="return validatePostForm(event)">
        <input type="hidden" name="post_id" id="post_id" value="">
        
        <div class="form-group-admin">
            <label for="user_id">
                <i class="fas fa-user"></i> Utilisateur <span class="required">*</span>
            </label>
            <select name="user_id" id="user_id" class="admin-input" required>
                <option value="">Sélectionner un utilisateur</option>
                <?php foreach($users as $user): ?>
                    <option value="<?php echo $user['id']; ?>">
                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name'] . ' (' . $user['email'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="validation-message" id="user_id_message"></span>
        </div>
        
        <div class="form-group-admin">
            <label for="content">
                <i class="fas fa-comment"></i> Contenu <span class="required">*</span>
            </label>
            <textarea name="content" id="content" class="admin-input" rows="5" placeholder="Écrivez le contenu de la publication..." required></textarea>
            <span class="validation-message" id="content_message"></span>
        </div>
        
        <div class="form-group-admin">
            <label for="image">
                <i class="fas fa-image"></i> Image (optionnel)
            </label>
            <input type="file" name="image" id="image" class="admin-input" accept="image/*">
            <span class="validation-message" id="image_message"></span>
            <div id="image-preview-admin" style="margin-top: 10px; display: none;">
                <img id="preview-img" src="" alt="Preview" style="max-width: 200px; max-height: 200px; border-radius: 8px;">
            </div>
        </div>
        
        <div class="form-group-admin">
            <label for="status">
                <i class="fas fa-toggle-on"></i> Statut
            </label>
            <select name="status" id="status" class="admin-input">
                <option value="active">Active</option>
                <option value="hidden">Masquée</option>
                <option value="deleted">Supprimée</option>
            </select>
        </div>
        
        <div class="form-actions-admin">
            <button type="submit" class="admin-btn primary">
                <i class="fas fa-save"></i> Enregistrer
            </button>
            <button type="button" class="admin-btn ghost" onclick="hideCreateForm()">
                <i class="fas fa-times"></i> Annuler
            </button>
        </div>
    </form>
</section>

<section class="admin-panels">
    <article class="admin-panel" id="posts-panel">
        <div class="panel-header">
            <div>
                <p class="topbar-meta">Modération</p>
                <h3>Liste des Publications</h3>
            </div>
        </div>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Auteur</th>
                    <th>Contenu</th>
                    <th>Image</th>
                    <th>Likes</th>
                    <th>Commentaires</th>
                    <th>Retweets</th>
                    <th>Date</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach($posts as $index => $post): ?>
                    <tr style="animation: fadeInRow 0.4s ease-out <?php echo $index * 0.05; ?>s both;">
                        <td>#<?php echo $post['id']; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?></strong><br>
                            <small><?php echo htmlspecialchars($post['email'] ?? 'N/A'); ?></small>
                        </td>
                        <td style="max-width: 300px;">
                            <div style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($post['content']); ?>">
                                <?php echo htmlspecialchars(substr($post['content'], 0, 100)); ?>
                                <?php if(strlen($post['content']) > 100): ?>...<?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php if($post['image']): ?>
                                <img src="<?php echo $post['image']; ?>" alt="Post image" style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;">
                            <?php else: ?>
                                <span style="color: var(--text-muted);">—</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $post['likes_count']; ?></td>
                        <td><?php echo $post['comments_count']; ?></td>
                        <td><?php echo $post['retweets_count']; ?></td>
                        <td><?php echo date('d M Y H:i', strtotime($post['created_at'])); ?></td>
                        <td>
                            <?php 
                            $statusClass = $post['status'] == 'active' ? 'active' : ($post['status'] == 'hidden' ? 'pending' : 'blocked');
                            ?>
                            <span class="status-pill <?php echo $statusClass; ?>">
                                <?php echo ucfirst($post['status']); ?>
                            </span>
                        </td>
                        <td>
                            <a href="index.php?action=edit_post_admin&id=<?php echo $post['id']; ?>" class="action-chip">
                                <i class="fas fa-edit"></i> Modifier
                            </a>
                            <a href="index.php?action=delete_post_admin&id=<?php echo $post['id']; ?>"
                               class="action-chip"
                               onclick="return confirm('Supprimer cette publication ?')">
                                <i class="fas fa-trash"></i> Supprimer
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>

<script src="assets/js/admin_publications.js"></script>
<?php include 'views/BackOffice/layouts/footer.php'; ?>
