<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../CONTROLLER/ReviewController.php');
require_once(__DIR__ . '/../../CONTROLLER/NotificationController.php');


$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header('Location: ../frontoffice/login.php');
    exit;
}

$reviewController = new ReviewController();
$globalStats = $reviewController->getGlobalStats();
$allReviews = $reviewController->getAllReviews();
$notificationController = new NotificationController();
$unreadCount = $notificationController->countUnread($userId, $_SESSION['user_email'] ?? null);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Impact - Admin WeConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .impact-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .impact-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform 0.2s;
        }
        .impact-card:hover { transform: translateY(-3px); }
        .impact-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }
        .impact-icon.blue { background: #e3f2fd; color: #1976d2; }
        .impact-icon.green { background: #e8f5e9; color: #2e7d32; }
        .impact-icon.orange { background: #fff3e0; color: #ef6c00; }
        .impact-icon.purple { background: #f3e5f5; color: #7b1fa2; }
        
        .impact-info h3 { margin: 0; font-size: 1.8rem; font-weight: 700; color: #333; }
        .impact-info p { margin: 5px 0 0 0; color: #666; font-size: 0.9rem; }

        .reviews-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .review-item {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            gap: 15px;
        }
        .review-item:last-child { border-bottom: none; }
        .reviewer-avatar {
            width: 40px; 
            height: 40px; 
            border-radius: 50%; 
            background: #eee; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-weight: bold; 
            color: #555;
            flex-shrink: 0;
        }
        .review-content { flex: 1; }
        .review-header { display: flex; justify-content: space-between; margin-bottom: 5px; }
        .stars { color: #fece3c; font-size: 0.9rem; margin-bottom: 8px; }
        .review-text { color: #555; line-height: 1.5; font-size: 0.95rem; }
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
                <a href="favoris.php" class="nav-item">
                    <i class="fas fa-heart"></i> Les Favoris
                </a>
                <a href="impact.php" class="nav-item active">
                    <i class="fas fa-chart-line"></i> Les Impacts
                </a>
            </nav>
        </aside>

        <main class="main-content">
            <header class="dashboard-header">
                <div class="header-title">
                    <h1>Les Impacts</h1>
                    <p>Statistiques globales et avis de la communauté</p>
                </div>
                <div class="user-menu">
                    <div class="user-avatar">AD</div>
                    <div>
                        <strong><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></strong>
                        <div class="text-muted">Administrateur</div>
                    </div>
                </div>
            </header>

            <div class="impact-stats-grid">
                <div class="impact-card">
                    <div class="impact-icon orange">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="impact-info">
                        <h3><?php echo $globalStats['avg_rating']; ?></h3>
                        <p>Note Moyenne Globale</p>
                    </div>
                </div>

                <div class="impact-card">
                    <div class="impact-icon blue">
                        <i class="fas fa-comments"></i>
                    </div>
                    <div class="impact-info">
                        <h3><?php echo $globalStats['total_reviews']; ?></h3>
                        <p>Total Avis</p>
                    </div>
                </div>
            </div>

            <div class="reviews-section">
                <h2 style="margin-top: 0; margin-bottom: 20px; font-size: 1.3rem; border-bottom: 1px solid #eee; padding-bottom: 15px;">Derniers avis sur la plateforme</h2>
                
                <?php if (!empty($allReviews)): ?>
                    <?php foreach ($allReviews as $review): ?>
                        <div class="review-item">
                            <div class="reviewer-avatar">
                                <?php echo strtoupper(substr($review['reviewer_first_name'], 0, 1) . substr($review['reviewer_last_name'], 0, 1)); ?>
                            </div>
                            <div class="review-content">
                                <div class="review-header" style="flex-direction: column; align-items: flex-start;">
                                    <div>
                                        <strong style="color: #333;"><?php echo htmlspecialchars($review['reviewer_first_name'] . ' ' . $review['reviewer_last_name']); ?></strong>
                                        <span style="color: #666; font-size: 0.9rem;"> a laissé un avis sur </span>
                                        <strong style="color: var(--pistachio-dark);"><?php echo htmlspecialchars($review['proposition_titre']); ?></strong>
                                    </div>
                                    <span style="color: #999; font-size: 0.85rem; margin-top: 4px;"><?php echo date('d/m/Y H:i', strtotime($review['date_review'])); ?></span>
                                </div>
                                <div class="stars" style="margin-top: 5px;">
                                    <?php for($i=1; $i<=5; $i++) echo ($i <= $review['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>'); ?>
                                </div>
                                <div class="review-text">
                                    <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                                </div>
                                <div style="margin-top: 8px; font-size: 0.85rem; color: #888;">
                                    Proposition de : <?php echo htmlspecialchars($review['target_first_name'] . ' ' . $review['target_last_name']); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #999; padding: 20px;">Aucun avis reçu sur la plateforme pour le moment.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
