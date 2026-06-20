<?php
// Get project ID from URL
$projectId = $_GET['id'] ?? null;

if (!$projectId) {
    header("Location: index.php?action=projects");
    exit;
}

// Fetch project details
if (!isset($projectController)) {
    require_once __DIR__ . '/../../controllers/projectcontroller.php';
    $projectController = new ProjectController();
}

$project = $projectController->getProjectById($projectId);

if (!$project) {
    $_SESSION['error'] = "Projet non trouvé.";
    header("Location: index.php?action=projects");
    exit;
}

// Get tasks for this project
$tasks = $projectController->getTasksByProject($projectId);

// Get participation info
require_once __DIR__ . '/../../models/projectmodel.php';
$projectModel = new Project();
$isParticipating = false;
if (isset($_SESSION['user_id'])) {
    $isParticipating = $projectModel->isUserParticipating($projectId, $_SESSION['user_id']);
}
$participants = $projectModel->getParticipants($projectId);
$participantsCount = $projectModel->getParticipantsCount($projectId);

// Get chat messages
$chatMessages = [];
if ($isParticipating && method_exists($projectController, 'getChatMessages')) {
    $chatMessages = $projectController->getChatMessages($projectId);
}

// Handle chat message submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['send_message'])) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = "Vous devez être connecté pour envoyer des messages.";
    } elseif (!$isParticipating) {
        $_SESSION['error'] = "Vous devez participer au projet pour envoyer des messages.";
    } else {
        $message = trim($_POST['message']);
        if (!empty($message) && method_exists($projectController, 'addChatMessage')) {
            $success = $projectController->addChatMessage($projectId, $_SESSION['user_id'], $message);
            if ($success) {
                $_SESSION['success'] = "Message envoyé avec succès!";
                $chatMessages = $projectController->getChatMessages($projectId);
            } else {
                $_SESSION['error'] = "Erreur lors de l'envoi du message.";
            }
        }
    }
}

