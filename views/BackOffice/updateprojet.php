<?php
// updateprojet.php
$currentAdminPage = 'admin_projects';
include 'layouts/header.php';

// Initialiser le controller
$projectController = new ProjectController();

// Variables pour les messages
$message = "";
$message_type = "";

// Vérifier si l'ID du projet est passé en paramètre
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php?action=admin_projects");
    exit;
}

$id_projet = $_GET['id'];

// Récupérer les données nécessaires
$associations = $projectController->getAssociations();
$users = $projectController->getUsers();
$projet = $projectController->getProjectById($id_projet);

if (!$projet) {
    $_SESSION['error'] = "Projet non trouvé!";
    header("Location: index.php?action=admin_projects");
    exit;
}

// Traitement du formulaire de modification
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['modifier_projet'])) {
    $titre = $_POST['titre'];
    $association = $_POST['association'] ?? null;
    $localisation = $_POST['localisation'];
    $date_debut = $_POST['date_debut'];
    $date_fin = $_POST['date_fin'] ?: NULL;
    $statut = $_POST['statut'];
    $description = $_POST['description'];
    $categorie = $_POST['categorie'];
    $created_by = $_POST['created_by'];

    // Validation que l'association est sélectionnée
    if (empty($association)) {
        $_SESSION['error'] = "Erreur: Vous devez sélectionner une association";
    } else {
        // Modifier le projet via le Controller
        $result = $projectController->updateProject(
            $id_projet, $titre, $association, $localisation, $date_debut, $date_fin, 
            $statut, $description, $categorie, $created_by
        );
        
        if ($result === true) {
            $_SESSION['success'] = "Projet modifié avec succès!";
            header("Location: index.php?action=admin_projects");
            exit;
        } else {
            $_SESSION['error'] = "Erreur lors de la modification du projet: " . $result;
        }
    }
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

.update-wrapper {
    min-height: 100vh;
    background: linear-gradient(135deg, var(--pistachio-soft) 0%, transparent 50%, var(--white) 100%);
    position: relative;
}

.main-content {
    max-width: 1200px;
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
    color: var(--pistachio);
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

.btn-primary {
    background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
    color: var(--white);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-hover);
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

.form-container {
    background: var(--white);
    padding: 40px;
    border-radius: 20px;
    box-shadow: var(--shadow);
    border: 1px solid var(--pistachio-soft);
}

.form-group {
    margin-bottom: 25px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: var(--pistachio-dark);
    font-size: 0.95rem;
}

.required-field::after {
    content: ' *';
    color: #dc3545;
}

.form-control {
    width: 100%;
    padding: 14px 16px;
    border: 2px solid var(--pistachio-soft);
    border-radius: 12px;
    font-family: 'Inter', sans-serif;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    background: var(--white);
}

.form-control:focus {
    outline: none;
    border-color: var(--pistachio);
    box-shadow: 0 0 0 3px var(--pistachio-transparent);
}

textarea.form-control {
    min-height: 120px;
    resize: vertical;
    line-height: 1.5;
}

.form-actions {
    display: flex;
    gap: 15px;
    justify-content: flex-end;
    margin-top: 40px;
    padding-top: 30px;
    border-top: 2px solid var(--pistachio-soft);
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
    color: #dc3545;
    border-left-color: #dc3545;
}

.alert i {
    margin-right: 12px;
    font-size: 1.2rem;
}

.back-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--pistachio);
    text-decoration: none;
    font-weight: 500;
    padding: 10px 15px;
    border-radius: 8px;
    background: var(--white);
    box-shadow: 0 2px 10px rgba(122, 169, 89, 0.1);
    transition: all 0.3s ease;
}

.back-link:hover {
    background: var(--pistachio-soft);
    transform: translateX(-5px);
}

.error-field {
    border-color: #dc3545 !important;
}

.error-message {
    color: #dc3545;
    font-size: 0.875rem;
    margin-top: 0.25rem;
    display: block;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
    
    .form-container {
        padding: 25px;
    }
    
    .title {
        font-size: 1.8rem;
    }
    
    .topbar {
        padding: 20px;
    }
}

