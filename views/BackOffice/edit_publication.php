<?php
$currentAdminPage = 'gestion_publications';
include 'views/BackOffice/layouts/header.php';
?>

<header class="admin-topbar">
    <div>
        <p class="topbar-meta">Gestion du Forum</p>
        <h1>Modifier une publication</h1>
    </div>
    <div class="topbar-actions">
        <a href="index.php?action=gestion_publications" class="admin-btn ghost">
            <i class="fas fa-arrow-left"></i> Retour
        </a>
    </div>
</header>

<?php if(isset($_SESSION['error'])): ?>
    <div class="admin-panel" id="flash-error">
        <span class="stat-trend negative">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </span>
    </div>
<?php endif; ?>

<section class="admin-panel">
    <div class="panel-header">
        <div>
            <p class="topbar-meta">Formulaire</p>
            <h3>Modifier la publication #<?php echo $post['id']; ?></h3>
        </div>
    </div>
    
    <form id="post-form" method="post" action="index.php?action=update_post_admin" enctype="multipart/form-data" onsubmit="return validatePostForm(event)">
        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
        
        <div class="form-group-admin">
            <label for="user_id">
                <i class="fas fa-user"></i> Utilisateur <span class="required">*</span>
            </label>
            <select name="user_id" id="user_id" class="admin-input" required>
                <option value="">Sélectionner un utilisateur</option>
                <?php foreach($users as $user): ?>
                    <option value="<?php echo $user['id']; ?>" <?php echo ($user['id'] == $post['user_id']) ? 'selected' : ''; ?>>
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
            <textarea name="content" id="content" class="admin-input" rows="5" placeholder="Écrivez le contenu de la publication..." required><?php echo htmlspecialchars($post['content']); ?></textarea>
            <span class="validation-message" id="content_message"></span>
        </div>
        
        <div class="form-group-admin">
            <label for="image">
                <i class="fas fa-image"></i> Image (optionnel)
            </label>
            <?php if($post['image']): ?>
                <div style="margin-bottom: 10px;">
                    <img src="<?php echo $post['image']; ?>" alt="Current image" style="max-width: 200px; max-height: 200px; border-radius: 8px; border: 2px solid var(--border);">
                    <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 5px;">Image actuelle</p>
                </div>
            <?php endif; ?>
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
                <option value="active" <?php echo ($post['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                <option value="hidden" <?php echo ($post['status'] == 'hidden') ? 'selected' : ''; ?>>Masquée</option>
                <option value="deleted" <?php echo ($post['status'] == 'deleted') ? 'selected' : ''; ?>>Supprimée</option>
            </select>
        </div>
        
        <div class="form-actions-admin">
            <button type="submit" class="admin-btn primary">
                <i class="fas fa-save"></i> Enregistrer
            </button>
            <a href="index.php?action=gestion_publications" class="admin-btn ghost">
                <i class="fas fa-times"></i> Annuler
            </a>
        </div>
    </form>
</section>

<script src="assets/js/admin_publications.js"></script>
<?php include 'views/BackOffice/layouts/footer.php'; ?>

