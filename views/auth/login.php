<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - WeConnect</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="assets/js/validation.js" defer></script>
</head>
<body>

<header class="auth-header">
    <div class="container">
        <div class="auth-nav">
            <a href="index.php" class="logo-link">
                <h1>WeConnect</h1>
                <span class="tagline">Paix & Inclusion</span>
            </a>
            <a href="index.php" class="back-home">
                <i class="fas fa-arrow-left"></i> Retour à l'accueil
            </a>
        </div>
    </div>
</header>

<div class="auth-container">
    <div class="auth-wrapper">

        <div class="auth-illustration">
            <div class="illustration-content">
                <i class="fas fa-hands-helping"></i>
                <h2>Bienvenue sur WeConnect</h2>
                <p>Connectez-vous pour continuer votre mission de solidarité.</p>
            </div>
        </div>

        <div class="auth-form-section">
            <div class="auth-form-container">

                <div class="form-header">
                    <h2>Connexion</h2>
                    <p>Ravi de vous revoir !</p>
                </div>

                <div id="message-container">
                    <?php if(isset($_SESSION['error'])): ?>
                        <div class="message message-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        </div>
                    <?php endif; ?>

                    <?php if(isset($_SESSION['success'])): ?>
                        <div class="message message-success">
                            <i class="fas fa-check-circle"></i>
                            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <form id="loginForm" class="auth-form" method="POST" action="index.php?action=login" novalidate>

                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i>
                            Adresse email
                        </label>
                        <input type="text" id="email" name="email" placeholder="exemple@email.com" autocomplete="email">
                        <span class="validation-message" id="email_message"></span>
                    </div>

                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i>
                            Mot de passe
                        </label>
                        <div class="password-wrapper">
                            <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password">
                            <button type="button" class="toggle-password" data-target="password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <span class="validation-message" id="password_message"></span>
                    </div>

                    <!-- ========================================
                         CAPTCHA SECTION - NOUVEAU
                         ======================================== -->
                    <div class="form-group">
                        <label for="captcha">
                            <i class="fas fa-shield-alt"></i>
                            Code de sécurité
                        </label>
                        <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">
                            <img src="captcha.php" alt="Captcha" id="captcha-image" style="border: 1px solid #ddd; border-radius: 5px; height: 60px;">
                            <button type="button" onclick="refreshCaptcha()" style="padding: 10px; border: none; background: #93C572; color: white; border-radius: 5px; cursor: pointer;">
                                <i class="fas fa-redo"></i> Recharger
                            </button>
                        </div>
                        <input type="text" id="captcha" name="captcha" placeholder="Entrez le code ci-dessus" maxlength="6" required>
                        <span class="validation-message" id="captcha_message"></span>
                    </div>
                    <!-- ======================================== -->

                    <button type="submit" class="btn btn-primary btn-full">
                        <span>Se connecter</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>

                    <div class="form-footer">
                        <p>Vous n'avez pas de compte ? <a href="index.php?action=register">Créer un compte</a></p>
                    </div>

                </form>

            </div>
        </div>

    </div>
</div>

<!-- ========================================
     SCRIPT POUR RECHARGER LE CAPTCHA
     ======================================== -->
<script>
function refreshCaptcha() {
    // Ajouter un timestamp pour forcer le rechargement
    document.getElementById('captcha-image').src = 'captcha.php?' + Date.now();
}
</script>

<!-- ========================================
     CHATBOT WECONNECT
     ======================================== -->
<div id="chatbot-container">
    <div id="chatbot-toggle" onclick="toggleChatbot()">
        <i class="fas fa-comments"></i>
    </div>
    
    <div id="chatbot-window" style="display: none;">
        <div id="chatbot-header">
            <div>
                <strong>Assistant WeConnect</strong>
                <small>Toujours là pour vous inspirer</small>
            </div>
            <button onclick="toggleChatbot()" style="background: none; border: none; color: white; cursor: pointer; font-size: 20px;">×</button>
        </div>
        
        <div id="chatbot-messages">
            <div class="bot-message">
                👋 Bienvenue ! Je suis l'assistant WeConnect. Posez-moi des questions sur notre mission de solidarité !
            </div>
        </div>
        
        <div id="chatbot-input-container">
            <input type="text" id="chatbot-input" placeholder="Posez votre question..." onkeypress="handleChatbotEnter(event)">
            <button onclick="sendChatbotMessage()">
                <i class="fas fa-paper-plane"></i>
            </button>
        </div>
    </div>
</div>

<style>
#chatbot-container { position: fixed; bottom: 20px; right: 20px; z-index: 9999; }
#chatbot-toggle { width: 60px; height: 60px; background: linear-gradient(135deg, #93C572 0%, #7AB055 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 4px 15px rgba(147, 197, 114, 0.4); transition: all 0.3s ease; }
#chatbot-toggle:hover { transform: scale(1.1); box-shadow: 0 6px 20px rgba(147, 197, 114, 0.6); }
#chatbot-toggle i { color: white; font-size: 28px; }
#chatbot-window { position: absolute; bottom: 80px; right: 0; width: 350px; height: 500px; background: white; border-radius: 15px; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2); display: flex; flex-direction: column; overflow: hidden; }
#chatbot-header { background: linear-gradient(135deg, #93C572 0%, #7AB055 100%); color: white; padding: 15px; display: flex; justify-content: space-between; align-items: center; }
#chatbot-header strong { display: block; font-size: 16px; }
#chatbot-header small { display: block; font-size: 12px; opacity: 0.9; }
#chatbot-messages { flex: 1; padding: 15px; overflow-y: auto; background: #f8f9fa; }
.bot-message, .user-message { margin-bottom: 12px; padding: 10px 15px; border-radius: 12px; max-width: 80%; word-wrap: break-word; animation: slideIn 0.3s ease; }
.bot-message { background: white; color: #333; border: 1px solid #e0e0e0; margin-right: auto; }
.user-message { background: linear-gradient(135deg, #93C572 0%, #7AB055 100%); color: white; margin-left: auto; text-align: right; }
@keyframes slideIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
#chatbot-input-container { display: flex; padding: 15px; background: white; border-top: 1px solid #e0e0e0; }
#chatbot-input { flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 20px; outline: none; font-size: 14px; }
#chatbot-input:focus { border-color: #93C572; }
#chatbot-input-container button { margin-left: 10px; width: 40px; height: 40px; background: linear-gradient(135deg, #93C572 0%, #7AB055 100%); border: none; border-radius: 50%; color: white; cursor: pointer; transition: all 0.3s ease; }
#chatbot-input-container button:hover { transform: scale(1.1); }
@media (max-width: 768px) { #chatbot-window { width: 300px; height: 450px; } }
</style>

<script src="assets/js/chatbot.js"></script>

</body>
</html>