<?php
require('../../config.php');

if (!isset($_GET['id'], $_GET['type'])) {
    http_response_code(400);
    exit('Paramètres manquants');
}

$article_id = (int) $_GET['id'];
$type = $_GET['type'];

$allowed = [
    'share' => 'partages_blog',
    'read'  => 'lectures_blog',
];

if (!isset($allowed[$type])) {
    http_response_code(400);
    exit('Type invalide');
}

$column = $allowed[$type];

try {
    $stmt = $pdo->prepare("UPDATE blogs SET $column = $column + 1 WHERE id_blog = ?");
    $stmt->execute([$article_id]);
    echo 'ok';
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Erreur';
}