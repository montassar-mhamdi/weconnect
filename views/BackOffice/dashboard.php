<?php

if (!isset($users) || is_null($users)) {
    $users = [];
}
$totalUsers = count($users);
$activeUsers = 0;
$blockedUsers = 0;
$associations = 0;
$joinedToday = 0;
$today = date('Y-m-d');

foreach ($users as $user) {
    if ($user['user_type'] === 'BackOffice') {
        continue;
    }

    if (strtolower($user['status']) === 'active') {
        $activeUsers++;
    } else {
        $blockedUsers++;
    }

    if (strtolower($user['user_type']) === 'association') {
        $associations++;
    }

    if (date('Y-m-d', strtotime($user['created_at'])) === $today) {
        $joinedToday++;
    }
}
?>

<?php
$currentAdminPage = 'dashboard';
include 'layouts/header.php';
?>

    <header class="admin-topbar">
        <div>
            <p class="topbar-meta">Centre de contrôle WeConnect</p>
            <h1>Tableau de bord</h1>
        </div>
        <div class="topbar-actions">
            <form method="get" action="index.php" class="search-field">
                <input type="hidden" name="action" value="admin_dashboard">
                <i class="fas fa-search"></i>
                <input
                    type="search"
                    name="search"
                    placeholder="Rechercher un utilisateur (nom ou prénom)"
                    value="<?php echo isset($pagination['search']) ? htmlspecialchars($pagination['search']) : ''; ?>"
                >
            </form>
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
        <article class="admin-stat-card" style="border-left-color: var(--pistachio);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                <div>
                    <span>Total utilisateurs</span>
                    <strong style="font-size: 2.5rem; display: block; margin: 10px 0;"><?php echo $totalUsers; ?></strong>
                </div>
                <div style="width: 60px; height: 60px; background: var(--pistachio-soft); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-users" style="font-size: 1.8rem; color: var(--pistachio);"></i>
                </div>
            </div>
            <div class="stat-trend positive">
                <i class="fas fa-arrow-up"></i> Tous les utilisateurs enregistrés
            </div>
        </article>
        
        <article class="admin-stat-card" style="border-left-color: #2ed573;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                <div>
                    <span>Citoyens actifs</span>
                    <strong style="font-size: 2.5rem; display: block; margin: 10px 0;"><?php echo $activeUsers; ?></strong>
                </div>
                <div style="width: 60px; height: 60px; background: #e8f5e8; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-user-check" style="font-size: 1.8rem; color: #2ed573;"></i>
                </div>
            </div>
            <div class="stat-trend positive">
                <i class="fas fa-check-circle"></i> <?php echo $joinedToday; ?> inscrit(s) aujourd'hui
            </div>
        </article>
        
        <article class="admin-stat-card" style="border-left-color: #ffa502;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                <div>
                    <span>Comptes bloqués</span>
                    <strong style="font-size: 2.5rem; display: block; margin: 10px 0;"><?php echo $blockedUsers; ?></strong>
                </div>
                <div style="width: 60px; height: 60px; background: #fff3e0; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-user-lock" style="font-size: 1.8rem; color: #ffa502;"></i>
                </div>
            </div>
            <div class="stat-trend neutral">
                <i class="fas fa-shield-alt"></i> Nécessitent une attention
            </div>
        </article>
        
        <article class="admin-stat-card" style="border-left-color: #3742fa;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                <div>
                    <span>Associations</span>
                    <strong style="font-size: 2.5rem; display: block; margin: 10px 0;"><?php echo $associations; ?></strong>
                </div>
                <div style="width: 60px; height: 60px; background: #e3f2fd; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-people-group" style="font-size: 1.8rem; color: #3742fa;"></i>
                </div>
            </div>
            <div class="stat-trend positive">
                <i class="fas fa-building"></i> Partenaires actifs
            </div>
        </article>

        <!-- NOUVEAU : Carte pour les projets -->
        <article class="admin-stat-card" style="border-left-color: #9c27b0;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                <div>
                    <span>Gestion des Projets</span>
                    <strong style="font-size: 1.5rem; display: block; margin: 10px 0;">Accéder aux projets</strong>
                </div>
                <div style="width: 60px; height: 60px; background: #f3e5f5; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-project-diagram" style="font-size: 1.8rem; color: #9c27b0;"></i>
                </div>
            </div>
            <a href="index.php?action=admin_projects" class="dashboard-action-btn" style="background: #9c27b0;">
                <i class="fas fa-cog"></i> Gérer les projets
            </a>
        </article>

        <!-- NOUVEAU : Carte pour les Blogs -->
        <article class="admin-stat-card" style="border-left-color: #e91e63;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                <div>
                    <span>Gestion des Blogs</span>
                    <strong style="font-size: 2.5rem; display: block; margin: 10px 0;"><?php echo isset($totalBlogs) ? $totalBlogs : 0; ?></strong>
                </div>
                <div style="width: 60px; height: 60px; background: #fce4ec; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <i class=" fas fa-blog" style="font-size: 1.8rem; color: #e91e63;"></i>
                </div>
            </div>
            <a href="index.php?action=admin_gestion_blogs" class="dashboard-action-btn" style="background: #e91e63;">
                <i class="fas fa-newspaper"></i> Gérer les articles
            </a>
        </article>
    </section>

    <style>
    .dashboard-action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 12px 24px;
        background: var(--pistachio);
        color: white;
        text-decoration: none;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        width: 100%;
        margin-top: 10px;
    }

    .dashboard-action-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        color: white;
    }

    .dashboard-action-btn:active {
        transform: translateY(0);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .dashboard-action-btn i {
        font-size: 1rem;
    }
    </style>

<?php include 'layouts/footer.php'; ?>