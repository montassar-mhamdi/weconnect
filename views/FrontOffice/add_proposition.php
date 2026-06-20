<?php
// Controllers and session already loaded by index.php router

$propositionController = new PropositionController();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $contenu = trim($_POST['contenu'] ?? '');
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;

    $milestones = [];
    if (isset($_POST['milestone_title']) && isset($_POST['milestone_date'])) {
        foreach ($_POST['milestone_title'] as $index => $title) {
            if (!empty($title) && !empty($_POST['milestone_date'][$index])) {
                $milestones[] = [
                    'title' => trim($title),
                    'date' => $_POST['milestone_date'][$index]
                ];
            }
        }
    }

    $result = $propositionController->createProposition($titre, $contenu, $_SESSION['user_id'], null, $start_date, $end_date, $milestones);

    if ($result['success']) {
        $_SESSION['proposition_flash'] = [
            'message' => $result['message'],
            'type' => 'success'
        ];
        header('Location: index.php?action=my_impact');
        exit();
    } else {
        $errors[] = $result['message'];
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Créer une proposition - WeConnect</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="views/style/projects.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
      /* Responsive Form Grid */
      .form-row {
          display: grid;
          grid-template-columns: 1fr 1fr;
          gap: 20px;
      }
      @media (max-width: 768px) {
          .form-row {
              grid-template-columns: 1fr;
          }
      }
      .milestone-entry {
          background: white;
          padding: 15px;
          border-radius: 8px;
          border: 1px solid #eee;
          margin-bottom: 10px;
          box-shadow: 0 2px 4px rgba(0,0,0,0.02);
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
            <a href="index.php?action=propositions" class="nav-link">Les Propositions</a>
            <a href="index.php?action=add_proposition" class="nav-link active">Soumettre</a>
            <a href="index.php?action=my_impact" class="nav-link">Mon Impact</a>
            <a href="index.php?action=admin_dashboard" class="nav-link">Admin</a>
        </div>
        <div class="nav-actions">
           <span style="font-weight: 500; color: var(--dark);">Bonjour, <?php echo htmlspecialchars($_SESSION['first_name'] ?? 'Utilisateur'); ?></span>
        </div>
    </div>
</nav>

<header class="hero-header" style="background: linear-gradient(135deg, #fdfbf7 0%, #ffffff 100%); padding-bottom: 40px;">
    <div class="hero-container">
        <h1 class="fade-in">Nouvelle Proposition</h1>
        <p class="fade-in">Partagez votre idée et mobilisez la communauté pour un impact positif.</p>
    </div>
</header>

<div class="project-details-container fade-in" style="margin-top: -30px; background: white;">
    <div class="section-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:30px; padding-bottom: 20px; border-bottom: 1px solid #f0f0f0;">
        <h2 style="margin:0; color: var(--dark);">Informations de la proposition</h2>
        <span class="badge disponible"><i class="fas fa-pen"></i> Création</span>
    </div>

    <?php if (!empty($errors)): ?>
        <div style="background:#fef2f2; border-left:4px solid #ef4444; color:#b91c1c; padding:15px; border-radius:8px; margin-bottom:25px;">
            <div style="font-weight:600; margin-bottom:5px;"><i class="fas fa-exclamation-circle"></i> Erreur</div>
            <?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="" id="propositionForm">
        
        <!-- Titre -->
        <div class="form-group">
            <label for="titre">Titre de la proposition <span style="color:#ef4444">*</span></label>
            <input type="text" id="titre" name="titre" required 
                   placeholder="Ex: Organisation d'une collecte de vêtements..."
                   value="<?php echo htmlspecialchars($_POST['titre'] ?? ''); ?>"
                   style="font-size: 1.1rem; font-weight: 500;">
        </div>

        <!-- Dates -->
        <div class="form-row">
            <div class="form-group">
                <label for="start_date">Date de début (Optionnel)</label>
                <div style="position: relative;">
                    <i class="fas fa-calendar-alt" style="position: absolute; left: 15px; top: 15px; color: var(--pistachio);"></i>
                    <input type="date" id="start_date" name="start_date" 
                           value="<?php echo htmlspecialchars($_POST['start_date'] ?? ''); ?>"
                           style="padding-left: 45px;">
                </div>
            </div>
            <div class="form-group">
                <label for="end_date">Date de fin estimée (Optionnel)</label>
                 <div style="position: relative;">
                    <i class="fas fa-flag-checkered" style="position: absolute; left: 15px; top: 15px; color: var(--pistachio);"></i>
                    <input type="date" id="end_date" name="end_date" 
                           value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>"
                           style="padding-left: 45px;">
                </div>
            </div>
        </div>

        <!-- Description -->
        <div class="form-group">
            <label for="contenu">Description détaillée <span style="color:#ef4444">*</span></label>
            <textarea id="contenu" name="contenu" rows="8" required 
                      placeholder="Décrivez votre proposition en détail : objectifs, ressources nécessaires, impact attendu..."
                      style="line-height: 1.6;"><?php echo htmlspecialchars($_POST['contenu'] ?? ''); ?></textarea>
            <small style="color: #999; margin-top: 5px; display: block;">Soyez précis pour encourager les gens à participer.</small>
        </div>

        <!-- Milestones Section (Improved UI) -->
        <div style="margin: 30px 0; padding: 25px; background: #f9fafb; border-radius: 12px; border: 1px solid #e5e7eb;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="color:var(--dark); margin:0; font-size:1.1rem;">
                    <i class="fas fa-list-ol" style="color:var(--pistachio);"></i> Étapes clés (Optionnel)
                </h3>
                <button type="button" id="add-milestone" class="btn-secondary" style="font-size:0.85rem; padding: 6px 12px;">
                    <i class="fas fa-plus"></i> Ajouter une étape
                </button>
            </div>
            
            <div id="milestones-container">
                <?php if(empty($milestones)): ?>
                    <div class="milestone-entry" style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 15px; align-items: center;">
                        <input type="text" name="milestone_title[]" placeholder="Titre de l'étape (ex: Réunion d'information)" style="border:1px solid #ddd; padding:10px; border-radius:8px; width:100%;">
                        <input type="date" name="milestone_date[]" style="border:1px solid #ddd; padding:10px; border-radius:8px; width:100%;">
                        <button type="button" disabled style="opacity:0.3; border:none; background:none;"><i class="fas fa-trash"></i></button>
                    </div>
                <?php endif; ?>
            </div>
            <p style="color: #7f8c8d; font-size: 0.9rem; margin-top: 10px;">Ajoutez des dates clés pour aider les participants à s'organiser.</p>
        </div>

        <div style="margin-top: 40px; display: flex; gap: 20px; justify-content: flex-end; align-items: center; padding-top: 20px; border-top: 1px solid #f0f0f0;">
            <a href="index.php?action=propositions" style="color: #666; text-decoration: none; font-weight: 500;">Annuler</a>
            <button type="submit" class="btn-primary" style="padding: 12px 30px; font-size: 1.05rem;">
                <i class="fas fa-check"></i> Publier la proposition
            </button>
        </div>
    </form>
</div>

<!-- Footer simplified -->
<footer style="text-align: center; padding: 40px; color: #888; font-size: 0.9rem; margin-top: 40px;">
    <p>© <?php echo date('Y'); ?> WeConnect. Tous droits réservés.</p>
</footer>

<script>
document.getElementById('add-milestone').addEventListener('click', function() {
    const container = document.getElementById('milestones-container');
    const newEntry = document.createElement('div');
    newEntry.className = 'milestone-entry';
    newEntry.style.cssText = 'display: grid; grid-template-columns: 2fr 1fr auto; gap: 15px; align-items: center; animation: slideInUp 0.3s ease forwards; margin-bottom: 10px;';
    
    // Check if it's mobile to adjust grid
    if (window.innerWidth < 768) {
        newEntry.style.gridTemplateColumns = '1fr';
    }

    newEntry.innerHTML = `
        <input type="text" name="milestone_title[]" placeholder="Titre de l'étape" style="border:1px solid #ddd; padding:10px; border-radius:8px; width:100%;">
        <input type="date" name="milestone_date[]" style="border:1px solid #ddd; padding:10px; border-radius:8px; width:100%;">
        <button type="button" onclick="this.parentElement.remove()" style="background:#fee2e2; color:#ef4444; border:none; width:36px; height:36px; border-radius:8px; cursor:pointer; display:flex; align-items:center; justify-content:center;"><i class="fas fa-trash"></i></button>
    `;
    container.appendChild(newEntry);
});
</script>

<!-- AI Chatbot -->
<script src="assets/js/chatbot.js"></script>

</body>
</html>