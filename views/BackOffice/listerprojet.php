<?php
// dashboard_with_projects.php
$currentAdminPage = 'admin_projects';
include 'layouts/header.php';

// Récupérer les données des statistiques utilisateurs depuis la session ou les variables globales
if (!isset($users) || is_null($users)) {
    $users = [];
}
$totalUsers = count($users);
$activeUsers = 0;
$blockedUsers = 0;
$associations = 0;
$joinedToday = 0;
$today = date('Y-m-d');

foreach ($users as $user) {
    if ($user['user_type'] === 'BackOffice') {
        continue;
    }

    if (strtolower($user['status']) === 'active') {
        $activeUsers++;
    } else {
        $blockedUsers++;
    }

    if (strtolower($user['user_type']) === 'association') {
        $associations++;
    }

    if (date('Y-m-d', strtotime($user['created_at'])) === $today) {
        $joinedToday++;
    }
}

// Récupérer les données passées depuis index.php
// $projects, $associationsList, $usersList devraient être passés depuis index.php
if (!isset($projects)) {
    $projects = [];
}
if (!isset($associationsList)) {
    $associationsList = [];
}
if (!isset($usersList)) {
    $usersList = [];
}

// Calculer les statistiques des projets
$projetsCrees = count($projects);
$projetsDisponibles = 0;
foreach ($projects as $project) {
    if ($project['statut'] === 'en_cours' || $project['statut'] === 'disponible') {
        $projetsDisponibles++;
    }
}
?>
<style>
:root {
    --pistachio: #93C572;
    --pistachio-light: #B8D8A6;
    --pistachio-dark: #7AA959;
    --pistachio-soft: #E8F4E0;
    --pistachio-transparent: rgba(147, 197, 114, 0.1);
    --pistachio-warning: #A5B86A;
    --pistachio-danger: #8FA860;
    --pistachio-complete: #7D9A5A;
    --dark: #1A1A1A;
    --gray-dark: #333333;
    --gray: #666666;
    --gray-light: #F8F9FA;
    --white: #FFFFFF;
    --shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
    --shadow-hover: 0 20px 60px rgba(147, 197, 114, 0.15);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Inter', sans-serif;
}

html {
    scroll-behavior: smooth;
}

body {
    background-color: var(--white);
    color: var(--dark);
    line-height: 1.6;
    overflow-x: hidden;
}

.admin-wrapper {
    display: flex;
    min-height: 100vh;
    background: linear-gradient(135deg, var(--pistachio-soft) 0%, transparent 50%, var(--white) 100%);
    position: relative;
}

.admin-wrapper::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 600px;
    height: 600px;
    background: var(--pistachio-light);
    opacity: 0.1;
    border-radius: 50%;
    animation: pulse 8s ease-in-out infinite;
}

.sidebar {
    width: 280px;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-right: 1px solid var(--pistachio-soft);
    padding: 20px 0;
    position: relative;
    z-index: 1000;
}

.sidebar-header {
    padding: 0 25px 20px;
    border-bottom: 1px solid var(--pistachio-soft);
    margin-bottom: 20px;
}

.sidebar-header .logo {
    font-size: 24px;
    font-weight: 700;
    color: var(--pistachio);
    text-decoration: none;
}

.sidebar-header .logo span {
    color: var(--pistachio-dark);
}

.sidebar-nav ul {
    list-style: none;
    padding: 0 15px;
}

.sidebar-nav li {
    margin-bottom: 5px;
}

.sidebar-nav a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 15px;
    text-decoration: none;
    color: var(--gray-dark);
    font-weight: 500;
    transition: all 0.3s ease;
    border-radius: 10px;
    position: relative;
}

.sidebar-nav a:hover {
    color: var(--pistachio);
    background: var(--pistachio-transparent);
}

.sidebar-nav a::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 15px;
    width: 0;
    height: 2px;
    background: var(--pistachio);
    transition: width 0.3s ease;
}

.sidebar-nav a:hover::after {
    width: calc(100% - 30px);
}

.sidebar-nav a.active {
    background: var(--pistachio-transparent);
    color: var(--pistachio-dark);
    font-weight: 600;
}

.sidebar-nav a i {
    width: 20px;
    text-align: center;
    font-size: 1.1rem;
}

.main-content {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.topbar {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid var(--pistachio-soft);
    padding: 25px 40px;
    position: relative;
    z-index: 999;
}

.header-inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.title {
    font-size: 2.2rem;
    font-weight: 700;
    margin-bottom: 8px;
    color: var(--dark);
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.btn {
    padding: 12px 30px;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    border: none;
    font-size: 0.95rem;
}

.btn-primary {
    background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
    color: var(--white);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-hover);
}

.btn-secondary {
    background: transparent;
    border: 2px solid var(--pistachio);
    color: var(--pistachio);
}

.btn-secondary:hover {
    background: var(--pistachio);
    color: var(--white);
    transform: translateY(-2px);
}

.add-btn {
    background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
    color: var(--white);
    padding: 12px 25px;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    border: none;
}

.add-btn:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-hover);
}

.btn-add-tache {
    background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
    color: var(--white);
    padding: 12px 25px;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    border: none;
    font-size: 0.95rem;
    margin-bottom: 20px;
}

.btn-add-tache:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-hover);
}

.container {
    flex: 1;
    padding: 40px;
    max-width: 1400px;
    margin: 0 auto;
    width: 100%;
}

.stats-overview {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 25px;
    margin-bottom: 40px;
}

