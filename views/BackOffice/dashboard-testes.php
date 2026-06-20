<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../CONTROLLER/PropositionController.php');
require_once(__DIR__ . '/../../CONTROLLER/NotificationController.php');


$controller = new PropositionController();
$stats = $controller->getStats();
$recentPropositions = array_slice($controller->listForAdmin(), 0, 5);

// Récupérer le nombre de notifications non lues
$notificationController = new NotificationController();
$userId = $_SESSION['user_id'] ?? null;
$userEmail = $_SESSION['user_email'] ?? null;
$unreadCount = $notificationController->countUnread($userId, $userEmail);

// Récupérer les notifications de nouvelles propositions publiées
$notifications = $_SESSION['new_proposition_notifications'] ?? [];
if (isset($_SESSION['new_proposition_notifications'])) {
    unset($_SESSION['new_proposition_notifications']);
}

// Récupérer les notifications toast
$toastNotifications = $_SESSION['toast_notifications'] ?? [];
if (isset($_SESSION['toast_notifications'])) {
    unset($_SESSION['toast_notifications']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - WeConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
      .notification-popup {
        position: fixed;
        top: 20px;
        right: 20px;
        color: white;
        padding: 20px 25px;
        border-radius: 12px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        z-index: 10000;
        min-width: 300px;
        max-width: 400px;
        animation: slideInRight 0.5s ease-out;
        display: none;
      }
      .notification-popup.show {
        display: block;
      }
      .notification-popup .notification-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 10px;
      }
      .notification-popup .notification-header i {
        font-size: 24px;
      }
      .notification-popup .notification-title {
        font-weight: 600;
        font-size: 18px;
      }
      .notification-popup .notification-message {
        font-size: 14px;
        opacity: 0.95;
        line-height: 1.5;
      }
      .notification-popup .notification-close {
        position: absolute;
        top: 10px;
        right: 10px;
        background: rgba(255, 255, 255, 0.2);
        border: none;
        color: white;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        transition: background 0.3s;
      }
      .notification-popup .notification-close:hover {
        background: rgba(255, 255, 255, 0.3);
      }
      @keyframes slideInRight {
        from {
          transform: translateX(400px);
          opacity: 0;
        }
        to {
          transform: translateX(0);
          opacity: 1;
        }
      }
      
      /* Toast vert (publication) */
      #notificationPopup {
        background: linear-gradient(135deg, #93C572, #7AA959);
      }
      
      /* Toast rouge (rejet) */
      #rejectToast {
        background: linear-gradient(135deg, #f44336, #d32f2f);
      }
      
      /* Notification specific styles for dashboard */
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
<?php if (!empty($notifications)): ?>
  <div id="notificationPopup" class="notification-popup">
    <button class="notification-close" onclick="closeNotification()">&times;</button>
    <div class="notification-header">
      <i class="fas fa-bell"></i>
      <div class="notification-title">Nouvelle proposition publiée</div>
    </div>
    <div class="notification-message">
      <?php 
      $count = count($notifications);
      if ($count === 1) {
        echo "La proposition \"" . htmlspecialchars($notifications[0]['titre']) . "\" a été publiée.";
      } else {
        echo $count . " nouvelles propositions ont été publiées.";
      }
      ?>
    </div>
  </div>
<?php endif; ?>

<!-- Toast pour le rejet (AJOUTÉ) -->
<div id="rejectToast" class="notification-popup">
  <button class="notification-close" onclick="closeRejectToast()">&times;</button>
  <div class="notification-header">
    <i class="fas fa-times-circle"></i>
    <div class="notification-title">Proposition rejetée</div>
  </div>
  <div class="notification-message">
    La proposition a été rejetée avec succès.
  </div>
</div>

    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">We<span>Connect</span></div>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item active">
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
                <a href="impact.php" class="nav-item">
                    <i class="fas fa-chart-line"></i> Les Impacts
                </a>
            </nav>
        </aside>

        <main class="main-content">
            <header class="dashboard-header">
                <div class="header-title">
                    <h1>Administration</h1>
                    <p>Suivi des propositions citoyennes</p>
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
                        <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong>
                        <div class="text-muted">Administrateur</div>
                    </div>
                </div>
            </header>

            <section class="stats-grid">
                <div class="stat-card primary">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Total</div>
                            <div class="stat-value"><?php echo (int)$stats['total']; ?></div>
                        </div>
                        <div class="stat-icon primary">
                            <i class="fas fa-database"></i>
                        </div>
                    </div>
                    <p class="stat-label">Propositions enregistrées</p>
                </div>
                <div class="stat-card success">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Publiées</div>
                            <div class="stat-value"><?php echo (int)$stats['published']; ?></div>
                        </div>
                        <div class="stat-icon success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <p class="stat-label">Idées visibles en front</p>
                </div>
                <div class="stat-card warning">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">En attente</div>
                            <div class="stat-value"><?php echo (int)$stats['pending']; ?></div>
                        </div>
                        <div class="stat-icon warning">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <p class="stat-label">Nécessitent une action</p>
                </div>
                <div class="stat-card info">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Refusées</div>
                            <div class="stat-value"><?php echo (int)$stats['refused']; ?></div>
                        </div>
                        <div class="stat-icon info">
                            <i class="fas fa-ban"></i>
                        </div>
                    </div>
                    <p class="stat-label">Propositions rejetées</p>
                </div>
            </section>

            <section class="dashboard-grid">
                <div class="card">
                    <div class="card-header">
                        <h3>Dernières propositions</h3>
                        <a class="btn-link" href="liste_propositions_admin.php">Voir tout</a>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Titre</th>
                                    <th>Auteur</th>
                                    <th>État</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recentPropositions)): ?>
                                    <?php foreach ($recentPropositions as $proposition): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($proposition['titre']); ?></td>
                                            <td><?php echo htmlspecialchars(($proposition['first_name'] ?? '') . ' ' . ($proposition['last_name'] ?? '')); ?></td>
                                            <td>
                                                <span class="badge <?php echo $proposition['etat']; ?>">
                                                    <?php echo htmlspecialchars($proposition['etat']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($proposition['date_creation'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4">Aucune proposition enregistrée.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>
    </div>
    
    <script>
      // Afficher la notification automatiquement
      <?php if (!empty($notifications)): ?>
      document.addEventListener('DOMContentLoaded', function() {
        const popup = document.getElementById('notificationPopup');
        if (popup) {
          popup.classList.add('show');
          // Fermer automatiquement après 5 secondes
          setTimeout(function() {
            closeNotification();
          }, 5000);
        }
      });
      
      function closeNotification() {
        const popup = document.getElementById('notificationPopup');
        if (popup) {
          popup.style.animation = 'slideInRight 0.3s ease-out reverse';
          setTimeout(function() {
            popup.classList.remove('show');
          }, 300);
        }
      }
      <?php endif; ?>
      
      // Fonction pour afficher le toast de rejet
      function showRejectToast() {
        const toast = document.getElementById('rejectToast');
        if (toast) {
          toast.classList.add('show');
          
          // Fermer automatiquement après 3 secondes
          setTimeout(() => {
            closeRejectToast();
          }, 3000);
        }
      }
      
      // Fonction pour fermer le toast de rejet
      function closeRejectToast() {
        const toast = document.getElementById('rejectToast');
        if (toast) {
          toast.classList.remove('show');
        }
      }
      
      // Afficher le toast de rejet si présent dans les notifications PHP
      <?php if (!empty($toastNotifications)): ?>
      document.addEventListener('DOMContentLoaded', function() {
          <?php foreach($toastNotifications as $toast): ?>
          setTimeout(function() {
              // Si c'est une notification de rejet (type 'error')
              if ('<?php echo $toast['type']; ?>' === 'error') {
                  showRejectToast();
              }
          }, 100);
          <?php endforeach; ?>
      });
      <?php endif; ?>
    </script>
</body>
</html>