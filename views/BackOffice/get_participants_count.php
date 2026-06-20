<?php
header('Content-Type: application/json');

require_once '../../models/projectmodel.php';

$projectId = $_GET['project_id'] ?? null;

if (!$projectId) {
    echo json_encode(['count' => 0]);
    exit;
}

try {
    $projectModel = new Project();
    $count = $projectModel->getParticipantsCount($projectId);
    echo json_encode(['count' => $count]);
} catch (Exception $e) {
    error_log("Error getting participants count: " . $e->getMessage());
    echo json_encode(['count' => 0, 'error' => $e->getMessage()]);
}
?>