.stat-card {
    background: var(--white);
    border-radius: 20px;
    padding: 30px;
    box-shadow: var(--shadow);
    border: 1px solid var(--pistachio-soft);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    text-align: center;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, var(--pistachio), var(--pistachio-light));
    transform: scaleX(0);
    transition: transform 0.3s ease;
}

.stat-card:hover::before {
    transform: scaleX(1);
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-hover);
}

.stat-card h4 {
    font-size: 0.9rem;
    color: var(--gray);
    margin-bottom: 15px;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--pistachio-dark);
}

.card {
    background: var(--white);
    border-radius: 20px;
    box-shadow: var(--shadow);
    border: 1px solid var(--pistachio-soft);
    overflow: hidden;
    margin-bottom: 30px;
}

.card-header {
    padding: 25px 30px;
    border-bottom: 1px solid var(--pistachio-soft);
    background: linear-gradient(135deg, var(--pistachio-soft) 0%, transparent 100%);
}

.card-header h3 {
    font-size: 1.4rem;
    font-weight: 600;
    color: var(--pistachio-dark);
    display: flex;
    align-items: center;
    gap: 12px;
}

.card-header h3::before {
    content: '';
    width: 4px;
    height: 24px;
    background: var(--pistachio);
    border-radius: 2px;
}

.table-wrap {
    overflow-x: auto;
    border-radius: 0 0 20px 20px;
}

.projects-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 800px;
}

.projects-table th {
    background: linear-gradient(135deg, var(--pistachio-soft), transparent);
    padding: 18px 20px;
    text-align: left;
    font-weight: 600;
    color: var(--pistachio-dark);
    border-bottom: 2px solid var(--pistachio-light);
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.projects-table td {
    padding: 16px 20px;
    border-bottom: 1px solid var(--pistachio-soft);
    color: var(--gray-dark);
    vertical-align: middle;
}

.projects-table tr {
    transition: all 0.3s ease;
}

.projects-table tr:hover {
    background: var(--pistachio-transparent);
    transform: translateX(4px);
}

.projects-table tr.selected-row {
    background: linear-gradient(135deg, rgba(147, 197, 114, 0.15), rgba(122, 169, 89, 0.1)) !important;
    box-shadow: inset 0 0 20px rgba(147, 197, 114, 0.2);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border-left: 4px solid var(--pistachio);
    transform: translateX(4px);
}

.projects-table tr.selected-row td:first-child {
    border-left: none;
}

.projects-table tr:last-child td {
    border-bottom: none;
}

.center-col {
    text-align: center;
}

.badge {
    display: inline-block;
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: capitalize;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    color: var(--white);
}

.badge.disponible {
    background: linear-gradient(135deg, var(--pistachio), var(--pistachio-light));
}

.badge.complet {
    background: linear-gradient(135deg, var(--pistachio-warning), #95AD67);
}

.badge.termine {
    background: linear-gradient(135deg, var(--pistachio-complete), #8BAF68);
}

.btn-warning {
    background: linear-gradient(135deg, var(--pistachio-warning), #95AD67);
    color: white;
    padding: 10px 18px;
    border-radius: 20px;
    font-size: 0.85rem;
    margin-right: 8px;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
}

.btn-warning:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(165, 184, 106, 0.3);
}

.btn-danger {
    background: linear-gradient(135deg, var(--pistachio-danger), #9DB57A);
    color: white;
    padding: 10px 18px;
    border-radius: 20px;
    font-size: 0.85rem;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
}

.btn-danger:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(143, 168, 96, 0.3);
}

.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    padding: 20px;
    backdrop-filter: blur(5px);
}

.modal-content {
    background: var(--white);
    border-radius: 20px;
    width: 100%;
    max-width: 700px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: var(--shadow-hover);
    border: 1px solid var(--pistachio-soft);
}

.modal-header {
    padding: 25px 30px;
    border-bottom: 1px solid var(--pistachio-soft);
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: linear-gradient(135deg, var(--pistachio-soft) 0%, transparent 100%);
}

.modal-header h2 {
    font-size: 1.4rem;
    font-weight: 600;
    color: var(--pistachio-dark);
}

.close-btn {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: var(--gray);
    transition: color 0.3s ease;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.close-btn:hover {
    background: var(--pistachio-soft);
    color: var(--pistachio-dark);
}

.modal-body {
    padding: 30px;
}

.modal-footer {
    padding: 25px 30px;
    border-top: 1px solid var(--pistachio-soft);
    display: flex;
    justify-content: flex-end;
    gap: 15px;
    background: var(--pistachio-transparent);
}

.form-group {
    margin-bottom: 20px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: var(--pistachio-dark);
    font-size: 0.95rem;
}

.required-field::after {
    content: ' *';
    color: #dc3545;
}

.form-control {
    width: 100%;
    padding: 14px 16px;
    border: 2px solid var(--pistachio-soft);
    border-radius: 12px;
    font-family: 'Inter', sans-serif;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    background: var(--white);
}

.form-control:focus {
    outline: none;
    border-color: var(--pistachio);
    box-shadow: 0 0 0 3px var(--pistachio-transparent);
}

.error-field {
    border-color: #dc3545 !important;
}

.error-message {
    color: #dc3545;
    font-size: 0.875rem;
    margin-top: 0.25rem;
    display: block;
}

textarea.form-control {
    min-height: 120px;
    resize: vertical;
    line-height: 1.5;
}

.taches-section {
    margin-top: 30px;
    padding-top: 25px;
    border-top: 2px solid var(--pistachio-soft);
}

.taches-section h3 {
    color: var(--pistachio-dark);
    margin-bottom: 20px;
    font-size: 1.2rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

.taches-section h3::before {
    content: '📋';
    font-size: 1.1rem;
}

.tache-item {
    background: var(--pistachio-transparent);
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 20px;
    border: 1px solid var(--pistachio-soft);
    transition: all 0.3s ease;
}

.tache-item:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow);
}

.tache-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--pistachio-soft);
}