@media (max-width: 480px) {
    .main-content {
        padding: 20px 15px;
    }
    
    .form-container {
        padding: 20px;
    }
    
    .title {
        font-size: 1.5rem;
    }
    
    .form-actions {
        padding-top: 20px;
    }
}
</style>

<div class="update-wrapper">
    <div class="main-content">
        <div class="topbar">
            <div class="header-inner">
                <div>
                    <h1 class="title">
                        <i class="fas fa-edit"></i>
                        Modifier le Projet
                    </h1>
                    <p style="color: var(--gray); margin-top: 8px;">Mettez à jour les informations du projet</p>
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

        <div class="form-container">
            <?php if ($projet): ?>
                <form method="POST" action="" id="updateForm" novalidate>
                    <input type="hidden" name="id" value="<?php echo $id_projet; ?>">
                    
                    <div class="form-group">
                        <label for="titre" class="required-field">Titre</label>
                        <input type="text" id="titre" name="titre" class="form-control" 
                               value="<?php echo htmlspecialchars($projet['titre'] ?? ''); ?>" required>
                        <span class="error-message" id="titre-error"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="association" class="required-field">Association</label>
                        <select id="association" name="association" class="form-control" required>
                            <option value="">Sélectionner une association</option>
                            <?php foreach($associations as $association): ?>
                                <option value="<?php echo $association['id']; ?>" 
                                    <?php echo (($projet['createur_id'] ?? $projet['association'] ?? '') == $association['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($association['first_name'] . ' ' . $association['last_name'] . ' (' . $association['email'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="error-message" id="association-error"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="localisation" class="required-field">Lieu du projet</label>
                        <input type="text" id="localisation" name="localisation" class="form-control" 
                               value="<?php echo htmlspecialchars($projet['localisation'] ?? $projet['lieu'] ?? ''); ?>" required
                               placeholder="Ex: Centre communautaire de Tunis, Avenue Habib Bourguiba">
                        <span class="error-message" id="localisation-error"></span>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="date_debut" class="required-field">Date de début</label>
                            <input type="date" id="date_debut" name="date_debut" class="form-control" 
                                   value="<?php echo htmlspecialchars($projet['date_debut'] ?? ''); ?>" required>
                            <span class="error-message" id="date_debut-error"></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="date_fin">Date de fin</label>
                            <input type="date" id="date_fin" name="date_fin" class="form-control" 
                                   value="<?php echo htmlspecialchars($projet['date_fin'] ?? ''); ?>">
                            <span class="error-message" id="date_fin-error"></span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="statut" class="required-field">Statut</label>
                        <select id="statut" name="statut" class="form-control" required>
                            <option value="">Sélectionner</option>
                            <option value="en_cours" <?php echo (($projet['statut'] ?? $projet['disponibilite'] ?? '') == 'en_cours') ? 'selected' : ''; ?>>En cours</option>
                            <option value="terminé" <?php echo (($projet['statut'] ?? $projet['disponibilite'] ?? '') == 'terminé') ? 'selected' : ''; ?>>Terminé</option>
                            <option value="suspendu" <?php echo (($projet['statut'] ?? $projet['disponibilite'] ?? '') == 'suspendu') ? 'selected' : ''; ?>>Suspendu</option>
                            <option value="annulé" <?php echo (($projet['statut'] ?? $projet['disponibilite'] ?? '') == 'annulé') ? 'selected' : ''; ?>>Annulé</option>
                        </select>
                        <span class="error-message" id="statut-error"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="categorie" class="required-field">Catégorie</label>
                        <select id="categorie" name="categorie" class="form-control" required>
                            <option value="">Sélectionner</option>
                            <option value="environnement" <?php echo (($projet['categorie'] ?? '') == 'environnement') ? 'selected' : ''; ?>>Environnement</option>
                            <option value="santé" <?php echo (($projet['categorie'] ?? '') == 'santé') ? 'selected' : ''; ?>>Santé</option>
                            <option value="éducation" <?php echo (($projet['categorie'] ?? '') == 'éducation') ? 'selected' : ''; ?>>Éducation</option>
                            <option value="social" <?php echo (($projet['categorie'] ?? '') == 'social') ? 'selected' : ''; ?>>Social</option>
                            <option value="culture" <?php echo (($projet['categorie'] ?? '') == 'culture') ? 'selected' : ''; ?>>Culture</option>
                            <option value="solidarité" <?php echo (($projet['categorie'] ?? '') == 'solidarité') ? 'selected' : ''; ?>>Solidarité</option>
                            <option value="aide" <?php echo (($projet['categorie'] ?? '') == 'aide') ? 'selected' : ''; ?>>Aide</option>
                            <option value="autre" <?php echo (($projet['categorie'] ?? '') == 'autre') ? 'selected' : ''; ?>>Autre</option>
                        </select>
                        <span class="error-message" id="categorie-error"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="description" class="required-field">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="6" required><?php echo htmlspecialchars($projet['description'] ?? ''); ?></textarea>
                        <span class="error-message" id="description-error"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="created_by" class="required-field">Créé par (admin)</label>
                        <select id="created_by" name="created_by" class="form-control" required>
                            <option value="">Sélectionner un administrateur</option>
                            <?php foreach($users as $user): ?>
                                <?php if ($user['user_type'] === 'admin' || $user['id'] == 1): ?>
                                    <option value="<?php echo $user['id']; ?>"
                                        <?php echo (($projet['created_by'] ?? '') == $user['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name'] . ' (' . $user['email'] . ')'); ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <span class="error-message" id="created_by-error"></span>
                    </div>

                    <div class="form-actions">
                        <a href="index.php?action=admin_projects" class="btn btn-secondary">
                            <i class="fas fa-times"></i>
                            Annuler
                        </a>
                        <button type="submit" name="modifier_projet" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Modifier le projet
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    Projet non trouvé. Veuillez vérifier l'identifiant du projet.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Fonction pour valider un champ
    function validateField(field, errorId) {
        const value = field.value.trim();
        const errorElement = document.getElementById(errorId);
        
        if (!value) {
            field.classList.add('error-field');
            errorElement.textContent = 'Ce champ est obligatoire';
            return false;
        } else {
            field.classList.remove('error-field');
            errorElement.textContent = '';
            return true;
        }
    }

    // Validation en temps réel
    const requiredFields = [
        'titre', 'association', 'localisation', 'date_debut', 
        'statut', 'description', 'categorie', 'created_by'
    ];
    
    requiredFields.forEach(fieldName => {
        const field = document.getElementById(fieldName);
        if (field) {
            field.addEventListener('blur', function() {
                validateField(this, `${fieldName}-error`);
            });
        }
    });

    // Validation des dates
    const dateDebut = document.getElementById('date_debut');
    const dateFin = document.getElementById('date_fin');
    
    if (dateDebut && dateFin) {
        dateDebut.addEventListener('change', function() {
            validateField(this, 'date_debut-error');
            if (dateFin.value && this.value > dateFin.value) {
                dateFin.value = this.value;
            }
        });
        
        dateFin.addEventListener('change', function() {
            if (dateDebut.value && this.value < dateDebut.value) {
                document.getElementById('date_fin-error').textContent = 'La date de fin ne peut pas être avant la date de début';
                this.classList.add('error-field');
            } else {
                this.classList.remove('error-field');
                document.getElementById('date_fin-error').textContent = '';
            }
        });
    }

    // Validation du formulaire
    const form = document.getElementById('updateForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            
            requiredFields.forEach(fieldName => {
                const field = document.getElementById(fieldName);
                if (field && !validateField(field, `${fieldName}-error`)) {
                    isValid = false;
                }
            });
            
            const dateDebut = document.getElementById('date_debut');
            const dateFin = document.getElementById('date_fin');
            
            if (dateDebut.value && dateFin.value && dateDebut.value > dateFin.value) {
                isValid = false;
                document.getElementById('date_fin-error').textContent = 'La date de fin ne peut pas être avant la date de début';
                dateFin.classList.add('error-field');
            }
            
            if (!isValid) {
                e.preventDefault();
                const firstError = document.querySelector('.error-field');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstError.focus();
                }
                return false;
            }
        });
    }
});
</script>

<?php include 'layouts/footer.php'; ?>