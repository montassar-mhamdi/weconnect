<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../controllers/CoursController.php');
require_once(__DIR__ . '/../../helpers/demo_session.php');

bootstrapDemoSession();

$controller = new CoursController();
$stats = $controller->getStats();
$recentCours = array_slice($controller->listForAdmin(['statut' => 'en_attente']), 0, 5);

$notifications = $_SESSION['new_cours_notifications'] ?? [];
if (isset($_SESSION['new_cours_notifications'])) {
    unset($_SESSION['new_cours_notifications']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Cours WeConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="views/style/dashbord.css">
    <style>
      .notification-popup {
        position: fixed;
        top: 20px;
        right: 20px;
        background: linear-gradient(135deg, #93C572, #7AA959);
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
    </style>
</head>
<body>
<?php if (!empty($notifications)): ?>
  <div id="notificationPopup" class="notification-popup">
    <button class="notification-close" onclick="closeNotification()">&times;</button>
    <div class="notification-header">
      <i class="fas fa-bell"></i>
      <div class="notification-title">Nouveau cours publié</div>
    </div>
    <div class="notification-message">
      <?php echo htmlspecialchars($notifications[0]['titre']); ?> a été publié.
    </div>
  </div>
<?php endif; ?>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="sidebar-header">
            <div class="sidebar-header">
                <a href="index.php?action=admin_dashboard" style="text-decoration:none; color:inherit; display:block;">
                    <div class="sidebar-logo">We<span>Connect</span></div>
                    <div style="font-size: 0.8rem; opacity: 0.7; margin-top: 5px;">
                        <i class="fas fa-arrow-left"></i> Retour Admin Général
                    </div>
                </a>
            </div>
            <nav class="sidebar-nav">
                <a href="index.php?action=admin_dashboard_cours" class="nav-item active">
                    <i class="fas fa-chart-pie"></i> Statistiques
                </a>
                <a href="index.php?action=admin_cours" class="nav-item">
                    <i class="fas fa-book"></i> Tous les cours
                </a>
                <a href="index.php?action=admin_sponsors" class="nav-item">
                    <i class="fas fa-handshake"></i> Demandes sponsors
                </a>
                <a href="index.php?action=liste_cours" class="nav-item">
                    <i class="fas fa-external-link-alt"></i> Voir le site
                </a>
            </nav>
        </aside>

        <main class="main-content">
            <header class="dashboard-header">
                <div class="header-title">
                    <h1>Gestion des Cours</h1>
                    <p>Administration et suivi des cours éducatifs</p>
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
                            <i class="fas fa-book-open"></i>
                        </div>
                    </div>
                    <p class="stat-label">Cours enregistrés</p>
                </div>
                <div class="stat-card success">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Publiés</div>
                            <div class="stat-value"><?php echo (int)$stats['published']; ?></div>
                        </div>
                        <div class="stat-icon success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <p class="stat-label">Cours visibles</p>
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
                            <div class="stat-title">Refusés</div>
                            <div class="stat-value"><?php echo (int)$stats['refused']; ?></div>
                        </div>
                        <div class="stat-icon info">
                            <i class="fas fa-ban"></i>
                        </div>
                    </div>
                    <p class="stat-label">Cours rejetés</p>
                </div>
            </section>

            <section class="dashboard-grid">
                <div class="card">
                    <div class="card-header">
                        <h3>Derniers cours en attente</h3>
                        <a class="btn-link" href="index.php?action=admin_cours">Voir tout</a>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Titre</th>
                                    <th>Auteur</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recentCours)): ?>
                                    <?php foreach ($recentCours as $cours): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($cours['titre']); ?></td>
                                            <td><?php echo htmlspecialchars(trim(($cours['first_name'] ?? '') . ' ' . ($cours['last_name'] ?? ''))); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($cours['date_creation'])); ?></td>
                                            <td>
                                                <a href="index.php?action=admin_cours&search=<?php echo urlencode($cours['titre']); ?>" class="btn-link">Gérer</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4">Aucun cours en attente.</td>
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
    </script>
</body>
</html>
