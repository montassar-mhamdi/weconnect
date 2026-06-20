<?php
$currentAdminPage = 'gestion_quiz';
include 'views/BackOffice/layouts/header.php';
?>

<link rel="stylesheet" href="assets/css/quiz.css">
<style>
.quiz-builder {
    max-width: 1200px;
    margin: 0 auto;
}

.quiz-builder-header {
    background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
    color: white;
    padding: 30px;
    border-radius: 12px 12px 0 0;
    margin-bottom: 0;
}

.quiz-builder-body {
    background: white;
    padding: 30px;
    border-radius: 0 0 12px 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.quiz-info-section {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
}

.questions-container {
    margin-top: 30px;
}

.question-block {
    background: white;
    border: 2px solid #e9ecef;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 25px;
    position: relative;
    transition: all 0.3s ease;
}

.question-block:hover {
    border-color: var(--pistachio);
    box-shadow: 0 3px 15px rgba(147, 197, 114, 0.2);
}

.question-block-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #e9ecef;
}

.question-number {
    font-size: 1.2rem;
    font-weight: bold;
    color: var(--pistachio);
}

.btn-remove-question {
    background: #dc3545;
    color: white;
    border: none;
    padding: 8px 15px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.9rem;
}

.btn-remove-question:hover {
    background: #c82333;
}

.question-inputs {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr;
    gap: 15px;
    margin-bottom: 20px;
}

.question-text-input {
    grid-column: 1 / -1;
}

.question-text-input textarea {
    width: 100%;
    padding: 12px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    resize: vertical;
    min-height: 80px;
}

.question-text-input textarea:focus {
    outline: none;
    border-color: var(--pistachio);
}

.reponses-section {
    margin-top: 20px;
}

.reponses-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.reponse-item-builder {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    margin-bottom: 10px;
    border: 2px solid transparent;
    transition: all 0.3s ease;
}

.reponse-item-builder:hover {
    background: #e9ecef;
    border-color: var(--pistachio-soft);
}

.reponse-item-builder.correct {
    background: #d4edda;
    border-color: #28a745;
}

.reponse-input {
    flex: 1;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 0.95rem;
}

.reponse-input:focus {
    outline: none;
    border-color: var(--pistachio);
}

.correct-checkbox {
    width: 24px;
    height: 24px;
    cursor: pointer;
    accent-color: var(--pistachio);
}

.btn-remove-reponse {
    background: #dc3545;
    color: white;
    border: none;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 1.2rem;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-remove-reponse:hover {
    background: #c82333;
}

.btn-add-reponse {
    background: var(--pistachio);
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.95rem;
    margin-top: 10px;
}

.btn-add-reponse:hover {
    background: var(--pistachio-dark);
}

.btn-add-question {
    background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
    color: white;
    border: none;
    padding: 15px 30px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1rem;
    font-weight: bold;
    width: 100%;
    margin-top: 20px;
}

.btn-add-question:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(147, 197, 114, 0.3);
}

.quiz-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    padding-top: 30px;
    border-top: 2px solid #e9ecef;
}

.btn-save-quiz {
    flex: 1;
    background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
    color: white;
    border: none;
    padding: 15px 30px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1.1rem;
    font-weight: bold;
}

.btn-save-quiz:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(147, 197, 114, 0.4);
}

.empty-questions {
    text-align: center;
    padding: 60px 20px;
    color: #999;
    background: #f8f9fa;
    border-radius: 8px;
    border: 2px dashed #ddd;
}

.empty-questions i {
    font-size: 4rem;
    margin-bottom: 20px;
    color: #ddd;
}
</style>

