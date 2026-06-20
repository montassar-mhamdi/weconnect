<?php
// deleteprojet.php
$currentAdminPage = 'admin_projects';

// Inclure le controller AVANT d'utiliser la classe
require_once 'controllers/ProjectController.php';

include 'layouts/header.php';

// Vérifier si l'ID du projet est passé en paramètre
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "ID du projet non spécifié";
    header("Location: index.php?action=admin_projects");
    exit;
}

$id_projet = (int)$_GET['id'];

// Initialiser le controller
$projectController = new ProjectController();

// Récupérer les données du projet à supprimer
$projet = $projectController->getProjectById($id_projet);

if (!$projet) {
    $_SESSION['error'] = "Projet non trouvé";
    header("Location: index.php?action=admin_projects");
    exit;
}

// Traitement de la suppression
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirmer_suppression'])) {
    // Supprimer le projet via le controller
    $result = $projectController->deleteProject($id_projet);
    
    if ($result === true) {
        $_SESSION['success'] = "Projet '" . htmlspecialchars($projet['titre']) . "' supprimé avec succès";
        header("Location: index.php?action=admin_projects");
        exit;
    } else {
        $_SESSION['error'] = "Erreur lors de la suppression du projet. Le projet a peut-être des tâches associées.";
    }
}

// Si annulation, rediriger vers la liste
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['annuler_suppression'])) {
    header("Location: index.php?action=admin_projects");
    exit;
}
?>

<style>
:root {
    --pistachio: #93C572;
    --pistachio-light: #B8D8A6;
    --pistachio-dark: #7AA959;
    --pistachio-soft: #E8F4E0;
    --pistachio-transparent: rgba(147, 197, 114, 0.1);
    --pistachio-warning: #A5B86A;
    --pistachio-danger: #8FA860;
    --pistachio-complete: #7D9A5A;
    --dark: #1A1A1A;
    --gray-dark: #333333;
    --gray: #666666;
    --gray-light: #F8F9FA;
    --white: #FFFFFF;
    --shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
    --shadow-hover: 0 20px 60px rgba(147, 197, 114, 0.15);
    --danger: #dc3545;
    --danger-light: rgba(220, 53, 69, 0.1);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Inter', sans-serif;
}

body {
    background-color: var(--white);
    color: var(--dark);
    line-height: 1.6;
}

.delete-wrapper {
    min-height: 100vh;
    background: linear-gradient(135deg, var(--pistachio-soft) 0%, transparent 50%, var(--white) 100%);
    position: relative;
}

.main-content {
    max-width: 800px;
    margin: 0 auto;
    padding: 40px 20px;
}

.topbar {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid var(--pistachio-soft);
    padding: 25px 40px;
    margin-bottom: 40px;
    border-radius: 20px;
    box-shadow: var(--shadow);
}

.header-inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.title {
    font-size: 2.2rem;
    font-weight: 700;
    color: var(--dark);
    display: flex;
    align-items: center;
    gap: 15px;
}

.title i {
    color: var(--danger);
    font-size: 2rem;
}

.btn {
    padding: 12px 30px;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    border: none;
    font-size: 0.95rem;
}

.btn-secondary {
    background: transparent;
    border: 2px solid var(--pistachio);
    color: var(--pistachio);
}

.btn-secondary:hover {
    background: var(--pistachio);
    color: var(--white);
    transform: translateY(-2px);
}

.btn-danger {
    background: linear-gradient(135deg, var(--danger), #c82333);
    color: var(--white);
    border: none;
}

.btn-danger:hover {
    background: linear-gradient(135deg, #c82333, #bd2130);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(220, 53, 69, 0.3);
}

.confirmation-content {
    background: var(--white);
    padding: 50px 40px;
    border-radius: 20px;
    box-shadow: var(--shadow);
    border: 1px solid var(--pistachio-soft);
    text-align: center;
}

.warning-icon {
    font-size: 5rem;
    color: var(--danger);
    margin-bottom: 30px;
    animation: pulse 2s infinite;
}

.confirmation-message {
    margin-bottom: 40px;
}

.confirmation-message p {
    font-size: 1.1rem;
    margin-bottom: 15px;
    color: var(--gray-dark);
}

.confirmation-message strong {
    color: var(--danger);
    font-size: 1.2rem;
}

.project-info {
    background: var(--pistachio-transparent);
    border-radius: 15px;
    padding: 25px;
    margin-bottom: 40px;
    text-align: left;
    border-left: 4px solid var(--danger);
}

.project-info h3 {
    color: var(--danger);
    margin-bottom: 20px;
    font-size: 1.3rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

.project-info h3::before {
    content: '📋';
    font-size: 1.1rem;
}

.project-detail {
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--pistachio-soft);
}

.project-detail:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.project-detail strong {
    color: var(--pistachio-dark);
    display: inline-block;
    width: 120px;
}

.confirmation-buttons {
    display: flex;
    gap: 20px;
    justify-content: center;
    margin-top: 40px;
}

.alert {
    padding: 16px 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    font-weight: 500;
    display: flex;
    align-items: center;
    box-shadow: var(--shadow);
    border-left: 4px solid;
}

.alert-success {
    background-color: var(--pistachio-soft);
    color: var(--pistachio-dark);
    border-left-color: var(--pistachio);
}

.alert-error {
    background-color: rgba(220, 53, 69, 0.1);
    color: var(--danger);
    border-left-color: var(--danger);
}

.alert i {
    margin-right: 12px;
    font-size: 1.2rem;
}

.status-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: capitalize;
}

.status-en_cours, .status-disponible {
    background-color: var(--pistachio-soft);
    color: var(--pistachio-dark);
}

.status-terminé, .status-termine {
    background-color: #e8f5e8;
    color: #2ed573;
}

.status-suspendu {
    background-color: #fff3cd;
    color: #ffa502;
}

.status-annulé {
    background-color: #ffe6e6;
    color: #dc3545;
}

.status-complet {
    background-color: #e3f2fd;
    color: #2196f3;
}

@keyframes pulse {
    0%, 100% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.1);
    }
}

