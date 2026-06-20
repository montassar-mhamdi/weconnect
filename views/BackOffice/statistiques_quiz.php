<?php
$currentAdminPage = 'statistiques_quiz';
include 'views/BackOffice/layouts/header.php';
?>

<header class="admin-topbar">
    <div>
        <p class="topbar-meta">Statistiques des Quiz</p>
        <h1>Statistiques</h1>
    </div>
    <div class="topbar-actions">
        <a href="index.php?action=gestion_quiz" class="admin-btn secondary">
            <i class="fas fa-arrow-left"></i> Retour
        </a>
    </div>
</header>

<section class="admin-stats-grid">
    <?php if(!empty($this->quizzes)): ?>
        <?php foreach($this->quizzes as $quiz): ?>
            <article class="admin-stat-card">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                    <div>
                        <h3><?php echo htmlspecialchars($quiz['title']); ?></h3>
                        <span>Statistiques du quiz</span>
                    </div>
                    <div style="width: 60px; height: 60px; background: var(--pistachio-soft); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-chart-bar" style="font-size: 1.8rem; color: var(--pistachio);"></i>
                    </div>
                </div>
                
                <?php if($quiz['stats'] && $quiz['stats']['total_attempts'] > 0): ?>
                    <div style="margin-top: 20px;">
                        <div class="stat-item-row">
                            <span>Total tentatives</span>
                            <strong><?php echo $quiz['stats']['total_attempts']; ?></strong>
                        </div>
                        <div class="stat-item-row">
                            <span>Score moyen</span>
                            <strong><?php echo round($quiz['stats']['avg_percentage'], 1); ?>%</strong>
                        </div>
                        <div class="stat-item-row">
                            <span>Score maximum</span>
                            <strong><?php echo round($quiz['stats']['max_percentage'], 1); ?>%</strong>
                        </div>
                        <div class="stat-item-row">
                            <span>Score minimum</span>
                            <strong><?php echo round($quiz['stats']['min_percentage'], 1); ?>%</strong>
                        </div>
                    </div>
                <?php else: ?>
                    <p style="margin-top: 20px; color: #666;">Aucune tentative pour ce quiz</p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-chart-bar"></i>
            <p>Aucun quiz disponible</p>
        </div>
    <?php endif; ?>
</section>

<?php include 'views/BackOffice/layouts/footer.php'; ?>

