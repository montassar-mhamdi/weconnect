<?php
// Controllers are already loaded via router
// Just need to get data

$controller = new PropositionController();
$propositionId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$proposition = $controller->getPropositionById($propositionId);

if (!$proposition) {
    header('Location: index.php?action=admin_propositions');
    exit();
}

$participants = $controller->getParticipants($propositionId);
$participantsCount = count($participants);
?>

<?php 
$currentAdminPage = 'gestion_propositions'; 
include 'layouts/header.php'; 
?>

<!-- Specific Styles for this page -->
<style>
    .participants-header {
      background: white;
      padding: 25px;
      border-radius: 12px;
      margin-bottom: 25px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    }
    .participants-header h2 {
      color: #93C572;
      margin-bottom: 10px;
    }
    .participants-header .proposition-info {
      color: #666;
      font-size: 0.95em;
    }
    .participants-count-badge {
      display: inline-block;
      background: linear-gradient(135deg, #93C572, #7AA959);
      color: white;
      padding: 8px 16px;
      border-radius: 20px;
      font-weight: 600;
      margin-top: 15px;
    }
    .participant-card {
      background: white;
      padding: 20px;
      border-radius: 12px;
      margin-bottom: 15px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
      display: flex;
      align-items: center;
      gap: 15px;
      transition: transform 0.2s, box-shadow 0.2s;
    }
    .participant-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }
    .participant-avatar {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      background: linear-gradient(135deg, #93C572, #7AA959);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 600;
      font-size: 18px;
    }
    .participant-info {
      flex: 1;
    }
    .participant-name {
      font-weight: 600;
      color: #333;
      font-size: 1.1em;
      margin-bottom: 5px;
    }
    .participant-email {
      color: #666;
      font-size: 0.9em;
      margin-bottom: 5px;
    }
    .participant-date {
      color: #999;
      font-size: 0.85em;
    }
    .back-link {
      display: inline-block;
      color: #666;
      text-decoration: none;
      margin-bottom: 20px;
      font-weight: 500;
      transition: color 0.3s;
    }
    .back-link:hover {
        color: #93C572;
      text-decoration: none;
    }
</style>

<header class="admin-topbar">
    <div>
        <p class="topbar-meta">Gestion</p>
        <h1>Participants de la proposition</h1>
    </div>
</header>

<div class="container-fluid" style="padding: 0;">
    <a href="index.php?action=admin_propositions" class="back-link">
      <i class="fas fa-arrow-left"></i> Retour à la liste
    </a>

    <div class="participants-header">
      <h2><?php echo htmlspecialchars($proposition['titre']); ?></h2>
      <div class="proposition-info">
        <i class="fas fa-user"></i> Auteur : <?php echo htmlspecialchars(($proposition['first_name'] ?? '') . ' ' . ($proposition['last_name'] ?? '')); ?>
        <br>
        <i class="fas fa-calendar"></i> Date de création : <?php echo date('d/m/Y', strtotime($proposition['date_creation'])); ?>
      </div>
      <div class="participants-count-badge">
        <i class="fas fa-users"></i> <?php echo $participantsCount; ?> participant(s)
      </div>
    </div>

    <div class="card projects-card" style="border: none; box-shadow: 0 5px 20px rgba(0,0,0,0.05); border-radius: 15px; overflow: hidden;">
      <div class="card-header" style="background: white; padding: 20px 25px; border-bottom: 1px solid #eee;">
        <h3 style="margin: 0; font-size: 1.2rem;">Liste des participants</h3>
      </div>

      <div style="padding: 20px; background: white;">
        <?php if ($participantsCount > 0): ?>
          <?php foreach($participants as $participant): ?>
            <div class="participant-card">
              <div class="participant-avatar">
                <?php 
                $initials = strtoupper(
                    substr($participant['prenom'] ?? $participant['nom'] ?? 'U', 0, 1) . 
                    substr($participant['nom'] ?? '', 0, 1)
                );
                echo $initials ?: 'U';
                ?>
              </div>
              <div class="participant-info">
                <div class="participant-name">
                  <?php echo htmlspecialchars(($participant['prenom'] ?? '') . ' ' . ($participant['nom'] ?? '')); ?>
                </div>
                <div class="participant-email">
                  <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($participant['email']); ?>
                </div>
                <?php if (!empty($participant['telephone'])): ?>
                <div style="color: #666; font-size: 0.9em; margin-top: 5px;">
                  <i class="fas fa-phone"></i> <?php echo htmlspecialchars($participant['telephone']); ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($participant['lieu'])): ?>
                <div style="color: #666; font-size: 0.9em; margin-top: 5px;">
                  <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($participant['lieu']); ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($participant['age'])): ?>
                <div style="color: #666; font-size: 0.9em; margin-top: 5px;">
                  <i class="fas fa-birthday-cake"></i> <?php echo (int)$participant['age']; ?> ans
                </div>
                <?php endif; ?>
                <div class="participant-date">
                  <i class="fas fa-clock"></i> A rejoint le <?php echo date('d/m/Y à H:i', strtotime($participant['date_participation'])); ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div style="text-align: center; padding: 40px; color: #666;">
            <i class="fas fa-users" style="font-size: 48px; color: #ddd; margin-bottom: 15px;"></i>
            <p>Aucun participant pour cette proposition pour le moment.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>

