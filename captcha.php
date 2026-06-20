<?php
// Vérifier que GD est disponible
if (!extension_loaded('gd')) {
    die('GD extension not loaded');
}

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Générer le code
$characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$captcha_code = '';
for ($i = 0; $i < 6; $i++) {
    $captcha_code .= $characters[rand(0, strlen($characters) - 1)];
}

// Sauvegarder en session
$_SESSION['captcha_code'] = $captcha_code;
$_SESSION['captcha_time'] = time();

// Créer l'image
$width = 200;
$height = 60;

try {
    $image = imagecreatetruecolor($width, $height);
    
    if (!$image) {
        throw new Exception('Failed to create image');
    }

    // Couleurs
    $bg_color = imagecolorallocate($image, 255, 255, 255);
    $text_color = imagecolorallocate($image, 0, 0, 0);
    $line_color = imagecolorallocate($image, 200, 200, 200);

    // Fond blanc
    imagefilledrectangle($image, 0, 0, $width, $height, $bg_color);

    // Lignes de bruit
    for ($i = 0; $i < 3; $i++) {
        imageline($image, rand(0, $width), rand(0, $height), 
                  rand(0, $width), rand(0, $height), $line_color);
    }

    // Dessiner le texte
    $x_start = 20;
    for ($i = 0; $i < strlen($captcha_code); $i++) {
        $x = $x_start + ($i * 28);
        $y = rand(15, 25);
        imagestring($image, 5, $x, $y, $captcha_code[$i], $text_color);
    }

    // Headers
    header('Content-Type: image/png');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');

    // Générer l'image
    imagepng($image);
    imagedestroy($image);
    
} catch (Exception $e) {
    // En cas d'erreur, afficher un message
    header('Content-Type: text/plain');
    echo 'Error: ' . $e->getMessage();
}

exit;
?>