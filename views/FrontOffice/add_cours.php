<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../controllers/CoursController.php');
require_once(__DIR__ . '/../../helpers/demo_session.php');

bootstrapDemoSession(['user_type' => 'citoyen']);

$coursController = new CoursController();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $contenuTextuel = trim($_POST['contenu_textuel'] ?? '');
    
    $fichierPdf = null;
    $fichierVideo = null;
    $lienVideo = null;
    
    // Gestion upload PDF
    if (isset($_FILES['fichier_pdf']) && $_FILES['fichier_pdf']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = $coursController->uploadFile($_FILES['fichier_pdf'], 'pdf');
        if ($uploadResult['success']) {
            $fichierPdf = $uploadResult['filename'];
        } else {
            $errors[] = $uploadResult['message'];
        }
    }
    
    // Gestion upload vidéo
    if (isset($_FILES['fichier_video']) && $_FILES['fichier_video']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = $coursController->uploadFile($_FILES['fichier_video'], 'video');
        if ($uploadResult['success']) {
            $fichierVideo = $uploadResult['filename'];
        } else {
            $errors[] = $uploadResult['message'];
        }
    }
    
    // Gestion lien vidéo
    if (!empty($_POST['lien_video'])) {
        $validationResult = $coursController->validateVideoUrl($_POST['lien_video']);
        if ($validationResult['success']) {
            $lienVideo = $_POST['lien_video'];
        } else {
            $errors[] = $validationResult['message'];
        }
    }
    
    if (empty($errors)) {
        $result = $coursController->createCours($titre, $description, $contenuTextuel, $fichierPdf, $fichierVideo, $lienVideo, $_SESSION['user_id']);
        
        if ($result['success']) {
            $_SESSION['cours_flash'] = [
                'message' => $result['message'],
                'type' => 'success'
            ];
            header('Location: index.php?action=liste_cours');
            exit();
        } else {
            $errors[] = $result['message'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Créer un cours - WeConnect</title>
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
            <a href="index.php?action=add_cours" class="nav-link active">Créer un cours</a>
            <a href="index.php?action=admin_cours" class="nav-link">Admin</a>
        </div>
        <div class="nav-actions">
            <span class="welcome-text">Bonjour, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
        </div>
    </div>
</nav>

<header class="hero-header">
    <div class="hero-container">
        <h1 class="fade-in">Créer un cours</h1>
        <p class="fade-in">Partagez vos connaissances avec la communauté WeConnect</p>
    </div>
</header>

<div class="project-details-container fade-in">
    <div class="project-content">
        <div class="project-main">
            <section class="project-section">
                <div class="section-header" style="display:flex;justify-content:space-between;align-items:center;">
                    <h2>Formulaire de création de cours</h2>
                    <span class="badge disponible">Validation JavaScript</span>
                </div>
                <p class="form-intro">
                    Chaque champ affiche en direct le nombre de caractères restants et les règles attendues.
                    Les messages d'erreur apparaissent immédiatement si la saisie est insuffisante.
                </p>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?>
                    </div>
                <?php endif; ?>
                <form method="POST" action="" enctype="multipart/form-data" data-cours-form>
                    <div class="form-group">
                        <label for="titre">Titre du cours</label>
                        <small class="field-hint">Un titre précis (minimum 5 caractères) qui décrit le cours.</small>
                        <input type="text"
                               id="titre"
                               name="titre"
                               maxlength="150"
                               data-length-min="5"
                               data-length-max="150"
                               value="<?php echo htmlspecialchars($_POST['titre'] ?? ''); ?>">
                        <div class="field-meta">
                            <span class="char-counter" data-counter-for="titre">0 / 150</span>
                            <span class="error-message" data-error-for="titre"></span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <small class="field-hint">Une description concise (entre 20 et 500 caractères).</small>
                        <textarea id="description"
                                  name="description"
                                  rows="4"
                                  maxlength="500"
                                  data-length-min="20"
                                  data-length-max="500"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                        <div class="field-meta">
                            <span class="char-counter" data-counter-for="description">0 / 500</span>
                            <span class="error-message" data-error-for="description"></span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="contenu_textuel">Contenu détaillé</label>
                        <small class="field-hint">Décrivez le contenu du cours en détail.</small>
                        <textarea id="contenu_textuel"
                                  name="contenu_textuel"
                                  rows="8"
                                  maxlength="5000"><?php echo htmlspecialchars($_POST['contenu_textuel'] ?? ''); ?></textarea>
                        <div class="field-meta">
                            <span class="char-counter" data-counter-for="contenu_textuel">0 / 5000</span>
                            <span class="error-message" data-error-for="contenu_textuel"></span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="fichier_pdf">Fichier PDF (optionnel)</label>
                        <small class="field-hint">Taille maximale : 10 Mo</small>
                        <input type="file"
                               id="fichier_pdf"
                               name="fichier_pdf"
                               accept=".pdf,application/pdf">
                        <div class="field-meta">
                            <span class="error-message" data-error-for="fichier_pdf"></span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="fichier_video">Fichier vidéo (optionnel)</label>
                        <small class="field-hint">Formats : MP4, AVI, MOV, WebM. Taille maximale : 100 Mo</small>
                        <input type="file"
                               id="fichier_video"
                               name="fichier_video"
                               accept="video/*">
                        <div class="field-meta">
                            <span class="error-message" data-error-for="fichier_video"></span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="lien_video">Lien vidéo externe (optionnel)</label>
                        <small class="field-hint">YouTube, Vimeo ou Dailymotion</small>
                        <input type="text"
                               id="lien_video"
                               name="lien_video"
                               placeholder="https://youtube.com/watch?v=..."
                               value="<?php echo htmlspecialchars($_POST['lien_video'] ?? ''); ?>">
                        <div class="field-meta">
                            <span class="error-message" data-error-for="lien_video"></span>
                        </div>
                    </div>
                    
                    <div class="project-actions">
                        <a class="btn-secondary" href="index.php?action=liste_cours">
                            Annuler
                        </a>
                        <button type="submit" class="btn-primary">
                            Soumettre le cours
                        </button>
                    </div>
                </form>
            </section>
        </div>
        <div class="project-sidebar">
            <div class="action-card">
                <h3>Conseils pour créer un cours</h3>
                <p>Choisissez un titre clair et descriptif qui résume votre cours.</p>
                <p>Rédigez une description accrocheuse qui donne envie d'apprendre.</p>
                <p>Ajoutez du contenu détaillé pour guider vos apprenants.</p>
                <p>Utilisez des fichiers PDF ou vidéos pour enrichir votre cours.</p>
                <p>Les liens vidéo externes sont parfaits pour des tutoriels.</p>
            </div>
        </div>
    </div>
</div>

<footer id="contact">
    <div class="footer-container">
        <div class="footer-content">
            <div class="footer-section">
                <div class="footer-logo">
                    <span class="logo">We<span>Connect</span></span>
                </div>
                <p>Partagez vos connaissances, inspirez la communauté.</p>
            </div>
            <div class="footer-section">
                <h4>Navigation</h4>
                <ul>
                    <li><a href="index.php?action=liste_cours">Cours</a></li>
                    <li><a href="index.php?action=add_cours">Créer un cours</a></li>
                    <li><a href="index.php?action=admin_cours">Admin</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© <?php echo date('Y'); ?> WeConnect. Tous droits réservés.</p>
        </div>
    </div>
</footer>

<script src="public/js/cours/cours-form.js"></script>
<!-- AI Chatbot -->
<script src="assets/js/chatbot.js"></script>
</body>
</html>

