<?php
// views/BackOffice/gestion_blogs.php
$currentAdminPage = 'gestion_blogs';
require_once __DIR__ . '/layouts/header.php';
?>

<!-- Dynamic Styles -->
<link rel="stylesheet" href="assets/css/blog_custom.css?v=<?= time() ?>">

<header class="admin-topbar">
    <div>
        <p class="topbar-meta">Gestion de contenu</p>
        <h1>Gestion des Articles de Blog</h1>
    </div>
    <div class="topbar-actions">
        <a href="index.php?action=admin_create_blog" class="btn-admin btn-primary">
            <i class="fas fa-plus me-2"></i>Nouvel Article
        </a>
    </div>
</header>

<!-- Messages Flash -->
<?php if(isset($_SESSION['success'])): ?>
    <div class="admin-panel" style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
        <span class="stat-trend positive">
            <i class="fas fa-check-circle"></i>
            <?= $_SESSION['success']; unset($_SESSION['success']); ?>
        </span>
    </div>
<?php endif; ?>

<div class="admin-panel">
    <div class="panel-header">
        <h2><i class="fas fa-list me-2"></i>Liste des Articles</h2>
    </div>
    
    <?php if(empty($articles)): ?>
        <div style="text-center py-5; color: #666;">
            <img src="https://img.icons8.com/clouds/100/000000/blog.png" alt="No Data" style="margin-bottom: 15px;">
            <p style="margin: 0;">Aucun article trouvé.</p>
            <p style="font-size: 0.9rem; margin-top: 5px;">Créez votre premier article pour commencer!</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 60px;">ID</th>
                        <th>Article</th>
                        <th style="width: 150px;">Catégorie</th>
                        <th style="width: 120px;">Statut</th>
                        <th style="width: 120px;">Date</th>
                        <th style="width: 120px; text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($articles as $article): ?>
                    <tr>
                        <td><span class="badge badge-secondary">#<?= $article['id_blog'] ?></span></td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <?php 
                                if (!empty($article['image_blog'])) {
                                    if (strpos($article['image_blog'], 'uploads/') === 0) {
                                        $imgSrc = htmlspecialchars($article['image_blog']);
                                    } else {
                                        $imgSrc = 'assets/img/blog/' . htmlspecialchars(basename($article['image_blog']));
                                    }
                                } else {
                                    $imgSrc = 'https://placehold.co/50x50?text=IMG';
                                }
                                ?>
                                <img src="<?= $imgSrc ?>" alt="img" style="width: 40px; height: 40px; border-radius: 8px; object-fit: cover;">
                                <div>
                                    <div style="font-weight: 600; color: #333; margin-bottom: 3px;"><?= htmlspecialchars($article['titre_blog']) ?></div>
                                    <div style="font-size: 0.85rem; color: #666;"><?= substr(strip_tags($article['contenu_blog']), 0, 50) ?>...</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge badge-info"><?= htmlspecialchars($article['nom_categorie']) ?></span></td>
                        <td>
                            <?php if($article['est_publie_blog']): ?>
                                <span class="badge badge-success">Publié</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Brouillon</span>
                            <?php endif; ?>
                        </td>
                        <td style="color: #666; font-size: 0.9rem;"><?= date('d/m/Y', strtotime($article['date_creation_blog'])) ?></td>
                        <td>
                            <div class="action-group">
                                <a href="index.php?action=admin_edit_blog&id=<?= $article['id_blog'] ?>" 
                                   class="btn-action btn-edit" 
                                   title="Modifier">
                                    <i class="fas fa-edit"></i> Modifier
                                </a>
                                <a href="index.php?action=admin_delete_blog&id=<?= $article['id_blog'] ?>" 
                                   class="btn-action btn-delete" 
                                   title="Supprimer"
                                   onclick="return confirm('⚠️ Êtes-vous sûr de vouloir supprimer cet article ?\n\nCette action est irréversible.')">
                                    <i class="fas fa-trash-alt"></i> Supprimer
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<style>
/* Action buttons for blog management */
./* ===== GESTION BLOG BACKOFFICE STYLES ===== */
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

/* ===== TABLE STYLES ===== */
.table-responsive {
    overflow-x: auto;
    border-radius: 0 0 20px 20px;
}

.admin-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 800px;
}

