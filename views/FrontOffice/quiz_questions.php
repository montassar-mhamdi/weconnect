<?php include 'layouts/header.php'; ?>
<link rel="stylesheet" href="assets/css/quiz.css">
<script src="assets/js/quiz_timer.js"></script>
<script src="assets/js/quiz_validation.js"></script>

<div class="container">
    <div class="quiz-page">
        <div class="quiz-header-bar">
            <div class="quiz-title">
                <h2><?php echo htmlspecialchars($this->quiz_data['title']); ?></h2>
            </div>
            <div class="quiz-timer" id="quiz-timer">
                <i class="fas fa-clock"></i>
                <span id="timer-display"><?php echo $this->quiz_data['duration']; ?>:00</span>
            </div>
        </div>

        <form id="quiz-form" action="index.php?action=quiz_soumettre" method="post">
            <input type="hidden" name="quiz_id" value="<?php echo $this->quiz_data['id']; ?>">
            <input type="hidden" name="started_at" id="started_at" value="<?php echo date('Y-m-d H:i:s'); ?>">
            <input type="hidden" name="duration" value="<?php echo $this->quiz_data['duration']; ?>">

            <div class="quiz-questions">
                <?php $question_num = 1; ?>
                <?php foreach($this->questions as $question): ?>
                    <div class="question-card" data-question-id="<?php echo $question['id']; ?>">
                        <div class="question-header">
                            <span class="question-number">Question <?php echo $question_num; ?></span>
                            <span class="question-points"><?php echo $question['points']; ?> point(s)</span>
                        </div>
                        <div class="question-body">
                            <p class="question-text"><?php echo htmlspecialchars($question['question_text']); ?></p>
                            
                            <div class="reponses-list">
                                <?php foreach($question['reponses'] as $reponse): ?>
                                    <label class="reponse-option">
                                        <input type="radio" 
                                               name="reponses[<?php echo $question['id']; ?>]" 
                                               value="<?php echo $reponse['id']; ?>"
                                               required>
                                        <span class="reponse-text"><?php echo htmlspecialchars($reponse['reponse_text']); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php $question_num++; ?>
                <?php endforeach; ?>
            </div>

            <div class="quiz-footer">
                <button type="submit" class="btn btn-primary btn-large" id="submit-quiz">
                    <i class="fas fa-check-circle"></i> Soumettre le quiz
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Initialiser le timer
    var quizDuration = <?php echo $this->quiz_data['duration']; ?> * 60; // en secondes
    var timer = new QuizTimer(quizDuration, 'timer-display', function() {
        // Timer terminé, soumettre automatiquement
        document.getElementById('quiz-form').submit();
    });
    timer.start();

    // La validation est gérée par quiz_validation.js
</script>

<?php include 'layouts/footer.php'; ?>

