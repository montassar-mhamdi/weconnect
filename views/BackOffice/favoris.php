<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../CONTROLLER/RecommendationController.php');

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header('Location: ../frontoffice/login.php');
    exit;
}

$recommendationController = new RecommendationController();
$favorites = $recommendationController->getAllFavorites();

// Helper for notifications (shared layout)
require_once(__DIR__ . '/../../CONTROLLER/NotificationController.php');
$notificationController = new NotificationController();
$unreadCount = $notificationController->countUnread($userId, $_SESSION['user_email'] ?? null);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Favoris - Admin WeConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .favorites-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .fav-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: transform 0.2s;
            border: 1px solid #eee;
            position: relative;
        }
        .fav-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .fav-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        .fav-icon {
            width: 40px;
            height: 40px;
            background: #ffe0e3;
            color: #ff4757;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        .fav-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #333;
            margin: 0;
            line-height: 1.4;
        }
        .fav-actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
        }
        .btn-view {
            flex: 1;
            text-align: center;
            padding: 8px;
            background: #f8f9fa;
            color: #333;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 500;
            transition: background 0.2s;
        }
        .btn-view:hover {
            background: #e9ecef;
        }
        .empty-state {
            text-align: center;
            padding: 50px;
            color: #999;
            background: white;
            border-radius: 12px;
            margin-top: 20px;
        }
        .user-badge {
            background: #e3f2fd;
            color: #1976d2;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            margin-bottom: 8px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">We<span>Connect</span></div>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">
                    <i class="fas fa-home"></i> Tableau de bord
                </a>
                <a href="liste_propositions_admin.php" class="nav-item">
                    <i class="fas fa-lightbulb"></i> Propositions
                </a>
                <a href="notifications.php" class="nav-item">
                    <i class="fas fa-bell"></i> Notifications
                    <?php if ($unreadCount > 0): ?>
                        <span style="background: #f44336; color: white; border-radius: 50%; font-size: 0.7rem; padding: 2px 6px; margin-left: auto;"><?php echo $unreadCount > 99 ? '99+' : $unreadCount; ?></span>
                    <?php endif; ?>
                </a>
                <a href="favoris.php" class="nav-item active">
                    <i class="fas fa-heart"></i> Les Favoris
                </a>
                <a href="impact.php" class="nav-item">
                    <i class="fas fa-chart-line"></i> Les Impacts
                </a>
            </nav>
        </aside>

        <main class="main-content">
            <header class="dashboard-header">
                <div class="header-title">
                    <h1>Les Favoris</h1>
                    <p>Liste globale des propositions favorites des utilisateurs</p>
                </div>
                <div class="user-menu">
                    <div class="user-avatar">AD</div>
                    <div>
                        <strong><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></strong>
                        <div class="text-muted">Administrateur</div>
                    </div>
                </div>
            </header>

            <?php if (!empty($favorites)): ?>
                <div class="favorites-grid">
                    <?php foreach ($favorites as $fav): ?>
                        <div class="fav-card">
                            <div class="fav-header">
                                <div class="fav-icon">
                                    <i class="fas fa-heart"></i>
                                </div>
                                <small style="color:#999;"><?php echo date('d/m/Y', strtotime($fav['created_at'])); ?></small>
                            </div>
                            <span class="user-badge">
                                <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($fav['first_name'] . ' ' . $fav['last_name']); ?>
                            </span>
                            <h3 class="fav-title"><?php echo htmlspecialchars($fav['titre']); ?></h3>
                            <div class="fav-actions">
                                <a href="../frontoffice/details_proposition.php?id=<?php echo $fav['proposition_id']; ?>" class="btn-view" target="_blank">
                                    <i class="fas fa-external-link-alt"></i> Voir la proposition
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="far fa-heart" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.5;"></i>
                    <h3>Aucun favori enregistré</h3>
                    <p>Les utilisateurs n'ont pas encore ajouté de favoris.</p>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
