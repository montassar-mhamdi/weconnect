/**
 * Quiz Validation - Validation des formulaires de quiz (HTML4 compatible)
 */

// Validation avant soumission
function validateQuizForm() {
    var form = document.getElementById('quiz-form');
    if(!form) return true;
    
    var questions = form.querySelectorAll('.question-card');
    var allAnswered = true;
    var unansweredQuestions = [];
    
    questions.forEach(function(question, index) {
        var questionId = question.getAttribute('data-question-id');
        var checked = question.querySelector('input[type="radio"]:checked');
        
        if(!checked) {
            allAnswered = false;
            unansweredQuestions.push(index + 1);
        }
    });
    
    if(!allAnswered) {
        alert('Veuillez répondre à toutes les questions avant de soumettre.\n\nQuestions non répondues: ' + unansweredQuestions.join(', '));
        return false;
    }
    
    return confirm('Êtes-vous sûr de vouloir soumettre votre quiz ? Vous ne pourrez plus modifier vos réponses.');
}

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    var quizForm = document.getElementById('quiz-form');
    if(quizForm) {
        quizForm.addEventListener('submit', function(e) {
            if(!validateQuizForm()) {
                e.preventDefault();
                return false;
            }
        });
    }
    
    // Marquer les questions comme répondues
    var radioInputs = document.querySelectorAll('input[type="radio"]');
    radioInputs.forEach(function(input) {
        input.addEventListener('change', function() {
            var questionCard = this.closest('.question-card');
            if(questionCard) {
                questionCard.classList.add('answered');
            }
        });
    });
});

