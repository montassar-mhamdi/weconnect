<?php
session_start();
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../controllers/projectcontroller.php';

header('Content-Type: application/json');

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Non authentifié']);
    exit;
}

// Récupérer les paramètres
$projectId = $_GET['project_id'] ?? 0;
$lastId = $_GET['last_id'] ?? 0;

if (!$projectId) {
    echo json_encode(['error' => 'ID de projet manquant']);
    exit;
}

// Initialiser le contrôleur
$projectController = new ProjectController();

// Vérifier la participation
$isParticipating = $projectController->checkUserParticipation($projectId, $_SESSION['user_id']);
if (!$isParticipating) {
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

// Récupérer les nouveaux messages
try {
    $sql = "SELECT cm.*, u.first_name, u.last_name 
            FROM chat_messages cm 
            JOIN users u ON cm.user_id = u.id 
            WHERE cm.projet_id = ? AND cm.id > ? 
            ORDER BY cm.created_at ASC";
    
    $stmt = $projectController->conn->prepare($sql);
    $stmt->execute([$projectId, $lastId]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['messages' => $messages]);
} catch (PDOException $e) {
    error_log("Erreur get_messages: " . $e->getMessage());
    echo json_encode(['error' => 'Erreur serveur']);
}
?>