<?php
// Controllers and session are already loaded by index.php router
// No need for additional requires here


$adminId = $_SESSION['user_id'] ?? null;
$controller = new PropositionController();
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proposition_id'], $_POST['action'])) {
    $propositionId = intval($_POST['proposition_id']);
    $action = $_POST['action'];
    $result = ['success' => false, 'message' => 'Action non reconnue.'];

    switch ($action) {
        case 'publish':
            $result = $controller->publishProposition($propositionId, $adminId);
            break;
        case 'reject':
            $result = $controller->rejectProposition($propositionId, $adminId);
            break;
        case 'delete':
            $result = $controller->deleteProposition($propositionId);
            break;
    }

    $message = $result['message'];
    $messageType = $result['success'] ? 'success' : 'error';
    
    // Notification toast pour la suppression
    if ($action === 'delete' && $result['success']) {
        if (!isset($_SESSION['toast_notifications'])) {
            $_SESSION['toast_notifications'] = [];
        }
        $_SESSION['toast_notifications'][] = [
            'type' => 'warning',
            'message' => 'La proposition a été supprimée avec succès.'
        ];
    }
    
    // Notification toast pour le rejet
    if ($action === 'reject' && $result['success']) {
        if (!isset($_SESSION['toast_notifications'])) {
            $_SESSION['toast_notifications'] = [];
        }
        $_SESSION['toast_notifications'][] = [
            'type' => 'error', // 'error' pour le style rouge
            'message' => 'La proposition a été rejetée avec succès.'
        ];
    }
}

// Récupérer les notifications toast
$toastNotifications = $_SESSION['toast_notifications'] ?? [];
if (isset($_SESSION['toast_notifications'])) {
    unset($_SESSION['toast_notifications']);
}

$statusFilter = $_GET['etat'] ?? '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$filters = [];
if ($statusFilter) {
    $filters['etat'] = $statusFilter;
}
if ($search !== '') {
    $filters['search'] = $search;
}

$propositions = $controller->listForAdmin($filters);

// Ajouter le nombre de participants pour chaque proposition
foreach ($propositions as &$proposition) {
    $proposition['participants_count'] = $controller->countParticipants($proposition['id']);
}
unset($proposition);

$statuses = [
    Proposition::STATUS_PENDING => 'En attente',
    Proposition::STATUS_PUBLISHED => 'Publié',
    Proposition::STATUS_MODIFICATION => 'Modification en attente',
    Proposition::STATUS_REFUSED => 'Rejeté'
];

// Récupérer les notifications de nouvelles propositions publiées
$notifications = $_SESSION['new_proposition_notifications'] ?? [];
if (isset($_SESSION['new_proposition_notifications'])) {
    unset($_SESSION['new_proposition_notifications']);
}
?>

<?php 
$currentAdminPage = 'gestion_propositions'; 
include 'layouts/header.php'; 
?>

