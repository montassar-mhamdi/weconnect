<?php


$notificationController = new NotificationController();

$userId = $_SESSION['user_id'] ?? null;
$userEmail = $_SESSION['user_email'] ?? null;

// Marquer toutes les notifications comme lues si demandé
if (isset($_GET['mark_all_read']) && $_GET['mark_all_read'] === '1') {
    $notificationController->markAllAsRead($userId, $userEmail);
    header('Location: index.php?action=mes_propositions_notifications');
    exit();
}

// Marquer une notification comme lue
if (isset($_GET['mark_read']) && !empty($_GET['mark_read'])) {
    $notificationController->markAsRead((int)$_GET['mark_read'], $userId, $userEmail);
    header('Location: index.php?action=mes_propositions_notifications');
    exit();
}

// Récupérer toutes les notifications
$notifications = [];
$unreadCount = 0;
try {
    $notifications = $notificationController->getUserNotifications($userId, $userEmail, 100);
    $unreadCount = $notificationController->countUnread($userId, $userEmail);
    
    // Debug
    error_log("Notifications récupérées: " . count($notifications));
    error_log("Notifications non lues: " . $unreadCount);
    if (!empty($notifications)) {
        error_log("Première notification: " . print_r($notifications[0], true));
    } else {
        error_log("Aucune notification trouvée pour userId: " . ($userId ?? 'NULL') . ", userEmail: " . ($userEmail ?? 'NULL'));
    }
} catch (Exception $e) {
    error_log("Erreur lors de la récupération des notifications: " . $e->getMessage());
    error_log("Trace: " . $e->getTraceAsString());
    $notifications = [];
    $unreadCount = 0;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Mes notifications - WeConnect</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --pistachio: #93C572;
      --pistachio-dark: #7AB55C;
      --pistachio-light: #B8E794;
      --pistachio-soft: #E8F5E0;
      --dark: #2c3e50;
      --gray: #6c757d;
      --gray-dark: #495057;
      --gray-light: #f8f9fa;
      --white: #ffffff;
      --shadow: 0 2px 10px rgba(0,0,0,0.1);
      --shadow-hover: 0 4px 20px rgba(0,0,0,0.15);
    }
    
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    body {
      font-family: 'Inter', sans-serif;
      background: #f8f9fa;
      color: var(--dark);
      line-height: 1.6;
    }
    
    /* Navbar Styles */
    .navbar {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      background: white;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      z-index: 1000;
      padding: 15px 0;
    }
    
    .nav-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .nav-logo .logo {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--pistachio);
    }
    
    .nav-logo .logo span {
      color: var(--dark);
    }
    
    .nav-menu {
      display: flex;
      gap: 20px;
      align-items: center;
    }
    
    .nav-link {
      text-decoration: none;
      color: var(--gray-dark);
      font-weight: 500;
      padding: 8px 15px;
      border-radius: 6px;
      transition: all 0.3s;
    }
    
    .nav-link:hover {
      background: var(--pistachio-soft);
      color: var(--pistachio-dark);
    }
    
    .nav-link.active {
      background: var(--pistachio);
      color: white;
    }
    
    .nav-actions {
      display: flex;
      gap: 15px;
      align-items: center;
    }
    
    .notification-icon-link {
      position: relative;
      color: var(--dark);
      font-size: 1.2rem;
      text-decoration: none;
    }
    
    .notification-badge {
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
      font-weight: bold;
    }
    
    .welcome-text {
      color: var(--gray-dark);
      font-weight: 500;
    }
    
    /* Footer Styles */
    footer {
      background: var(--dark);
      color: white;
      padding: 40px 0 20px;
      margin-top: 60px;
    }
    
    .footer-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
    }
    
    .footer-content {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 30px;
      margin-bottom: 30px;
    }
    
    .footer-section h4 {
      color: var(--pistachio-light);
      margin-bottom: 15px;
    }
    
    .footer-section p {
      color: #bbb;
      line-height: 1.8;
    }
    
    .footer-section ul {
      list-style: none;
    }
    
    .footer-section ul li {
      margin-bottom: 8px;
    }
    
    .footer-section a {
      color: #bbb;
      text-decoration: none;
      transition: color 0.3s;
    }
    
    .footer-section a:hover {
      color: var(--pistachio-light);
    }
    
    .footer-logo .logo {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--pistachio-light);
    }
    
    .footer-logo .logo span {
      color: white;
    }
    
    .footer-bottom {
      border-top: 1px solid #444;
      padding-top: 20px;
      text-align: center;
      color: #bbb;
    }
  <style>
    .notifications-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 120px 20px 40px;
    }
    .notifications-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 30px;
      flex-wrap: wrap;
      gap: 20px;
    }
    .notifications-header h1 {
      font-size: 2.5rem;
      color: var(--pistachio-dark);
      margin: 0;
    }
    .header-actions {
      display: flex;
      gap: 15px;
      align-items: center;
    }
    .btn-mark-all {
      padding: 10px 20px;
      background: var(--pistachio);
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
      background: var(--pistachio-dark);
      transform: translateY(-2px);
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
      box-shadow: var(--shadow);
      text-align: center;
      min-width: 150px;
    }
    .stat-box .stat-number {
      font-size: 2rem;
      font-weight: 700;
      color: var(--pistachio);
      margin-bottom: 5px;
    }
    .stat-box .stat-label {
      color: var(--gray);
      font-size: 0.9rem;
    }
    .notifications-list {
      display: grid;
      gap: 15px;
    }
    .notification-item {
      background: white;
      border-radius: 12px;
      padding: 20px;
      box-shadow: var(--shadow);
      transition: all 0.3s;
      border-left: 4px solid;
      position: relative;
    }
    .notification-item:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-hover);
    }
    .notification-item.unread {
      background: linear-gradient(135deg, #ffffff 0%, var(--pistachio-soft) 100%);
      border-left-width: 6px;
    }
    .notification-item.success {
      border-left-color: #4CAF50;
    }
    .notification-item.info {
      border-left-color: #2196F3;
    }
    .notification-item.warning {
      border-left-color: #FF9800;
    }
    .notification-item.error {
      border-left-color: #f44336;
    }
    .notification-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-bottom: 10px;
      gap: 15px;
    }
    .notification-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--dark);
      margin-bottom: 5px;
      flex: 1;
    }
    .notification-message {
      color: var(--gray-dark);
      line-height: 1.6;
      margin-bottom: 10px;
    }
    .notification-meta {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 0.85rem;
      color: var(--gray);
      margin-top: 10px;
    }
    .notification-actions {
      display: flex;
      gap: 10px;
    }
    .btn-view {
      padding: 8px 16px;
      background: var(--pistachio);
      color: white;
      text-decoration: none;
      border-radius: 6px;
      font-size: 0.9rem;
      transition: all 0.3s;
    }
    .btn-view:hover {
      background: var(--pistachio-dark);
    }
    .btn-mark-read {
      padding: 8px 16px;
      background: #f0f0f0;
      color: var(--gray-dark);
      text-decoration: none;
      border-radius: 6px;
      font-size: 0.9rem;
      transition: all 0.3s;
      border: none;
      cursor: pointer;
    }
    .btn-mark-read:hover {
      background: #e0e0e0;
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
    }
    .notification-item.success .notification-icon {
      background: #4CAF50;
    }
    .notification-item.info .notification-icon {
      background: #2196F3;
    }
    .notification-item.warning .notification-icon {
      background: #FF9800;
    }
    .notification-item.error .notification-icon {
      background: #f44336;
    }
    .empty-state {
      text-align: center;
      padding: 60px 20px;
      background: white;
      border-radius: 12px;
      box-shadow: var(--shadow);
    }
    .empty-state i {
      font-size: 4rem;
      color: var(--pistachio-light);
      margin-bottom: 20px;
    }
    .empty-state h3 {
      color: var(--gray-dark);
      margin-bottom: 10px;
    }
    .empty-state p {
      color: var(--gray);
    }
  </style>