.tache-title {
    font-weight: 600;
    color: var(--pistachio-dark);
    font-size: 1rem;
}

.btn-remove-tache {
    background: linear-gradient(135deg, var(--pistachio-danger), var(--pistachio-warning));
    color: var(--white);
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 0.85rem;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
}

.btn-remove-tache:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(143, 168, 96, 0.3);
}

.alert {
    padding: 16px 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    font-weight: 500;
    display: flex;
    align-items: center;
    box-shadow: var(--shadow);
    border-left: 4px solid;
}

.alert-success {
    background-color: var(--pistachio-soft);
    color: var(--pistachio-dark);
    border-left-color: var(--pistachio);
}

.alert-error {
    background-color: rgba(143, 168, 96, 0.1);
    color: var(--pistachio-danger);
    border-left-color: var(--pistachio-danger);
}

.alert-warning {
    background-color: #fff3cd;
    color: #856404;
    border-left-color: #ffc107;
}

.alert i {
    margin-right: 12px;
    font-size: 1.2rem;
}

.no-associations {
    background-color: rgba(165, 184, 106, 0.1);
    color: var(--pistachio-warning);
    padding: 20px 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    border-left: 4px solid var(--pistachio-warning);
    box-shadow: var(--shadow);
}

.no-associations i {
    margin-right: 12px;
    font-size: 1.3rem;
}

.text-center {
    text-align: center;
}

.status-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: capitalize;
}

.status-en_cours {
    background-color: var(--pistachio-soft);
    color: var(--pistachio-dark);
}

.status-terminé {
    background-color: #e8f5e8;
    color: #2ed573;
}

.status-suspendu {
    background-color: #fff3cd;
    color: #ffa502;
}

.status-annulé {
    background-color: #ffe6e6;
    color: #dc3545;
}

