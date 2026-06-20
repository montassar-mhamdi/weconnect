<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../controllers/CoursController.php');
require_once(__DIR__ . '/../../controllers/SponsorController.php');
require_once(__DIR__ . '/../../helpers/demo_session.php');

bootstrapDemoSession(['user_type' => 'citoyen']);

$coursController = new CoursController();
$sponsorController = new SponsorController();

$coursId = $_GET['id'] ?? null;
if (!$coursId) {
    header('Location: index.php?action=liste_cours');
    exit();
}

$cours = $coursController->getCoursById($coursId);
if (!$cours || $cours['statut'] !== 'publie') {
    header('Location: index.php?action=liste_cours');
    exit();
}

$sponsor = $sponsorController->getSponsorByCoursId($coursId);
$errors = [];

// Traitement de la demande de sponsoring
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'sponsor') {
    $nomSociete = trim($_POST['nom_societe'] ?? '');
    $informationsContact = trim($_POST['informations_contact'] ?? '');
    $proposition = trim($_POST['proposition'] ?? '');
    
    $result = $sponsorController->createSponsorRequest(
        $coursId,
        $nomSociete,
        $informationsContact,
        $proposition,
        $_SESSION['user_id']
    );
    
    if ($result['success']) {
        $_SESSION['sponsor_flash'] = [
            'message' => $result['message'],
            'type' => 'success'
        ];
        header('Location: index.php?action=details_cours&id=' . $coursId);
        exit();
    } else {
        $errors[] = $result['message'];
    }
}

$flashMessage = $_SESSION['sponsor_flash']['message'] ?? '';
$flashType = $_SESSION['sponsor_flash']['type'] ?? '';
if (isset($_SESSION['sponsor_flash'])) {
    unset($_SESSION['sponsor_flash']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title><?php echo htmlspecialchars($cours['titre']); ?> - WeConnect</title>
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
            <a href="index.php?action=liste_cours" class="nav-link">Cours</a>
            <a href="index.php?action=add_cours" class="nav-link">Créer un cours</a>
            <a href="index.php?action=admin_cours" class="nav-link">Admin</a>
        </div>
        <div class="nav-actions">
            <span class="welcome-text">Bonjour, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
        </div>
    </div>
</nav>

<div class="project-details-container fade-in">
    <div class="project-content">
        <div class="project-main">
            <section class="project-section">
                <?php if ($sponsor): ?>
                    <div class="sponsor-banner">
                        <i class="fas fa-check-circle"></i>
                        <span>Ce cours est sponsorisé par <?php echo htmlspecialchars($sponsor['nom_societe'] ?: 'un partenaire'); ?></span>
                    </div>
                <?php endif; ?>
                
                <h1><?php echo htmlspecialchars($cours['titre']); ?></h1>
                
                <div class="cours-meta-header">
                    <span><i class="fas fa-user"></i> <?php echo htmlspecialchars(trim(($cours['first_name'] ?? '') . ' ' . ($cours['last_name'] ?? ''))); ?></span>
                    <span><i class="fas fa-calendar"></i> <?php echo date('d/m/Y', strtotime($cours['date_creation'])); ?></span>
                </div>
                
                <div class="cours-description-full">
                    <h2>Description</h2>
                    <p><?php echo nl2br(htmlspecialchars($cours['description'])); ?></p>
                </div>
                
                <?php if ($cours['contenu_textuel']): ?>
                    <div class="cours-contenu">
                        <h2>Contenu détaillé</h2>
                        <div class="contenu-text"><?php echo nl2br(htmlspecialchars($cours['contenu_textuel'])); ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if ($cours['fichier_pdf']): ?>
                    <div class="cours-resource">
                        <h3><i class="fas fa-file-pdf"></i> Document PDF</h3>
                        <a href="public/uploads/pdf/<?php echo htmlspecialchars($cours['fichier_pdf']); ?>" 
                           target="_blank" 
                           class="btn-secondary">
                            <i class="fas fa-download"></i> Télécharger le PDF
                        </a>
                    </div>
                <?php endif; ?>
                
                <?php if ($cours['fichier_video']): ?>
                    <div class="cours-resource">
                        <h3><i class="fas fa-video"></i> Vidéo</h3>
                        <video controls width="100%" style="max-width: 800px; border-radius: 8px;">
                            <source src="public/uploads/videos/<?php echo htmlspecialchars($cours['fichier_video']); ?>" type="video/mp4">
                            Votre navigateur ne supporte pas la lecture vidéo.
                        </video>
                    </div>
                <?php endif; ?>
                
                <?php if ($cours['lien_video']): ?>
                    <div class="cours-resource">
                        <h3><i class="fas fa-link"></i> Vidéo externe</h3>
                        <a href="<?php echo htmlspecialchars($cours['lien_video']); ?>" 
                           target="_blank" 
                           class="btn-secondary">
                            <i class="fas fa-external-link-alt"></i> Voir la vidéo
                        </a>
                    </div>
                <?php endif; ?>
                
                <div class="sponsor-section">
                    <h2>Devenir sponsor</h2>
                    <p>Soutenez ce cours en devenant sponsor. Votre demande sera examinée par l'administrateur.</p>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($flashMessage)): ?>
                        <div class="alert alert-<?php echo $flashType; ?>">
                            <?php echo htmlspecialchars($flashMessage); ?>
                        </div>
                    <?php endif; ?>
                    
                    <button class="btn-primary" onclick="document.getElementById('sponsor-modal').style.display='block'">
                        <i class="fas fa-handshake"></i> Devenir sponsor
                    </button>
                </div>
            </section>
        </div>
    </div>
</div>

<!-- Modal de sponsoring -->
<div id="sponsor-modal" class="modal" style="display: none;">
    <div class="modal-content">
        <span class="close" onclick="document.getElementById('sponsor-modal').style.display='none'">&times;</span>
        <h2>Demande de sponsoring</h2>
        <form method="POST" action="" data-sponsor-form>
            <input type="hidden" name="action" value="sponsor">
            
            <div class="form-group">
                <label for="nom_societe">Nom de la société (optionnel)</label>
                <input type="text" id="nom_societe" name="nom_societe" 
                       value="<?php echo htmlspecialchars($_POST['nom_societe'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="informations_contact">Informations de contact (optionnel)</label>
                <input type="text" id="informations_contact" name="informations_contact" 
                       value="<?php echo htmlspecialchars($_POST['informations_contact'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="proposition">Votre proposition *</label>
                <small class="field-hint">Décrivez votre proposition de sponsoring (minimum 50 caractères)</small>
                <textarea id="proposition" name="proposition" rows="6" 
                          maxlength="2000"
                          data-length-min="50"
                          data-length-max="2000"><?php echo htmlspecialchars($_POST['proposition'] ?? ''); ?></textarea>
                <div class="field-meta">
                    <span class="char-counter" data-counter-for="proposition">0 / 2000</span>
                    <span class="error-message" data-error-for="proposition"></span>
                </div>
            </div>
            
            <div class="project-actions">
                <button type="button" class="btn-secondary" onclick="document.getElementById('sponsor-modal').style.display='none'">
                    Annuler
                </button>
                <button type="submit" class="btn-primary">
                    Envoyer la demande
                </button>
            </div>
        </form>
    </div>
</div>

<script src="public/js/cours/sponsor-form.js"></script>
<!-- AI Chatbot -->
<script src="assets/js/chatbot.js"></script>
</body>
</html>

