<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification 2FA - WeConnect</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<header class="auth-header">
    <div class="container">
        <div class="auth-nav">
            <a href="index.php" class="logo-link">
                <h1>WeConnect</h1>
                <span class="tagline">Paix & Inclusion</span>
            </a>
        </div>
    </div>
</header>

<div class="auth-container">
    <div class="auth-wrapper">

        <div class="auth-illustration">
            <div class="illustration-content">
                <i class="fas fa-shield-alt"></i>
                <h2>Vérification de sécurité</h2>
                <p>Nous avons envoyé un code à votre adresse email pour sécuriser votre connexion.</p>
            </div>
        </div>

        <div class="auth-form-section">
            <div class="auth-form-container">

                <div class="form-header">
                    <h2>Code de vérification</h2>
                    <p>Entrez le code à 6 chiffres envoyé à <strong><?php echo htmlspecialchars($_SESSION['temp_user_email']); ?></strong></p>
                </div>

                <div id="message-container">
                    <?php if(isset($_SESSION['error'])): ?>
                        <div class="message message-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <form id="verify2FAForm" class="auth-form" method="POST" action="index.php?action=verify_2fa" novalidate>

                    <div class="form-group">
                        <label for="code_2fa">
                            <i class="fas fa-key"></i>
                            Code de vérification
                        </label>
                        <input 
                            type="text" 
                            id="code_2fa" 
                            name="code_2fa" 
                            placeholder="000000" 
                            maxlength="6" 
                            pattern="[0-9]{6}"
                            style="text-align: center; font-size: 24px; letter-spacing: 5px; font-weight: bold;"
                            required
                            autofocus>
                        <span class="validation-message" id="code_2fa_message"></span>
                        <small class="form-text">
                            <i class="fas fa-info-circle"></i> Le code expire dans 10 minutes
                        </small>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full">
                        <span>Vérifier le code</span>
                        <i class="fas fa-check"></i>
                    </button>

                    <div class="form-footer" style="text-align: center; margin-top: 20px;">
                        <p style="color: #666; font-size: 14px;">
                            <i class="fas fa-envelope"></i> Vous n'avez pas reçu le code ?
                        </p>
                        <p style="margin-top: 10px;">
                            <a href="index.php?action=logout" style="color: #93C572; text-decoration: none;">
                                <i class="fas fa-redo"></i> Réessayer la connexion
                            </a>
                        </p>
                    </div>

                </form>

                <!-- Timer countdown (optionnel) -->
                <div style="text-align: center; margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 10px;">
                    <p style="margin: 0; color: #666;">
                        <i class="fas fa-clock"></i> 
                        Temps restant : <span id="timer" style="font-weight: bold; color: #93C572;">10:00</span>
                    </p>
                </div>

            </div>
        </div>

    </div>
</div>

<!-- Script pour le timer countdown -->
<script>
// Timer de 10 minutes
let timeLeft = 600; // 10 minutes en secondes
const timerElement = document.getElementById('timer');

function updateTimer() {
    const minutes = Math.floor(timeLeft / 60);
    const seconds = timeLeft % 60;
    timerElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
    
    if (timeLeft <= 0) {
        timerElement.textContent = 'Expiré';
        timerElement.style.color = '#dc3545';
        clearInterval(timerInterval);
        
        // Afficher un message
        const messageContainer = document.getElementById('message-container');
        messageContainer.innerHTML = `
            <div class="message message-error">
                <i class="fas fa-exclamation-circle"></i>
                Le code a expiré. Veuillez vous reconnecter.
            </div>
        `;
        
        // Désactiver le formulaire
        document.getElementById('code_2fa').disabled = true;
        document.querySelector('button[type="submit"]').disabled = true;
    }
    
    timeLeft--;
}

const timerInterval = setInterval(updateTimer, 1000);

// Auto-focus sur l'input et sélection automatique
document.getElementById('code_2fa').focus();

// Validation en temps réel (uniquement des chiffres)
document.getElementById('code_2fa').addEventListener('input', function(e) {
    this.value = this.value.replace(/[^0-9]/g, '');
    
    // Auto-submit quand 6 chiffres sont entrés
    if (this.value.length === 6) {
        // Optionnel : soumettre automatiquement le formulaire
        // document.getElementById('verify2FAForm').submit();
    }
});
</script>

</body>
</html>