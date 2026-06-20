<?php
// Controllers and session already loaded by index.php router


$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header('Location: login.php');
    exit;
}

$reviewController = new ReviewController();
$stats = $reviewController->getUserStats($userId);
$notificationController = new NotificationController();
$unreadCount = $notificationController->countUnread($userId, $_SESSION['user_email'] ?? null);

// Calculate distribution for ratings if needed
$ratingDistribution = [5=>0, 4=>0, 3=>0, 2=>0, 1=>0];
if (!empty($stats['reviews'])) {
    foreach ($stats['reviews'] as $r) {
        $ratingDistribution[$r['rating']]++;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon Impact - WeConnect</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #93C572;
            --primary-dark: #7AA959;
            --primary-light: #E8F5E9;
            --accent: #FFC107;
            --dark: #1F2937;
            --gray: #6B7280;
            --light-gray: #F3F4F6;
            --white: #FFFFFF;
            --glass: rgba(255, 255, 255, 0.9);
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --font-display: 'Outfit', sans-serif;
            --font-body: 'Inter', sans-serif;
        }

        body {
            background-color: #F8FAFC;
            font-family: var(--font-body);
            color: var(--dark);
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        /* Navbar (Same as other pages for consistency) */
        .navbar {
            height: 70px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: var(--white);
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            padding: 0 20px;
        }
        .nav-container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .logo { 
            font-family: var(--font-display); 
            font-weight: 700; 
            font-size: 1.5rem; 
            color: var(--primary); 
            text-decoration: none;
        }
        .nav-menu a {
            text-decoration: none;
            color: var(--gray);
            font-weight: 500;
            margin-left: 20px;
            transition: color 0.2s;
        }
        .nav-menu a:hover, .nav-menu a.active { color: var(--primary); }

        /* Main Layout */
        .main-container {
            max-width: 1200px;
            margin: 100px auto 40px;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 30px;
        }

        @media (max-width: 900px) {
            .main-container { grid-template-columns: 1fr; }
        }

        /* Header Section */
        .dashboard-header {
            grid-column: 1 / -1;
            margin-bottom: 20px;
        }
        .dashboard-header h1 {
            font-family: var(--font-display);
            font-size: 2.5rem;
            margin: 0 0 10px 0;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .dashboard-header p {
            color: var(--gray);
            font-size: 1.1rem;
        }

        /* Stats Grid */
        .stats-grid {
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: var(--white);
            border-radius: 16px;
            padding: 24px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0; right: 0;
            width: 100px; height: 100px;
            background: linear-gradient(135deg, rgba(147, 197, 114, 0.1), rgba(147, 197, 114, 0));
            border-radius: 0 0 0 100%;
        }
        .stat-icon {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 16px;
        }
        .stat-value {
            font-family: var(--font-display);
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark);
        }
        .stat-label {
            color: var(--gray);
            font-weight: 500;
            margin-top: 4px;
        }
        .stat-trend {
            margin-top: 8px;
            font-size: 0.875rem;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 4px;
        }

        /* Content Sections */
        .section-title {
            font-family: var(--font-display);
            font-size: 1.5rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Reviews List */
        .reviews-container {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .review-card {
            background: var(--white);
            border-radius: 12px;
            padding: 24px;
            box-shadow: var(--shadow-sm);
            display: flex;
            gap: 20px;
            transition: box-shadow 0.2s;
        }
        .review-card:hover { box-shadow: var(--shadow); }
        .reviewer-avatar {
            width: 50px; height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, #e0e0e0, #cfcfcf);
            display: flex; 
            align-items: center; 
            justify-content: center;
            font-weight: 700; color: var(--gray);
            flex-shrink: 0;
        }
        .review-content { flex: 1; }
        .review-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .reviewer-name { font-weight: 600; color: var(--dark); }
        .review-date { color: var(--gray); font-size: 0.875rem; }
        .review-stars { color: var(--accent); margin-bottom: 8px; font-size: 0.9rem; }
        .review-text { color: #4B5563; line-height: 1.6; }
        .review-project {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid var(--light-gray);
            font-size: 0.85rem;
            color: var(--gray);
        }
        .review-project a { color: var(--primary); text-decoration: none; font-weight: 500; }

        /* Timeline / History */
        .timeline-card {
            background: var(--white);
            border-radius: 16px;
            padding: 24px;
            box-shadow: var(--shadow);
            height: fit-content;
        }
        .timeline {
            position: relative;
            padding-left: 20px;
            border-left: 2px solid var(--light-gray);
        }
        .timeline-item {
            position: relative;
            margin-bottom: 30px;
        }
        .timeline-item:last-child { margin-bottom: 0; }
        .timeline-dot {
            position: absolute;
            left: -27px;
            top: 2px;
            width: 12px;
            height: 12px;
            background: var(--primary);
            border-radius: 50%;
            border: 2px solid var(--white);
            box-shadow: 0 0 0 2px var(--primary-light);
        }
        .timeline-date {
            font-size: 0.85rem;
            color: var(--gray);
            margin-bottom: 4px;
        }
        .timeline-content h4 {
            margin: 0 0 4px 0;
            font-size: 1rem;
            color: var(--dark);
        }
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-publie { background: #DCFCE7; color: #166534; }
        .status-waiting { background: #FEF3C7; color: #92400E; }
        
        /* Empty States */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--gray);
        }
        .empty-icon { font-size: 3rem; color: #e5e7eb; margin-bottom: 10px; }

    </style>
</head>
<body>

<nav class="navbar">
    <div class="nav-container">
        <a href="index.php?action=propositions" class="logo">WeConnect</a>
        <div class="nav-menu">
            <a href="index.php?action=propositions">Explorer</a>
            <a href="index.php?action=add_proposition">Créer</a>
            <a href="index.php?action=my_impact" class="active">Mon Impact</a>
            <a href="index.php?action=mes_propositions_notifications">Notifications <?php if($unreadCount>0) echo "<span style='background:red;color:white;padding:2px 6px;border-radius:10px;font-size:0.7em'>$unreadCount</span>"; ?></a>
        </div>
    </div>
</nav>

<div class="main-container">
    <header class="dashboard-header">
        <h1>Votre Impact</h1>
        <p>Aperçu de vos contributions et de l'engagement de la communauté.</p>
    </header>

    <!-- KPI Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-star"></i></div>
            <div class="stat-value"><?php echo $stats['average_rating'] > 0 ? $stats['average_rating'] : '-'; ?></div>
            <div class="stat-label">Note Moyenne</div>
            <div class="stat-trend">Sur <?php echo $stats['total_reviews']; ?> avis</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <div class="stat-value"><?php echo $stats['avg_participation']; ?></div>
            <div class="stat-label">Participation Moyenne</div>
            <div class="stat-trend">Par proposition active</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
            <div class="stat-value"><?php echo $stats['success_rate']; ?>%</div>
            <div class="stat-label">Taux de Réussite</div>
            <div class="stat-trend">Propositions publiées</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
            <div class="stat-value"><?php echo count($stats['history']); ?></div>
            <div class="stat-label">Propositions Totales</div>
        </div>
    </div>

    <!-- Left Column: Reviews -->
    <div class="content-left">
        <div class="section-title">
            <span><i class="far fa-comments"></i> Avis récents</span>
        </div>

        <div class="reviews-container">
            <?php if (!empty($stats['reviews'])): ?>
                <?php foreach ($stats['reviews'] as $review): ?>
                    <div class="review-card">
                        <div class="reviewer-avatar">
                            <?php echo strtoupper(substr($review['first_name'], 0, 1) . substr($review['last_name'], 0, 1)); ?>
                        </div>
                        <div class="review-content">
                            <div class="review-header">
                                <span class="reviewer-name"><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></span>
                                <span class="review-date"><?php echo date('d M Y', strtotime($review['date_review'])); ?></span>
                            </div>
                            <div class="review-stars">
                                <?php for($i=1; $i<=5; $i++) echo ($i <= $review['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>'); ?>
                            </div>
                            <p class="review-text"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                            <div class="review-project">
                                Concernant : <a href="index.php?action=details_proposition&id=<?php echo $review['proposition_id']; ?>"><?php echo htmlspecialchars($review['proposition_titre']); ?></a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="far fa-comment-alt"></i></div>
                    <h3>Aucun avis pour le moment</h3>
                    <p>Participez à la communauté pour recevoir des retours !</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column: Timeline -->
    <div class="content-right">
        <div class="timeline-card">
            <div class="section-title" style="font-size: 1.2rem; margin-top:0;">
                <i class="fas fa-history" style="font-size: 1rem; margin-right: 8px;"></i> Historique
            </div>
            
            <div class="timeline">
                <?php if (!empty($stats['history'])): ?>
                    <?php foreach ($stats['history'] as $prop): ?>
                        <div class="timeline-item">
                            <div class="timeline-dot"></div>
                            <div class="timeline-date"><?php echo date('d/m/Y', strtotime($prop['date_creation'])); ?></div>
                            <div class="timeline-content">
                                <h4><a href="index.php?action=details_proposition&id=<?php echo $prop['id']; ?>" style="color:inherit; text-decoration:none;"><?php echo htmlspecialchars($prop['titre']); ?></a></h4>
                                <?php
                                    $statusClass = 'status-waiting';
                                    $statusLabel = 'En attente';
                                    if ($prop['etat'] === 'publie') { $statusClass = 'status-publie'; $statusLabel = 'Publié'; }
                                    elseif ($prop['etat'] === 'refuse') { $statusClass = 'status-refused'; $statusLabel = 'Refusé'; }
                                ?>
                                <span class="status-badge <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color:var(--gray); font-style:italic;">Aucune proposition.</p>
                <?php endif; ?>
            </div>
            
            <div style="margin-top: 20px; text-align: center;">
                <a href="index.php?action=add_proposition" class="btn-primary" style="color: var(--primary); text-decoration: none; font-weight: 600; font-size: 0.9rem;">
                    <i class="fas fa-plus"></i> Nouvelle proposition
                </a>
            </div>
        </div>
    </div>

</div>

</body>
</html>
