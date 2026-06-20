<?php
// Controllers and session already loaded by index.php router
// This is an API endpoint for participation actions

// Ensure JSON response
header('Content-Type: application/json');

try {
    
    $propositionController = new PropositionController();
    $userId = $_SESSION['user_id'] ?? null;

    // Handle POST request
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? 'join';
        $propositionId = isset($_POST['proposition_id']) ? (int)$_POST['proposition_id'] : 0;

        if ($propositionId <= 0) {
            throw new Exception("ID de proposition invalide.");
        }

        if ($action === 'join') {
            // Join Proposition
            $participantData = [
                'nom'       => trim($_POST['nom'] ?? ''),
                'prenom'    => trim($_POST['prenom'] ?? ''),
                'email'     => trim($_POST['email'] ?? ''),
                'telephone' => trim($_POST['telephone'] ?? ''),
                'lieu'      => trim($_POST['lieu'] ?? ''),
                'age'       => isset($_POST['age']) && $_POST['age'] !== '' ? (int)$_POST['age'] : null
            ];

            // Validation
            if (empty($participantData['nom']) || empty($participantData['prenom']) || empty($participantData['email'])) {
                throw new Exception("Veuillez remplir tous les champs obligatoires.");
            }
            if (!filter_var($participantData['email'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Email invalide.");
            }

            $result = $propositionController->joinProposition($propositionId, $participantData, $userId);
            
            echo json_encode($result);
            exit;

        } elseif ($action === 'leave') {
            // Leave Proposition
            $result = $propositionController->leaveProposition($propositionId, $userId);
            echo json_encode($result);
            exit;
        }
    }

    throw new Exception("Action non valide.");

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}
?>