<div class="quiz-builder">
    <div class="quiz-builder-header">
        <h1><i class="fas fa-plus-circle"></i> Créer un Quiz Complet</h1>
        <p>Créez votre quiz avec toutes les questions en une seule fois</p>
    </div>

    <div class="quiz-builder-body">
        <form id="quiz-complete-form" method="post" action="index.php?action=quiz_create_complete">
            <!-- Informations du quiz -->
            <div class="quiz-info-section">
                <h3><i class="fas fa-info-circle"></i> Informations du Quiz</h3>
                <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 15px; margin-top: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 500;">Titre du Quiz *</label>
                        <input type="text" name="quiz_title" id="quiz_title" required 
                               style="width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 6px;"
                               placeholder="Ex: Quiz sur l'environnement">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 500;">Durée (min) *</label>
                        <input type="number" name="quiz_duration" id="quiz_duration" required min="1" value="30"
                               style="width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 6px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 500;">Statut *</label>
                        <select name="quiz_status" id="quiz_status" required
                                style="width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 6px;">
                            <option value="active">Actif</option>
                            <option value="inactive">Inactif</option>
                        </select>
                    </div>
                </div>
                <div style="margin-top: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500;">Description</label>
                    <textarea name="quiz_description" id="quiz_description" rows="3"
                              style="width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 6px;"
                              placeholder="Description du quiz..."></textarea>
                </div>
            </div>

            <!-- Questions -->
            <div class="questions-container">
                <div class="reponses-header">
                    <h3><i class="fas fa-question-circle"></i> Questions</h3>
                </div>
                <div id="questions-list">
                    <!-- Les questions seront ajoutées ici dynamiquement -->
                </div>
                <button type="button" class="btn-add-question" onclick="addQuestion()">
                    <i class="fas fa-plus"></i> Ajouter une Question
                </button>
            </div>

            <!-- Actions -->
            <div class="quiz-actions">
                <a href="index.php?action=gestion_quiz" class="admin-btn secondary" style="text-decoration: none; text-align: center;">
                    <i class="fas fa-times"></i> Annuler
                </a>
                <button type="submit" class="btn-save-quiz">
                    <i class="fas fa-save"></i> Enregistrer le Quiz Complet
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let questionCount = 0;

// Ajouter une nouvelle question
function addQuestion() {
    questionCount++;
    const questionsList = document.getElementById('questions-list');
    
    const questionBlock = document.createElement('div');
    questionBlock.className = 'question-block';
    questionBlock.id = `question-${questionCount}`;
    questionBlock.innerHTML = `
        <div class="question-block-header">
            <span class="question-number">Question ${questionCount}</span>
            <button type="button" class="btn-remove-question" onclick="removeQuestion(${questionCount})">
                <i class="fas fa-trash"></i> Supprimer
            </button>
        </div>
        
        <div class="question-inputs">
            <div class="question-text-input">
                <textarea name="questions[${questionCount}][text]" required 
                          placeholder="Entrez votre question ici..."></textarea>
            </div>
            <div>
                <label style="display: block; margin-bottom: 5px; font-weight: 500;">Points</label>
                <input type="number" name="questions[${questionCount}][points]" value="1" min="1" required
                       style="width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 6px;">
            </div>
            <div>
                <label style="display: block; margin-bottom: 5px; font-weight: 500;">Ordre</label>
                <input type="number" name="questions[${questionCount}][order]" value="${questionCount}" min="1" required
                       style="width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 6px;">
            </div>
        </div>
        
        <div class="reponses-section">
            <div class="reponses-header">
                <label style="font-weight: 500;"><i class="fas fa-list"></i> Réponses (choix multiples)</label>
                <button type="button" class="btn-add-reponse" onclick="addReponse(${questionCount})">
                    <i class="fas fa-plus"></i> Ajouter
                </button>
            </div>
            <div id="reponses-${questionCount}" class="reponses-list">
                <!-- Les réponses seront ajoutées ici -->
            </div>
        </div>
    `;
    
    questionsList.appendChild(questionBlock);
    
    // Ajouter 2 réponses par défaut
    addReponse(questionCount);
    addReponse(questionCount);
}

