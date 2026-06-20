<?php

use PHPMailer\controllers\ProjectController;

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../CONTROLLER/ProjectController.php');

// Démarrer la session pour vérifier la connexion
session_start();

$projectController = new ProjectController();

$projectId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$project = $projectController->getProjectById($projectId);

if (!$project) {
    header('HTTP/1.0 404 Not Found');
    exit('Projet non trouvé');
}

// VÉRIFICATION DE LA CONNEXION
$isLoggedIn = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
$currentUserId = $isLoggedIn ? $_SESSION['user_id'] : null;
$currentUserName = $isLoggedIn ? ($_SESSION['user_name'] ?? 'Utilisateur') : '';

$participantsCount = $projectController->getParticipantsCount($projectId);
$projectTasks = $projectController->getTasksByProject($projectId);

// Traitement de la confirmation de participation
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirm_participation'])) {
    // Vérifier que l'utilisateur est connecté
    if (!$isLoggedIn) {
        header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit();
    }
    
    $selectedTasks = $_POST['selected_tasks'] ?? [];
    
    if (!empty($selectedTasks)) {
        // Mettre à jour chaque tâche sélectionnée avec l'ID utilisateur
        foreach ($selectedTasks as $taskId) {
            $projectController->updateTache($taskId, 
                $projectController->getTacheById($taskId)['nom_tache'],
                $projectController->getTacheById($taskId)['description'],
                'prise', // Statut changé à "prise"
                $currentUserId // Assigner l'utilisateur
            );
        }
        
        // Recharger les tâches pour afficher les nouveaux statuts
        $projectTasks = $projectController->getTasksByProject($projectId);
        
        $message = "Votre participation a été enregistrée avec succès! Les tâches sélectionnées sont maintenant marquées comme 'prises'.";
        $message_type = "success";
    }
}

// Récupérer le nom de l'association
$associationName = '';
$associations = $projectController->getAssociations();
foreach($associations as $assoc) {
    if ($assoc['id'] == $project['association']) {
        $associationName = $assoc['first_name'] . ' ' . $assoc['last_name'];
        break;
    }
}

$projectTitle = htmlspecialchars($project['titre']);
$projectCategory = htmlspecialchars($project['categorie']);
$projectAssociation = htmlspecialchars($associationName);
$projectLocation = htmlspecialchars($project['lieu'] ?? 'Non spécifié');
$projectDescription = htmlspecialchars($project['description'] ?? 'Aucune description disponible');
$projectStartDate = $project['date_debut'] ? date('d/m/Y', strtotime($project['date_debut'])) : 'Flexible';
$projectEndDate = $project['date_fin'] ? date('d/m/Y', strtotime($project['date_fin'])) : 'En cours';
$availability = $project['disponibilite'] ?? 'disponible';

// Données pour la carte - coordonnées par défaut pour Tunis
$projectCity = htmlspecialchars($project['ville'] ?? 'Tunis');
$projectCountry = htmlspecialchars($project['pays'] ?? 'Tunisie');

// Créer une adresse complète pour la carte
$mapAddress = urlencode($projectLocation . ', ' . $projectCity . ', ' . $projectCountry);
$mapEmbedUrl = "https://www.google.com/maps/embed/v1/place?key=AIzaSyBFw0Qbyq9zTFTd-tUY6dZWTgaQzuU17R8&q=" . $mapAddress . "&zoom=15";

$availabilityClass = '';
$availabilityText = '';
switch($availability) {
    case 'disponible':
        $availabilityClass = 'available';
        $availabilityText = 'Disponible';
        break;
    case 'complet':
        $availabilityClass = 'full';
        $availabilityText = 'Complet';
        break;
    case 'termine':
        $availabilityClass = 'ended';
        $availabilityText = 'Terminé';
        break;
    default:
        $availabilityClass = 'available';
        $availabilityText = 'Disponible';
}

$categoryNames = [
    'Solidarité' => 'Solidarité',
    'Environement' => 'Environnement',
    'Education' => 'Éducation',
    'Sante' => 'Santé',
    'Aide' => 'Aide',
    'Culture' => 'Culture'
];

