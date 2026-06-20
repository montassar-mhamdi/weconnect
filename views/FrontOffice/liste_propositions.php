<?php
// Controllers are already loaded by index.php router
// Session is already started in index.php

$propositionController = new PropositionController();
$recommendationController = new RecommendationController();

// Gestion de l'annulation de participation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_participation') {
    $propositionId = (int)$_POST['proposition_id'];
    $result = $propositionController->leaveProposition($propositionId);
    
    $_SESSION['toast_notifications'][] = [
        'type' => $result['success'] ? 'success' : 'error',
        'message' => $result['message']
    ];
    
    header('Location: index.php?action=propositions');
    exit();
}

$propositions = [];
try {
    $propositions = $propositionController->getPublishedPropositionsWithParticipants();
    
    if (empty($propositions)) {
        $propositions = $propositionController->getPublishedPropositions();
        foreach ($propositions as &$prop) {
            $prop['participants_count'] = $propositionController->countParticipants($prop['id']);
        }
        unset($prop);
    }
} catch (Exception $e) {
    error_log("Error loading propositions: " . $e->getMessage());
    $propositions = [];
}

$userEmail = $_SESSION['user_email'] ?? null;
$userId = $_SESSION['user_id'] ?? null;

// Get Recommendations & Favorites
$recommendations = [];
$favorites = [];
if ($userId) {
    $dashboardData = $recommendationController->getDashboardData($userId);
    $recommendations = $dashboardData['recommended'] ?? [];
    $favorites = $dashboardData['favorites'] ?? [];
}

if (!empty($propositions)) {
    foreach ($propositions as &$prop) {
        try {
            $prop['participants'] = $propositionController->getParticipants($prop['id']);
            $prop['is_participating'] = $propositionController->isUserParticipating($prop['id'], $userId, $userEmail);
            $prop['is_favorite'] = $recommendationController->isFavorite($userId, $prop['id']);
        } catch (Exception $e) {
            $prop['participants'] = [];
            $prop['is_participating'] = false;
            $prop['is_favorite'] = false;
            error_log($e->getMessage());
        }
    }
    unset($prop);
}

$filter = $_GET['filter'] ?? 'all';

if (!empty($propositions) && $filter === 'favorites') {
    $propositions = array_filter($propositions, function($prop) {
        return $prop['is_favorite'] ?? false;
    });
}

$flashMessage = $_SESSION['proposition_flash']['message'] ?? '';
$flashType = $_SESSION['proposition_flash']['type'] ?? '';
if (isset($_SESSION['proposition_flash'])) {
    unset($_SESSION['proposition_flash']);
}

$unreadCount = 0;
try {
    $notificationController = new NotificationController();
    $unreadCount = $notificationController->countUnread($userId, $userEmail);
} catch (Exception $e) {
    error_log("Error loading notifications: " . $e->getMessage());
}

