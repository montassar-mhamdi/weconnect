<?php
// views/BackOffice/edit_blog.php
$isEdit = isset($article);
$pageTitle = $isEdit ? "Modifier l'article" : "Créer un nouvel article";
$btnLabel = $isEdit ? "Mettre à jour" : "Publier l'article";
$currentAdminPage = 'gestion_blogs';
require_once __DIR__ . '/layouts/header.php';
?>

<!-- Dynamic Styles -->
 <style>
    /* ===== EDIT BLOG PAGE STYLES ===== */
:root {
    --pistachio: #93C572;
    --pistachio-light: #B8D8A6;
    --pistachio-dark: #7AA959;
    --pistachio-soft: #E8F4E0;
    --pistachio-transparent: rgba(147, 197, 114, 0.1);
    --pistachio-warning: #A5B86A;
    --pistachio-danger: #8FA860;
    --pistachio-complete: #7D9A5A;
    --dark: #1A1A1A;
    --gray-dark: #333333;
    --gray: #666666;
    --gray-light: #F8F9FA;
    --white: #FFFFFF;
    --shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
    --shadow-hover: 0 20px 60px rgba(147, 197, 114, 0.15);
}

.admin-wrapper {
    min-height: 100vh;
    background: linear-gradient(135deg, var(--pistachio-soft) 0%, transparent 50%, var(--white) 100%);
    position: relative;
}

.admin-wrapper::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 600px;
    height: 600px;
    background: var(--pistachio-light);
    opacity: 0.1;
    border-radius: 50%;
    animation: pulse 8s ease-in-out infinite;
}

@keyframes pulse {
    0%, 100% {
        transform: scale(1);
        opacity: 0.7;
    }
    50% {
        transform: scale(1.05);
        opacity: 0.9;
    }
}

/* ===== HEADER STYLES ===== */
.admin-topbar {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid var(--pistachio-soft);
    padding: 25px 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
    z-index: 999;
}

.admin-topbar h1 {
    font-size: 2.2rem;
    font-weight: 700;
    margin-bottom: 8px;
    color: var(--dark);
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.topbar-meta {
    font-size: 0.95rem;
    color: var(--pistachio-dark);
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 5px;
}

/* ===== BUTTON STYLES ===== */
.btn-admin {
    padding: 12px 30px;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    border: none;
    font-size: 0.95rem;
}

.btn-primary {
    background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
    color: var(--white);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-hover);
}

.btn-secondary {
    background: transparent;
    border: 2px solid var(--pistachio);
    color: var(--pistachio);
}

.btn-secondary:hover {
    background: var(--pistachio);
    color: var(--white);
    transform: translateY(-2px);
}

/* ===== ADMIN PANEL STYLES ===== */
.admin-panel {
    background: var(--white);
    border-radius: 20px;
    box-shadow: var(--shadow);
    border: 1px solid var(--pistachio-soft);
    overflow: hidden;
    margin: 30px;
    position: relative;
    z-index: 100;
    animation: fadeInUp 0.6s ease forwards;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.panel-header {
    padding: 25px 30px;
    border-bottom: 1px solid var(--pistachio-soft);
    background: linear-gradient(135deg, var(--pistachio-soft) 0%, transparent 100%);
}

.panel-header h2 {
    font-size: 1.4rem;
    font-weight: 600;
    color: var(--pistachio-dark);
    display: flex;
    align-items: center;
    gap: 12px;
}

.panel-header h2::before {
    content: '';
    width: 4px;
    height: 24px;
    background: var(--pistachio);
    border-radius: 2px;
}

/* ===== FORM STYLES ===== */
form {
    padding: 30px;
}

.form-group {
    margin-bottom: 25px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
}

label {
    display: block;
    margin-bottom: 10px;
    font-weight: 600;
    color: var(--pistachio-dark);
    font-size: 0.95rem;
}

.required-field::after {
    content: ' *';
    color: #dc3545;
}

.form-control {
    width: 100%;
    padding: 14px 16px;
    border: 2px solid var(--pistachio-soft);
    border-radius: 12px;
    font-family: 'Inter', sans-serif;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    background: var(--white);
    color: var(--gray-dark);
}

.form-control:focus {
    outline: none;
    border-color: var(--pistachio);
    box-shadow: 0 0 0 3px var(--pistachio-transparent);
}

textarea.form-control {
    min-height: 200px;
    resize: vertical;
    line-height: 1.6;
}

/* ===== FILE UPLOAD STYLES ===== */
.file-upload-area {
    background: var(--pistachio-transparent);
    border-radius: 15px;
    padding: 25px;
    border: 2px dashed var(--pistachio-light);
    transition: all 0.3s ease;
}

.file-upload-area:hover {
    border-color: var(--pistachio);
    background: rgba(147, 197, 114, 0.15);
}

input[type="file"].form-control {
    border: none;
    background: transparent;
    padding: 10px 0;
}

.file-info {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--pistachio-dark);
    font-size: 0.9rem;
    margin-top: 10px;
}

