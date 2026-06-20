<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../controllers/CoursController.php');
require_once(__DIR__ . '/../../helpers/demo_session.php');

bootstrapDemoSession();

$adminId = $_SESSION['user_id'] ?? null;
$controller = new CoursController();
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cours_id'], $_POST['action'])) {
    $coursId = intval($_POST['cours_id']);
    $action = $_POST['action'];
    $result = ['success' => false, 'message' => 'Action non reconnue.'];

    switch ($action) {
        case 'publish':
            $result = $controller->publishCours($coursId, $adminId);
            break;
        case 'delete':
            $result = $controller->deleteCours($coursId);
            break;
    }

    $message = $result['message'];
    $messageType = $result['success'] ? 'success' : 'error';
}

$statusFilter = $_GET['statut'] ?? '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$filters = [];
if ($statusFilter) {
    $filters['statut'] = $statusFilter;
}
if ($search !== '') {
    $filters['search'] = $search;
}

$cours = $controller->listForAdmin($filters);

$statuses = [
    Cours::STATUS_PENDING => 'En attente',
    Cours::STATUS_PUBLISHED => 'Publié',
    Cours::STATUS_REFUSED => 'Refusé'
];

$notifications = $_SESSION['new_cours_notifications'] ?? [];
if (isset($_SESSION['new_cours_notifications'])) {
    unset($_SESSION['new_cours_notifications']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Admin - Liste des Cours</title>
  <link rel="stylesheet" href="views/style/listerprojet.css" />
  <link rel="stylesheet" href="views/style/cours.css" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
  <div class="admin-wrapper">
    <aside class="sidebar">
      <div class="sidebar-header">
        <a href="index.php?action=admin_dashboard" style="text-decoration:none; color:inherit; display:block;">
            <div class="sidebar-logo" style="font-size: 1.5rem; font-weight: bold;">We<span>Connect</span></div>
            <div style="font-size: 0.8rem; opacity: 0.7; margin-top: 5px;">
                <i class="fas fa-arrow-left"></i> Retour Admin Général
            </div>
        </a>
      </div>
      <nav class="sidebar-nav">
        <ul>
          <li><a href="index.php?action=admin_dashboard_cours"><i class="fas fa-chart-pie"></i> Statistiques</a></li>
          <li><a href="index.php?action=admin_cours" class="active"><i class="fas fa-book"></i> Cours</a></li>
          <li><a href="index.php?action=admin_sponsors"><i class="fas fa-handshake"></i> Sponsors</a></li>
        </ul>
      </nav>
    </aside>

    <div class="main-content">
      <header class="topbar">
        <div class="header-inner">
          <h1 class="title">Gestion des Cours</h1>
        </div>
      </header>

      <main class="container">
        <?php if ($message): ?>
          <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'error'; ?>">
            <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <?php echo $message; ?>
          </div>
        <?php endif; ?>

        <div class="card projects-card">
          <div class="card-header">
            <h3>Liste des cours</h3>
            <form method="GET" class="filters-row" style="gap: 12px; display: flex; align-items: center; flex-wrap: wrap;">
              <input type="text" name="search" placeholder="Rechercher par nom..." value="<?php echo htmlspecialchars($search); ?>" style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; min-width: 200px;">
              <select name="statut" onchange="this.form.submit()" style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px;">
                <option value="">Tous les statuts</option>
                <?php foreach($statuses as $key => $label): ?>
                  <option value="<?php echo $key; ?>" <?php echo $statusFilter === $key ? 'selected' : ''; ?>>
                    <?php echo $label; ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <button type="submit" style="padding: 8px 16px; background: #93C572; color: white; border: none; border-radius: 6px; cursor: pointer;">
                <i class="fas fa-search"></i> Rechercher
              </button>
              <?php if ($search !== ''): ?>
                <a href="index.php?action=admin_cours<?php echo $statusFilter ? '&statut=' . urlencode($statusFilter) : ''; ?>" style="padding: 8px 16px; background: #666; color: white; border: none; border-radius: 6px; text-decoration: none; display: inline-block;">
                  <i class="fas fa-times"></i> Effacer
                </a>
              <?php endif; ?>
            </form>
          </div>

          <div class="table-wrap">
            <table class="projects-table">
              <tr class="table-header">
                <th>Titre</th>
                <th>Auteur</th>
                <th>Date</th>
                <th>Statut</th>
                <th>Actions</th>
              </tr>
              <?php if (!empty($cours)): ?>
                <?php foreach($cours as $c): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($c['titre']); ?></td>
                    <td><?php echo htmlspecialchars(trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? ''))); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($c['date_creation'])); ?></td>
                    <td>
                      <span class="badge <?php echo $c['statut']; ?>">
                        <?php echo $statuses[$c['statut']] ?? $c['statut']; ?>
                      </span>
                    </td>
                    <td class="center-col">
                      <div class="action-buttons" style="gap: 6px;">
                        <?php if ($c['statut'] !== Cours::STATUS_PUBLISHED): ?>
                          <form method="POST" style="display:inline;">
                            <input type="hidden" name="cours_id" value="<?php echo $c['id']; ?>">
                            <button class="btn btn-primary" name="action" value="publish">
                              <i class="fas fa-bullhorn"></i> Publier
                            </button>
                          </form>
                        <?php else: ?>
                          <span class="status-pill success">
                            <i class="fas fa-check-circle"></i> Publié
                          </span>
                        <?php endif; ?>
                        <form method="POST" style="display:inline;">
                          <input type="hidden" name="cours_id" value="<?php echo $c['id']; ?>">
                          <button class="btn btn-danger" name="action" value="delete">Supprimer</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="5" class="center-col">Aucun cours trouvé.</td>
                </tr>
              <?php endif; ?>
            </table>
          </div>
        </div>
      </main>
    </div>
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
