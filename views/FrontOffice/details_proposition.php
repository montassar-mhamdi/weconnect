<?php
// Controllers and session already loaded by index.php router

$propositionController = new PropositionController();
$propositionId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$proposition = $propositionController->getPropositionById($propositionId);
$milestones = $propositionController->getMilestones($propositionId);
$recommendationController = new RecommendationController();
$reviewController = new ReviewController();

$userId = $_SESSION['user_id'] ?? null;
$isFavorite = $recommendationController->isFavorite($userId, $propositionId);

if (!$proposition || $proposition['etat'] !== Proposition::STATUS_PUBLISHED) {
    header('Location: index.php?action=propositions');
    exit();
}

// Récupérer les stats du proposeur
$proposerId = $proposition['user_id'];
$proposerStats = $reviewController->getUserStats($proposerId);
$canReview = false;

// Vérifier si l'utilisateur peut noter
if ($userId && $userId != $proposerId) {
    $isParticipatingForReview = $propositionController->isUserParticipating($propositionId, $userId);
    $hasReviewed = (new Review())->hasReviewed($userId, $propositionId);
    if ($isParticipatingForReview && !$hasReviewed) {
        $canReview = true;
    }
}

// Gestion des messages de participation
$message = '';
$messageType = '';

if (isset($_SESSION['proposition_flash'])) {
    $message = $_SESSION['proposition_flash']['message'];
    $messageType = $_SESSION['proposition_flash']['type']; // 'success' or 'error'
    unset($_SESSION['proposition_flash']);
}

// Gestion du retrait
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'leave') {
    $result = $propositionController->leaveProposition($propositionId);
    $message = $result['message'];
    $messageType = $result['success'] ? 'success' : 'error';
    
    if ($result['success']) {
        if (!isset($_SESSION['toast_notifications'])) {
            $_SESSION['toast_notifications'] = [];
        }
        $_SESSION['toast_notifications'][] = [
            'type' => 'error',
            'message' => 'Votre participation a été retirée.'
        ];
    }
}

$userEmail = $_SESSION['user_email'] ?? null;
$isParticipating = $propositionController->isUserParticipating($propositionId, null, $userEmail);
$participants = $propositionController->getParticipants($propositionId);
$participantsCount = count($participants);