// Ajouter une réponse
function addReponse(questionId) {
    const reponsesList = document.getElementById(`reponses-${questionId}`);
    const reponseCount = reponsesList.children.length;
    
    const reponseItem = document.createElement('div');
    reponseItem.className = 'reponse-item-builder';
    reponseItem.innerHTML = `
        <input type="text" name="questions[${questionId}][reponses][${reponseCount}][text]" 
               class="reponse-input" required placeholder="Entrez une réponse...">
        <label style="display: flex; align-items: center; gap: 5px; cursor: pointer;">
            <input type="radio" name="questions[${questionId}][correct]" value="${reponseCount}" 
                   class="correct-checkbox" onchange="updateCorrectReponse(this)">
            <span style="font-size: 0.9rem; color: #666;">Bonne réponse</span>
        </label>
        <button type="button" class="btn-remove-reponse" onclick="removeReponse(this)">
            ×
        </button>
    `;
    
    reponsesList.appendChild(reponseItem);
}

// Supprimer une réponse
function removeReponse(btn) {
    const reponsesList = btn.closest('.reponses-list');
    if(reponsesList.children.length > 1) {
        btn.closest('.reponse-item-builder').remove();
        // Réindexer les réponses
        reindexReponses(reponsesList);
    } else {
        alert('Une question doit avoir au moins une réponse!');
    }
}

// Supprimer une question
function removeQuestion(qId) {
    if(confirm('Êtes-vous sûr de vouloir supprimer cette question ?')) {
        document.getElementById(`question-${qId}`).remove();
        // Réindexer les questions
        reindexQuestions();
    }
}

// Mettre à jour l'apparence de la réponse correcte
function updateCorrectReponse(radio) {
    const reponseItem = radio.closest('.reponse-item-builder');
    const allReponses = reponseItem.parentElement.querySelectorAll('.reponse-item-builder');
    
    // Retirer la classe correct de toutes les réponses
    allReponses.forEach(item => item.classList.remove('correct'));
    
    // Ajouter la classe correct à la réponse sélectionnée
    if(radio.checked) {
        reponseItem.classList.add('correct');
    }
}

// Réindexer les réponses après suppression
function reindexReponses(reponsesList) {
    const reponses = reponsesList.querySelectorAll('.reponse-item-builder');
    reponses.forEach((reponse, index) => {
        const input = reponse.querySelector('.reponse-input');
        const radio = reponse.querySelector('.correct-checkbox');
        if(input) {
            const name = input.name;
            const newName = name.replace(/\[reponses\]\[\d+\]/, `[reponses][${index}]`);
            input.name = newName;
        }
        if(radio) {
            radio.value = index;
        }
    });
}

// Réindexer les questions après suppression
function reindexQuestions() {
    const questions = document.querySelectorAll('.question-block');
    questions.forEach((question, index) => {
        const questionNum = index + 1;
        const questionNumber = question.querySelector('.question-number');
        if(questionNumber) {
            questionNumber.textContent = `Question ${questionNum}`;
        }
        
        // Mettre à jour l'ordre
        const orderInput = question.querySelector('input[name*="[order]"]');
        if(orderInput) {
            orderInput.value = questionNum;
        }
    });
}

// Validation du formulaire
document.getElementById('quiz-complete-form').addEventListener('submit', function(e) {
    const questions = document.querySelectorAll('.question-block');
    
    if(questions.length === 0) {
        e.preventDefault();
        alert('Veuillez ajouter au moins une question!');
        return false;
    }
    
    // Vérifier que chaque question a au moins une réponse correcte
    let hasError = false;
    questions.forEach((question, index) => {
        const correctRadio = question.querySelector('input[type="radio"]:checked');
        if(!correctRadio) {
            hasError = true;
            alert(`La question ${index + 1} doit avoir une réponse correcte!`);
        }
    });
    
    if(hasError) {
        e.preventDefault();
        return false;
    }
    
    return confirm('Êtes-vous sûr de vouloir créer ce quiz avec ' + questions.length + ' question(s) ?');
});

// Ajouter une première question au chargement
document.addEventListener('DOMContentLoaded', function() {
    addQuestion();
});
</script>

<?php include 'views/BackOffice/layouts/footer.php'; ?>