<!-- Specific Styles for this page -->
<!-- Toast CSS removed -->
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
    
    /* Style pour le toast de rejet */
    #rejectToast {
      background: linear-gradient(135deg, #f44336, #d32f2f);
    }
    #rejectToast .notification-header i {
      color: #ffebee;
    }

    /* Custom styles overrides for consistency */
    .card.projects-card {
        border: none;
        border-radius: 15px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        background: white;
        padding: 0;
        overflow: hidden;
    }
    .card-header {
        background: white;
        padding: 20px 25px;
        border-bottom: 1px solid #eee;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }
    .projects-table {
        width: 100%;
        border-collapse: collapse;
    }
    .projects-table th {
        background: #f8f9fa;
        padding: 15px 25px;
        font-weight: 600;
        color: #444;
        text-align: left;
    }
    .projects-table td {
        padding: 15px 25px;
        border-bottom: 1px solid #eee;
        vertical-align: middle;
    }
    .badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 500;
    }
    .badge.published { background: #e8f5e9; color: #2e7d32; }
    .badge.pending { background: #fff3e0; color: #ef6c00; }
    .badge.refused { background: #ffebee; color: #c62828; }
    
    .status-pill.success {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        color: #2e7d32;
        font-weight: 500;
        background: #e8f5e9;
        padding: 5px 12px;
        border-radius: 20px;
    }
</style>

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

<!-- Toast pour le rejet -->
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

<header class="admin-topbar">
    <div>
        <p class="topbar-meta">Gestion</p>
        <h1>Propositions</h1>
    </div>
</header>

<div class="container-fluid" style="padding: 0;">
    <?php if ($message): ?>
      <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'error'; ?>" style="margin-bottom: 20px;">
        <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
        <?php echo $message; ?>
      </div>
    <?php endif; ?>

    <div class="card projects-card">
      <div class="card-header">
        <h3 style="margin: 0; font-size: 1.2rem;">Liste des propositions</h3>
        <form method="GET" action="index.php" class="filters-row" style="gap: 12px; display: flex; align-items: center; flex-wrap: wrap;">
          <input type="hidden" name="action" value="admin_propositions">
          <input type="text" name="search" placeholder="Rechercher par nom..." value="<?php echo htmlspecialchars($search); ?>" style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; min-width: 200px;">
          <select name="etat" style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px;">
            <option value="">Tous les états</option>
            <?php foreach($statuses as $key => $label): ?>
              <option value="<?php echo $key; ?>" <?php echo $statusFilter === $key ? 'selected' : ''; ?>>
                <?php echo $label; ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit" style="padding: 8px 16px; background: #93C572; color: white; border: none; border-radius: 6px; cursor: pointer;">
            <i class="fas fa-search"></i> Rechercher
          </button>
          <?php if ($search !== '' || $statusFilter !== ''): ?>
          <a href="index.php?action=admin_propositions" style="padding: 8px 16px; background: #666; color: white; border: none; border-radius: 6px; text-decoration: none; display: inline-block;">
              <i class="fas fa-times"></i> Réinitialiser
            </a>
          <?php endif; ?>
        </form>
      </div>

      <div class="table-responsive">
        <table class="projects-table">
          <thead>
              <tr>
                <th>Titre</th>
                <th>Auteur</th>
                <th>Date</th>
                <th>État</th>
                <th>Participants</th>
                <th>Actions</th>
              </tr>
          </thead>
          <tbody>
          <?php if (!empty($propositions)): ?>
            <?php foreach($propositions as $proposition): ?>
              <tr>
                <td><strong><?php echo htmlspecialchars($proposition['titre']); ?></strong></td>
                <td><?php echo htmlspecialchars(($proposition['first_name'] ?? '') . ' ' . ($proposition['last_name'] ?? '')); ?></td>
                <td><?php echo date('d/m/Y', strtotime($proposition['date_creation'])); ?></td>
                <td>
                  <span class="badge <?php echo $proposition['etat']; ?>">
                    <?php echo $statuses[$proposition['etat']] ?? $proposition['etat']; ?>
                  </span>
                </td>
                <td class="center-col">
                  <?php if ($proposition['etat'] === Proposition::STATUS_PUBLISHED): ?>
                    <a href="index.php?action=admin_participants_proposition&id=<?php echo $proposition['id']; ?>" 
                       style="color: #93C572; text-decoration: none; font-weight: 600;">
                      <i class="fas fa-users"></i> <?php echo (int)($proposition['participants_count'] ?? 0); ?>
                    </a>
                  <?php else: ?>
                    <span style="color: #999;">-</span>
                  <?php endif; ?>
                </td>
                <td class="center-col">
                  <div class="action-buttons" style="gap: 6px;">
                    <?php if ($proposition['etat'] !== Proposition::STATUS_PUBLISHED): ?>
                      <form method="POST" style="display:inline;" onsubmit="return confirmAction('publier', '<?php echo htmlspecialchars($proposition['titre'], ENT_QUOTES); ?>');">
                        <input type="hidden" name="proposition_id" value="<?php echo $proposition['id']; ?>">
                        <button class="btn btn-sm btn-success" name="action" value="publish" type="submit" title="Publier">
                          <i class="fas fa-check"></i>
                        </button>
                      </form>
                      <form method="POST" style="display:inline;" onsubmit="return confirmAction('rejeter', '<?php echo htmlspecialchars($proposition['titre'], ENT_QUOTES); ?>');">
                        <input type="hidden" name="proposition_id" value="<?php echo $proposition['id']; ?>">
                        <button class="btn btn-sm btn-warning" name="action" value="reject" type="submit" title="Rejeter">
                          <i class="fas fa-times"></i>
                        </button>
                      </form>
                    <?php else: ?>
                      <span class="status-pill success">
                        <i class="fas fa-check-circle"></i>
                      </span>
                    <?php endif; ?>
                    <form method="POST" style="display:inline;" onsubmit="return confirmAction('supprimer', '<?php echo htmlspecialchars($proposition['titre'], ENT_QUOTES); ?>');">
                      <input type="hidden" name="proposition_id" value="<?php echo $proposition['id']; ?>">
                      <button class="btn btn-sm btn-danger" name="action" value="delete" type="submit" title="Supprimer">
                          <i class="fas fa-trash"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" class="text-center p-5">
                  <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                  <p class="text-muted">Aucune proposition trouvée.</p>
              </td>
            </tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
</div>

<script>
// Confirmation pour les actions
function confirmAction(action, titre) {
  return confirm(`Êtes-vous sûr de vouloir ${action} la proposition "${titre}" ?`);
}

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

// Afficher le toast de rejet si présent dans les notifications PHP
<?php if (!empty($toastNotifications)): ?>
document.addEventListener('DOMContentLoaded', function() {
    <?php foreach($toastNotifications as $toast): ?>
    setTimeout(function() {
        // Si c'est une notification de rejet (type 'error')
        if ('<?php echo $toast['type']; ?>' === 'error') {
            showRejectToast();
        }
        // Pour les autres notifications (toast système)
        else if (typeof toastNotification !== 'undefined') {
            toastNotification.<?php echo $toast['type']; ?>('<?php echo addslashes($toast['message']); ?>');
        } else if (typeof showToast !== 'undefined') {
            showToast('<?php echo $toast['type']; ?>', '<?php echo addslashes($toast['message']); ?>');
        }
    }, 100);
    <?php endforeach; ?>
});
<?php endif; ?>
</script>
<!-- Toast JS removed -->

<?php include 'layouts/footer.php'; ?>