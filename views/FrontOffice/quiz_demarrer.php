<?php include 'layouts/header.php'; ?>
<link rel="stylesheet" href="assets/css/quiz.css">

<div class="container">
    <div class="quiz-start-page">
        <div class="quiz-start-card">
            <div class="quiz-start-header">
                <h2><?php echo htmlspecialchars($this->quiz_data['title']); ?></h2>
            </div>
            <div class="quiz-start-body">
                <p class="quiz-description"><?php echo htmlspecialchars($this->quiz_data['description']); ?></p>
                
                <div class="quiz-info">
                    <div class="info-item">
                        <i class="fas fa-list"></i>
                        <span><strong>Questions:</strong> <?php echo $this->quiz_data['questions_count']; ?></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-clock"></i>
                        <span><strong>Durée:</strong> <?php echo $this->quiz_data['duration']; ?> minutes</span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-info-circle"></i>
                        <span>Lisez attentivement chaque question avant de répondre</span>
                    </div>
                </div>

                <div class="quiz-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p>Une fois le quiz commencé, vous devrez le terminer. Assurez-vous d'avoir suffisamment de temps.</p>
                </div>
            </div>
            <div class="quiz-start-footer">
                <a href="index.php?action=quiz_liste" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
                <a href="index.php?action=quiz_passer&id=<?php echo $this->quiz_data['id']; ?>" class="btn btn-primary">
                    <i class="fas fa-play"></i> Commencer le quiz
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>