// Variables pour le partage
$currentUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
$shareText = "Découvrez ce projet sur WeConnect: " . htmlspecialchars($project['titre']);
$shareHashtags = "#WeConnect #Volontariat #ProjetSocial #Solidarité #Tunisie";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($project['titre']); ?> - WeConnect</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="views/style/projects.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== VARIABLES CSS ===== */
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
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        body {
            background-color: var(--white);
            color: var(--dark);
            line-height: 1.6;
            overflow-x: hidden;
            background: linear-gradient(135deg, var(--pistachio-soft) 0%, transparent 50%, var(--white) 100%);
            position: relative;
        }

        body::before {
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

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.7; }
            50% { transform: scale(1.05); opacity: 0.9; }
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in {
            animation: fadeInUp 0.8s ease forwards;
        }

        /* ===== NAVIGATION ===== */
        .navbar {
            padding: 8px 0;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--pistachio-soft);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .navbar-content {
            padding: 5px 20px !important;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-brand {
            font-size: 1.5rem !important;
            font-weight: 700;
            color: var(--pistachio);
            text-decoration: none;
        }

        .nav-brand span {
            color: var(--pistachio-dark);
        }

        .nav-menu {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .nav-link {
            padding: 8px 16px !important;
            font-size: 0.9rem !important;
            color: var(--gray-dark);
            text-decoration: none;
            font-weight: 500;
            border-radius: 25px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-link:hover {
            color: var(--pistachio);
            background: var(--pistachio-transparent);
        }

        .nav-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            border: none;
            font-size: 0.9rem;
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

        .btn-sm {
            padding: 6px 12px !important;
            font-size: 0.85rem !important;
        }

        /* ===== MAIN CONTENT ===== */
        .project-detail-container {
            max-width: 1200px;
            margin: 80px auto 40px;
            padding: 0 20px;
            position: relative;
            z-index: 1;
        }

        /* ===== PROJECT HEADER ===== */
        .project-header {
            background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
            color: var(--white);
            padding: 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .project-header::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .project-header h1 {
            margin: 0 0 15px 0;
            font-size: 2.5rem;
            font-weight: 800;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .project-meta {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1rem;
        }

        .meta-item i {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        /* ===== PROJECT CONTENT LAYOUT ===== */
        .project-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-top: 30px;
        }

        .main-content {
            background: var(--white);
            padding: 30px;
            border-radius: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--pistachio-soft);
        }

        .sidebar {
            background: var(--white);
            padding: 30px;
            border-radius: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--pistachio-soft);
            height: fit-content;
        }

        /* ===== SECTION TITLES ===== */
        .section-title {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--pistachio-dark);
            padding-bottom: 10px;
            border-bottom: 1px solid var(--pistachio-soft);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-title::before {
            content: '';
            width: 4px;
            height: 24px;
            background: var(--pistachio);
            border-radius: 2px;
        }

        /* ===== TASKS ===== */
        .task-list {
            list-style: none;
            padding: 0;
        }

        .task-item {
            background: var(--pistachio-transparent);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid var(--pistachio);
            transition: all 0.3s ease;
        }

        .task-item:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow);
        }

        .task-item h4 {
            margin: 0 0 10px 0;
            color: var(--pistachio-dark);
            font-size: 1.1rem;
            font-weight: 600;
        }

        .task-item p {
            margin: 5px 0;
            color: var(--gray);
            font-size: 0.95rem;
        }

        /* ===== BUTTONS ===== */
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--pistachio);
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 20px;
            transition: all 0.3s ease;
            padding: 10px 15px;
            border-radius: 25px;
        }

        .btn-back:hover {
            background: var(--pistachio-transparent);
            transform: translateX(-5px);
        }

        .btn-participate {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
            color: var(--white);
            border: none;
            border-radius: 25px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            margin-top: 20px;
        }

        .btn-participate:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .btn-participate.danger {
            background: linear-gradient(135deg, var(--pistachio-danger), var(--pistachio-warning));
        }

        /* ===== CHAT SECTION ===== */
        .chat-section {
            margin-top: 40px;
            background: var(--white);
            border-radius: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--pistachio-soft);
            overflow: hidden;
        }

        .chat-header {
            background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
            color: var(--white);
            padding: 20px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .chat-header h3 {
            margin: 0;
            font-size: 1.2rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .participant-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.2);
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .chat-messages-container {
            height: 400px;
            overflow-y: auto;
            padding: 25px;
            background: var(--pistachio-transparent);
        }

        .chat-message {
            margin-bottom: 20px;
            max-width: 75%;
            animation: fadeInUp 0.3s ease forwards;
        }

        .chat-message.current-user {
            margin-left: auto;
        }

        .message-content {
            padding: 15px 20px;
            border-radius: 18px;
            position: relative;
            word-wrap: break-word;
        }

        .chat-message.current-user .message-content {
            background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
            color: var(--white);
            border-bottom-right-radius: 4px;
        }

        .chat-message.other-user .message-content {
            background: var(--white);
            color: var(--gray-dark);
            border: 1px solid var(--pistachio-soft);
            border-bottom-left-radius: 4px;
        }

        .message-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 8px;
        }

        .message-sender {
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--pistachio-dark);
        }

        .message-time {
            font-size: 0.75rem;
            color: var(--gray);
        }

        .chat-input-container {
            padding: 20px 30px;
            border-top: 1px solid var(--pistachio-soft);
            background: var(--white);
        }

        .chat-input-form {
            display: flex;
            gap: 12px;
        }

        .chat-input {
            flex: 1;
            padding: 12px 20px;
            border: 2px solid var(--pistachio-soft);
            border-radius: 25px;
            font-family: inherit;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: var(--white);
            color: var(--gray-dark);
        }

        .chat-input:focus {
            outline: none;
            border-color: var(--pistachio);
            box-shadow: 0 0 0 3px var(--pistachio-transparent);
        }

        .chat-submit-btn {
            padding: 12px 25px;
            background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
            color: var(--white);
            border: none;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 120px;
            justify-content: center;
        }

        .chat-submit-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .chat-submit-btn:disabled {
            background: var(--gray);
            cursor: not-allowed;
        }

        .chat-login-prompt {
            padding: 40px 30px;
            text-align: center;
            background: var(--pistachio-transparent);
        }

        .chat-login-prompt i {
            font-size: 2.5rem;
            color: var(--pistachio);
            margin-bottom: 20px;
        }

        .chat-login-prompt h4 {
            margin-bottom: 15px;
            color: var(--pistachio-dark);
            font-size: 1.3rem;
        }

        .chat-login-prompt p {
            margin-bottom: 25px;
            color: var(--gray);
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.6;
        }

        .no-messages {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
        }

        .no-messages i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: var(--pistachio);
        }

        /* ===== SHARE BUTTONS ===== */
        .share-container {
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid var(--pistachio-soft);
        }

        .share-title {
            font-size: 0.95rem;
            color: var(--pistachio-dark);
            margin-bottom: 15px;
            display: block;
            text-align: center;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .share-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .share-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 15px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            min-width: 100px;
            white-space: nowrap;
            color: var(--white);
        }

        .share-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .share-btn.facebook {
            background: #93C572;
        }

        .share-btn.instagram {
            background: linear-gradient(45deg, #93C572, #93C572, #93C572, #93C572, #93C572, #93C572);
        }

        .share-btn.tiktok {
            background: #93C572;
        }

        .share-btn.whatsapp {
            background: #93C572;
        }

        /* ===== MODAL ===== */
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
            z-index: 2000;
            padding: 20px;
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: var(--white);
            border-radius: 20px;
            width: 100%;
            max-width: 500px;
            box-shadow: var(--shadow-hover);
            border: 1px solid var(--pistachio-soft);
            animation: modalSlideIn 0.3s ease forwards;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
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
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .modal-body {
            padding: 30px;
            text-align: center;
        }

        .modal-icon {
            font-size: 3.5rem;
            color: #ff4757;
            margin-bottom: 20px;
            animation: pulseWarning 2s ease-in-out infinite;
        }

        @keyframes pulseWarning {
            0%, 100% { transform: scale(1); opacity: 0.8; }
            50% { transform: scale(1.1); opacity: 1; }
        }

        .modal-message {
            font-size: 1.1rem;
            color: var(--gray-dark);
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .modal-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }

        .modal-btn {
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
            min-width: 120px;
            justify-content: center;
        }

        .modal-btn-cancel {
            background: transparent;
            border: 2px solid var(--pistachio);
            color: var(--pistachio);
        }

        .modal-btn-cancel:hover {
            background: var(--pistachio);
            color: var(--white);
            transform: translateY(-2px);
        }

        .modal-btn-delete {
            background: linear-gradient(135deg, #ff4757, #ff6b81);
            color: var(--white);
        }

        .modal-btn-delete:hover {
            background: linear-gradient(135deg, #ff3742, #ff4757);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 71, 87, 0.3);
        }

        /* ===== SHARE MODAL SPECIFIC ===== */
        .share-link-container {
            display: flex;
            margin: 20px 0;
            background: var(--pistachio-transparent);
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid var(--pistachio-soft);
        }

        .share-link {
            flex: 1;
            padding: 12px 15px;
            border: none;
            background: transparent;
            font-family: inherit;
            font-size: 0.9rem;
            color: var(--gray-dark);
        }

        .copy-btn {
            background: var(--pistachio);
            color: var(--white);
            border: none;
            padding: 0 20px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .copy-btn:hover {
            background: var(--pistachio-dark);
        }

        .copy-success {
            background: var(--pistachio-soft);
            color: var(--pistachio-dark);
            padding: 12px 20px;
            border-radius: 12px;
            margin-top: 15px;
            display: none;
            align-items: center;
            gap: 10px;
            justify-content: center;
            border-left: 4px solid var(--pistachio);
        }

        /* ===== PARTICIPANTS ===== */
        .participants-list {
            max-height: 300px;
            overflow-y: auto;
            margin-top: 20px;
        }

        .participant-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            margin-bottom: 10px;
            background: var(--pistachio-transparent);
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .participant-item:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow);
        }

        .participant-avatar {
            width: 40px;
            height: 40px;
            background: var(--pistachio);
            color: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .participant-info {
            flex: 1;
        }

        .participant-name {
            font-weight: 600;
            color: var(--pistachio-dark);
            margin-bottom: 4px;
        }

        .participant-date {
            font-size: 0.8rem;
            color: var(--gray);
        }

        /* ===== ALERTS ===== */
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
            background-color: rgba(255, 71, 87, 0.1);
            color: #ff4757;
            border-left-color: #ff4757;
        }

        .alert i {
            margin-right: 12px;
            font-size: 1.2rem;
        }

        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 1024px) {
            .project-content {
                gap: 25px;
            }
            
            .project-header h1 {
                font-size: 2rem;
            }
            
            .project-meta {
                gap: 20px;
            }
        }

        @media (max-width: 768px) {
            .project-content {
                grid-template-columns: 1fr;
            }
            
            .project-header {
                padding: 30px 25px;
            }
            
            .project-header h1 {
                font-size: 1.8rem;
            }
            
            .project-meta {
                flex-direction: column;
                gap: 15px;
            }
            
            .chat-messages-container {
                height: 300px;
            }
            
            .chat-message {
                max-width: 85%;
            }
            
            .modal-actions {
                flex-direction: column;
            }
            
            .modal-btn {
                width: 100%;
            }
            
            .share-buttons {
                flex-direction: column;
            }
            
            .share-btn {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .project-detail-container {
                padding: 0 15px;
            }
            
            .project-header {
                padding: 25px 20px;
            }
            
            .project-header h1 {
                font-size: 1.5rem;
            }
            
            .main-content, .sidebar {
                padding: 20px;
            }
            
            .chat-header {
                padding: 15px 20px;
            }
            
            .chat-messages-container {
                padding: 20px;
            }
            
            .modal-body {
                padding: 20px;
            }
            
            .modal-btn {
                padding: 10px 20px;
            }
        }
    </style>
</head>
<body>

<!-- Navigation -->
<nav class="navbar">
    <div class="container navbar-content">
        <div class="navbar-left">
            <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle menu">
                <i class="fas fa-bars"></i>
            </button>
            <a href="index.php" class="nav-brand">We<span>Connect</span></a>
        </div>

        <div class="nav-menu" id="navMenu">
            <a href="index.php?action=projects" class="nav-link">
                <i class="fas fa-project-diagram"></i>
                <span>Projets</span>
            </a>
            <a href="index.php?action=fil_actualite" class="nav-link">
                <i class="fas fa-comments"></i>
                <span>Forum</span>
            </a>
            <a href="index.php?action=blog" class="nav-link">
                <i class="fas fa-blog"></i>
                <span>Blog</span>
            </a>
        </div>

        <div class="nav-actions">
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="index.php?action=logout" class="btn btn-secondary btn-sm">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            <?php else: ?>
                <a href="index.php?action=login" class="nav-link">
                    <span>Login</span>
                </a>
                <a href="index.php?action=register" class="btn btn-primary btn-sm">
                    <i class="fas fa-user-plus"></i>
                    <span>S'inscrire</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="project-detail-container">
    <a href="index.php?action=projects" class="btn-back fade-in">
        <i class="fas fa-arrow-left"></i> Retour aux projets
    </a>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success fade-in">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error fade-in">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>
    
    <div class="project-header fade-in">
        <h1><?php echo htmlspecialchars($project['titre']); ?></h1>
        <div class="project-meta">
            <div class="meta-item">
                <i class="fas fa-user"></i>
                <span><?php echo htmlspecialchars(($project['first_name'] ?? '') . ' ' . ($project['last_name'] ?? '')); ?></span>
            </div>
            <div class="meta-item">
                <i class="fas fa-map-marker-alt"></i>
                <span><?php echo htmlspecialchars($project['localisation'] ?? 'Non spécifié'); ?></span>
            </div>
            <div class="meta-item">
                <i class="fas fa-tag"></i>
                <span><?php echo htmlspecialchars($project['categorie'] ?? 'Non catégorisé'); ?></span>
            </div>
            <div class="meta-item">
                <i class="fas fa-calendar"></i>
                <span>
                    <?php 
                    if ($project['date_debut']) {
                        echo date('d/m/Y', strtotime($project['date_debut']));
                        if ($project['date_fin']) {
                            echo ' - ' . date('d/m/Y', strtotime($project['date_fin']));
                        }
                    } else {
                        echo 'Dates flexibles';
                    }
                    ?>
                </span>
            </div>
        </div>
    </div>
    
    <div class="project-content">
        <div class="main-content fade-in" style="animation-delay: 0.1s">
            <h2 class="section-title">
                <i class="fas fa-align-left"></i>
                Description du Projet
            </h2>
            <p style="color: var(--gray-dark); line-height: 1.8; font-size: 1.05rem;"><?php echo nl2br(htmlspecialchars($project['description'] ?? 'Aucune description disponible.')); ?></p>
            
            <?php if (!empty($tasks)): ?>
            <h2 class="section-title" style="margin-top: 40px;">
                <i class="fas fa-tasks"></i>
                Tâches du Projet
            </h2>
            <ul class="task-list">
                <?php foreach ($tasks as $task): ?>
                <li class="task-item">
                    <h4><?php echo htmlspecialchars($task['titre'] ?? $task['nom_tache'] ?? 'Tâche'); ?></h4>
                    <?php if (!empty($task['description'])): ?>
                    <p><?php echo htmlspecialchars($task['description']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($task['first_name'])): ?>
                    <p><strong>Assignée à:</strong> <?php echo htmlspecialchars($task['first_name'] . ' ' . ($task['last_name'] ?? '')); ?></p>
                    <?php endif; ?>
                    <p><strong>Statut:</strong> 
                        <span style="color: var(--pistachio-dark); font-weight: 600;">
                            <?php echo htmlspecialchars($task['statut'] ?? 'En attente'); ?>
                        </span>
                    </p>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
            
            <!-- CHAT SECTION -->
            <section class="chat-section fade-in" style="animation-delay: 0.2s">
                <div class="chat-header">
                    <h3><i class="fas fa-comments"></i> Chat du Projet</h3>
                    <div class="participant-badge">
                        <i class="fas fa-users"></i> <?php echo $participantsCount; ?> participants
                    </div>
                </div>
                
                <?php if ($isParticipating): ?>
                    <!-- Chat for participants -->
                    <div class="chat-messages-container" id="chatMessages">
                        <?php if (!empty($chatMessages)): ?>
                            <?php foreach($chatMessages as $message): ?>
                                <div class="chat-message <?php echo $message['user_id'] == $_SESSION['user_id'] ? 'current-user' : 'other-user'; ?>" 
                                     data-message-id="<?php echo $message['id']; ?>">
                                    <div class="message-header">
                                        <span class="message-sender">
                                            <?php echo htmlspecialchars($message['first_name'] . ' ' . $message['last_name']); ?>
                                        </span>
                                        <span class="message-time">
                                            <?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?>
                                        </span>
                                    </div>
                                    <div class="message-content">
                                        <div class="message-text">
                                            <?php echo htmlspecialchars($message['message']); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-messages">
                                <i class="fas fa-comment-slash"></i>
                                <h4>Aucun message pour le moment</h4>
                                <p>Soyez le premier à envoyer un message !</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <form method="POST" class="chat-input-container">
                        <div class="chat-input-form">
                            <input type="text" 
                                   name="message" 
                                   class="chat-input" 
                                   placeholder="Écrivez votre message..." 
                                   required
                                   autocomplete="off">
                            <button type="submit" name="send_message" class="chat-submit-btn">
                                <i class="fas fa-paper-plane"></i> Envoyer
                            </button>
                        </div>
                    </form>
                <?php elseif (isset($_SESSION['user_id'])): ?>
                    <!-- User logged in but not participating -->
                    <div class="chat-login-prompt">
                        <i class="fas fa-comment-slash"></i>
                        <h4>Vous ne participez pas encore à ce projet</h4>
                        <p>Participez au projet pour accéder au chat et communiquer avec les autres participants.</p>
                        <?php if (!$isParticipating): ?>
                        <form method="POST" action="index.php?action=participate_project" style="margin-top: 15px;">
                            <input type="hidden" name="project_id" value="<?php echo $projectId; ?>">
                            <button type="submit" class="btn-participate">
                                <i class="fas fa-hand-holding-heart"></i> Participer au projet
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <!-- User not logged in -->
                    <div class="chat-login-prompt">
                        <i class="fas fa-sign-in-alt"></i>
                        <h4>Connectez-vous pour participer au chat</h4>
                        <p>Vous devez être connecté et participer au projet pour accéder au chat.</p>
                        <a href="index.php?action=login" class="btn-participate">
                            <i class="fas fa-sign-in-alt"></i> Se connecter
                        </a>
                    </div>
                <?php endif; ?>
            </section>
        </div>
        
        <div class="sidebar fade-in" style="animation-delay: 0.15s">
            <h3 class="section-title">
                <i class="fas fa-info-circle"></i>
                Informations
            </h3>
            
            <div style="margin-bottom: 25px; padding: 15px; background: var(--pistachio-transparent); border-radius: 12px;">
                <strong style="color: var(--pistachio-dark); display: block; margin-bottom: 8px;">Statut:</strong>
                <span style="color: var(--pistachio); font-weight: 600; font-size: 1.1rem;">
                    <?php echo htmlspecialchars(ucfirst($project['statut'] ?? 'disponible')); ?>
                </span>
            </div>
            
            <?php if (!empty($project['budget'])): ?>
            <div style="margin-bottom: 25px; padding: 15px; background: var(--pistachio-transparent); border-radius: 12px;">
                <strong style="color: var(--pistachio-dark); display: block; margin-bottom: 8px;">Budget:</strong>
                <span style="color: var(--pistachio); font-weight: 600; font-size: 1.1rem;">
                    <?php echo number_format($project['budget'], 2); ?> TND
                </span>
            </div>
            <?php endif; ?>
            
            <div style="margin-bottom: 25px; padding: 15px; background: var(--pistachio-transparent); border-radius: 12px;">
                <strong style="color: var(--pistachio-dark); display: block; margin-bottom: 8px;">Date de création:</strong>
                <span style="color: var(--gray-dark); font-size: 1rem;">
                    <?php echo date('d/m/Y', strtotime($project['created_at'])); ?>
                </span>
            </div>
            
            <div style="margin-bottom: 25px; padding: 15px; background: var(--pistachio-transparent); border-radius: 12px;">
                <strong style="color: var(--pistachio-dark); display: block; margin-bottom: 8px;">Participants:</strong>
                <span style="color: var(--pistachio); font-weight: 600; font-size: 1.1rem;">
                    <?php echo $participantsCount; ?> participant<?php echo $participantsCount > 1 ? 's' : ''; ?>
                </span>
            </div>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($isParticipating): ?>
                    <!-- Already participating -->
                    <div style="background: var(--pistachio-soft); padding: 20px; border-radius: 12px; margin-bottom: 20px; border-left: 4px solid var(--pistachio);">
                        <p style="color: var(--pistachio-dark); font-weight: 600; margin: 0; display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-check-circle"></i> Vous participez déjà à ce projet
                        </p>
                    </div>
                    <form method="POST" action="index.php?action=leave_project" onsubmit="return confirmLeaveProject();">
                        <input type="hidden" name="project_id" value="<?php echo $projectId; ?>">
                        <button type="submit" class="btn-participate danger">
                            <i class="fas fa-sign-out-alt"></i>
                            Quitter le projet
                        </button>
                    </form>
                <?php else: ?>
                    <!-- Not participating yet -->
                    <form method="POST" action="index.php?action=participate_project">
                        <input type="hidden" name="project_id" value="<?php echo $projectId; ?>">
                        <button type="submit" class="btn-participate">
                            <i class="fas fa-hand-holding-heart"></i>
                            Participer au projet
                        </button>
                    </form>
                <?php endif; ?>
            <?php else: ?>
            <a href="index.php?action=login" class="btn-participate">
                <i class="fas fa-sign-in-alt"></i>
                Connectez-vous pour participer
            </a>
            <?php endif; ?>
            
            <!-- SHARE BUTTONS -->
            <div class="share-container">
                <span class="share-title">Partager ce projet</span>
                <div class="share-buttons">
                    <button class="share-btn facebook" id="shareFbBtn" title="Partager sur Facebook">
                        <i class="fab fa-facebook-f"></i>
                        Facebook
                    </button>
                    <button class="share-btn instagram" id="shareIgBtn" title="Partager sur Instagram">
                        <i class="fab fa-instagram"></i>
                        Instagram
                    </button>
                    <button class="share-btn tiktok" id="shareTiktokBtn" title="Partager sur TikTok">
                        <i class="fab fa-tiktok"></i>
                        TikTok
                    </button>
                    <button class="share-btn whatsapp" id="shareWhatsappBtn" title="Partager sur WhatsApp">
                        <i class="fab fa-whatsapp"></i>
                        WhatsApp
                    </button>
                </div>
            </div>
            
            <!-- Participants List -->
            <?php if (!empty($participants)): ?>
            <h3 class="section-title" style="margin-top: 30px;">
                <i class="fas fa-users"></i>
                Participants
            </h3>
            <div class="participants-list">
                <?php foreach ($participants as $participant): ?>
                <div class="participant-item">
                    <div class="participant-avatar">
                        <?php echo strtoupper(substr($participant['first_name'], 0, 1)); ?>
                    </div>
                    <div class="participant-info">
                        <div class="participant-name">
                            <?php echo htmlspecialchars($participant['first_name'] . ' ' . $participant['last_name']); ?>
                        </div>
                        <div class="participant-date">
                            <?php echo date('d/m/Y', strtotime($participant['date_participation'])); ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Share Modal -->
<div class="modal-overlay" id="shareModal">
  <div class="modal-content">
    <div class="modal-header">
        <h2><i class="fas fa-share-alt"></i> Partager le projet</h2>
        <button class="close-btn" id="closeShareModal">✕</button>
    </div>
    <div class="modal-body">
        <p class="modal-message">Partagez ce projet sur vos réseaux sociaux</p>
        
        <div class="share-link-container">
            <input type="text" readonly class="share-link" id="shareLink" 
                   value="<?php echo htmlspecialchars($currentUrl); ?>">
            <button class="copy-btn" id="copyLinkBtn">
                <i class="fas fa-copy"></i> Copier
            </button>
        </div>
        
        <div class="copy-success" id="copySuccess">
            <i class="fas fa-check-circle"></i>
            <span>Lien copié avec succès !</span>
        </div>
        
        <div class="share-buttons" style="margin-top: 20px;">
            <button class="share-btn facebook" id="modalFbBtn">
                <i class="fab fa-facebook-f"></i>
                Facebook
            </button>
            <button class="share-btn instagram" id="modalIgBtn">
                <i class="fab fa-instagram"></i>
                Instagram
            </button>
            <button class="share-btn tiktok" id="modalTiktokBtn">
                <i class="fab fa-tiktok"></i>
                TikTok
            </button>
            <button class="share-btn whatsapp" id="modalWhatsappBtn">
                <i class="fab fa-whatsapp"></i>
                WhatsApp
            </button>
        </div>
    </div>
  </div>
</div>

<?php include 'layouts/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const navMenu = document.getElementById('navMenu');
    
    if (mobileMenuToggle && navMenu) {
        mobileMenuToggle.addEventListener('click', function() {
            navMenu.classList.toggle('active');
        });
    }
    
    // Chat auto-scroll
    const chatMessagesContainer = document.getElementById('chatMessages');
    if (chatMessagesContainer) {
        chatMessagesContainer.scrollTop = chatMessagesContainer.scrollHeight;
    }
    
    // Share functionality
    const shareModal = document.getElementById('shareModal');
    const closeShareModal = document.getElementById('closeShareModal');
    const copyLinkBtn = document.getElementById('copyLinkBtn');
    const copySuccess = document.getElementById('copySuccess');
    
    // Share buttons
    const shareFbBtn = document.getElementById('shareFbBtn');
    const shareIgBtn = document.getElementById('shareIgBtn');
    const shareTiktokBtn = document.getElementById('shareTiktokBtn');
    const shareWhatsappBtn = document.getElementById('shareWhatsappBtn');
    
    const modalFbBtn = document.getElementById('modalFbBtn');
    const modalIgBtn = document.getElementById('modalIgBtn');
    const modalTiktokBtn = document.getElementById('modalTiktokBtn');
    const modalWhatsappBtn = document.getElementById('modalWhatsappBtn');
    
    // Function to get share data
    function getShareData() {
        const projectTitle = "<?php echo htmlspecialchars($project['titre']); ?>";
        const projectUrl = "<?php echo htmlspecialchars($currentUrl); ?>";
        const projectDesc = "<?php echo htmlspecialchars(substr($project['description'] ?? '', 0, 150)); ?>" + '...';
        const shareText = `Découvrez "${projectTitle}" sur WeConnect\n\n${projectDesc}\n\n${projectUrl}\n\n<?php echo $shareHashtags; ?>`;
        
        return {
            url: encodeURIComponent(projectUrl),
            title: encodeURIComponent(projectTitle),
            text: encodeURIComponent(shareText),
            fullText: encodeURIComponent(shareText),
            desc: encodeURIComponent(projectDesc)
        };
    }
    
    // Share on Facebook
    function shareOnFacebook() {
        const shareData = getShareData();
        const fbUrl = `https://www.facebook.com/sharer/sharer.php?u=${shareData.url}&quote=${shareData.text}`;
        openShareWindow(fbUrl, 600, 400, 'Partager sur Facebook');
    }
    
    // Share on Instagram
    function shareOnInstagram() {
        openShareModal();
        setTimeout(() => {
            alert("💡 Pour partager sur Instagram :\n\n" +
                  "1. Copiez le lien ci-dessus avec le bouton 'Copier'\n" +
                  "2. Ouvrez l'application Instagram\n" +
                  "3. Créez un nouveau post ou story\n" +
                  "4. Collez le lien dans votre description\n" +
                  "5. Ajoutez les hashtags: <?php echo $shareHashtags; ?>\n\n" +
                  "📱 Astuce : Vous pouvez aussi prendre une capture d'écran de cette page !");
        }, 300);
    }
    
    // Share on TikTok
    function shareOnTiktok() {
        openShareModal();
        setTimeout(() => {
            alert("🎵 Pour partager sur TikTok :\n\n" +
                  "1. Copiez le lien ci-dessus avec le bouton 'Copier'\n" +
                  "2. Ouvrez l'application TikTok\n" +
                  "3. Créez une nouvelle vidéo\n" +
                  "4. Collez le lien dans votre description\n" +
                  "5. Ajoutez les hashtags: <?php echo $shareHashtags; ?>\n\n" +
                  "📱 Astuce : Créez un TikTok montrant ce projet intéressant !");
        }, 300);
    }
    
    // Share on WhatsApp
    function shareOnWhatsapp() {
        const shareData = getShareData();
        const whatsappUrl = `https://wa.me/?text=${shareData.fullText}`;
        openShareWindow(whatsappUrl, 600, 400, 'Partager sur WhatsApp');
    }
    
    // Open share window
    function openShareWindow(url, width, height, title) {
        const left = (window.innerWidth - width) / 2;
        const top = (window.innerHeight - height) / 2;
        
        window.open(url, title, 
            `width=${width},height=${height},left=${left},top=${top},scrollbars=yes,resizable=yes`);
    }
    
    // Open share modal
    function openShareModal() {
        shareModal.style.display = 'flex';
        copySuccess.style.display = 'none';
    }
    
    // Close share modal
    function closeShareModalFunc() {
        shareModal.style.display = 'none';
        copySuccess.style.display = 'none';
    }
    
    // Close modal
    if (closeShareModal) {
        closeShareModal.addEventListener('click', closeShareModalFunc);
    }
    
    // Copy link
    if (copyLinkBtn) {
        copyLinkBtn.addEventListener('click', function() {
            const shareLink = document.getElementById('shareLink');
            
            shareLink.select();
            shareLink.setSelectionRange(0, 99999);
            
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(shareLink.value)
                    .then(() => showCopySuccess())
                    .catch(() => useFallbackCopy());
            } else {
                useFallbackCopy();
            }
            
            function useFallbackCopy() {
                try {
                    document.execCommand('copy');
                    showCopySuccess();
                } catch (err) {
                    alert('Impossible de copier le lien. Veuillez le sélectionner et copier manuellement (Ctrl+C).');
                }
            }
            
            function showCopySuccess() {
                copyLinkBtn.innerHTML = '<i class="fas fa-check"></i> Copié';
                copySuccess.style.display = 'flex';
                
                setTimeout(() => {
                    copyLinkBtn.innerHTML = '<i class="fas fa-copy"></i> Copier';
                    copySuccess.style.display = 'none';
                }, 3000);
            }
        });
    }
    
    // Share button events
    if (shareFbBtn) shareFbBtn.addEventListener('click', function(e) {
        e.preventDefault();
        shareOnFacebook();
    });
    
    if (shareIgBtn) shareIgBtn.addEventListener('click', function(e) {
        e.preventDefault();
        shareOnInstagram();
    });
    
    if (shareTiktokBtn) shareTiktokBtn.addEventListener('click', function(e) {
        e.preventDefault();
        shareOnTiktok();
    });
    
    if (shareWhatsappBtn) shareWhatsappBtn.addEventListener('click', function(e) {
        e.preventDefault();
        shareOnWhatsapp();
    });
    
    // Modal share buttons
    if (modalFbBtn) modalFbBtn.addEventListener('click', function(e) {
        e.preventDefault();
        shareOnFacebook();
    });
    
    if (modalIgBtn) modalIgBtn.addEventListener('click', function(e) {
        e.preventDefault();
        shareOnInstagram();
    });
    
    if (modalTiktokBtn) modalTiktokBtn.addEventListener('click', function(e) {
        e.preventDefault();
        shareOnTiktok();
    });
    
    if (modalWhatsappBtn) modalWhatsappBtn.addEventListener('click', function(e) {
        e.preventDefault();
        shareOnWhatsapp();
    });
    
    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
        if (event.target === shareModal) {
            closeShareModalFunc();
        }
    });
    
    // Confirm leave project
    function confirmLeaveProject() {
        return confirm('Êtes-vous sûr de vouloir quitter ce projet ?');
    }
    
    <?php if ($isParticipating): ?>
    // Auto-refresh chat messages every 5 seconds
    setInterval(function() {
        fetch('get_messages.php?project_id=<?php echo $projectId; ?>&last_id=' + getLastMessageId())
            .then(response => response.json())
            .then(data => {
                if (data.messages && data.messages.length > 0) {
                    data.messages.forEach(msg => {
                        addMessage(msg);
                    });
                    if (chatMessagesContainer) {
                        chatMessagesContainer.scrollTop = chatMessagesContainer.scrollHeight;
                    }
                }
            })
            .catch(error => console.error('Erreur de rafraîchissement:', error));
    }, 5000);
    
    function getLastMessageId() {
        const messages = document.querySelectorAll('.chat-message');
        if (messages.length > 0) {
            const lastMessage = messages[messages.length - 1];
            return lastMessage.dataset.messageId || 0;
        }
        return 0;
    }
    
    function addMessage(message) {
        if (!chatMessagesContainer) return;
        
        const isCurrentUser = message.user_id == <?php echo $_SESSION['user_id'] ?? 0; ?>;
        const time = new Date(message.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        
        const messageDiv = document.createElement('div');
        messageDiv.className = 'chat-message ' + (isCurrentUser ? 'current-user' : 'other-user');
        messageDiv.dataset.messageId = message.id;
        
        messageDiv.innerHTML = `
            <div class="message-header">
                <span class="message-sender">
                    ${escapeHtml(message.first_name)} ${escapeHtml(message.last_name)}
                </span>
                <span class="message-time">
                    ${time}
                </span>
            </div>
            <div class="message-content">
                <div class="message-text">
                    ${escapeHtml(message.message)}
                </div>
            </div>
        `;
        
        chatMessagesContainer.appendChild(messageDiv);
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    <?php endif; ?>
});
</script>

</body>
</html>