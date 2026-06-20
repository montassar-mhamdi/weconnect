<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../controllers/CoursController.php');
require_once(__DIR__ . '/../../helpers/demo_session.php');

bootstrapDemoSession(['user_type' => 'citoyen']);

$coursController = new CoursController();
$search = $_GET['search'] ?? '';
$filters = [];
if (!empty($search)) {
    $filters['search'] = $search;
}
$cours = $coursController->listForAdmin($filters);
// Filtrer pour n'afficher que les cours publiés
$cours = array_filter($cours, function($c) {
    return $c['statut'] === 'publie';
});

$flashMessage = $_SESSION['cours_flash']['message'] ?? '';
$flashType = $_SESSION['cours_flash']['type'] ?? '';
if (isset($_SESSION['cours_flash'])) {
    unset($_SESSION['cours_flash']);
}

$notifications = $_SESSION['new_cours_notifications'] ?? [];
if (isset($_SESSION['new_cours_notifications'])) {
    unset($_SESSION['new_cours_notifications']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Cours disponibles - WeConnect</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="views/style/details.css">
  <link rel="stylesheet" href="views/style/cours.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-container">
        <div class="nav-logo">
            <a href="index.php" style="text-decoration:none;">
                <span class="logo">We<span>Connect</span></span>
            </a>
        </div>
        <div class="nav-menu">
            <a href="index.php" class="nav-link"><i class="fas fa-home"></i> Accueil</a>
            <a href="index.php?action=liste_cours" class="nav-link active">Cours</a>
            <a href="index.php?action=add_cours" class="nav-link">Créer un cours</a>
            <a href="index.php?action=admin_cours" class="nav-link">Admin</a>
        </div>
        <div class="nav-actions">
            <span class="welcome-text">Bonjour, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
        </div>
    </div>
</nav>

<?php if (!empty($notifications)): ?>
    <div class="notification-popup show">
        <button class="notification-close" onclick="this.parentElement.classList.remove('show')">×</button>
        <div class="notification-header">
            <i class="fas fa-check-circle"></i>
            <span class="notification-title">Nouveau cours publié</span>
        </div>
        <div class="notification-message">
            <?php echo htmlspecialchars($notifications[0]['titre']); ?> est maintenant disponible !
        </div>
    </div>
<?php endif; ?>

<header class="hero-header">
    <div class="hero-container">
        <h1 class="fade-in">Cours disponibles</h1>
        <p class="fade-in">Découvrez et apprenez avec nos cours éducatifs</p>
    </div>
</header>

<div class="project-details-container fade-in">
    <div class="search-section">
        <form method="GET" action="" class="search-form">
            <input type="text" 
                   name="search" 
                   placeholder="Rechercher un cours par nom..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="search-input">
            <button type="submit" class="search-btn">
                <i class="fas fa-search"></i> Rechercher
            </button>
        </form>
    </div>
    
    <?php if (!empty($flashMessage)): ?>
        <div class="alert alert-<?php echo $flashType; ?>">
            <?php echo htmlspecialchars($flashMessage); ?>
        </div>
    <?php endif; ?>
    
    <div class="cours-grid">
        <?php if (empty($cours)): ?>
            <div class="no-results">
                <i class="fas fa-book-open"></i>
                <p>Aucun cours disponible pour le moment.</p>
            </div>
        <?php else: ?>
            <?php foreach ($cours as $c): ?>
                <div class="cours-card">
                    <?php if ($c['has_sponsor'] > 0): ?>
                        <div class="sponsor-badge">
                            <i class="fas fa-check-circle"></i> Sponsorisé
                        </div>
                    <?php endif; ?>
                    <h3><?php echo htmlspecialchars($c['titre']); ?></h3>
                    <p class="cours-description"><?php echo htmlspecialchars($c['description']); ?></p>
                    <div class="cours-meta">
                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars(trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? ''))); ?></span>
                        <span><i class="fas fa-calendar"></i> <?php echo date('d/m/Y', strtotime($c['date_creation'])); ?></span>
                    </div>
                    <div class="cours-actions">
                        <a href="index.php?action=details_cours&id=<?php echo $c['id']; ?>" class="btn-primary">Voir le cours</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
setTimeout(function() {
    const popup = document.querySelector('.notification-popup');
    if (popup) {
        popup.classList.remove('show');
    }
}, 5000);
</script>
<!-- AI Chatbot -->
<script src="assets/js/chatbot.js"></script>
</body>
</html>

