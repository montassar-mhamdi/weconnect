<?php
// like.php
require('../../config.php'); // même require que dans article.php

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: blog.php');
    exit;
}

$id_blog = (int) $_GET['id'];
$ip_user = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

// Vérifier que l'article existe et est publié
$stmt = $pdo->prepare("SELECT id_blog FROM blogs WHERE id_blog = ? AND est_publie_blog = 1");
$stmt->execute([$id_blog]);
$article = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$article) {
    header('Location: blog.php');
    exit;
}

try {
    // L'utilisateur a-t-il déjà liké cet article ?
    $stmt = $pdo->prepare("SELECT id_like FROM blog_likes WHERE id_blog = ? AND ip_user = ?");
    $stmt->execute([$id_blog, $ip_user]);
    $alreadyLiked = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($alreadyLiked) {
        // Déjà liké → on supprime (unlike)
        $stmt = $pdo->prepare("DELETE FROM blog_likes WHERE id_blog = ? AND ip_user = ?");
        $stmt->execute([$id_blog, $ip_user]);
    } else {
        // Pas encore liké → on ajoute
        $stmt = $pdo->prepare("INSERT INTO blog_likes (id_blog, ip_user) VALUES (?, ?)");
        $stmt->execute([$id_blog, $ip_user]);
    }
} catch (PDOException $e) {
    error_log('Erreur like: ' . $e->getMessage());
}

// Retour à l'article
header('Location: article.php?id=' . $id_blog);
exit;