$toastNotifications = $_SESSION['toast_notifications'] ?? [];
if (isset($_SESSION['toast_notifications'])) {
    unset($_SESSION['toast_notifications']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title><?php echo htmlspecialchars($proposition['titre']); ?> - WeConnect</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="views/style/projects.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* Specific Layout Details using Grid similar to Cours Module */
    .details-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 40px;
    }

    @media (max-width: 900px) {
        .details-grid {
            grid-template-columns: 1fr;
        }
    }

    /* Modal Styling Reused here */
    .modal {
        display: none;
        position: fixed;
        z-index: 2000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(5px);
        align-items: center;
        justify-content: center;
    }

    .modal.show {
        display: flex;
    }

    .modal-content {
        background: white;
        border-radius: 20px;
        width: 90%;
        max-width: 600px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    }
  </style>
</head>
<body>

<nav class="navbar">
    <div class="nav-container">
        <div class="nav-logo">
            <a href="index.php" class="logo">We<span>Connect</span></a>
        </div>
        <div class="nav-menu">
            <a href="index.php?action=propositions" class="nav-link">Propositions</a>
            <a href="index.php?action=add_proposition" class="nav-link">Soumettre</a>
            <a href="index.php?action=my_impact" class="nav-link">Mon Impact</a>
            <a href="index.php?action=admin_dashboard" class="nav-link">Admin</a>
        </div>
        <div class="nav-actions">
           <span style="font-weight: 500; color: var(--dark);">Bonjour, <?php echo htmlspecialchars($_SESSION['first_name'] ?? 'Invité'); ?></span>
        </div>
    </div>
</nav>

<div class="project-details-container fade-in" style="margin-top: 100px;">
    
    <?php if ($message): ?>
        <div class="fade-in" style="background: <?php echo $messageType === 'success' ? '#ecfdf5' : '#fef2f2'; ?>; border-left: 4px solid <?php echo $messageType === 'success' ? 'var(--pistachio)' : '#ef4444'; ?>; padding: 15px; border-radius: 8px; margin-bottom: 30px; color: <?php echo $messageType === 'success' ? 'var(--pistachio-dark)' : '#b91c1c'; ?>;">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <a href="index.php?action=propositions" class="btn-secondary" style="margin-bottom: 20px; border:none; padding-left:0;">
        <i class="fas fa-arrow-left"></i> Retour
    </a>

    <div class="details-grid">
        
        <!-- MAIN CONTENT -->
        <div class="project-main">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
                <h1 style="background: linear-gradient(135deg, var(--pistachio-dark), var(--pistachio)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin: 0; line-height: 1.2;"><?php echo htmlspecialchars($proposition['titre']); ?></h1>
                <button class="btn-favorite" onclick="toggleFavorite(event, <?php echo $proposition['id']; ?>)" style="background: none; border: none; font-size: 2rem; color: #ff4757; cursor: pointer;">
                    <i class="<?php echo $isFavorite ? 'fas' : 'far'; ?> fa-heart"></i>
                </button>
            </div>
            
            <div style="color: var(--gray); margin-bottom: 30px; font-size: 0.95rem;">
                <i class="fas fa-calendar"></i> Publié le <?php echo date('d/m/Y', strtotime($proposition['date_creation'])); ?>
            </div>

            <div style="background: white; padding: 30px; border-radius: 20px; box-shadow: var(--shadow-soft); margin-bottom: 40px; line-height: 1.8; color: var(--text-color);">
                <h3 style="color: var(--pistachio-dark); margin-bottom: 15px;">À propos de cette proposition</h3>
                <?php echo nl2br(htmlspecialchars($proposition['contenu'])); ?>
            </div>

            <!-- TIMELINE -->
            <?php if (!empty($proposition['start_date'])): ?>
            <div style="background: white; padding: 30px; border-radius: 20px; box-shadow: var(--shadow-soft); margin-bottom: 40px;">
                <h3 style="color: var(--dark); margin-bottom: 25px;"><i class="fas fa-route" style="color: var(--pistachio);"></i> Feuille de route</h3>
                
                <div style="border-left: 3px solid #e0e0e0; margin-left: 10px; padding-left: 30px;">
                    <!-- Start -->
                    <div style="margin-bottom: 30px; position: relative;">
                        <div style="position: absolute; left: -39px; top: 0; width: 14px; height: 14px; background: var(--pistachio); border-radius: 50%; border: 4px solid white; box-shadow: 0 0 0 2px var(--pistachio);"></div>
                        <strong>Lancement</strong> <span style="color: grey; font-size: 0.9em;">- <?php echo date('d/m/Y', strtotime($proposition['start_date'])); ?></span>
                    </div>

                    <!-- Milestones -->
                    <?php foreach($milestones as $milestone): ?>
                        <div style="margin-bottom: 30px; position: relative;">
                            <div style="position: absolute; left: -39px; top: 0; width: 14px; height: 14px; background: #FFC107; border-radius: 50%; border: 4px solid white; box-shadow: 0 0 0 2px #FFC107;"></div>
                            <div style="background: #fffbf0; padding: 15px; border-radius: 12px; border: 1px solid #ffe082;">
                                <strong style="color: #d35400;"><?php echo htmlspecialchars($milestone['title']); ?></strong>
                                <br>
                                <span style="font-size: 0.9em; color: #7f8c8d;">Prévu le <?php echo date('d/m/Y', strtotime($milestone['due_date'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <!-- End -->
                    <?php if (!empty($proposition['end_date'])): ?>
                    <div style="position: relative;">
                        <div style="position: absolute; left: -39px; top: 0; width: 14px; height: 14px; background: var(--dark); border-radius: 50%; border: 4px solid white; box-shadow: 0 0 0 2px var(--dark);"></div>
                        <strong>Objectif final</strong> <span style="color: grey; font-size: 0.9em;">- <?php echo date('d/m/Y', strtotime($proposition['end_date'])); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- PARTICIPANTS SECTION -->
            <div style="background: white; padding: 30px; border-radius: 20px; box-shadow: var(--shadow-soft);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 1px solid #eee; padding-bottom: 15px;">
                    <h3 style="margin: 0;">Les Participants <span style="background: var(--pistachio-light); color: var(--dark); padding: 2px 10px; border-radius: 12px; font-size: 0.8em;"><?php echo $participantsCount; ?></span></h3>
                    
                    <?php if ($isParticipating): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="leave">
                            <button type="submit" class="btn-secondary" style="border-color: #ef4444; color: #ef4444;">
                                <i class="fas fa-sign-out-alt"></i> Se retirer
                            </button>
                        </form>
                    <?php else: ?>
                        <button type="button" onclick="document.getElementById('participationModal').classList.add('show')" class="btn-primary">
                            Rejoindre l'initiative
                        </button>
                    <?php endif; ?>
                </div>

                <?php if ($participantsCount > 0): ?>
                    <div style="display: grid; gap: 15px;">
                        <?php foreach($participants as $participant): ?>
                            <div style="display: flex; align-items: center; gap: 15px; padding: 10px; background: #fafafa; border-radius: 12px;">
                                <div style="width: 40px; height: 40px; background: var(--pistachio); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                                    <?php echo strtoupper(substr($participant['prenom'] ?? 'U', 0, 1) . substr($participant['nom'] ?? '', 0, 1)); ?>
                                </div>
                                <div>
                                    <div style="font-weight: 600;"><?php echo htmlspecialchars(($participant['prenom'] ?? '') . ' ' . ($participant['nom'] ?? '')); ?></div>
                                    <div style="font-size: 0.85rem; color: #888;">Rejoint le <?php echo date('d/m/Y', strtotime($participant['date_participation'])); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color: #888; text-align: center; padding: 20px;">Soyez le premier à rejoindre !</p>
                <?php endif; ?>
            </div>

        </div>

        <!-- SIDEBAR -->
        <aside class="project-sidebar">
            
            <!-- Organizer Card -->
            <div style="background: white; padding: 30px; border-radius: 20px; box-shadow: var(--shadow-soft); text-align: center; margin-bottom: 30px;">
                <div style="width: 80px; height: 80px; background: #FFC107; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: bold; margin: 0 auto 15px;">
                   <?php echo strtoupper(substr($proposition['first_name'] ?? 'U', 0, 1) . substr($proposition['last_name'] ?? '', 0, 1)); ?>
                </div>
                <h3 style="margin: 0 0 5px 0; color: var(--dark);"><?php echo htmlspecialchars(($proposition['first_name'] ?? '') . ' ' . ($proposition['last_name'] ?? '')); ?></h3>
                <p style="color: #7f8c8d; font-size: 0.9rem; margin-bottom: 20px;">Organisateur</p>
                
                <div style="background: #f8f9fa; padding: 15px; border-radius: 12px; margin-top: 15px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span>Note</span>
                        <strong><?php echo $proposerStats['average_rating'] > 0 ? $proposerStats['average_rating'] . '/5' : '-'; ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>Propositions</span>
                        <strong><?php echo $proposerStats['avg_participation']; ?></strong>
                    </div>
                </div>

                <?php if ($canReview): ?>
                    <button onclick="document.getElementById('reviewModal').classList.add('show')" class="btn-secondary" style="width: 100%; margin-top: 15px;">
                        <i class="fas fa-star"></i> Noter
                    </button>
                <?php endif; ?>
            </div>

            <!-- Actions -->
            <div style="background: white; padding: 20px; border-radius: 20px; box-shadow: var(--shadow-soft);">
                <h4 style="margin-top: 0;">Actions</h4>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <a href="index.php?action=add_proposition" class="btn-primary" style="justify-content: center;">
                        <i class="fas fa-plus"></i> Créer une proposition
                    </a>
                </div>
            </div>

        </aside>

    </div>
</div>

<!-- Modal Participation -->
<div id="participationModal" class="modal">
    <div class="modal-content">
        <div style="background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark)); padding: 25px; color: white; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0;">Rejoindre l'initiative</h3>
            <button onclick="document.getElementById('participationModal').classList.remove('show')" style="background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer;">&times;</button>
        </div>
        </div>
        <form method="POST" action="index.php?action=join_proposition" style="padding: 30px;">
            <input type="hidden" name="proposition_id" value="<?php echo $propositionId; ?>">
            <input type="hidden" name="redirect_to" value="index.php?action=details_proposition&id=<?php echo $propositionId; ?>">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label>Nom</label>
                    <input type="text" name="nom" value="<?php echo htmlspecialchars($_SESSION['last_name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Prénom</label>
                    <input type="text" name="prenom" value="<?php echo htmlspecialchars($_SESSION['first_name'] ?? ''); ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>" required>
            </div>
             <div class="form-group">
                <label>Motivation (Optionnel)</label>
                <textarea name="motivation" rows="3" class="form-control" style="width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 8px;"></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button type="button" onclick="document.getElementById('participationModal').classList.remove('show')" class="btn-secondary">Annuler</button>
                <button type="submit" class="btn-primary">Confirmer</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleFavorite(event, id) {
    if(event) event.preventDefault();

    const button = event.currentTarget || event.target.closest('button');
    const icon = button.querySelector('i');

    fetch('index.php?action=toggle_favorite', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'proposition_id=' + id
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (data.action === 'added') {
                icon.classList.remove('far');
                icon.classList.add('fas');
            } else {
                icon.classList.remove('fas');
                icon.classList.add('far');
            }
        } else {
            console.error(data.message);
             if(data.message.includes('connecté')) {
                alert(data.message);
            }
        }
    })
    .catch(error => console.error('Error:', error));
}
</script>

<!-- AI Chatbot -->
<script src="assets/js/chatbot.js"></script>

</body>
</html>
