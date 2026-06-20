<?php include 'layouts/header.php'; ?>
<link rel="stylesheet" href="assets/css/quiz.css">

<div class="container">
    <div class="quiz-result-page">
        <div class="quiz-result-card">
            <div class="result-header">
                <div class="result-icon <?php echo $this->result_data['percentage'] >= 70 ? 'success' : ($this->result_data['percentage'] >= 50 ? 'warning' : 'error'); ?>">
                    <?php if($this->result_data['percentage'] >= 70): ?>
                        <i class="fas fa-trophy"></i>
                    <?php elseif($this->result_data['percentage'] >= 50): ?>
                        <i class="fas fa-check-circle"></i>
                    <?php else: ?>
                        <i class="fas fa-times-circle"></i>
                    <?php endif; ?>
                </div>
                <h2>Résultat du Quiz</h2>
                <h3><?php echo htmlspecialchars($this->result_data['quiz_title']); ?></h3>
            </div>

            <div class="result-stats">
                <div class="stat-item">
                    <div class="stat-value"><?php echo round($this->result_data['percentage'], 1); ?>%</div>
                    <div class="stat-label">Score</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?php echo $this->result_data['score']; ?> / <?php echo $this->result_data['total_points']; ?></div>
                    <div class="stat-label">Points</div>
                </div>
            </div>

            <div class="result-message">
                <?php if($this->result_data['percentage'] >= 70): ?>
                    <p class="success-message">Excellent travail ! Vous avez bien maîtrisé ce sujet.</p>
                <?php elseif($this->result_data['percentage'] >= 50): ?>
                    <p class="warning-message">Bon effort ! Continuez à vous améliorer.</p>
                <?php else: ?>
                    <p class="error-message">Ne vous découragez pas ! Réessayez pour améliorer votre score.</p>
                <?php endif; ?>
            </div>

            <div class="result-details">
                <h4><i class="fas fa-list"></i> Détails des réponses</h4>
                <?php $q_num = 1; ?>
                <?php foreach($this->result_data['details'] as $detail): ?>
                    <div class="detail-question">
                        <div class="detail-question-header">
                            <span class="question-num">Question <?php echo $q_num; ?></span>
                            <?php if($detail['is_correct']): ?>
                                <span class="badge-correct"><i class="fas fa-check"></i> Correct</span>
                            <?php else: ?>
                                <span class="badge-incorrect"><i class="fas fa-times"></i> Incorrect</span>
                            <?php endif; ?>
                        </div>
                        <p class="detail-question-text"><?php echo htmlspecialchars($detail['question']['question_text']); ?></p>
                        
                        <div class="detail-reponses">
                            <?php foreach($detail['reponses'] as $reponse): ?>
                                <div class="detail-reponse <?php echo $reponse['is_correct'] == 1 ? 'correct' : ''; ?> <?php echo $detail['reponse_utilisateur'] == $reponse['id'] ? 'user-selected' : ''; ?>">
                                    <?php if($reponse['is_correct'] == 1): ?>
                                        <i class="fas fa-check-circle"></i>
                                    <?php elseif($detail['reponse_utilisateur'] == $reponse['id']): ?>
                                        <i class="fas fa-times-circle"></i>
                                    <?php else: ?>
                                        <i class="fas fa-circle"></i>
                                    <?php endif; ?>
                                    <span><?php echo htmlspecialchars($reponse['reponse_text']); ?></span>
                                    <?php if($reponse['is_correct'] == 1): ?>
                                        <span class="label-correct">Bonne réponse</span>
                                    <?php endif; ?>
                                    <?php if($detail['reponse_utilisateur'] == $reponse['id'] && $reponse['is_correct'] == 0): ?>
                                        <span class="label-selected">Votre réponse</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php $q_num++; ?>
                <?php endforeach; ?>
            </div>

            <div class="result-actions">
                <a href="index.php?action=quiz_liste" class="btn btn-primary">
                    <i class="fas fa-list"></i> Voir tous les quiz
                </a>
                <a href="index.php?action=quiz_demarrer&id=<?php echo $this->result_data['quiz_id']; ?>" class="btn btn-secondary">
                    <i class="fas fa-redo"></i> Réessayer
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>