</head>
<body>
<nav class="navbar">
    <div class="nav-container">
        <div class="nav-logo">
            <span class="logo">We<span>Connect</span></span>
        </div>
        <div class="nav-menu">
            <a href="index.php?action=propositions" class="nav-link">Propositions</a>
            <a href="index.php?action=add_proposition" class="nav-link">Soumettre</a>
            <a href="index.php?action=historique_participations" class="nav-link">Historique participations</a>
            <a href="index.php?action=mes_propositions_notifications" class="nav-link active">Notifications</a>
            <a href="index.php?action=admin_dashboard" class="nav-link">Admin</a>
        </div>
        <div class="nav-actions">
            <a href="index.php?action=mes_propositions_notifications" class="notification-icon-link" title="Notifications">
                <i class="fas fa-bell"></i>
                <?php if ($unreadCount > 0): ?>
                    <span class="notification-badge"><?php echo $unreadCount > 99 ? '99+' : $unreadCount; ?></span>
                <?php endif; ?>
            </a>
            <span class="welcome-text">Bonjour, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Invité'); ?></span>
        </div>
    </div>
</nav>

<div class="notifications-container">
    <div class="notifications-header">
        <h1><i class="fas fa-bell"></i> Mes notifications</h1>
        <?php if ($unreadCount > 0): ?>
            <div class="header-actions">
                <a href="?mark_all_read=1" class="btn-mark-all">
                    <i class="fas fa-check-double"></i> Tout marquer comme lu
                </a>
            </div>
        <?php endif; ?>
    </div>

    <div class="notifications-stats">
        <div class="stat-box">
            <div class="stat-number"><?php echo count($notifications); ?></div>
            <div class="stat-label">Total</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo $unreadCount; ?></div>
            <div class="stat-label">Non lues</div>
        </div>
    </div>

    <?php 
    ?>
    <?php if (!empty($notifications)): ?>
        <div class="notifications-list">
            <?php foreach($notifications as $notif): ?>
                <div class="notification-item <?php echo $notif['type']; ?> <?php echo (isset($notif['is_read']) && $notif['is_read'] == 0) ? 'unread' : ''; ?>">
                    <div class="notification-header">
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
                        <div style="flex: 1;">
                            <div class="notification-title"><?php echo htmlspecialchars($notif['title']); ?></div>
                            <div class="notification-message"><?php echo nl2br(htmlspecialchars($notif['message'])); ?></div>
                            <div class="notification-meta">
                                <span>
                                    <i class="fas fa-clock"></i>
                                    <?php echo date('d/m/Y à H:i', strtotime($notif['created_at'])); ?>
                                </span>
                                <div class="notification-actions">
                                    <?php if ($notif['is_read'] == 0): ?>
                                        <a href="?mark_read=<?php echo $notif['id']; ?>" class="btn-mark-read">
                                            <i class="fas fa-check"></i> Marquer comme lu
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($notif['proposition_id'])): ?>
                                        <a href="index.php?action=details_proposition&id=<?php echo $notif['proposition_id']; ?>" class="btn-view">
                                            <i class="fas fa-eye"></i> Voir la proposition
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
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

<footer id="contact">
    <div class="footer-container">
        <div class="footer-content">
            <div class="footer-section">
                <div class="footer-logo">
                    <span class="logo">We<span>Connect</span></span>
                </div>
                <p>Plateforme citoyenne pour partager des initiatives utiles et concrètes.</p>
            </div>
            <div class="footer-section">
                <h4>Navigation</h4>
                <ul>
                    <li><a href="index.php?action=propositions">Propositions</a></li>
                    <li><a href="index.php?action=add_proposition">Soumettre</a></li>
                    <li><a href="index.php?action=historique_participations">Historique participations</a></li>
                    <li><a href="index.php?action=mes_propositions_notifications">Notifications</a></li>
                    <li><a href="index.php?action=admin_dashboard">Admin</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© <?php echo date('Y'); ?> WeConnect. Tous droits réservés.</p>
        </div>
    </div>
</footer>

</body>
</html>

