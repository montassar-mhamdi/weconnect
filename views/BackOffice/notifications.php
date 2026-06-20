<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../CONTROLLER/NotificationController.php');


$notificationController = new NotificationController();

$userId = $_SESSION['user_id'] ?? null;
$userEmail = $_SESSION['user_email'] ?? null;

// Marquer toutes les notifications comme lues si demandé
if (isset($_GET['mark_all_read']) && $_GET['mark_all_read'] === '1') {
    $notificationController->markAllAsRead($userId, $userEmail);
    header('Location: notifications.php');
    exit();
}

// Marquer une notification comme lue
if (isset($_GET['mark_read']) && !empty($_GET['mark_read'])) {
    $notificationController->markAsRead((int)$_GET['mark_read'], $userId, $userEmail);
    header('Location: notifications.php');
    exit();
}

// Récupérer toutes les notifications
$notifications = [];
$unreadCount = 0;
try {
    $notifications = $notificationController->getUserNotifications($userId, $userEmail, 100);
    $unreadCount = $notificationController->countUnread($userId, $userEmail);
} catch (Exception $e) {
    error_log("Erreur notifications backoffice: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Admin WeConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        /* Styles spécifiques aux notifications réutilisés et adaptés */
        .notifications-wrapper {
            padding: 20px;
        }
        .notifications-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }
        .notifications-stats {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        .stat-box {
            background: white;
            padding: 20px 30px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            text-align: center;
            min-width: 150px;
        }
        .stat-box .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #93C572;
            margin-bottom: 5px;
        }
        .stat-box .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        .btn-mark-all {
            padding: 10px 20px;
            background: #93C572;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-mark-all:hover {
            background: #7AA959;
            transform: translateY(-2px);
        }
        .notifications-list {
            display: grid;
            gap: 15px;
        }
        .notification-item {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border-left: 4px solid;
            position: relative;
        }
        .notification-item.unread {
            background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%);
            border-left-width: 6px;
        }
        .notification-item.success { border-left-color: #4CAF50; }
        .notification-item.info { border-left-color: #2196F3; }
        .notification-item.warning { border-left-color: #FF9800; }
        .notification-item.error { border-left-color: #f44336; }
        
        .notification-content-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
            gap: 15px;
        }
        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            flex-shrink: 0;
            margin-right: 15px;
        }
        .notification-item.success .notification-icon { background: #4CAF50; }
        .notification-item.info .notification-icon { background: #2196F3; }
        .notification-item.warning .notification-icon { background: #FF9800; }
        .notification-item.error .notification-icon { background: #f44336; }
        
        .notification-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        .notification-message {
            color: #555;
            line-height: 1.6;
            margin-bottom: 10px;
        }
        .notification-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.85rem;
            color: #888;
            margin-top: 10px;
        }
        .notification-actions {
            display: flex;
            gap: 10px;
        }
        .btn-action-small {
            padding: 6px 12px;
            font-size: 0.85rem;
            border-radius: 4px;
            text-decoration: none;
            transition: all 0.2s;
            cursor: pointer;
            border: none;
        }
        .btn-view {
            background: #93C572;
            color: white;
        }
        .btn-view:hover { background: #7AA959; }
        .btn-mark-read {
            background: #f0f0f0;
            color: #555;
        }
        .btn-mark-read:hover { background: #e0e0e0; }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .empty-state i {
            font-size: 4rem;
            color: #e0e0e0;
            margin-bottom: 20px;
        }
        
        
        /* Copie de styles du dashboard pour l'icone */
        .header-actions-area {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-left: auto;
            margin-right: 20px;
        }
        .notification-btn {
            position: relative;
            color: #555;
            font-size: 1.2rem;
            transition: color 0.3s;
        }
        .notification-btn:hover {
            color: #93C572;
        }
        .notification-badge-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #f44336;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 600;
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
                 <a href="notifications.php" class="nav-item active">
                    <i class="fas fa-bell"></i> Notifications
                </a>
            </nav>
        </aside>

        <main class="main-content">
            <header class="dashboard-header">
                <div class="header-title">
                    <h1>Notifications</h1>
                    <p>Centre de notifications</p>
                </div>
                
                <div class="header-actions-area">
                    <a href="notifications.php" class="notification-btn" title="Notifications">
                        <i class="fas fa-bell"></i>
                        <?php if ($unreadCount > 0): ?>
                            <span class="notification-badge-count"><?php echo $unreadCount > 99 ? '99+' : $unreadCount; ?></span>
                        <?php endif; ?>
                    </a>
                </div>

                <div class="user-menu">
                    <div class="user-avatar">AD</div>
                    <div>
                        <strong><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></strong>
                        <div class="text-muted">Administrateur</div>
                    </div>
                </div>
            </header>

            <div class="notifications-wrapper">
                <div class="notifications-stats">
                    <div class="stat-box">
                        <div class="stat-number"><?php echo count($notifications); ?></div>
                        <div class="stat-label">Total des notifications</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number"><?php echo $unreadCount; ?></div>
                        <div class="stat-label">Non lues</div>
                    </div>
                    <?php if ($unreadCount > 0): ?>
                    <div style="display: flex; align-items: center;">
                         <a href="?mark_all_read=1" class="btn-mark-all">
                            <i class="fas fa-check-double"></i> Tout marquer comme lu
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($notifications)): ?>
                    <div class="notifications-list">
                        <?php foreach($notifications as $notif): ?>
                            <div class="notification-item <?php echo $notif['type']; ?> <?php echo (isset($notif['is_read']) && $notif['is_read'] == 0) ? 'unread' : ''; ?>">
                                <div class="notification-content-header">
                                    <div style="display: flex; align-items: flex-start; flex: 1;">
                                        <div class="notification-icon">
                                            <?php
                                            $icons = [
                                                'success' => '<i class="fas fa-check-circle"></i>',
                                                'info' => '<i class="fas fa-info-circle"></i>',
                                                'warning' => '<i class="fas fa-exclamation-triangle"></i>',
                                                'error' => '<i class="fas fa-times-circle"></i>'
                                            ];
                                            echo $icons[$notif['type']] ?? '<i class="fas fa-bell"></i>';
                                            ?>
                                        </div>
                                        <div>
                                            <div class="notification-title"><?php echo htmlspecialchars($notif['title']); ?></div>
                                            <div class="notification-message"><?php echo nl2br(htmlspecialchars($notif['message'])); ?></div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="notification-meta">
                                    <span>
                                        <i class="fas fa-clock"></i>
                                        <?php echo date('d/m/Y à H:i', strtotime($notif['created_at'])); ?>
                                    </span>
                                    <div class="notification-actions">
                                        <?php if ($notif['is_read'] == 0): ?>
                                            <a href="?mark_read=<?php echo $notif['id']; ?>" class="btn-action-small btn-mark-read">
                                                <i class="fas fa-check"></i> Lu
                                            </a>
                                        <?php endif; ?>
                                        <?php if (!empty($notif['proposition_id'])): ?>
                                            <a href="../frontoffice/details_proposition.php?id=<?php echo $notif['proposition_id']; ?>" class="btn-action-small btn-view" target="_blank">
                                                <i class="fas fa-eye"></i> Voir
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>Aucune notification</h3>
                        <p>Vous n'avez pas encore de notifications.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
