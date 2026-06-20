<?php
header('Content-Type: application/json');

// Activer l'affichage des erreurs pour le développement
error_reporting(E_ALL);
ini_set('display_errors', 0); // Mettre à 0 en production

//  Charger la connexion PDO
require('../../config.php'); 
// ==> IMPORTANT : ne pas mettre le require dans un try

try {

    // Vérifier que la requête est en POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Méthode non autorisée');
    }

    // Récupérer et valider les données
    $id_blog = isset($_POST['id_blog']) ? intval($_POST['id_blog']) : 0;
    $auteur = isset($_POST['auteur']) ? trim($_POST['auteur']) : '';
    $contenu = isset($_POST['contenu']) ? trim($_POST['contenu']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : null;

    // Validation
    if ($id_blog <= 0) throw new Exception('ID du blog invalide');
    if (empty($auteur)) throw new Exception('Le nom est obligatoire');
    if (strlen($auteur) > 100) throw new Exception('Le nom est trop long (max 100 caractères)');
    if (empty($contenu)) throw new Exception('Le commentaire est obligatoire');
    if (strlen($contenu) > 1000) throw new Exception('Le commentaire est trop long (max 1000 caractères)');
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Email invalide');
    }

    // Vérifier que l'article existe et est publié
    $stmtCheck = $pdo->prepare("SELECT id_blog FROM blogs WHERE id_blog = ? AND est_publie_blog = 1");
    $stmtCheck->execute([$id_blog]);
    if (!$stmtCheck->fetch()) throw new Exception('Article non trouvé');

    // Statut du commentaire
    $statut = 'en_attente'; // ou 'approuvé'

    // Insertion du commentaire
    $stmt = $pdo->prepare("
        INSERT INTO commentaire 
        (id_blog, auteur_comment, contenu_comment, statut_comment, date_creation_comment) 
        VALUES (?, ?, ?, ?, NOW())
    ");

    $stmt->execute([$id_blog, $auteur, $contenu, $statut]);

    $commentaire_id = $pdo->lastInsertId();

    // Réponse JSON
    $response = [
        'success' => true,
        'message' => $statut === 'approuvé'
            ? 'Commentaire publié avec succès !'
            : 'Votre commentaire a été soumis et est en attente de modération.',
        'commentaire_id' => $commentaire_id
    ];

    echo json_encode($response);

} catch (PDOException $e) {

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => "Erreur lors de l'enregistrement du commentaire"
    ]);

    error_log('Erreur DB commentaire : ' . $e->getMessage());

} catch (Exception $e) {

    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