.file-info i {
    font-size: 1.1rem;
}

/* ===== IMAGE PREVIEW ===== */
.image-preview {
    text-align: center;
    margin-top: 20px;
    padding: 20px;
    background: var(--white);
    border-radius: 12px;
    border: 1px solid var(--pistachio-soft);
}

.current-image-label {
    font-weight: 600;
    color: var(--pistachio-dark);
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.image-preview img {
    max-width: 300px;
    max-height: 200px;
    border-radius: 8px;
    box-shadow: var(--shadow);
    object-fit: cover;
    border: 2px solid var(--pistachio-soft);
}

.image-hint {
    font-size: 0.85rem;
    color: var(--pistachio-dark);
    margin-top: 12px;
    font-style: italic;
}

/* ===== FORM ACTIONS ===== */
.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 15px;
    padding-top: 30px;
    margin-top: 30px;
    border-top: 2px solid var(--pistachio-soft);
}

/* ===== RESPONSIVE DESIGN ===== */
@media (max-width: 1024px) {
    .admin-panel {
        margin: 20px;
    }
    
    form {
        padding: 25px;
    }
}

@media (max-width: 768px) {
    .admin-topbar {
        padding: 20px 25px;
        flex-direction: column;
        gap: 15px;
        align-items: flex-start;
    }
    
    .admin-topbar h1 {
        font-size: 1.8rem;
    }
    
    .admin-panel {
        margin: 15px;
    }
    
    .panel-header {
        padding: 20px 25px;
    }
    
    .form-row {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    form {
        padding: 20px;
    }
    
    .form-actions {
        flex-direction: column;
        gap: 10px;
    }
    
    .form-actions .btn-admin {
        width: 100%;
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .admin-topbar {
        padding: 15px 20px;
    }
    
    .admin-topbar h1 {
        font-size: 1.5rem;
    }
    
    .admin-panel {
        margin: 10px;
    }
    
    .panel-header {
        padding: 15px 20px;
    }
    
    .panel-header h2 {
        font-size: 1.1rem;
    }
    
    .form-control {
        padding: 12px 14px;
        font-size: 0.9rem;
    }
    
    .file-upload-area {
        padding: 20px;
    }
    
    .image-preview {
        padding: 15px;
    }
    
    .image-preview img {
        max-width: 250px;
        max-height: 150px;
    }
}
    </style>
<link rel="stylesheet" href="assets/css/blog_custom.css?v=<?= time() ?>">

<header class="admin-topbar">
    <div>
        <p class="topbar-meta">Gestion de contenu</p>
        <h1><?= $pageTitle ?></h1>
    </div>
    <div class="topbar-actions">
        <a href="index.php?action=admin_gestion_blogs" class="btn-admin btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Retour à la liste
        </a>
    </div>
</header>

<div class="admin-panel">
    <div class="panel-header">
        <h2><i class="fas fa-edit me-2"></i>Détails de l'article</h2>
    </div>
    
    <form action="index.php?action=<?= $isEdit ? 'admin_update_blog' : 'admin_store_blog' ?>" method="POST" enctype="multipart/form-data">
        
        <?php if($isEdit): ?>
            <input type="hidden" name="id" value="<?= $article['id_blog'] ?>">
        <?php endif; ?>

        <div style="margin-bottom: 20px;">
            <label for="titre" style="display: block; font-weight: 600; margin-bottom: 8px; color: #333;">
                Titre de l'article <span style="color: red;">*</span>
            </label>
            <input type="text" 
                   class="form-control" 
                   id="titre" 
                   name="titre" 
                   value="<?= $isEdit ? htmlspecialchars($article['titre_blog']) : '' ?>" 
                   required 
                   placeholder="Entrez un titre accrocheur..."
                   style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem;">
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
            <div>
                <label for="categorie" style="display: block; font-weight: 600; margin-bottom: 8px; color: #333;">
                    Catégorie <span style="color: red;">*</span>
                </label>
                <select class="form-control" id="categorie" name="categorie" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    <?php foreach($categories as $cat): ?>
                        <option value="<?= $cat['id_categorie'] ?>" 
                            <?= ($isEdit && $article['categorie_blog'] == $cat['id_categorie']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['nom_categorie']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="est_publie" style="display: block; font-weight: 600; margin-bottom: 8px; color: #333;">
                    Statut de publication <span style="color: red;">*</span>
                </label>
                <select class="form-control" id="est_publie" name="est_publie" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;">
                    <option value="1" <?= ($isEdit && $article['est_publie_blog'] == 1) ? 'selected' : '' ?>>Publié (Visible)</option>
                    <option value="0" <?= ($isEdit && $article['est_publie_blog'] == 0) ? 'selected' : '' ?>>Brouillon (Caché)</option>
                </select>
            </div>
        </div>

        <div style="margin-bottom: 20px;">
            <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #333;">
                Image de couverture
            </label>
            <div style="background: #f8f9fa; border-radius: 8px; padding: 20px; border: 1px solid #e0e0e0;">
                <input type="file" 
                       name="image" 
                       id="image" 
                       accept="image/*"
                       class="form-control" 
                       style="padding: 10px; border: 2px dashed #ddd; border-radius: 8px; margin-bottom: 15px;">
                <small style="color: #666; display: block; margin-bottom: 15px;">
                    <i class="fas fa-info-circle"></i> Formats acceptés: JPG, PNG, GIF, WEBP (Max: 5MB)
                </small>
                <?php if($isEdit && !empty($article['image_blog'])): ?>
                    <div style="text-align: center; margin-top: 15px;">
                        <p style="font-weight: 600; color: #333; margin-bottom: 10px;">Image actuelle:</p>
                        <?php 
                        if (strpos($article['image_blog'], 'assets/') === 0) {
                            $previewSrc = htmlspecialchars($article['image_blog']);
                        } else {
                            $previewSrc = 'assets/img/blog/' . htmlspecialchars(basename($article['image_blog']));
                        }
                        ?>
                        <img src="<?= $previewSrc ?>" 
                             alt="Image actuelle" 
                             style="max-width: 300px; max-height: 200px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); object-fit: cover;">
                        <p style="font-size: 0.85rem; color: #666; margin-top: 8px;">
                            Téléchargez une nouvelle image pour la remplacer
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div style="margin-bottom: 20px;">
            <label for="contenu" style="display: block; font-weight: 600; margin-bottom: 8px; color: #333;">
                Contenu de l'article <span style="color: red;">*</span>
            </label>
            <textarea class="form-control" 
                      id="contenu" 
                      name="contenu" 
                      rows="12" 
                      required 
                      placeholder="Rédigez votre contenu ici..."
                      style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem; resize: vertical;"><?= $isEdit ? htmlspecialchars($article['contenu_blog']) : '' ?></textarea>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 20px; border-top: 1px solid #e0e0e0;">
            <a href="index.php?action=admin_gestion_blogs" class="btn-admin btn-secondary">
                <i class="fas fa-times me-2"></i>Annuler
            </a>
            <button type="submit" class="btn-admin btn-primary">
                <i class="fas fa-save me-2"></i><?= $btnLabel ?>
            </button>
        </div>

    </form>
</div>

<?php 
// Include proper BackOffice footer
require_once __DIR__ . '/layouts/footer.php';
?>