$toastNotifications = $_SESSION['toast_notifications'] ?? [];
if (isset($_SESSION['toast_notifications'])) {
    unset($_SESSION['toast_notifications']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Propositions citoyennes - WeConnect</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="views/style/projects.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* Spécificités du layout Dashboard */
    :root {
        --navbar-height: 70px;
        --sidebar-width: 380px;
    }

    html, body {
        height: 100vh;
        overflow: hidden;
        background: #fdfbf7;
    }

    .dashboard-container {
        display: flex;
        height: calc(100vh - var(--navbar-height));
        margin-top: var(--navbar-height);
        overflow: hidden;
    }

    .feed-panel {
        flex: 1;
        height: 100%;
        overflow-y: auto;
        padding: 30px 40px;
        background: linear-gradient(135deg, #fdfbf7 0%, #ebf8e1 100%);
    }

    .side-panel {
        width: var(--sidebar-width);
        height: 100%;
        overflow-y: auto;
        background: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(10px);
        border-left: 1px solid var(--glass-border);
        padding: 25px;
        display: flex;
        flex-direction: column;
        gap: 25px;
    }

    /* Modal Spécifique */
    .modal {
        display: none;
        position: fixed;
        z-index: 10000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(5px);
        animation: fadeIn 0.3s;
    }

    .modal.show {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-content {
        background: var(--white);
        padding: 0;
        border-radius: 20px;
        max-width: 500px;
        width: 90%;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
        animation: slideInUp 0.3s;
        overflow: hidden;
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
            <a href="index.php" class="nav-link"><i class="fas fa-home"></i> Accueil</a>
            <a href="index.php?action=propositions" class="nav-link active">Propositions</a>
            <a href="index.php?action=add_proposition" class="nav-link">Créer</a>
            <a href="index.php?action=my_impact" class="nav-link">Mon Impact</a>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="index.php?action=admin_dashboard" class="nav-link">Admin</a>
            <?php endif; ?>
        </div>

        <div class="nav-actions">
             <a href="index.php?action=mes_propositions_notifications" class="nav-link" title="Notifications">
                <i class="fas fa-bell"></i>
                <?php if ($unreadCount > 0): ?>
                    <span style="background: #ef4444; color: white; padding: 2px 6px; border-radius: 50%; font-size: 0.7rem; vertical-align: top; margin-left: -5px;"><?php echo $unreadCount; ?></span>
                <?php endif; ?>
            </a>
            <span style="font-weight: 500; color: var(--dark);">Bonjour, <?php echo htmlspecialchars($_SESSION['first_name'] ?? 'User'); ?></span>
        </div>
    </div>
</nav>

<div class="dashboard-container">
    
    <!-- MAIN FEED -->
    <main class="feed-panel">
        <div class="fade-in" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:30px;">
            <div>
                <h1 style="font-size: 2rem; background: linear-gradient(135deg, var(--pistachio-dark), var(--pistachio)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Découvrir les propositions</h1>
                <p style="color: var(--gray);">Participez aux initiatives qui comptent pour vous.</p>
            </div>
            
            <div style="background: #fff; padding: 5px; border-radius: 12px; box-shadow: var(--shadow-soft);">
                <a href="index.php?action=propositions&filter=all" class="btn-secondary <?php echo $filter === 'all' ? 'active' : ''; ?>" style="border:none;">Toutes</a>
                <a href="index.php?action=propositions&filter=recent" class="btn-secondary <?php echo $filter === 'recent' ? 'active' : ''; ?>" style="border:none;">Récentes</a>
            </div>
        </div>

        <?php if ($flashMessage): ?>
            <div class="fade-in" style="background: #ecfdf5; border-left: 4px solid var(--pistachio); padding: 15px; border-radius: 10px; margin-bottom: 20px; color: var(--pistachio-dark);">
                <?php echo htmlspecialchars($flashMessage); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($propositions)): ?>
            <div class="projects-grid">
                <?php foreach($propositions as $proposition): ?>
                    <div class="project-card fade-in">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                            <div style="width: 50px; height: 50px; background: linear-gradient(135deg, var(--pistachio), var(--pistachio-light)); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem;">
                                <i class="fas fa-lightbulb"></i>
                            </div>
                                <span class="badge disponible">Ouvert</span>
                                <button onclick="toggleFavorite(event, <?php echo $proposition['id']; ?>)" style="background: none; border: none; cursor: pointer; font-size: 1.2rem; margin-left: 10px;">
                                    <i class="<?php echo ($proposition['is_favorite'] ?? false) ? 'fas' : 'far'; ?> fa-heart" 
                                       style="color: <?php echo ($proposition['is_favorite'] ?? false) ? '#ef4444' : '#ccc'; ?>;">
                                    </i>
                                </button>
                            </div>
                        
                        <h3><?php echo htmlspecialchars($proposition['titre']); ?></h3>
                        
                        <p style="color: var(--gray); font-size: 0.95rem; margin-bottom: 20px; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                            <?php echo strip_tags($proposition['contenu']); ?>
                        </p>
                        
                        <div class="project-meta">
                            <span class="meta-item"><i class="fas fa-user"></i> <?php echo htmlspecialchars(($proposition['first_name'] ?? '') . ' ' . ($proposition['last_name'] ?? '')); ?></span>
                            <span class="meta-item"><i class="fas fa-users"></i> <?php echo (int)($proposition['participants_count'] ?? 0); ?> participants</span>
                        </div>
                        
                        <div style="margin-top: auto; padding-top: 15px; border-top: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
                            <?php if ($proposition['is_participating']): ?>
                                <span style="color: var(--pistachio-dark); font-weight: 600;"><i class="fas fa-check-circle"></i> Inscrit</span>
                            <?php else: ?>
                                <button type="button" onclick="openParticipationModal(<?php echo $proposition['id']; ?>)" class="btn-primary" style="padding: 8px 20px; font-size: 0.9rem;">
                                    Rejoindre
                                </button>
                            <?php endif; ?>
                            
                            <a href="index.php?action=details_proposition&id=<?php echo $proposition['id']; ?>" style="color: var(--gray); text-decoration: none; font-weight: 500;">
                                Détails <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 60px;">
                <i class="fas fa-folder-open" style="font-size: 3rem; color: var(--pistachio-light);"></i>
                <h3 style="color: var(--gray); margin-top: 20px;">Aucune proposition trouvée</h3>
            </div>
        <?php endif; ?>
    </main>

    <!-- SIDEBAR -->
    <aside class="side-panel">
        <div>
            <h3 style="font-size: 1.1rem; color: var(--dark); margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-heart" style="color: #ef4444;"></i> Vos Favoris
            </h3>
            <?php if (!empty($favorites)): ?>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <?php foreach($favorites as $fav): ?>
                        <a href="index.php?action=details_proposition&id=<?php echo $fav['id']; ?>" style="background: white; padding: 15px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); text-decoration: none; display: flex; align-items: center; justify-content: space-between; transition: transform 0.2s;">
                            <span style="font-weight: 600; color: var(--dark); font-size: 0.9rem;"><?php echo htmlspecialchars($fav['titre']); ?></span>
                            <i class="fas fa-chevron-right" style="color: var(--pistachio);"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="color: var(--gray); font-size: 0.9rem;">Aucun favori pour le moment.</p>
            <?php endif; ?>
        </div>
    </aside>

</div>

<!-- Participation Modal -->
<div id="participationModal" class="modal">
    <div class="modal-content">
        <div style="background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark)); padding: 25px; color: white;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0;">Rejoindre l'initiative</h3>
                <button onclick="closeParticipationModal()" style="background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
        </div>
        <form id="participationForm" method="POST" action="index.php?action=join_proposition" style="padding: 30px;">
            <input type="hidden" name="proposition_id" id="modal_proposition_id" value="">
            <input type="hidden" name="redirect_to" value="index.php?action=propositions">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label>Nom</label>
                    <input type="text" name="nom" value="<?php echo htmlspecialchars($_SESSION['last_name'] ?? ''); ?>" required placeholder="Votre nom">
                </div>
                <div class="form-group">
                    <label>Prénom</label>
                    <input type="text" name="prenom" value="<?php echo htmlspecialchars($_SESSION['first_name'] ?? ''); ?>" required placeholder="Votre prénom">
                </div>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>" required placeholder="adresse@email.com">
            </div>

            <div class="form-group">
                <label>Téléphone</label>
                <input type="tel" name="telephone" placeholder="Optionnel">
            </div>

            <div class="form-group">
                <label>Message de motivation</label>
                <textarea name="message" rows="3" style="width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 12px;"></textarea>
            </div>

            <div style="margin-top: 25px; display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="closeParticipationModal()" class="btn-secondary">Annuler</button>
                <button type="submit" class="btn-primary">Confirmer</button>
            </div>
        </form>
    </div>
</div>

<script>
function openParticipationModal(id) {
    console.log('Open modal called for ID:', id);
    const modal = document.getElementById('participationModal');
    const input = document.getElementById('modal_proposition_id');
    
    if (modal && input) {
        input.value = id;
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    } else {
        console.error('Modal or input not found!');
    }
}

function closeParticipationModal() {
    document.getElementById('participationModal').classList.remove('show');
    document.body.style.overflow = '';
}

function toggleFavorite(event, id) {
    if(event) {
        event.preventDefault();
        event.stopPropagation();
    }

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
                icon.style.color = '#ef4444';
            } else {
                icon.classList.remove('fas');
                icon.classList.add('far');
                icon.style.color = '#ccc';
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

// Close if click outside
window.onclick = function(event) {
    var modal = document.getElementById('participationModal');
    if (event.target == modal) {
        closeParticipationModal();
    }
}
</script>

<!-- AI Chatbot -->
<script src="assets/js/chatbot.js"></script>

</body>
</html>