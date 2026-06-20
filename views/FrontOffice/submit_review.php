<?php
// Controllers and session already loaded by index.php router
// This is an API endpoint for review submission

// Debug flags
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Ensure JSON response
header('Content-Type: application/json');

try {
    
    $reviewController = new ReviewController();
    $userId = $_SESSION['user_id'] ?? null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        if (!$userId) {
            throw new Exception("Vous devez être connecté pour effectuer cette action.");
        }

        if ($action === 'add_review') {
            $propositionId = isset($_POST['proposition_id']) ? (int)$_POST['proposition_id'] : 0;
            $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
            $comment = trim($_POST['comment'] ?? '');

            $result = $reviewController->addReview($userId, $propositionId, $rating, $comment);
            echo json_encode($result);
            exit;
        }
    }

    throw new Exception("Action non valide.");

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}
