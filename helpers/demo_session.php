<?php

/**
 * Ensure demo-friendly session defaults so the module works without the
 * authentication feature being installed.
 *
 * @param array $overrides Optional default values, e.g. ['user_type' => 'citoyen']
 */
function bootstrapDemoSession(array $overrides = []): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $defaults = array_merge([
        'user_id' => 1,
        'user_name' => 'Utilisateur Démo',
        'first_name' => 'Utilisateur',
        'last_name' => 'Démo',
        'user_type' => 'admin',
    ], $overrides);

    foreach ($defaults as $key => $value) {
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = $value;
        }
    }
}
?>

