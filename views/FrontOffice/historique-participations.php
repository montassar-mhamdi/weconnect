<?php


$propositionController = new PropositionController();

// Récupérer l'historique des participations de l'utilisateur
$userId = $_SESSION['user_id'] ?? null;
$userEmail = $_SESSION['user_email'] ?? null;
$participations = $propositionController->getUserParticipationsHistory($userId, $userEmail);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Historique de mes participations - WeConnect</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="assets/css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    .history-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 120px 20px 40px;
    }
    .history-header {
      text-align: center;
      margin-bottom: 40px;
    }
    .history-header h1 {
      font-size: 2.5rem;
      color: var(--pistachio-dark);
      margin-bottom: 10px;
    }
    .history-header p {
      color: var(--gray);
      font-size: 1.1rem;
    }
    .history-stats {
      display: flex;
      justify-content: center;
      gap: 20px;
      margin-bottom: 40px;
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
    .participations-list {
      display: grid;
      gap: 20px;
    }
    .participation-card {
      background: white;
      border-radius: 12px;
      padding: 25px;
      box-shadow: var(--shadow);
      transition: all 0.3s ease;
      border-left: 4px solid var(--pistachio);
    }
    .participation-card:hover {
      transform: translateY(-5px);
      box-shadow: var(--shadow-hover);
    }
    .participation-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-bottom: 15px;
      flex-wrap: wrap;
      gap: 15px;
    }
    .participation-title {
      font-size: 1.3rem;
      font-weight: 600;
      color: var(--dark);
      margin-bottom: 5px;
    }
    .participation-date {
      color: var(--gray);
      font-size: 0.9rem;
      display: flex;
      align-items: center;
      gap: 5px;
    }
    .participation-content {
      color: var(--gray-dark);
      line-height: 1.6;
      margin-bottom: 15px;
      max-height: 100px;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .participation-meta {
      display: flex;
      gap: 20px;
      flex-wrap: wrap;
      font-size: 0.9rem;
      color: var(--gray);
    }
    .participation-meta span {
      display: flex;
      align-items: center;
      gap: 5px;
    }
    .participation-actions {
      margin-top: 15px;
      display: flex;
      gap: 10px;
    }
    .btn-view {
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
    .btn-view:hover {
      background: var(--pistachio-dark);
      transform: translateY(-2px);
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
      margin-bottom: 30px;
    }
    .btn-primary {
      padding: 12px 30px;
      background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
      color: white;
      text-decoration: none;
      border-radius: 8px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.3s;
    }
    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-hover);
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
            <a href="index.php?action=historique_participations" class="nav-link active">Historique participations</a>
            <a href="index.php?action=mes_propositions_notifications" class="nav-link">Notifications</a>
            <a href="index.php?action=admin_dashboard" class="nav-link">Admin</a>
        </div>
        <div class="nav-actions">
            <?php
            // NotificationController already loaded by router
            $notificationController = new NotificationController();
            $userId = $_SESSION['user_id'] ?? null;
            $userEmail = $_SESSION['user_email'] ?? null;
            $unreadCount = $notificationController->countUnread($userId, $userEmail);
            ?>
            <a href="index.php?action=mes_propositions_notifications" class="notification-icon-link" title="Notifications" style="position: relative; display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; color: var(--gray-dark); text-decoration: none; border-radius: 50%; transition: all 0.3s; margin-right: 15px;">
                <i class="fas fa-bell"></i>
                <?php if ($unreadCount > 0): ?>
                    <span style="position: absolute; top: -5px; right: -5px; background: #f44336; color: white; border-radius: 50%; width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-size: 0.7rem; font-weight: 600; border: 2px solid white;"><?php echo $unreadCount > 99 ? '99+' : $unreadCount; ?></span>
                <?php endif; ?>
            </a>
            <span class="welcome-text">Bonjour, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Invité'); ?></span>
        </div>
    </div>
</nav>

<div class="history-container">
    <div class="history-header">
        <h1><i class="fas fa-history"></i> Historique de mes participations</h1>
        <p>Retrouvez toutes les propositions auxquelles vous avez participé</p>
    </div>

    <?php if (!empty($participations)): ?>
        <div class="history-stats">
            <div class="stat-box">
                <div class="stat-number"><?php echo count($participations); ?></div>
                <div class="stat-label">Participation(s)</div>
            </div>
        </div>

        <div class="participations-list">
            <?php foreach($participations as $participation): ?>
                <div class="participation-card">
                    <div class="participation-header">
                        <div style="flex: 1;">
                            <h3 class="participation-title">
                                <?php echo htmlspecialchars($participation['proposition_titre'] ?? 'Proposition'); ?>
                            </h3>
                            <div class="participation-date">
                                <i class="fas fa-calendar-check"></i>
                                Vous avez participé le <?php echo date('d/m/Y à H:i', strtotime($participation['date_participation'])); ?>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (!empty($participation['proposition_contenu'])): ?>
                        <div class="participation-content">
                            <?php echo nl2br(htmlspecialchars(substr($participation['proposition_contenu'], 0, 200))); ?>
                            <?php if (strlen($participation['proposition_contenu']) > 200): ?>...<?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="participation-meta">
                        <?php if (!empty($participation['author_first_name']) || !empty($participation['author_last_name'])): ?>
                            <span>
                                <i class="fas fa-user"></i>
                                Par <?php echo htmlspecialchars(trim(($participation['author_first_name'] ?? '') . ' ' . ($participation['author_last_name'] ?? ''))); ?>
                            </span>
                        <?php endif; ?>
                        <span>
                            <i class="fas fa-calendar"></i>
                            Créée le <?php echo date('d/m/Y', strtotime($participation['proposition_date_creation'])); ?>
                        </span>
                        <?php if (!empty($participation['proposition_etat'])): ?>
                            <span>
                                <i class="fas fa-<?php echo $participation['proposition_etat'] === 'publie' ? 'check-circle' : 'clock'; ?>"></i>
                                <?php 
                                $etatLabels = [
                                    'publie' => 'Publiée',
                                    'en_attente' => 'En attente',
                                    'refuse' => 'Refusée'
                                ];
                                echo $etatLabels[$participation['proposition_etat']] ?? $participation['proposition_etat'];
                                ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="participation-actions">
                        <a href="index.php?action=details_proposition&id=<?php echo $participation['proposition_id']; ?>" class="btn-view">
                            <i class="fas fa-eye"></i> Voir la proposition
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h3>Aucune participation pour le moment</h3>
            <p>Vous n'avez pas encore participé à une proposition. Découvrez les propositions disponibles et participez à celles qui vous intéressent !</p>
            <a href="index.php?action=propositions" class="btn-primary">
                <i class="fas fa-list"></i> Voir les propositions
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include 'layouts/footer.php'; ?>

</body>
</html>

