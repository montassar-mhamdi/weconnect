<?php
$currentAdminPage = 'gestion_questions';
include 'views/BackOffice/layouts/header.php';
?>

<header class="admin-topbar">
    <div>
        <p class="topbar-meta">Gestion des Questions</p>
        <h1><?php echo htmlspecialchars($this->quiz_data['title']); ?></h1>
    </div>
    <div class="topbar-actions">
        <a href="index.php?action=gestion_quiz" class="admin-btn secondary">
            <i class="fas fa-arrow-left"></i> Retour
        </a>
        <button class="admin-btn primary" onclick="showQuestionForm()">
            <i class="fas fa-plus"></i> Ajouter une question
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

<!-- Formulaire de création/modification de question -->
<div id="question-form-modal" class="modal" style="display:none;">
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h2 id="modal-title">Ajouter une question</h2>
            <button class="close-btn" onclick="closeQuestionModal()">&times;</button>
        </div>
        <form id="question-form" method="post" action="index.php?action=question_create">
            <input type="hidden" name="quiz_id" value="<?php echo $this->quiz_data['id']; ?>">
            <input type="hidden" name="question_id" id="question_id">
            
            <div class="form-group">
                <label for="question_text">Question *</label>
                <textarea name="question_text" id="question_text" rows="3" required></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="question_order">Ordre</label>
                    <input type="number" name="question_order" id="question_order" min="1" value="1">
                </div>
                <div class="form-group">
                    <label for="points">Points</label>
                    <input type="number" name="points" id="points" min="1" value="1">
                </div>
            </div>

            <div class="form-group">
                <label>Réponses *</label>
                <div id="reponses-container">
                    <div class="reponse-item">
                        <input type="text" name="reponses[]" placeholder="Réponse 1" required>
                        <label class="radio-label">
                            <input type="radio" name="correct_reponse" value="0" required>
                            Correcte
                        </label>
                        <button type="button" class="btn-remove" onclick="removeReponse(this)" style="display:none;">×</button>
                    </div>
                    <div class="reponse-item">
                        <input type="text" name="reponses[]" placeholder="Réponse 2" required>
                        <label class="radio-label">
                            <input type="radio" name="correct_reponse" value="1">
                            Correcte
                        </label>
                        <button type="button" class="btn-remove" onclick="removeReponse(this)">×</button>
                    </div>
                </div>
                <button type="button" class="admin-btn secondary" onclick="addReponse()">
                    <i class="fas fa-plus"></i> Ajouter une réponse
                </button>
            </div>

            <div class="form-actions">
                <button type="button" class="admin-btn secondary" onclick="closeQuestionModal()">Annuler</button>
                <button type="submit" class="admin-btn primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Liste des questions -->
<section class="admin-table-section">
    <?php if(!empty($this->questions)): ?>
        <?php foreach($this->questions as $question): ?>
            <div class="question-card-admin">
                <div class="question-header-admin">
                    <div>
                        <h3>Question <?php echo $question['question_order']; ?></h3>
                        <p><?php echo htmlspecialchars($question['question_text']); ?></p>
                        <span class="question-meta"><?php echo $question['points']; ?> point(s)</span>
                    </div>
                    <div class="question-actions">
                        <button onclick="editQuestion(<?php echo htmlspecialchars(json_encode($question)); ?>)" 
                                class="btn-icon" title="Modifier">
                            <i class="fas fa-edit"></i>
                        </button>
                        <a href="index.php?action=question_delete&id=<?php echo $question['id']; ?>" 
                           class="btn-icon danger" 
                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette question ?');" 
                           title="Supprimer">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
                <div class="reponses-list-admin">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <strong style="color: #666; font-size: 0.9rem;">
                            <i class="fas fa-list"></i> Réponses (<?php echo count($question['reponses']); ?>)
                        </strong>
                        <button type="button" class="btn-show-correct" onclick="toggleCorrectAnswers(<?php echo $question['id']; ?>)" 
                                style="background: var(--pistachio); color: white; border: none; padding: 5px 12px; border-radius: 4px; cursor: pointer; font-size: 0.85rem;">
                            <i class="fas fa-eye"></i> Voir réponses correctes
                        </button>
                    </div>
                    <?php foreach($question['reponses'] as $index => $reponse): ?>
                        <div class="reponse-item-admin <?php echo $reponse['is_correct'] == 1 ? 'correct' : ''; ?>" 
                             id="reponse-<?php echo $question['id']; ?>-<?php echo $index; ?>">
                            <div style="display: flex; align-items: center; gap: 10px; flex: 1;">
                                <?php if($reponse['is_correct'] == 1): ?>
                                    <i class="fas fa-check-circle" style="color: #28a745; font-size: 1.2rem;"></i>
                                <?php else: ?>
                                    <i class="fas fa-circle" style="color: #ccc;"></i>
                                <?php endif; ?>
                                <span><?php echo htmlspecialchars($reponse['reponse_text']); ?></span>
                            </div>
                            <?php if($reponse['is_correct'] == 1): ?>
                                <span class="badge-correct" style="background: #28a745; color: white; padding: 4px 10px; border-radius: 12px; font-size: 0.8rem; font-weight: bold;">
                                    <i class="fas fa-check"></i> BONNE RÉPONSE
                                </span>
                            <?php else: ?>
                                <span style="color: #999; font-size: 0.85rem;">Incorrecte</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-question-circle"></i>
            <p>Aucune question pour ce quiz. Ajoutez-en une pour commencer.</p>
        </div>
    <?php endif; ?>
