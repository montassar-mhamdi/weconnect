<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../controllers/SponsorController.php');
require_once(__DIR__ . '/../../helpers/demo_session.php');

bootstrapDemoSession();

$adminId = $_SESSION['user_id'] ?? null;
$controller = new SponsorController();
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sponsor_id'], $_POST['action'])) {
    $sponsorId = intval($_POST['sponsor_id']);
    $action = $_POST['action'];
    $result = ['success' => false, 'message' => 'Action non reconnue.'];

    switch ($action) {
        case 'approve':
            $result = $controller->approveSponsor($sponsorId, $adminId);
            break;
        case 'refuse':
            $result = $controller->refuseSponsor($sponsorId, $adminId);
            break;
    }

    $message = $result['message'];
    $messageType = $result['success'] ? 'success' : 'error';
}

$statusFilter = $_GET['statut'] ?? '';
$filters = [];
if ($statusFilter) {
    $filters['statut'] = $statusFilter;
}

$sponsors = $controller->listForAdmin($filters);

$statuses = [
    Sponsor::STATUS_PENDING => 'En attente',
    Sponsor::STATUS_APPROVED => 'Approuvé',
    Sponsor::STATUS_REFUSED => 'Refusé'
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Admin - Gestion des Sponsors</title>
  <link rel="stylesheet" href="views/style/listerprojet.css" />
  <link rel="stylesheet" href="views/style/cours.css" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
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
          <li><a href="index.php?action=admin_cours"><i class="fas fa-book"></i> Cours</a></li>
          <li><a href="index.php?action=admin_sponsors" class="active"><i class="fas fa-handshake"></i> Sponsors</a></li>
        </ul>
      </nav>
    </aside>

    <div class="main-content">
      <header class="topbar">
        <div class="header-inner">
          <h1 class="title">Gestion des Sponsors</h1>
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
            <h3>Demandes de sponsoring</h3>
            <form method="GET" class="filters-row" style="gap: 12px; display: flex; align-items: center; flex-wrap: wrap;">
              <select name="statut" onchange="this.form.submit()" style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px;">
                <option value="">Tous les statuts</option>
                <?php foreach($statuses as $key => $label): ?>
                  <option value="<?php echo $key; ?>" <?php echo $statusFilter === $key ? 'selected' : ''; ?>>
                    <?php echo $label; ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </form>
          </div>

          <div class="sponsors-list">
            <?php if (empty($sponsors)): ?>
              <div class="no-data" style="padding: 40px; text-align: center; color: var(--gray);">
                <i class="fas fa-handshake" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.3;"></i>
                <p>Aucune demande de sponsoring trouvée.</p>
              </div>
            <?php else: ?>
              <?php foreach ($sponsors as $sponsor): ?>
                <div class="sponsor-card">
                  <div class="sponsor-header">
                    <h3><?php echo htmlspecialchars($sponsor['cours_titre']); ?></h3>
                    <span class="badge <?php echo $sponsor['statut']; ?>">
                      <?php echo $statuses[$sponsor['statut']] ?? $sponsor['statut']; ?>
                    </span>
                  </div>
                  <div class="sponsor-info">
                    <p><strong>Demandeur :</strong> <?php echo htmlspecialchars(trim(($sponsor['first_name'] ?? '') . ' ' . ($sponsor['last_name'] ?? ''))); ?></p>
                    <?php if ($sponsor['nom_societe']): ?>
                      <p><strong>Société :</strong> <?php echo htmlspecialchars($sponsor['nom_societe']); ?></p>
                    <?php endif; ?>
                    <?php if ($sponsor['informations_contact']): ?>
                      <p><strong>Contact :</strong> <?php echo htmlspecialchars($sponsor['informations_contact']); ?></p>
                    <?php endif; ?>
                    <p><strong>Date de demande :</strong> <?php echo date('d/m/Y H:i', strtotime($sponsor['date_demande'])); ?></p>
                  </div>
                  <div class="sponsor-proposition">
                    <h4>Proposition :</h4>
                    <p><?php echo nl2br(htmlspecialchars($sponsor['proposition'])); ?></p>
                  </div>
                  <?php if ($sponsor['statut'] === 'en_attente'): ?>
                    <div class="sponsor-actions">
                      <form method="POST" style="display: inline;">
                        <input type="hidden" name="sponsor_id" value="<?php echo $sponsor['id']; ?>">
                        <input type="hidden" name="action" value="approve">
                        <button type="submit" class="btn btn-primary" 
                                onclick="return confirm('Approuver ce sponsor ?')">
                          <i class="fas fa-check"></i> Approuver
                        </button>
                      </form>
                      <form method="POST" style="display: inline;">
                        <input type="hidden" name="sponsor_id" value="<?php echo $sponsor['id']; ?>">
                        <input type="hidden" name="action" value="refuse">
                        <button type="submit" class="btn btn-danger" 
                                onclick="return confirm('Refuser cette demande ?')">
                          <i class="fas fa-times"></i> Refuser
                        </button>
                      </form>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </main>
    </div>
  </div>
</body>
</html>