@keyframes pulse {
    0%, 100% {
        transform: scale(1);
        opacity: 0.7;
    }
    50% {
        transform: scale(1.05);
        opacity: 0.9;
    }
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.fade-in {
    animation: fadeInUp 0.8s ease forwards;
}

@media (max-width: 1024px) {
    .sidebar {
        width: 250px;
    }
    
    .container {
        padding: 30px;
    }
    
    .stats-overview {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .admin-wrapper {
        flex-direction: column;
    }
    
    .sidebar {
        width: 100%;
        border-right: none;
        border-bottom: 1px solid var(--pistachio-soft);
    }
    
    .sidebar-nav ul {
        display: flex;
        overflow-x: auto;
        padding: 10px 15px;
        gap: 10px;
    }
    
    .sidebar-nav li {
        margin-bottom: 0;
        flex-shrink: 0;
    }
    
    .sidebar-nav a {
        white-space: nowrap;
        border-radius: 20px;
    }
    
    .sidebar-nav a::after {
        display: none;
    }
    
    .topbar {
        padding: 20px 25px;
    }
    
    .header-inner {
        flex-direction: column;
        gap: 15px;
        align-items: flex-start;
    }
    
    .title {
        font-size: 1.8rem;
    }
    
    .container {
        padding: 20px;
    }
    
    .stats-overview {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .projects-table {
        font-size: 0.85rem;
    }
    
    .projects-table th,
    .projects-table td {
        padding: 12px 15px;
    }
    
    .btn-warning,
    .btn-danger {
        display: block;
        width: 100%;
        margin-bottom: 8px;
        margin-right: 0;
    }
    
    .tache-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .btn-remove-tache {
        align-self: flex-end;
    }
}

@media (max-width: 480px) {
    .topbar {
        padding: 15px 20px;
    }
    
    .title {
        font-size: 1.5rem;
    }
    
    .container {
        padding: 15px;
    }
    
    .stat-card {
        padding: 20px;
    }
    
    .stat-number {
        font-size: 2rem;
    }
    
    .card-header {
        padding: 20px;
    }
    
    .modal-body {
        padding: 20px;
    }
    
    .modal-footer {
        padding: 20px;
        flex-direction: column;
    }
    
    .modal-footer .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<header class="admin-topbar">
    <div>
        <p class="topbar-meta">Centre de contrôle WeConnect</p>
        <h1>Tableau de bord - Gestion des Projets</h1>
    </div>
    <div class="topbar-actions">
        <a href="index.php?action=admin_dashboard" class="btn btn-secondary" style="margin-right: 15px;">
            <i class="fas fa-arrow-left"></i> Retour au dashboard
        </a>
        <form method="get" action="index.php" class="search-field">
            <input type="hidden" name="action" value="admin_projects">
            <i class="fas fa-search"></i>
            <input
                type="search"
                name="search"
                placeholder="Rechercher un projet"
                value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>"
            >
        </form>
    </div>
</header>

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

<!-- Section des statistiques du dashboard -->
<section class="stats-overview" id="stats-panel">
    <article class="stat-card">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <h4>Total utilisateurs</h4>
                <div class="stat-number"><?php echo $totalUsers; ?></div>
            </div>
            <div style="width: 60px; height: 60px; background: var(--pistachio-soft); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-users" style="font-size: 1.8rem; color: var(--pistachio);"></i>
            </div>
        </div>
        <div style="font-size: 0.9rem; color: var(--gray);">
            <i class="fas fa-users"></i> Tous les utilisateurs enregistrés
        </div>
    </article>
    
    <article class="stat-card">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <h4>Citoyens actifs</h4>
                <div class="stat-number"><?php echo $activeUsers; ?></div>
            </div>
            <div style="width: 60px; height: 60px; background: #e8f5e8; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-user-check" style="font-size: 1.8rem; color: #2ed573;"></i>
            </div>
        </div>
        <div style="font-size: 0.9rem; color: var(--gray);">
            <i class="fas fa-check-circle"></i> <?php echo $joinedToday; ?> inscrit(s) aujourd'hui
        </div>
    </article>
    
    <article class="stat-card">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <h4>Comptes bloqués</h4>
                <div class="stat-number"><?php echo $blockedUsers; ?></div>
            </div>
            <div style="width: 60px; height: 60px; background: #fff3e0; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-user-lock" style="font-size: 1.8rem; color: #ffa502;"></i>
            </div>
        </div>
        <div style="font-size: 0.9rem; color: var(--gray);">
            <i class="fas fa-shield-alt"></i> Nécessitent une attention
        </div>
    </article>
    
    <article class="stat-card">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <h4>Associations</h4>
                <div class="stat-number"><?php echo $associations; ?></div>
            </div>
            <div style="width: 60px; height: 60px; background: #e3f2fd; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-people-group" style="font-size: 1.8rem; color: #3742fa;"></i>
            </div>
        </div>
        <div style="font-size: 0.9rem; color: var(--gray);">
            <i class="fas fa-building"></i> Partenaires actifs
        </div>
    </article>
</section>

<!-- Section des statistiques des projets -->
<section class="stats-overview" id="projects-stats-panel" style="margin-top: 30px;">
    <article class="stat-card">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <h4>Projets créés</h4>
                <div class="stat-number"><?php echo $projetsCrees; ?></div>
            </div>
            <div style="width: 60px; height: 60px; background: #E8F4E0; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-folder-plus" style="font-size: 1.8rem; color: #7AA959;"></i>
            </div>
        </div>
        <div style="font-size: 0.9rem; color: var(--gray);">
            <i class="fas fa-chart-line"></i> Tous les projets créés
        </div>
    </article>
    
    <article class="stat-card">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <h4>Projets disponibles</h4>
                <div class="stat-number"><?php echo $projetsDisponibles; ?></div>
            </div>
            <div style="width: 60px; height: 60px; background: #e3f2fd; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-check-circle" style="font-size: 1.8rem; color: #17a2b8;"></i>
            </div>
        </div>
        <div style="font-size: 0.9rem; color: var(--gray);">
            <i class="fas fa-eye"></i> Projets actifs
        </div>
    </article>
    
    <article class="stat-card">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <h4>Projets suspendus</h4>
                <div class="stat-number"><?php echo $projetsCrees - $projetsDisponibles; ?></div>
            </div>
            <div style="width: 60px; height: 60px; background: #fff3cd; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-pause-circle" style="font-size: 1.8rem; color: #ffc107;"></i>
            </div>
        </div>
        <div style="font-size: 0.9rem; color: var(--gray);">
            <i class="fas fa-exclamation-triangle"></i> Projets en pause
        </div>
    </article>
    
    <article class="stat-card">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div>
                <h4>Associations actives</h4>
                <div class="stat-number"><?php echo count($associationsList); ?></div>
            </div>
            <div style="width: 60px; height: 60px; background: #fff3cd; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-users" style="font-size: 1.8rem; color: #ffc107;"></i>
            </div>
        </div>
        <div style="font-size: 0.9rem; color: var(--gray);">
            <i class="fas fa-user-plus"></i> Associations disponibles
        </div>
    </article>
</section>

<!-- Section principale des projets -->
<section class="card" style="margin-top: 30px;">
    <div class="card-header">
        <h3>Gestion des Projets</h3>
        <div class="panel-actions">
            <button class="btn btn-primary" id="addProjectBtn">
                <i class="fas fa-plus"></i> Ajouter un projet
            </button>
        </div>
    </div>

    <?php if (empty($associationsList)): ?>
        <div class="alert alert-warning" style="margin: 20px;">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Aucune association active trouvée.</strong> Vous devez d'abord créer des associations dans la gestion des utilisateurs avant de pouvoir ajouter des projets.
        </div>
    <?php endif; ?>

    <div class="table-wrap">
        <table class="projects-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom du projet</th>
                    <th>Description</th>
                    <th>Association</th>
                    <th>Lieu</th>
                    <th>Date début</th>
                    <th>Date fin</th>
                    <th>Statut</th>
                    <th>Catégorie</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($projects) > 0): ?>
                    <?php foreach($projects as $project): ?>
                        <?php
                        // Récupérer le nom de l'association
                        $associationName = $project['first_name'] . ' ' . $project['last_name'];
                        if (empty(trim($associationName))) {
                            $associationName = 'Association inconnue';
                        }
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($project['id']); ?></td>
                            <td><strong><?php echo htmlspecialchars($project['titre']); ?></strong></td>
                            <td><?php echo htmlspecialchars(substr($project['description'] ?? '', 0, 50)) . '...'; ?></td>
                            <td><?php echo htmlspecialchars($associationName); ?></td>
                            <td><?php echo htmlspecialchars($project['localisation'] ?? 'Non spécifié'); ?></td>
                            <td><?php echo htmlspecialchars($project['date_debut']); ?></td>
                            <td><?php echo htmlspecialchars($project['date_fin'] ?? 'En cours'); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $project['statut']; ?>">
                                    <?php echo ucfirst($project['statut']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($project['categorie'] ?? 'Non spécifiée'); ?></td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <button class="btn-warning details-btn" 
                                            data-project-id="<?php echo $project['id']; ?>"
                                            data-project-title="<?php echo htmlspecialchars($project['titre']); ?>"
                                            data-project-description="<?php echo htmlspecialchars($project['description'] ?? ''); ?>"
                                            data-project-association="<?php echo htmlspecialchars($associationName); ?>"
                                            data-project-lieu="<?php echo htmlspecialchars($project['localisation'] ?? ''); ?>"
                                            data-project-date-debut="<?php echo htmlspecialchars($project['date_debut'] ?? ''); ?>"
                                            data-project-date-fin="<?php echo htmlspecialchars($project['date_fin'] ?? ''); ?>"
                                            data-project-statut="<?php echo htmlspecialchars($project['statut'] ?? ''); ?>"
                                            data-project-categorie="<?php echo htmlspecialchars($project['categorie'] ?? ''); ?>">
                                        <i class="fas fa-eye"></i> Détails
                                    </button>
                                   <a href="index.php?action=admin_update_project&id=<?php echo $project['id']; ?>" class="btn-warning">
                                        <i class="fas fa-edit"></i> Modifier
                                    </a>
                                    <a href="#" class="btn-danger delete-btn" 
                                       data-project-id="<?php echo $project['id']; ?>"
                                       data-project-name="<?php echo htmlspecialchars($project['titre']); ?>">
                                        <i class="fas fa-trash-alt"></i> Supprimer
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" class="text-center">
                            <div style="padding: 40px; color: #6c757d;">
                                <i class="fas fa-folder-open" style="font-size: 3rem; margin-bottom: 15px;"></i>
                                <p>Aucun projet trouvé</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Modal d'ajout de projet -->
<div class="modal-overlay" id="projectModal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Ajouter un nouveau projet</h2>
            <button class="close-btn" id="closeModal">&times;</button>
        </div>
        <form method="POST" action="index.php?action=admin_projects" id="projectForm" novalidate>
            <div class="modal-body">
                <div class="form-group">
                    <label for="titre" class="required-field">Titre</label>
                    <input type="text" id="titre" name="titre" class="form-control" required
                           value="<?php echo isset($_POST['titre']) ? htmlspecialchars($_POST['titre']) : ''; ?>">
                    <span class="error-message" id="titre-error"></span>
                </div>
                
                <div class="form-group">
                    <label for="association" class="required-field">Association</label>
                    <?php if (!empty($associationsList)): ?>
                        <select id="association" name="association" class="form-control" required>
                            <option value="">Sélectionner une association</option>
                            <?php foreach($associationsList as $association): ?>
                                <option value="<?php echo $association['id']; ?>"
                                    <?php echo (isset($_POST['association']) && $_POST['association'] == $association['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($association['first_name'] . ' ' . $association['last_name'] . ' (' . $association['email'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            Aucune association disponible. Créez d'abord des associations.
                        </div>
                    <?php endif; ?>
                    <span class="error-message" id="association-error"></span>
                </div>

                <div class="form-group">
                    <label for="localisation" class="required-field">Lieu du projet</label>
                    <input type="text" id="localisation" name="localisation" class="form-control" required
                           value="<?php echo isset($_POST['localisation']) ? htmlspecialchars($_POST['localisation']) : ''; ?>"
                           placeholder="Ex: Centre communautaire de Tunis, Avenue Habib Bourguiba">
                    <span class="error-message" id="localisation-error"></span>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="date_debut" class="required-field">Date de début</label>
                        <input type="date" id="date_debut" name="date_debut" class="form-control" required
                               value="<?php echo isset($_POST['date_debut']) ? htmlspecialchars($_POST['date_debut']) : date('Y-m-d'); ?>">
                        <span class="error-message" id="date_debut-error"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="date_fin">Date de fin</label>
                        <input type="date" id="date_fin" name="date_fin" class="form-control"
                               value="<?php echo isset($_POST['date_fin']) ? htmlspecialchars($_POST['date_fin']) : ''; ?>">
                        <span class="error-message" id="date_fin-error"></span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="statut" class="required-field">Statut</label>
                    <select id="statut" name="statut" class="form-control" required>
                        <option value="">Sélectionner</option>
                        <option value="en_cours" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'en_cours') ? 'selected' : ''; ?>>En cours</option>
                        <option value="terminé" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'terminé') ? 'selected' : ''; ?>>Terminé</option>
                        <option value="suspendu" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'suspendu') ? 'selected' : ''; ?>>Suspendu</option>
                        <option value="annulé" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'annulé') ? 'selected' : ''; ?>>Annulé</option>
                    </select>
                    <span class="error-message" id="statut-error"></span>
                </div>
                
                <div class="form-group">
                    <label for="budget">Budget (optionnel)</label>
                    <input type="number" id="budget" name="budget" class="form-control" step="0.01"
                           value="<?php echo isset($_POST['budget']) ? htmlspecialchars($_POST['budget']) : ''; ?>"
                           placeholder="Ex: 5000.00">
                    <span class="error-message" id="budget-error"></span>
                </div>
                
                <div class="form-group">
                    <label for="description" class="required-field">Description</label>
                    <textarea id="description" name="description" class="form-control" rows="4" required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    <span class="error-message" id="description-error"></span>
                </div>
                
                <div class="form-group">
                    <label for="categorie" class="required-field">Catégorie</label>
                    <select id="categorie" name="categorie" class="form-control" required>
                        <option value="">Sélectionner</option>
                        <option value="environnement" <?php echo (isset($_POST['categorie']) && $_POST['categorie'] == 'environnement') ? 'selected' : ''; ?>>Environnement</option>
                        <option value="santé" <?php echo (isset($_POST['categorie']) && $_POST['categorie'] == 'santé') ? 'selected' : ''; ?>>Santé</option>
                        <option value="éducation" <?php echo (isset($_POST['categorie']) && $_POST['categorie'] == 'éducation') ? 'selected' : ''; ?>>Éducation</option>
                        <option value="social" <?php echo (isset($_POST['categorie']) && $_POST['categorie'] == 'social') ? 'selected' : ''; ?>>Social</option>
                        <option value="culture" <?php echo (isset($_POST['categorie']) && $_POST['categorie'] == 'culture') ? 'selected' : ''; ?>>Culture</option>
                        <option value="autre" <?php echo (isset($_POST['categorie']) && $_POST['categorie'] == 'autre') ? 'selected' : ''; ?>>Autre</option>
                    </select>
                    <span class="error-message" id="categorie-error"></span>
                </div>
                
                <div class="form-group">
                    <label for="created_by" class="required-field">Créé par (admin)</label>
                    <select id="created_by" name="created_by" class="form-control" required>
                        <option value="">Sélectionner un administrateur</option>
                        <?php foreach($usersList as $user): ?>
                            <?php if ($user['user_type'] === 'admin' || $user['id'] == 1): ?>
                                <option value="<?php echo $user['id']; ?>"
                                    <?php echo (isset($_POST['created_by']) && $_POST['created_by'] == $user['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name'] . ' (' . $user['email'] . ')'); ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <span class="error-message" id="created_by-error"></span>
                </div>

                <div class="taches-section">
                    <h3>Tâches du Projet <span class="required-field">(Optionnel)</span></h3>
                    <div class="tache-info" style="background: #f8f9fa; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
                        <i class="fas fa-info-circle"></i>
                        <span>Les tâches seront assignées aux citoyens lorsqu'ils participeront au projet</span>
                    </div>
                    <button type="button" class="btn btn-secondary" id="addTache">
                        <i class="fas fa-plus"></i> Ajouter une tâche
                    </button>
                    
                    <div id="taches-container" style="margin-top: 15px;">
                        <!-- Les tâches seront ajoutées ici dynamiquement -->
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="cancelBtn">Annuler</button>
                <button type="submit" name="ajouter_projet" class="btn btn-primary" <?php echo empty($associationsList) ? 'disabled' : ''; ?>>Ajouter le projet</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal de confirmation de suppression -->
<div class="modal-overlay" id="confirmationModal" style="display: none;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3>Confirmation de suppression</h3>
            <button class="close-btn" id="closeConfirmationModal">&times;</button>
        </div>
        <div class="modal-body">
            <p id="confirmationMessage">Êtes-vous sûr de vouloir supprimer ce projet ?</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" id="cancelDeleteBtn">Annuler</button>
            <a href="#" class="btn btn-danger" id="confirmDeleteBtn">Oui, supprimer</a>
        </div>
    </div>
</div>

<!-- Modal de détails du projet -->
<div class="modal-overlay" id="detailsModal" style="display: none;">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3 id="detailsTitle">Détails du projet</h3>
            <button class="close-btn" id="closeDetailsModal">&times;</button>
        </div>
        <div class="modal-body">
            <div class="project-details">
                <div class="detail-row" style="margin-bottom: 15px;">
                    <strong style="display: block; margin-bottom: 5px; color: var(--pistachio-dark);">Titre:</strong>
                    <span id="detailTitre" style="font-size: 1.1rem; font-weight: 600;"></span>
                </div>
                <div class="detail-row" style="margin-bottom: 15px;">
                    <strong style="display: block; margin-bottom: 5px; color: var(--pistachio-dark);">Description:</strong>
                    <p id="detailDescription" style="background: var(--pistachio-transparent); padding: 15px; border-radius: 10px;"></p>
                </div>
                <div class="detail-row" style="margin-bottom: 15px;">
                    <strong style="display: block; margin-bottom: 5px; color: var(--pistachio-dark);">Association:</strong>
                    <span id="detailAssociation" style="font-weight: 500;"></span>
                </div>
                <div class="detail-row" style="margin-bottom: 15px;">
                    <strong style="display: block; margin-bottom: 5px; color: var(--pistachio-dark);">Lieu:</strong>
                    <span id="detailLieu" style="font-weight: 500;"></span>
                </div>
                <div class="form-row">
                    <div class="detail-row" style="margin-bottom: 15px;">
                        <strong style="display: block; margin-bottom: 5px; color: var(--pistachio-dark);">Date de début:</strong>
                        <span id="detailDateDebut" style="font-weight: 500;"></span>
                    </div>
                    <div class="detail-row" style="margin-bottom: 15px;">
                        <strong style="display: block; margin-bottom: 5px; color: var(--pistachio-dark);">Date de fin:</strong>
                        <span id="detailDateFin" style="font-weight: 500;"></span>
                    </div>
                </div>
                <div class="detail-row" style="margin-bottom: 15px;">
                    <strong style="display: block; margin-bottom: 5px; color: var(--pistachio-dark);">Statut:</strong>
                    <span id="detailStatut" class="status-badge"></span>
                </div>
                <div class="detail-row" style="margin-bottom: 15px;">
                    <strong style="display: block; margin-bottom: 5px; color: var(--pistachio-dark);">Catégorie:</strong>
                    <span id="detailCategorie" style="font-weight: 500;"></span>
                </div>
                <div class="detail-row" style="margin-bottom: 15px;">
                    <strong style="display: block; margin-bottom: 5px; color: var(--pistachio-dark);">Participants:</strong>
                    <span style="color: #2196f3; font-weight: 600;">
                        <i class="fas fa-user-friends"></i> <span id="detailParticipantsCount">0</span>
                    </span>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" id="closeDetailsBtn">Fermer</button>
        </div>
    </div>
</div>

<script>
// Fonction pour valider un champ
function validateField(field, errorId) {
    const value = field.value.trim();
    const errorElement = document.getElementById(errorId);
    
    if (!value) {
        field.classList.add('error-field');
        errorElement.textContent = 'Ce champ est obligatoire';
        return false;
    } else {
        field.classList.remove('error-field');
        errorElement.textContent = '';
        return true;
    }
}

let tacheCount = 0;

document.addEventListener('DOMContentLoaded', function() {
    // Gestion du modal d'ajout
    const addProjectBtn = document.getElementById('addProjectBtn');
    const projectModal = document.getElementById('projectModal');
    const closeModalBtn = document.getElementById('closeModal');
    const cancelBtn = document.getElementById('cancelBtn');

    if (addProjectBtn) {
        addProjectBtn.addEventListener('click', function() {
            projectModal.style.display = 'flex';
        });
    }

    function closeProjectModal() {
        projectModal.style.display = 'none';
    }

    if (closeModalBtn) closeModalBtn.addEventListener('click', closeProjectModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeProjectModal);

    projectModal.addEventListener('click', function(e) {
        if (e.target === projectModal) {
            closeProjectModal();
        }
    });

    // Gestion du modal de suppression
    const confirmationModal = document.getElementById('confirmationModal');
    const closeConfirmationModalBtn = document.getElementById('closeConfirmationModal');
    const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');

    function closeConfirmationModal() {
        confirmationModal.style.display = 'none';
    }

    if (closeConfirmationModalBtn) closeConfirmationModalBtn.addEventListener('click', closeConfirmationModal);
    if (cancelDeleteBtn) cancelDeleteBtn.addEventListener('click', closeConfirmationModal);

    confirmationModal.addEventListener('click', function(e) {
        if (e.target === confirmationModal) {
            closeConfirmationModal();
        }
    });

    // Gestion du modal de détails
    const detailsModal = document.getElementById('detailsModal');
    const closeDetailsModalBtn = document.getElementById('closeDetailsModal');
    const closeDetailsBtn = document.getElementById('closeDetailsBtn');

    function closeDetailsModal() {
        detailsModal.style.display = 'none';
    }

    if (closeDetailsModalBtn) closeDetailsModalBtn.addEventListener('click', closeDetailsModal);
    if (closeDetailsBtn) closeDetailsBtn.addEventListener('click', closeDetailsModal);

    detailsModal.addEventListener('click', function(e) {
        if (e.target === detailsModal) {
            closeDetailsModal();
        }
    });

    // Gestion des boutons de détails
    document.querySelectorAll('.details-btn').forEach(button => {
        button.addEventListener('click', function() {
            const title = this.getAttribute('data-project-title');
            const description = this.getAttribute('data-project-description');
            const association = this.getAttribute('data-project-association');
            const lieu = this.getAttribute('data-project-lieu');
            const dateDebut = this.getAttribute('data-project-date-debut');
            const dateFin = this.getAttribute('data-project-date-fin');
            const statut = this.getAttribute('data-project-statut');
            const categorie = this.getAttribute('data-project-categorie');

            document.getElementById('detailsTitle').textContent = 'Détails : ' + title;
            document.getElementById('detailTitre').textContent = title;
            document.getElementById('detailDescription').textContent = description || 'Aucune description';
            document.getElementById('detailAssociation').textContent = association;
            document.getElementById('detailLieu').textContent = lieu || 'Non spécifié';
            document.getElementById('detailDateDebut').textContent = dateDebut || 'Non spécifiée';
            document.getElementById('detailDateFin').textContent = dateFin || 'Non spécifiée';
            document.getElementById('detailCategorie').textContent = categorie || 'Non spécifiée';
            
            const statutBadge = document.getElementById('detailStatut');
            const statutText = statut ? statut.charAt(0).toUpperCase() + statut.slice(1) : 'Non spécifié';
            statutBadge.textContent = statutText;
            statutBadge.className = 'status-badge status-' + (statut || '');
            
            // Fetch participants count
            const projectId = this.getAttribute('data-project-id');
            fetch(`views/BackOffice/get_participants_count.php?project_id=${projectId}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('detailParticipantsCount').textContent = data.count || 0;
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('detailParticipantsCount').textContent = '0';
                });
            
            // Add glass effect - remove from all rows first
            document.querySelectorAll('.projects-table tr').forEach(row => {
                row.classList.remove('selected-row');
            });
            // Add to clicked row
            this.closest('tr').classList.add('selected-row');
            
            detailsModal.style.display = 'flex';
        });
    });

    // Gestion de la suppression
    document.querySelectorAll('.delete-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const projectId = this.getAttribute('data-project-id');
            const projectName = this.getAttribute('data-project-name');
            const confirmationMessage = document.getElementById('confirmationMessage');
            const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
            
            confirmationMessage.textContent = `Êtes-vous sûr de vouloir supprimer le projet "${projectName}" ? Cette action est irréversible.`;
            confirmDeleteBtn.href = `index.php?action=admin_projects&supprimer=${projectId}`;
            confirmationModal.style.display = 'flex';
        });
    });

    // Gestion des tâches
    const addTacheBtn = document.getElementById('addTache');
    if (addTacheBtn) {
        addTacheBtn.addEventListener('click', function() {
            const container = document.getElementById('taches-container');
            const tacheItem = document.createElement('div');
            tacheItem.className = 'tache-item';
            tacheItem.setAttribute('data-index', tacheCount);
            
            tacheItem.innerHTML = `
                <div class="tache-header">
                    <span class="tache-title">Tâche #${tacheCount + 1}</span>
                    <button type="button" class="btn-remove-tache" onclick="removeTache(this)">
                        <i class="fas fa-times"></i> Supprimer
                    </button>
                </div>
                <div class="form-group">
                    <label>Nom de la tâche</label>
                    <input type="text" name="taches[${tacheCount}][nom]" class="form-control tache-nom" placeholder="Nom de la tâche">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="taches[${tacheCount}][description]" class="form-control" rows="2" placeholder="Description de la tâche"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Priorité</label>
                        <select name="taches[${tacheCount}][priorite]" class="form-control">
                            <option value="faible">Faible</option>
                            <option value="moyenne" selected>Moyenne</option>
                            <option value="haute">Haute</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date d'échéance</label>
                        <input type="date" name="taches[${tacheCount}][date_echeance]" class="form-control">
                    </div>
                </div>
            `;
            
            container.appendChild(tacheItem);
            tacheCount++;
        });
    }

    // Validation du formulaire
    const form = document.getElementById('projectForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            <?php if (empty($associationsList)): ?>
                e.preventDefault();
                alert('Aucune association disponible. Créez d\'abord des associations dans la base de données.');
                return false;
            <?php endif; ?>
            
            if (!validateForm()) {
                e.preventDefault();
                const firstError = document.querySelector('.error-field');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstError.focus();
                }
                return false;
            }
        });
    }

    // Validation en temps réel
    const requiredFields = [
        'titre', 'association', 'localisation', 'date_debut', 
        'statut', 'description', 'categorie', 'created_by'
    ];
    
    requiredFields.forEach(fieldName => {
        const field = document.getElementById(fieldName);
        if (field) {
            field.addEventListener('blur', function() {
                validateField(this, `${fieldName}-error`);
            });
        }
    });

    // Validation des dates
    const dateDebut = document.getElementById('date_debut');
    const dateFin = document.getElementById('date_fin');
    
    if (dateDebut && dateFin) {
        dateDebut.addEventListener('change', function() {
            validateField(this, 'date_debut-error');
            if (dateFin.value && this.value > dateFin.value) {
                dateFin.value = this.value;
            }
        });
        
        dateFin.addEventListener('change', function() {
            if (dateDebut.value && this.value < dateDebut.value) {
                document.getElementById('date_fin-error').textContent = 'La date de fin ne peut pas être avant la date de début';
                this.classList.add('error-field');
            } else {
                this.classList.remove('error-field');
                document.getElementById('date_fin-error').textContent = '';
            }
        });
    }
});

// Fonctions globales pour les tâches
function removeTache(button) {
    const tacheItem = button.closest('.tache-item');
    tacheItem.style.transform = 'translateX(-100%)';
    tacheItem.style.opacity = '0';
    setTimeout(() => {
        tacheItem.remove();
        updateTacheNumbers();
    }, 300);
}

function updateTacheNumbers() {
    const tacheItems = document.querySelectorAll('.tache-item');
    tacheItems.forEach((item, index) => {
        const title = item.querySelector('.tache-title');
        title.textContent = `Tâche #${index + 1}`;
        
        const inputs = item.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            const name = input.getAttribute('name');
            if (name) {
                input.setAttribute('name', name.replace(/taches\[\d+\]/, `taches[${index}]`));
            }
        });
    });
    tacheCount = tacheItems.length;
}

function validateForm() {
    let isValid = true;
    
    const requiredFields = [
        'titre', 'association', 'localisation', 'date_debut', 
        'statut', 'description', 'categorie', 'created_by'
    ];
    
    requiredFields.forEach(fieldName => {
        const field = document.getElementById(fieldName);
        if (field && !validateField(field, `${fieldName}-error`)) {
            isValid = false;
        }
    });
    
    const dateDebut = document.getElementById('date_debut');
    const dateFin = document.getElementById('date_fin');
    
    if (dateDebut.value && dateFin.value && dateDebut.value > dateFin.value) {
        isValid = false;
        document.getElementById('date_fin-error').textContent = 'La date de fin ne peut pas être avant la date de début';
        dateFin.classList.add('error-field');
    }
    
    return isValid;
}
</script>

<?php include 'layouts/footer.php'; ?>