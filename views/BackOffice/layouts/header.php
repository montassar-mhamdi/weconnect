<?php $currentAdminPage = $currentAdminPage ?? ''; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WeConnect • Centre d'administration</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/admin_modern.css">
</head>
<body class="admin-body">
<div class="dashboard-container">
    <button class="mobile-menu-btn" id="mobileMenuBtn">
        <i class="fas fa-bars"></i>
    </button>
    
    <aside class="admin-sidebar" id="sidebar">
        <div class="sidebar-brand">
            <span>WeConnect</span>
            <small>Admin Center</small>
        </div>

        <nav class="sidebar-nav">
            <a href="index.php?action=admin_dashboard" class="sidebar-link <?php echo $currentAdminPage === 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-chart-pie"></i> Tableau de bord
            </a>
            <a href="index.php?action=admin_users" class="sidebar-link <?php echo $currentAdminPage === 'users' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> Utilisateurs
            </a>
            <a href="index.php?action=gestion_publications" class="sidebar-link <?php echo $currentAdminPage === 'gestion_publications' ? 'active' : ''; ?>">
                <i class="fas fa-comments"></i> Publications Forum
            </a>
            <a href="index.php?action=gestion_utilisateurs_activite" class="sidebar-link <?php echo $currentAdminPage === 'gestion_utilisateurs_activite' ? 'active' : ''; ?>">
                <i class="fas fa-user-chart"></i> Utilisateurs & Activité
            </a>
            <a href="index.php?action=gestion_quiz" class="sidebar-link <?php echo $currentAdminPage === 'gestion_quiz' ? 'active' : ''; ?>">
                <i class="fas fa-question-circle"></i> Gestion Quiz
            </a>
            <a href="index.php?action=admin_propositions" class="sidebar-link <?php echo $currentAdminPage === 'gestion_propositions' ? 'active' : ''; ?>">
                <i class="fas fa-lightbulb"></i> Gestion Propositions
            </a>
            <a href="index.php?action=admin_projects" class="sidebar-link">
                <i class="fas fa-project-diagram"></i> Projets
            </a>
            <a href="index.php?action=admin_gestion_blogs" class="sidebar-link <?php echo $currentAdminPage === 'gestion_blogs' ? 'active' : ''; ?>">
                <i class="fas fa-blog"></i> Gestion Blogs
            </a>
            <a href="index.php?action=admin_cours" class="sidebar-link <?php echo $currentAdminPage === 'gestion_cours' ? 'active' : ''; ?>">
                <i class="fas fa-graduation-cap"></i> Gestion Cours
            </a>
            <a href="index.php?action=admin_sponsors" class="sidebar-link <?php echo $currentAdminPage === 'gestion_sponsors' ? 'active' : ''; ?>">
                <i class="fas fa-hand-holding-heart"></i> Sponsors
            </a>
            <a href="index.php?action=acceuil" class="sidebar-link">
                <i class="fas fa-eye"></i> Voir en tant que participant
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="index.php?action=edit_profile" class="sidebar-link">
                <i class="fas fa-user-cog"></i> Modifier mon profil
            </a>
            <a href="index.php?action=logout" class="sidebar-link logout">
                <i class="fas fa-sign-out-alt"></i> Déconnexion
            </a>
        </div>
    </aside>

    <main class="admin-main">

