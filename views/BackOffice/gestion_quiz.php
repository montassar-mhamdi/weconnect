<?php
$currentAdminPage = 'gestion_quiz';
include 'views/BackOffice/layouts/header.php';
?>

<header class="admin-topbar">
    <div>
        <p class="topbar-meta">Gestion des Quiz</p>
        <h1>Quiz</h1>
    </div>
    <div class="topbar-actions">
        <label class="search-field">
            <i class="fas fa-search"></i>
            <input type="search" placeholder="Rechercher un quiz" id="search-quiz">
        </label>
        <a href="index.php?action=quiz_create_complete_page" class="admin-btn primary" style="text-decoration: none;">
            <i class="fas fa-plus"></i> Créer un quiz complet
        </a>
        <button class="admin-btn secondary" onclick="showCreateForm()">
            <i class="fas fa-plus-circle"></i> Créer (simple)
        </button>
    </div>
</header>

<?php if(isset($_SESSION['success'])): ?>
    <div class="admin-panel" id="flash-success">
        <span class="stat-trend positive">
            <i class="fas fa-check-circle"></i>
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </span>
    </div>
<?php endif; ?>

<?php if(isset($_SESSION['error'])): ?>
    <div class="admin-panel" id="flash-error">
        <span class="stat-trend negative">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </span>
    </div>
<?php endif; ?>

<!-- Formulaire de création/modification -->
<div id="quiz-form-modal" class="modal" style="display:none;">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modal-title">Créer un quiz</h2>
            <button class="close-btn" onclick="closeModal()">&times;</button>
        </div>
        <form id="quiz-form" method="post" action="index.php?action=quiz_create">
            <input type="hidden" name="quiz_id" id="quiz_id">
            
            <div class="form-group">
                <label for="title">Titre du quiz *</label>
                <input type="text" name="title" id="title" required>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea name="description" id="description" rows="4"></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="duration">Durée (minutes) *</label>
                    <input type="number" name="duration" id="duration" min="1" required>
                </div>
                <div class="form-group">
                    <label for="status">Statut *</label>
                    <select name="status" id="status" required>
                        <option value="active">Actif</option>
                        <option value="inactive">Inactif</option>
                    </select>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="admin-btn secondary" onclick="closeModal()">Annuler</button>
                <button type="submit" class="admin-btn primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Liste des quiz -->
<section class="admin-table-section">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Titre</th>
                <th>Description</th>
                <th>Questions</th>
                <th>Durée</th>
                <th>Tentatives</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="quiz-table-body">
            <?php if(!empty($this->quizzes)): ?>
                <?php foreach($this->quizzes as $quiz): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($quiz['title']); ?></strong></td>
                        <td><?php echo htmlspecialchars(substr($quiz['description'], 0, 50)); ?>...</td>
                        <td><?php echo $quiz['questions_count']; ?></td>
                        <td><?php echo $quiz['duration']; ?> min</td>
                        <td><?php echo $quiz['attempts_count']; ?></td>
                        <td>
                            <span class="badge <?php echo $quiz['status'] == 'active' ? 'badge-success' : 'badge-secondary'; ?>">
                                <?php echo ucfirst($quiz['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <?php if($quiz['status'] == 'inactive'): ?>
                                    <a href="index.php?action=quiz_publish&id=<?php echo $quiz['id']; ?>" 
                                       class="btn-icon success" 
                                       title="Publier le quiz"
                                       onclick="return confirm('Publier ce quiz ? Il sera visible pour les utilisateurs.');">
                                        <i class="fas fa-check-circle"></i>
                                    </a>
                                <?php else: ?>
                                    <a href="index.php?action=quiz_unpublish&id=<?php echo $quiz['id']; ?>" 
                                       class="btn-icon warning" 
                                       title="Dépublier le quiz"
                                       onclick="return confirm('Dépublier ce quiz ? Il ne sera plus visible pour les utilisateurs.');">
                                        <i class="fas fa-eye-slash"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="index.php?action=gestion_questions&quiz_id=<?php echo $quiz['id']; ?>" 
                                   class="btn-icon" title="Gérer les questions">
                                    <i class="fas fa-question-circle"></i>
                                </a>
                                <a href="index.php?action=quiz_statistiques&id=<?php echo $quiz['id']; ?>" 
                                   class="btn-icon" title="Statistiques">
                                    <i class="fas fa-chart-bar"></i>
                                </a>
                                <button onclick="editQuiz(<?php echo htmlspecialchars(json_encode($quiz)); ?>)" 
                                        class="btn-icon" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="index.php?action=quiz_delete&id=<?php echo $quiz['id']; ?>" 
                                   class="btn-icon danger" 
                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce quiz ?');" 
                                   title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center">Aucun quiz trouvé</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<script>
function showCreateForm() {
    document.getElementById('modal-title').textContent = 'Créer un quiz';
    document.getElementById('quiz-form').action = 'index.php?action=quiz_create';
    document.getElementById('quiz-form').reset();
    document.getElementById('quiz_id').value = '';
    document.getElementById('quiz-form-modal').style.display = 'block';
}

function editQuiz(quiz) {
    document.getElementById('modal-title').textContent = 'Modifier le quiz';
    document.getElementById('quiz-form').action = 'index.php?action=quiz_update';
    document.getElementById('quiz_id').value = quiz.id;
    document.getElementById('title').value = quiz.title;
    document.getElementById('description').value = quiz.description;
    document.getElementById('duration').value = quiz.duration;
    document.getElementById('status').value = quiz.status;
    document.getElementById('quiz-form-modal').style.display = 'block';
}

function closeModal() {
    document.getElementById('quiz-form-modal').style.display = 'none';
}

// Recherche
document.getElementById('search-quiz').addEventListener('input', function(e) {
    var searchTerm = e.target.value.toLowerCase();
    var rows = document.querySelectorAll('#quiz-table-body tr');
    rows.forEach(function(row) {
        var text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});
</script>

<style>
.btn-icon.success {
    background: #28a745;
    color: white;
    border: none;
    padding: 8px 12px;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.btn-icon.success:hover {
    background: #218838;
    transform: translateY(-2px);
    box-shadow: 0 3px 10px rgba(40, 167, 69, 0.3);
}

.btn-icon.warning {
    background: #ffc107;
    color: #000;
    border: none;
    padding: 8px 12px;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    font-weight: 500;
}

.btn-icon.warning:hover {
    background: #e0a800;
    transform: translateY(-2px);
    box-shadow: 0 3px 10px rgba(255, 193, 7, 0.3);
}

.action-buttons {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}
</style>

<?php include 'views/BackOffice/layouts/footer.php'; ?>