// Générer l'URL de partage
$currentUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
$shareText = "Découvrez ce projet sur WeConnect: " . $projectTitle;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title><?php echo $projectTitle; ?> - WeConnect</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="../../../../views/style/details.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* Styles pour les alertes */
    .alert {
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .alert-error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .alert i {
        font-size: 1.2rem;
    }

    /* Styles pour les badges de statut */
    .available { background: #e8f5e8; color: #2e7d32; }
    .full { background: #ffebee; color: #c62828; }
    .ended { background: #f5f5f5; color: #616161; }

    .category-badge, .availability-badge, .status-badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        display: inline-block;
    }

    /* Styles pour les tâches */
    .task-taken {
        opacity: 0.6;
        background: #f8f9fa;
    }

    .task-status-indicator {
        font-size: 0.8rem;
        font-weight: 500;
        padding: 4px 8px;
        border-radius: 12px;
        display: inline-block;
        margin-top: 5px;
    }

    .task-status-indicator.en_attente { background: #fff3cd; color: #856404; }
    .task-status-indicator.prise { background: #d4edda; color: #155724; }

    /* Styles pour les modales */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 1000;
        justify-content: center;
        align-items: center;
    }

    .task-modal-content, .share-modal-content {
        background: white;
        padding: 30px;
        border-radius: 12px;
        max-width: 600px;
        width: 90%;
        max-height: 80vh;
        overflow-y: auto;
        position: relative;
    }

    .share-modal-content {
        max-width: 500px;
    }

    .close-btn {
        position: absolute;
        top: 15px;
        right: 15px;
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: #666;
    }

    .task-item {
        display: flex;
        align-items: flex-start;
        padding: 15px;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        margin-bottom: 10px;
        transition: all 0.3s ease;
    }

    .task-item:hover {
        border-color: #93C572;
    }

    .task-checkbox {
        margin-right: 15px;
        margin-top: 5px;
    }

    .task-label {
        flex: 1;
        cursor: pointer;
    }

    .task-title {
        font-weight: 600;
        display: block;
        margin-bottom: 5px;
    }

    .task-description {
        color: #666;
        font-size: 0.9rem;
        display: block;
        margin-bottom: 5px;
    }

    .selected-tasks-summary {
        margin: 20px 0;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 8px;
    }

    .selected-task-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px;
        background: white;
        border-radius: 6px;
        margin: 5px 0;
    }

    .task-modal-actions, .share-modal-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        margin-top: 20px;
    }

    /* STYLES DES BOUTONS - Style pistache comme demandé */
    .btn-primary, .btn-secondary, .btn-outline, .btn-login, .btn-register {
        padding: 12px 24px;
        border: none;
        border-radius: 25px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-family: 'Inter', sans-serif;
        font-size: 14px;
        text-decoration: none;
        text-align: center;
        justify-content: center;
        position: relative;
        overflow: hidden;
    }

    /* Style pour btn-primary (bouton principal) */
    .btn-primary {
        padding: 12px 30px;
        background: linear-gradient(135deg, #93C572, #7AA959);
        border: none;
        color: white;
        box-shadow: 0 2px 4px rgba(147, 197, 114, 0.3);
    }

    .btn-primary::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, 
            transparent, 
            rgba(255, 255, 255, 0.2), 
            transparent);
        transition: left 0.6s ease;
    }

    .btn-primary:hover::before {
        left: 100%;
    }

    .btn-primary:hover:not(:disabled) {
        transform: translateY(-2px);
        box-shadow: 0 20px 60px rgba(147, 197, 114, 0.15);
    }

    .btn-primary:active {
        transform: translateY(0);
    }

    .btn-primary i {
        transition: transform 0.3s ease;
    }

    .btn-primary:hover i {
        transform: translateX(3px);
    }

    /* Style pour btn-secondary */
    .btn-secondary {
        padding: 12px 30px;
        background: transparent;
        border: 2px solid #93C572;
        color: #93C572;
    }

    .btn-secondary::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, 
            transparent, 
            rgba(147, 197, 114, 0.1), 
            transparent);
        transition: left 0.6s ease;
    }

    .btn-secondary:hover::before {
        left: 100%;
    }

    .btn-secondary:hover:not(:disabled) {
        background: #93C572;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 20px 60px rgba(147, 197, 114, 0.15);
    }

    .btn-secondary.saved {
        background: #93C572;
        color: white;
        border-color: #93C572;
    }

    .btn-secondary.saved:hover {
        background: #7AA959;
        border-color: #7AA959;
    }

    /* Style pour btn-outline (identique au style du bouton Connexion) */
    .btn-outline, .btn-login, .btn-register {
        padding: 10px 20px;
        background: transparent;
        border: 2px solid #93C572;
        color: #93C572;
    }

    .btn-outline::before, .btn-login::before, .btn-register::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, 
            transparent, 
            rgba(147, 197, 114, 0.1), 
            transparent);
        transition: left 0.6s ease;
    }

    .btn-outline:hover::before, .btn-login:hover::before, .btn-register:hover::before {
        left: 100%;
    }

    .btn-outline:hover, .btn-login:hover, .btn-register:hover {
        background: #93C572;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 20px 60px rgba(147, 197, 114, 0.15);
    }

    .btn-outline:active, .btn-login:active, .btn-register:active {
        transform: translateY(0);
    }

    .btn-outline i, .btn-login i, .btn-register i {
        transition: transform 0.3s ease;
    }

    .btn-outline:hover i, .btn-login:hover i, .btn-register:hover i {
        transform: translateX(3px);
    }

    /* États désactivés */
    .btn-primary:disabled, .btn-secondary:disabled, .btn-outline:disabled {
        background: #6c757d;
        border-color: #6c757d;
        color: white;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }

    .btn-outline:disabled {
        background: transparent;
        color: #6c757d;
    }

    .btn-primary:disabled:hover, .btn-secondary:disabled:hover, .btn-outline:disabled:hover {
        transform: none;
        box-shadow: none;
    }

    .btn-primary:disabled:hover::before, 
    .btn-secondary:disabled:hover::before, 
    .btn-outline:disabled:hover::before {
        left: -100%;
    }

    .full-width {
        width: 100%;
        justify-content: center;
    }

    .info-text {
        font-size: 0.9rem;
        color: #666;
        text-align: center;
        margin-top: 10px;
    }

    /* Styles pour le partage sur réseaux sociaux */
    .share-container {
        margin-top: 20px;
        padding-top: 20px;
        border-top: 1px solid #e0e0e0;
    }

    .share-title {
        font-size: 0.9rem;
        color: #666;
        margin-bottom: 10px;
        display: block;
    }

    .share-buttons {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .share-btn {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 15px;
        border-radius: 25px;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        flex: 1;
        min-width: 110px;
        justify-content: center;
        white-space: nowrap;
    }

    .share-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }

    .share-btn.facebook {
       background: #93C572;
        color: white;
        border: 2px solid #93C572;
    }

    .share-btn.facebook:hover {
         background: #7AA959;
        border-color: #7AA959;
    }

    .share-btn.instagram {
      background: #93C572;
        color: white;
        border: 2px solid #93C572;
    }

    .share-btn.instagram:hover {
        opacity: 0.9;
    }

    .share-btn.email {
        background: #93C572;
        color: white;
        border: 2px solid #93C572;
    }

    .share-btn.email:hover {
        background: #7AA959;
        border-color: #7AA959;
    }

    .share-btn i {
        font-size: 1.1rem;
    }

    /* Styles pour la modal de partage */
    .share-link-container {
        display: flex;
        margin: 20px 0;
        background: #f8f9fa;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid #e0e0e0;
    }

    .share-link {
        flex: 1;
        padding: 12px 15px;
        border: none;
        background: transparent;
        font-family: 'Inter', sans-serif;
        font-size: 0.9rem;
        color: #333;
    }

    .share-link:focus {
        outline: none;
    }

    .copy-btn {
        background: #93C572;
        color: white;
        border: none;
        padding: 0 20px;
        cursor: pointer;
        font-weight: 600;
        transition: background 0.3s ease;
        font-family: 'Inter', sans-serif;
    }

    .copy-btn:hover {
        background: #7AA959;
    }

    .copy-btn.copied {
        background: #2e7d32;
    }

    .modal-subtitle {
        color: #666;
        margin-bottom: 20px;
    }

    .copy-success {
        background: #d4edda;
        color: #155724;
        padding: 10px 15px;
        border-radius: 8px;
        margin-top: 10px;
        display: none;
        align-items: center;
        gap: 10px;
        animation: fadeIn 0.3s ease;
    }

    /* NOUVEAUX STYLES POUR LA CARTE */
    .location-container {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .location-info {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
        flex-wrap: wrap;
    }

    .map-container {
        position: relative;
        background: #f8f9fa;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #e0e0e0;
        height: 400px;
    }

    .google-map {
        width: 100%;
        height: 100%;
        border: none;
    }

    .map-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        color: #666;
        padding: 20px;
        text-align: center;
    }

    .map-placeholder i {
        font-size: 3rem;
        margin-bottom: 15px;
        color: #93C572;
    }

    .map-placeholder h4 {
        margin-bottom: 10px;
        color: #333;
    }

    .map-placeholder p {
        margin-bottom: 20px;
        max-width: 300px;
    }

    .map-error {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: #f8d7da;
        color: #721c24;
        padding: 20px 30px;
        border-radius: 8px;
        text-align: center;
        z-index: 1;
        width: 80%;
        max-width: 400px;
    }

    .map-error i {
        margin-right: 10px;
    }

    .map-loading {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: rgba(255, 255, 255, 0.9);
        padding: 20px 30px;
        border-radius: 8px;
        text-align: center;
        z-index: 1;
    }

    .map-loading i {
        margin-right: 10px;
        animation: spin 1s linear infinite;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }

    .map-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 2;
    }

    .location-details {
        display: flex;
        flex-direction: column;
        gap: 15px;
        flex: 1;
    }

    .address-item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 10px;
        background: #f8f9fa;
        border-radius: 8px;
    }

    .address-item i {
        color: #93C572;
        margin-top: 3px;
    }

    .address-item div {
        flex: 1;
    }

    .address-item h4 {
        margin: 0 0 5px 0;
        color: #333;
        font-size: 0.9rem;
    }

    .address-item p {
        margin: 0;
        color: #666;
        font-size: 0.9rem;
    }

    .directions-btn {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 12px 20px;
        background: #93C572;
        color: white;
        border: none;
        border-radius: 25px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        white-space: nowrap;
    }

    .directions-btn:hover {
        background: #7AA959;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(147, 197, 114, 0.3);
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 768px) {
        .location-info {
            flex-direction: column;
        }
        
        .map-container {
            height: 300px;
        }
        
        .directions-btn {
            width: 100%;
            justify-content: center;
        }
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
            <a href="../index.php" class="nav-link">Accueil</a>
            <a href="categorie.php" class="nav-link">Catégories</a>
            <a href="projects.php" class="nav-link">Projets</a>
            <a href="#contact" class="nav-link">Contact</a>
        </div>
        <div class="nav-actions">
            <?php if ($isLoggedIn): ?>
                <span class="welcome-text">Bonjour, <?php echo htmlspecialchars($currentUserName); ?></span>
                <button class="btn-login" onclick="location.href='logout.php'">Déconnexion</button>
            <?php else: ?>
                <button class="btn-login" onclick="location.href='login.php'">Profile</button>
                <button class="btn-primary" onclick="location.href='register.php'">S'inscrire</button>
            <?php endif; ?>
        </div>
        <div class="hamburger">
            <span></span>
            <span></span>
            <span></span>
        </div>
    </div>
</nav>

<header class="hero-header">
    <div class="hero-container">
        <div class="breadcrumb">
            <a href="projects.php">Projets</a>
            <i class="fas fa-chevron-right"></i>
            <span><?php echo $projectTitle; ?></span>
        </div>
        <h1 class="fade-in"><?php echo $projectTitle; ?></h1>
        <p class="fade-in"><?php echo $projectAssociation; ?> - <?php echo $projectLocation; ?></p>
    </div>
</header>

<div class="project-details-container fade-in" 
     data-project-id="<?php echo $projectId; ?>"
     data-project-title="<?php echo $projectTitle; ?>"
     data-project-association="<?php echo $projectAssociation; ?>"
     data-project-location="<?php echo $projectLocation; ?>"
     data-project-availability="<?php echo $availability; ?>"
     data-project-category="<?php echo $projectCategory; ?>"
     data-participants-count="<?php echo $participantsCount; ?>">
    
    <?php if (isset($message)): ?>
        <div class="alert alert-<?php echo $message_type; ?>">
            <i class="fas fa-check-circle"></i>
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="project-header">
        <div class="project-meta">
            <div class="meta-badges">
                <span class="category-badge <?php echo $availabilityClass; ?>">
                    <?php echo $categoryNames[$projectCategory] ?? $projectCategory; ?>
                </span>
                <span class="availability-badge <?php echo $availabilityClass; ?>">
                    <?php echo $availabilityText; ?>
                </span>
            </div>
            <div class="project-stats">
                <div class="stat">
                    <i class="fas fa-users"></i>
                    <span><?php echo $participantsCount; ?> participant<?php echo $participantsCount > 1 ? 's' : ''; ?></span>
                </div>
                <div class="stat">
                    <i class="fas fa-calendar"></i>
                    <span><?php echo $projectStartDate; ?> - <?php echo $projectEndDate; ?></span>
                </div>
                <div class="stat">
                    <i class="fas fa-map-marker-alt"></i>
                    <span><?php echo $projectLocation; ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="project-content">
        <div class="project-main">
            <section class="project-section">
                <h2>Description du Projet</h2>
                <div class="description-content">
                    <?php echo nl2br($projectDescription); ?>
                </div>
            </section>

            <!-- NOUVELLE SECTION : LOCALISATION AVEC CARTE GOOGLE -->
            <section class="project-section">
                <h2>Localisation</h2>
                <div class="location-container">
                    <div class="location-info">
                        <div class="location-details">
                            <div class="address-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <div>
                                    <h4>Adresse</h4>
                                    <p id="full-address"><?php echo $projectLocation; ?></p>
                                </div>
                            </div>
                            <div class="address-item">
                                <i class="fas fa-city"></i>
                                <div>
                                    <h4>Ville</h4>
                                    <p><?php echo $projectCity; ?></p>
                                </div>
                            </div>
                            <div class="address-item">
                                <i class="fas fa-flag"></i>
                                <div>
                                    <h4>Pays</h4>
                                    <p><?php echo $projectCountry; ?></p>
                                </div>
                            </div>
                        </div>
                        <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo urlencode($projectLocation . ', ' . $projectCity . ', ' . $projectCountry); ?>" 
                           target="_blank" 
                           class="directions-btn" 
                           id="getDirectionsBtn">
                            <i class="fas fa-directions"></i>
                            Obtenir l'itinéraire
                        </a>
                    </div>
                    <div class="map-container">
                        <?php if ($projectLocation !== 'Non spécifié'): ?>
                            <iframe 
                                class="google-map"
                                src="<?php echo $mapEmbedUrl; ?>"
                                allowfullscreen
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade">
                            </iframe>
                            <div class="map-loading" id="mapLoading">
                                <i class="fas fa-spinner"></i>
                                Chargement de la carte...
                            </div>
                        <?php else: ?>
                            <div class="map-placeholder">
                                <i class="fas fa-map-marked-alt"></i>
                                <h4>Localisation non spécifiée</h4>
                                <p>L'association n'a pas fourni d'adresse précise pour ce projet.</p>
                            </div>
                        <?php endif; ?>
                        <div class="map-error" id="mapError" style="display: none;">
                            <i class="fas fa-exclamation-triangle"></i>
                            Impossible de charger la carte. Veuillez réessayer plus tard.
                        </div>
                    </div>
                </div>
            </section>

            <section class="project-section">
                <h2>Détails du Projet</h2>
                <div class="details-grid">
                    <div class="detail-item">
                        <i class="fas fa-building"></i>
                        <div>
                            <h4>Association</h4>
                            <p><?php echo $projectAssociation; ?></p>
                        </div>
                    </div>
                    <div class="detail-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <h4>Lieu</h4>
                            <p><?php echo $projectLocation; ?></p>
                        </div>
                    </div>
                    <div class="detail-item">
                        <i class="fas fa-calendar"></i>
                        <div>
                            <h4>Période</h4>
                            <p>
                                <?php if ($project['date_debut'] && $project['date_fin']): ?>
                                    Du <?php echo $projectStartDate; ?> au <?php echo $projectEndDate; ?>
                                <?php elseif ($project['date_debut']): ?>
                                    À partir du <?php echo $projectStartDate; ?>
                                <?php else: ?>
                                    Dates flexibles
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <div class="detail-item">
                        <i class="fas fa-tag"></i>
                        <div>
                            <h4>Catégorie</h4>
                            <p><?php echo $categoryNames[$projectCategory] ?? $projectCategory; ?></p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Section Tâches du Projet -->
            <?php if (!empty($projectTasks)): ?>
            <section class="project-section">
                <h2>Tâches du Projet</h2>
                <div class="tasks-preview">
                    <?php foreach($projectTasks as $index => $task): ?>
                        <?php 
                        $taskStatus = $task['status'] ?? 'en_attente';
                        $isTaken = $taskStatus === 'prise';
                        $assigneeName = '';
                        
                        // Récupérer le nom de l'assigné si la tâche est prise
                        if ($isTaken && !empty($task['assignee'])) {
                            $users = $projectController->getUsers();
                            foreach($users as $user) {
                                if ($user['id'] == $task['assignee']) {
                                    $assigneeName = $user['first_name'] . ' ' . $user['last_name'];
                                    break;
                                }
                            }
                        }
                        ?>
                        <div class="task-preview-item <?php echo $taskStatus; ?>">
                            <i class="fas fa-tasks"></i>
                            <div class="task-preview-content">
                                <h4><?php echo htmlspecialchars($task['nom_tache']); ?></h4>
                                <p><?php echo htmlspecialchars($task['description'] ?? 'Aucune description'); ?></p>
                                <span class="task-status <?php echo $taskStatus; ?>">
                                    <?php 
                                    if ($taskStatus === 'prise') {
                                        echo '✅ Tâche prise par ' . htmlspecialchars($assigneeName);
                                    } elseif ($taskStatus === 'en_attente') {
                                        echo '⏳ En attente de participation';
                                    } else {
                                        echo htmlspecialchars($taskStatus);
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        </div>

        <div class="project-sidebar">
            <div class="action-card">
                <h3>Participer au Projet</h3>
                <div class="project-status">
                    <span class="status-badge <?php echo $availabilityClass; ?>">
                        <?php echo $availabilityText; ?>
                    </span>
                    <p><?php echo $participantsCount; ?> personne(s) participent déjà</p>
                </div>
                
                <?php if ($availability === 'disponible'): ?>
                    <?php if ($isLoggedIn): ?>
                        <!-- Utilisateur connecté -->
                        <button class="btn-primary full-width" id="participateBtn">
                            <i class="fas fa-hand-holding-heart"></i>
                            Participer au projet
                        </button>
                        <button class="btn-secondary full-width" id="saveProjectBtn">
                            <i class="fas fa-heart"></i>
                            Sauvegarder le projet
                        </button>
                    <?php else: ?>
                        <button class="btn-primary full-width" onclick="location.href='login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>'">
                            <i class="fas fa-sign-in-alt"></i>
                            Se connecter pour participer
                        </button>
                        <p class="info-text">Vous devez être connecté pour participer à ce projet.</p>
                    <?php endif; ?>
                <?php elseif ($availability === 'complet'): ?>
                    <button class="btn-secondary full-width" disabled>
                        <i class="fas fa-users"></i>
                        Projet complet
                    </button>
                    <p class="info-text">Ce projet a atteint son nombre maximum de participants.</p>
                <?php else: ?>
                    <button class="btn-secondary full-width" disabled>
                        <i class="fas fa-flag-checkered"></i>
                        Projet terminé
                    </button>
                    <p class="info-text">Ce projet est déjà terminé.</p>
                <?php endif; ?>
                
                <div class="share-container">
                    <span class="share-title">Partager ce projet :</span>
                    <div class="share-buttons">
                        <button class="share-btn facebook" id="shareFbBtn">
                            <i class="fab fa-facebook-f"></i>
                            Facebook
                        </button>
                        <button class="share-btn instagram" id="shareIgBtn">
                            <i class="fab fa-instagram"></i>
                            Instagram
                        </button>
                        <button class="share-btn email" id="shareEmailBtn">
                            <i class="fas fa-envelope"></i>
                            Email
                        </button>
                    </div>
                </div>
            </div>

            <div class="info-card">
                <h4>À propos de l'association</h4>
                <div class="association-info">
                    <div class="association-avatar">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="association-details">
                        <h5><?php echo $projectAssociation; ?></h5>
                        <p>Organisation à but non lucratif</p>
                    </div>
                </div>
                <button class="btn-outline full-width">
                    <i class="fas fa-user"></i>
                    Voir le profil
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal" id="taskModal">
  <div class="modal-content task-modal-content">
    <button class="close-btn" id="closeTaskModal">✕</button>
    <h3>Choisissez vos tâches</h3>
    <p class="modal-subtitle">Sélectionnez les tâches que vous souhaitez accomplir dans ce projet</p>
    
    <form method="POST" action="" id="participationForm">
        <div class="tasks-list" id="tasksList">
            <?php if (!empty($projectTasks)): ?>
                <?php foreach($projectTasks as $index => $task): ?>
                    <?php 
                    $taskStatus = $task['status'] ?? 'en_attente';
                    $isTaken = $taskStatus === 'prise';
                    ?>
                    <div class="task-item <?php echo $isTaken ? 'task-taken' : ''; ?>">
                        <input type="checkbox" 
                               id="task<?php echo $task['id_tache']; ?>" 
                               class="task-checkbox" 
                               name="selected_tasks[]"
                               value="<?php echo $task['id_tache']; ?>"
                               <?php echo $isTaken ? 'disabled' : ''; ?>
                               data-task-id="<?php echo $task['id_tache']; ?>">
                        <label for="task<?php echo $task['id_tache']; ?>" class="task-label">
                            <span class="task-title">
                                <?php echo htmlspecialchars($task['nom_tache']); ?>
                            </span>
                            <span class="task-description">
                                <?php echo htmlspecialchars($task['description'] ?? 'Aucune description disponible'); ?>
                            </span>
                            <span class="task-status-indicator <?php echo $taskStatus; ?>">
                                <?php 
                                if ($isTaken) {
                                    echo '❌ Déjà prise';
                                } else {
                                    echo '✅ Disponible';
                                }
                                ?>
                            </span>
                        </label>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-tasks-message">
                    <i class="fas fa-tasks"></i>
                    <p>Aucune tâche disponible pour ce projet</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="selected-tasks-summary">
            <h4>Tâches sélectionnées :</h4>
            <div class="selected-tasks" id="selectedTasks">
                <p class="no-tasks">Aucune tâche sélectionnée</p>
            </div>
        </div>
        
        <div class="task-modal-actions">
            <button type="button" class="btn-secondary" id="cancelTaskSelection">Annuler</button>
            <button type="submit" name="confirm_participation" class="btn-primary" id="confirmParticipation" disabled>
                Confirmer la participation
                <i class="fas fa-check"></i>
            </button>
        </div>
    </form>
  </div>
</div>

<div class="modal" id="shareModal">
  <div class="modal-content share-modal-content">
    <button class="close-btn" id="closeShareModal">✕</button>
    <h3>Partager le projet</h3>
    
    <div class="share-link-container">
        <input type="text" readonly class="share-link" id="shareLink" 
               value="<?php echo $currentUrl; ?>">
        <button class="copy-btn" id="copyLinkBtn">Copier</button>
    </div>
    
    <div class="copy-success" id="copySuccess">
        <i class="fas fa-check-circle"></i>
        <span>Lien copié avec succès !</span>
    </div>
    
    <div class="share-buttons" style="margin-top: 20px;">
        <a href="#" class="share-btn facebook" id="modalFbBtn">
            <i class="fab fa-facebook-f"></i>
            Facebook
        </a>
        <a href="#" class="share-btn instagram" id="modalIgBtn">
            <i class="fab fa-instagram"></i>
            Instagram
        </a>
        <button class="share-btn email" id="modalEmailBtn">
            <i class="fas fa-envelope"></i>
            Email
        </button>
    </div>
  </div>
</div>

<?php include 'layouts/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const participateBtn = document.getElementById('participateBtn');
    const taskModal = document.getElementById('taskModal');
    const shareModal = document.getElementById('shareModal');
    const closeTaskModal = document.getElementById('closeTaskModal');
    const closeShareModal = document.getElementById('closeShareModal');
    const cancelTaskSelection = document.getElementById('cancelTaskSelection');
    const confirmParticipation = document.getElementById('confirmParticipation');
    const taskCheckboxes = document.querySelectorAll('.task-checkbox:not(:disabled)');
    const selectedTasksContainer = document.getElementById('selectedTasks');
    const copyLinkBtn = document.getElementById('copyLinkBtn');
    const copySuccess = document.getElementById('copySuccess');
    const mapLoading = document.getElementById('mapLoading');

    const shareFbBtn = document.getElementById('shareFbBtn');
    const shareIgBtn = document.getElementById('shareIgBtn');
    const shareEmailBtn = document.getElementById('shareEmailBtn');
    const modalFbBtn = document.getElementById('modalFbBtn');
    const modalIgBtn = document.getElementById('modalIgBtn');
    const modalEmailBtn = document.getElementById('modalEmailBtn');

    let selectedTasks = [];

    // Gérer le chargement de la carte
    const googleMap = document.querySelector('.google-map');
    if (googleMap) {
        googleMap.onload = function() {
            if (mapLoading) {
                mapLoading.style.display = 'none';
            }
        };
        
        googleMap.onerror = function() {
            if (mapLoading) {
                mapLoading.style.display = 'none';
            }
            const mapError = document.getElementById('mapError');
            if (mapError) {
                mapError.style.display = 'block';
            }
        };
        
        // Timeout pour cacher le loader
        setTimeout(function() {
            if (mapLoading && mapLoading.style.display !== 'none') {
                mapLoading.style.display = 'none';
            }
        }, 3000);
    }

    if (participateBtn) {
        participateBtn.addEventListener('click', function() {
            taskModal.style.display = 'flex';
            selectedTasks = [];
            updateSelectedTasksUI();
        });
    }

    closeTaskModal.addEventListener('click', closeTaskModalFunc);
    cancelTaskSelection.addEventListener('click', closeTaskModalFunc);
    closeShareModal.addEventListener('click', closeShareModalFunc);

    function closeTaskModalFunc() {
        taskModal.style.display = 'none';
        taskCheckboxes.forEach(checkbox => {
            if (!checkbox.disabled) {
                checkbox.checked = false;
            }
        });
        selectedTasks = [];
        updateSelectedTasksUI();
    }

    function closeShareModalFunc() {
        shareModal.style.display = 'none';
        copySuccess.style.display = 'none';
    }

    taskCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            if (this.disabled) return;
            
            const taskId = this.value;
            const taskLabel = this.parentElement.querySelector('.task-title').textContent;
            
            if (this.checked) {
                selectedTasks.push({
                    id: taskId,
                    name: taskLabel
                });
            } else {
                selectedTasks = selectedTasks.filter(task => task.id !== taskId);
            }
            
            updateSelectedTasksUI();
            updateConfirmButton();
        });
    });

    function updateSelectedTasksUI() {
        if (selectedTasks.length === 0) {
            selectedTasksContainer.innerHTML = '<p class="no-tasks">Aucune tâche sélectionnée</p>';
        } else {
            selectedTasksContainer.innerHTML = selectedTasks.map(task => 
                `<div class="selected-task-item">
                    <i class="fas fa-check-circle"></i>
                    <span>${task.name}</span>
                </div>`
            ).join('');
        }
    }

    function updateConfirmButton() {
        confirmParticipation.disabled = selectedTasks.length === 0;
    }

    function getShareData() {
        const projectTitle = document.querySelector('.project-details-container').dataset.projectTitle || 'Projet WeConnect';
        const projectUrl = window.location.href;
        const projectDesc = document.querySelector('.description-content')?.textContent?.substring(0, 150) + '...' || 'Découvrez ce projet sur WeConnect';
        const shareText = `Découvrez "${projectTitle}" sur WeConnect\n\n${projectDesc}\n\n`;
        
        return {
            url: encodeURIComponent(projectUrl),
            title: encodeURIComponent(projectTitle),
            text: encodeURIComponent(shareText),
            fullText: encodeURIComponent(`${shareText}\n${projectUrl}`),
            desc: encodeURIComponent(projectDesc)
        };
    }

    function shareOnFacebook() {
        const shareData = getShareData();
        const fbUrl = `https://www.facebook.com/sharer/sharer.php?u=${shareData.url}&quote=${shareData.text}`;
        
        const width = 600;
        const height = 400;
        const left = (window.innerWidth - width) / 2;
        const top = (window.innerHeight - height) / 2;
        
        window.open(fbUrl, 'Partager sur Facebook', 
            `width=${width},height=${height},left=${left},top=${top},scrollbars=yes,resizable=yes`);
    }

    function shareOnInstagram() {
        openShareModal();
        
        setTimeout(() => {
            alert("💡 Pour partager sur Instagram :\n\n" +
                  "1. Copiez le lien ci-dessus avec le bouton 'Copier'\n" +
                  "2. Ouvrez l'application Instagram\n" +
                  "3. Créez un nouveau post ou story\n" +
                  "4. Collez le lien dans votre description\n\n" +
                  "📱 Astuce : Vous pouvez aussi prendre une capture d'écran de cette page !");
        }, 300);
    }

    // Email
    function shareByEmail() {
        const projectTitle = document.querySelector('.project-details-container').dataset.projectTitle || 'Projet WeConnect';
        const projectUrl = window.location.href;
        
        const subject = `Découvrez ce projet: ${projectTitle}`;
        const body = `Bonjour,\n\nJe vous invite à découvrir ce projet sur WeConnect:\n\n${projectTitle}\n\n${projectUrl}\n\nCordialement`;
        
        const mailtoLink = `mailto:?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
        
        window.location.href = mailtoLink;
        
        setTimeout(function() {
            if (document.hasFocus()) {
                openShareModal();
                alert("Votre client email ne s'est pas ouvert automatiquement.\n\nVous pouvez copier le lien ci-dessus et le coller dans un email manuellement.\n\nSujet: " + subject + "\n\nLien: " + projectUrl);
            }
        }, 500);
    }

    // Ouvrir la modal de partage
    function openShareModal() {
        const shareLink = document.getElementById('shareLink');
        const currentUrl = window.location.href;
        
        shareLink.value = currentUrl;
        shareModal.style.display = 'flex';
        copySuccess.style.display = 'none';
        
        const shareData = getShareData();
        
        modalFbBtn.href = `https://www.facebook.com/sharer/sharer.php?u=${shareData.url}&quote=${shareData.text}`;
        modalFbBtn.target = '_blank';
   
        modalIgBtn.href = 'https://www.instagram.com/';
        modalIgBtn.target = '_blank';
    }

    // Copier le lien
    if (copyLinkBtn) {
        copyLinkBtn.addEventListener('click', function() {
            const shareLink = document.getElementById('shareLink');
            
            shareLink.select();
            shareLink.setSelectionRange(0, 99999);
            
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(shareLink.value)
                    .then(() => showCopySuccess())
                    .catch(() => useFallbackCopy());
            } else {
                useFallbackCopy();
            }
            
            function useFallbackCopy() {
                try {
                    document.execCommand('copy');
                    showCopySuccess();
                } catch (err) {
                    alert('Impossible de copier le lien. Veuillez le sélectionner et copier manuellement (Ctrl+C).');
                }
            }
            
            function showCopySuccess() {
                copyLinkBtn.textContent = '✓ Copié';
                copyLinkBtn.classList.add('copied');
                copySuccess.style.display = 'flex';
                
                setTimeout(() => {
                    copyLinkBtn.textContent = 'Copier';
                    copyLinkBtn.classList.remove('copied');
                    copySuccess.style.display = 'none';
                }, 3000);
            }
        });
    }

    // Événements pour les boutons de partage
    if (shareFbBtn) shareFbBtn.addEventListener('click', function(e) {
        e.preventDefault();
        shareOnFacebook();
    });
    
    if (shareIgBtn) shareIgBtn.addEventListener('click', function(e) {
        e.preventDefault();
        shareOnInstagram();
    });
    
    if (shareEmailBtn) shareEmailBtn.addEventListener('click', function(e) {
        e.preventDefault();
        shareByEmail();
    });
    
    if (modalFbBtn) modalFbBtn.addEventListener('click', function(e) {
        e.preventDefault();
        shareOnFacebook();
    });
    
    if (modalIgBtn) modalIgBtn.addEventListener('click', function(e) {
        e.preventDefault();
        shareOnInstagram();
    });
    
    if (modalEmailBtn) modalEmailBtn.addEventListener('click', function(e) {
        e.preventDefault();
        shareByEmail();
    });

    // Fermer les modales en cliquant à l'extérieur
    window.addEventListener('click', function(event) {
        if (event.target === taskModal) {
            closeTaskModalFunc();
        }
        if (event.target === shareModal) {
            closeShareModalFunc();
        }
    });
});
</script>
</body>
</html>