</section>

<script>
var reponseCount = 2;

function showQuestionForm() {
    document.getElementById('modal-title').textContent = 'Ajouter une question';
    document.getElementById('question-form').action = 'index.php?action=question_create';
    document.getElementById('question-form').reset();
    document.getElementById('question_id').value = '';
    document.getElementById('reponses-container').innerHTML = '';
    reponseCount = 0;
    addReponse();
    addReponse();
    document.getElementById('question-form-modal').style.display = 'block';
}

function addReponse() {
    var container = document.getElementById('reponses-container');
    var div = document.createElement('div');
    div.className = 'reponse-item';
    div.innerHTML = `
        <input type="text" name="reponses[]" placeholder="Réponse ${reponseCount + 1}" required>
        <label class="radio-label">
            <input type="radio" name="correct_reponse" value="${reponseCount}">
            Correcte
        </label>
        <button type="button" class="btn-remove" onclick="removeReponse(this)">×</button>
    `;
    container.appendChild(div);
    reponseCount++;
}

function removeReponse(btn) {
    if(document.getElementById('reponses-container').children.length > 1) {
        btn.parentElement.remove();
    }
}

function editQuestion(question) {
    document.getElementById('modal-title').textContent = 'Modifier la question';
    document.getElementById('question-form').action = 'index.php?action=question_update';
    document.getElementById('question_id').value = question.id;
    document.getElementById('question_text').value = question.question_text;
    document.getElementById('question_order').value = question.question_order;
    document.getElementById('points').value = question.points;
    
    // Charger les réponses
    var container = document.getElementById('reponses-container');
    container.innerHTML = '';
    reponseCount = 0;
    
    question.reponses.forEach(function(reponse, index) {
        var div = document.createElement('div');
        div.className = 'reponse-item';
        div.innerHTML = `
            <input type="text" name="reponses[]" value="${reponse.reponse_text}" required>
            <label class="radio-label">
                <input type="radio" name="correct_reponse" value="${index}" ${reponse.is_correct == 1 ? 'checked' : ''}>
                Correcte
            </label>
            <button type="button" class="btn-remove" onclick="removeReponse(this)">×</button>
        `;
        container.appendChild(div);
        reponseCount++;
    });
    
    document.getElementById('question-form-modal').style.display = 'block';
}

function closeQuestionModal() {
    document.getElementById('question-form-modal').style.display = 'none';
}

// Toggle affichage des réponses correctes
function toggleCorrectAnswers(questionId) {
    const reponses = document.querySelectorAll(`[id^="reponse-${questionId}-"]`);
    const btn = event.target.closest('.btn-show-correct');
    
    reponses.forEach(reponse => {
        if(reponse.classList.contains('correct')) {
            if(reponse.style.display === 'none') {
                reponse.style.display = 'flex';
                btn.innerHTML = '<i class="fas fa-eye"></i> Voir réponses correctes';
            } else {
                reponse.style.display = 'none';
                btn.innerHTML = '<i class="fas fa-eye-slash"></i> Masquer réponses correctes';
            }
        }
    });
}
</script>

<style>
.btn-icon.success {
    background: #28a745;
    color: white;
}

.btn-icon.success:hover {
    background: #218838;
}

.btn-icon.warning {
    background: #ffc107;
    color: #000;
}

.btn-icon.warning:hover {
    background: #e0a800;
}

.reponse-item-admin {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 15px;
    background: #f8f9fa;
    border-radius: 6px;
    margin-bottom: 8px;
    border-left: 3px solid transparent;
}

.reponse-item-admin.correct {
    background: #d4edda;
    border-left-color: #28a745;
}

.badge-correct {
    background: #28a745;
    color: white;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: bold;
    white-space: nowrap;
}

.btn-show-correct {
    transition: all 0.3s ease;
}

.btn-show-correct:hover {
    transform: translateY(-2px);
    box-shadow: 0 3px 10px rgba(147, 197, 114, 0.3);
}
</style>

<?php include 'views/BackOffice/layouts/footer.php'; ?>