.admin-table th {
    background: linear-gradient(135deg, var(--pistachio-soft), transparent);
    padding: 18px 20px;
    text-align: left;
    font-weight: 600;
    color: var(--pistachio-dark);
    border-bottom: 2px solid var(--pistachio-light);
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.admin-table td {
    padding: 16px 20px;
    border-bottom: 1px solid var(--pistachio-soft);
    color: var(--gray-dark);
    vertical-align: middle;
}

.admin-table tr {
    transition: all 0.3s ease;
}

.admin-table tr:hover {
    background: var(--pistachio-transparent);
    transform: translateX(4px);
}

.admin-table tr.selected-row {
    background: linear-gradient(135deg, rgba(147, 197, 114, 0.15), rgba(122, 169, 89, 0.1)) !important;
    box-shadow: inset 0 0 20px rgba(147, 197, 114, 0.2);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border-left: 4px solid var(--pistachio);
    transform: translateX(4px);
}

.admin-table tr:last-child td {
    border-bottom: none;
}

/* ===== BADGE STYLES ===== */
.badge {
    display: inline-block;
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: capitalize;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    color: var(--white);
}

.badge-secondary {
    background: linear-gradient(135deg, #6c757d, #5a6268);
}

.badge-info {
    background: linear-gradient(135deg, var(--pistachio-light), #A5C98E);
}

.badge-success {
    background: linear-gradient(135deg, var(--pistachio), var(--pistachio-light));
}

.badge-warning {
    background: linear-gradient(135deg, var(--pistachio-warning), #95AD67);
}

/* ===== ACTION BUTTONS ===== */
.action-group {
    display: flex;
    gap: 10px;
    align-items: center;
    justify-content: center;
}

.btn-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 20px;
    text-decoration: none;
    font-size: 0.85rem;
    font-weight: 600;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.btn-action:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-hover);
}

.btn-action:active {
    transform: translateY(0);
}

.btn-action i {
    font-size: 0.9rem;
}

.btn-edit {
    background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
    color: white;
}

.btn-edit:hover {
    background: linear-gradient(135deg, var(--pistachio-dark), #6A9550);
}

.btn-delete {
    background: linear-gradient(135deg, #ff4757, #ff6b81);
    color: white;
}

.btn-delete:hover {
    background: linear-gradient(135deg, #ff3742, #ff4757);
}

/* ===== FLASH MESSAGE STYLES ===== */
.flash-message {
    background: linear-gradient(135deg, var(--pistachio-soft), #E8F4E0);
    color: var(--pistachio-dark);
    padding: 16px 20px;
    border-radius: 12px;
    margin: 0 30px 25px;
    font-weight: 500;
    display: flex;
    align-items: center;
    box-shadow: var(--shadow);
    border-left: 4px solid var(--pistachio);
    animation: fadeInUp 0.5s ease forwards;
}

.flash-message i {
    margin-right: 12px;
    font-size: 1.2rem;
}

/* ===== NO DATA STYLES ===== */
.no-data {
    text-align: center;
    padding: 60px 20px;
    color: var(--gray);
}

.no-data img {
    width: 100px;
    height: 100px;
    margin-bottom: 20px;
    opacity: 0.7;
}

.no-data p {
    font-size: 1.1rem;
    margin-bottom: 10px;
}

.no-data .hint {
    font-size: 0.9rem;
    color: var(--pistachio-dark);
}

/* ===== IMAGE STYLES ===== */
.article-image {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    object-fit: cover;
    border: 2px solid var(--pistachio-soft);
}

.article-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.article-title {
    font-weight: 600;
    color: var(--dark);
    margin-bottom: 5px;
}

.article-excerpt {
    font-size: 0.85rem;
    color: var(--gray);
    line-height: 1.4;
}

/* ===== RESPONSIVE DESIGN ===== */
@media (max-width: 1024px) {
    .admin-panel {
        margin: 20px;
    }
    
    .flash-message {
        margin: 0 20px 20px;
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
    
    .admin-table {
        font-size: 0.85rem;
    }
    
    .admin-table th,
    .admin-table td {
        padding: 12px 15px;
    }
    
    .action-group {
        flex-direction: column;
        gap: 8px;
    }
    
    .btn-action {
        width: 100%;
        justify-content: center;
    }
    
    .article-info {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
    
    .article-image {
        width: 60px;
        height: 60px;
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
    
    .no-data {
        padding: 40px 15px;
    }
    
    .no-data img {
        width: 80px;
        height: 80px;
    }
}
</style>
</style>

<?php 
// Include proper BackOffice footer
require_once __DIR__ . '/layouts/footer.php';
?>