@media (max-width: 768px) {
    .confirmation-buttons {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
    
    .confirmation-content {
        padding: 30px 25px;
    }
    
    .title {
        font-size: 1.8rem;
    }
    
    .topbar {
        padding: 20px;
    }
    
    .project-info h3 {
        font-size: 1.1rem;
    }
}

@media (max-width: 480px) {
    .main-content {
        padding: 20px 15px;
    }
    
    .confirmation-content {
        padding: 25px 20px;
    }
    
    .title {
        font-size: 1.5rem;
    }
    
    .warning-icon {
        font-size: 4rem;
    }
    
    .confirmation-message p {
        font-size: 1rem;
    }
    
    .project-info {
        padding: 20px;
    }
}
</style>

<div class="delete-wrapper">
    <div class="main-content">
        <div class="topbar">
            <div class="header-inner">
                <div>
                    <h1 class="title">
                        <i class="fas fa-exclamation-triangle"></i>
                        Confirmation de suppression
                    </h1>
                    <p style="color: var(--gray); margin-top: 8px;">Action irréversible</p>
                </div>
                <a href="index.php?action=admin_projects" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Retour aux projets
                </a>
            </div>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="confirmation-content">
            <div class="warning-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>

            <div class="confirmation-message">
                <p>Êtes-vous sûr de vouloir supprimer définitivement ce projet ?</p>
                <p><strong>Cette action ne peut pas être annulée.</strong></p>
                <p style="color: var(--danger); font-size: 0.9rem; margin-top: 10px;">
                    <i class="fas fa-info-circle"></i> Toutes les tâches associées à ce projet seront également supprimées.
                </p>
            </div>

            <?php if ($projet): ?>
                <div class="project-info">
                    <h3>Détails du projet à supprimer :</h3>
                    <div class="project-detail">
                        <strong>ID :</strong> <?php echo htmlspecialchars($projet['id']); ?>
                    </div>
                    <div class="project-detail">
                        <strong>Nom :</strong> <?php echo htmlspecialchars($projet['titre']); ?>
                    </div>
                    <?php if (isset($projet['first_name']) || isset($projet['last_name'])): ?>
                        <div class="project-detail">
                            <strong>Association :</strong> 
                            <?php echo htmlspecialchars(($projet['first_name'] ?? '') . ' ' . ($projet['last_name'] ?? '')); ?>
                        </div>
                    <?php endif; ?>
                    <div class="project-detail">
                        <strong>Lieu :</strong> <?php echo htmlspecialchars($projet['localisation'] ?? $projet['lieu'] ?? 'Non spécifié'); ?>
                    </div>
                    <div class="project-detail">
                        <strong>Date de début :</strong> <?php echo htmlspecialchars($projet['date_debut'] ?? 'Non spécifiée'); ?>
                    </div>
                    <div class="project-detail">
                        <strong>Statut :</strong> 
                        <?php 
                        $statut = $projet['statut'] ?? $projet['disponibilite'] ?? '';
                        $statutClass = !empty($statut) ? 'status-' . $statut : 'status-en_cours';
                        $statutText = !empty($statut) ? ucfirst($statut) : 'En cours';
                        ?>
                        <span class="status-badge <?php echo $statutClass; ?>">
                            <?php echo $statutText; ?>
                        </span>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="confirmation-buttons">
                <button type="submit" name="annuler_suppression" class="btn btn-secondary">
                    <i class="fas fa-times"></i>
                    Annuler
                </button>
                <button type="submit" name="confirmer_suppression" class="btn btn-danger" id="deleteBtn">
                    <i class="fas fa-trash-alt"></i>
                    Oui, supprimer définitivement
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Empêcher la double soumission du formulaire
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const submitBtn = e.submitter;
            if (submitBtn && submitBtn.name === 'confirmer_suppression') {
                // Confirmation supplémentaire
                const confirmed = confirm('⚠️ ATTENTION !\n\nÊtes-vous ABSOLUMENT sûr de vouloir supprimer ce projet ?\n\nCette action est IRREVERSIBLE et supprimera toutes les données associées.');
                if (!confirmed) {
                    e.preventDefault();
                    return false;
                }
                
                // Désactiver le bouton pour éviter la double soumission
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Suppression en cours...';
            }
        });
    }
});
</script>

<?php include 'layouts/footer.php'; ?>