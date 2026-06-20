<?php include 'layouts/header.php'; ?>
<link rel="stylesheet" href="assets/css/quiz.css">

<div class="container">
    <div class="page-header">
        <h2><i class="fas fa-question-circle"></i> Quiz Disponibles</h2>
        <p>Testez vos connaissances avec nos quiz interactifs</p>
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

    <div class="quiz-grid">
        <?php if(!empty($this->quizzes)): ?>
            <?php foreach($this->quizzes as $quiz): ?>
                <div class="quiz-card">
                    <div class="quiz-card-header">
                        <h3><?php echo htmlspecialchars($quiz['title']); ?></h3>
                        <span class="quiz-badge">
                            <i class="fas fa-list"></i> <?php echo $quiz['questions_count']; ?> questions
                        </span>
                    </div>
                    <div class="quiz-card-body">
                        <p><?php echo htmlspecialchars($quiz['description']); ?></p>
                        <div class="quiz-meta">
                            <span><i class="fas fa-clock"></i> <?php echo $quiz['duration']; ?> min</span>
                            <?php if($quiz['attempts_count'] > 0): ?>
                                <span><i class="fas fa-users"></i> <?php echo $quiz['attempts_count']; ?> tentatives</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="quiz-card-footer">
                        <a href="index.php?action=quiz_demarrer&id=<?php echo $quiz['id']; ?>" class="btn btn-primary">
                            <i class="fas fa-play"></i> Commencer
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-question-circle"></i>
                <p>Aucun quiz disponible pour le moment.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>

