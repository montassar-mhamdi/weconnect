<?php
// ============================================
// CONFIGURATION : Choisissez UNE des deux options
// ============================================

// OPTION A : Si vous avez installé manuellement (dossier phpmailer/)
require_once __DIR__ . '/../phpmailer/PHPMailer.php';
require_once __DIR__ . '/../phpmailer/SMTP.php';
require_once __DIR__ . '/../phpmailer/Exception.php';


// OPTION B : Si vous avez utilisé Composer, commentez les 3 lignes ci-dessus
// et décommentez cette ligne :
// require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class MailService {
   
    private static $smtpHost = 'smtp.gmail.com';
    private static $smtpUsername = 'your-email@gmail.com';
    private static $smtpPassword = 'your-gmail-app-password';
    private static $fromEmail = 'your-email@gmail.com';         
    private static $fromName = 'WeConnect';

    /**
     * Get beautiful email header template with VIBRANT GREEN theme
     */
    private static function getEmailHeader($title, $icon = '🌟') {
        return "
        <!DOCTYPE html>
        <html lang='fr'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <style>
                body { margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background: #f0f4f0; }
                .email-container { max-width: 600px; margin: 0 auto; background: #ffffff; box-shadow: 0 0 30px rgba(122, 179, 86, 0.15); }
                .header { background: linear-gradient(135deg, #8BC34A 0%, #689F38 50%, #558B2F 100%); padding: 50px 30px; text-align: center; position: relative; overflow: hidden; }
                .header::before { content: ''; position: absolute; top: -50%; right: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%); }
                .logo { width: 70px; height: 70px; background: linear-gradient(135deg, #CDDC39 0%, #9CCC65 100%); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 36px; margin-bottom: 20px; box-shadow: 0 8px 16px rgba(0,0,0,0.2); position: relative; z-index: 1; }
                .header-title { color: white; margin: 0; font-size: 32px; font-weight: 800; text-shadow: 0 3px 6px rgba(0,0,0,0.2); letter-spacing: 0.5px; position: relative; z-index: 1; }
                .content { padding: 45px 35px; background: linear-gradient(180deg, #f9fdf7 0%, #ffffff 100%); }
                .card { background: white; border-radius: 16px; padding: 30px; margin: 25px 0; box-shadow: 0 4px 12px rgba(139, 195, 74, 0.12); border-left: 5px solid #8BC34A; }
                .btn { display: inline-block; background: linear-gradient(135deg, #8BC34A 0%, #7CB342 100%); color: white; padding: 16px 40px; text-decoration: none; border-radius: 50px; font-weight: 700; box-shadow: 0 6px 20px rgba(139, 195, 74, 0.4); transition: all 0.3s; font-size: 16px; }
                .btn:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(139, 195, 74, 0.5); background: linear-gradient(135deg, #9CCC65 0%, #8BC34A 100%); }
                .footer { background: linear-gradient(135deg, #33691E 0%, #558B2F 100%); color: #C5E1A5; padding: 35px; text-align: center; font-size: 13px; }
                .footer a { color: #CDDC39; text-decoration: none; font-weight: 600; }
                .footer a:hover { color: #F0F4C3; }
                .highlight { background: linear-gradient(135deg, #F1F8E9 0%, #DCEDC8 100%); border-left: 5px solid #8BC34A; padding: 20px; border-radius: 10px; margin: 20px 0; }
                .accent-box { background: linear-gradient(135deg, #8BC34A 0%, #689F38 100%); color: white; padding: 25px; border-radius: 12px; margin: 20px 0; box-shadow: 0 6px 15px rgba(139, 195, 74, 0.3); }
                .feature-list { list-style: none; padding: 0; margin: 20px 0; }
                .feature-list li { padding: 12px 0; padding-left: 35px; position: relative; color: #33691E; font-weight: 500; }
                .feature-list li:before { content: '✓'; position: absolute; left: 0; color: #8BC34A; font-weight: bold; font-size: 22px; background: #E8F5E9; width: 28px; height: 28px; border-radius: 50%; text-align: center; line-height: 28px; }
            </style>
        </head>
        <body>
            <div class='email-container'>
                <div class='header'>
                    <div class='logo'>$icon</div>
                    <h1 class='header-title'>$title</h1>
                </div>
                <div class='content'>";
    }

    /**
     * Get beautiful email footer template with VIBRANT GREEN theme
     */
    private static function getEmailFooter() {
        return "
                </div>
                <div class='footer'>
                    <p style='margin: 0 0 12px 0; font-size: 16px; font-weight: 700;'><strong>WeConnect</strong></p>
                    <p style='margin: 0 0 18px 0; color: #AED581;'>🌍 Connectons nos idées, construisons ensemble</p>
                    <p style='margin: 0 0 18px 0; font-size: 14px; color: #C5E1A5;'>Paix & Inclusion à travers la collaboration citoyenne</p>
                    <p style='margin: 0 0 15px 0;'>
                        <a href='mailto:joujoumimou870@gmail.com'>✉️ Contact</a> • 
                        <a href='#'>🔕 Désabonnement</a> • 
                        <a href='#'>🔒 Confidentialité</a>
                    </p>
                    <p style='margin: 0; color: #9CCC65; font-size: 12px;'>© " . date('Y') . " WeConnect. Tous droits réservés.</p>
                </div>
            </div>
        </body>
        </html>";
    }

    /**
     * ✨ WELCOME EMAIL - Enhanced
     */
    public static function sendWelcome($toEmail, $userName) {
        $subject = "🎉 Bienvenue sur WeConnect !";
        
        $body = self::getEmailHeader('Bienvenue sur WeConnect !', '🎉');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>$userName</strong>,</p>
                <p style='color: #555; line-height: 1.8;'>Nous sommes ravis de vous accueillir dans la communauté WeConnect ! Votre compte a été créé avec succès.</p>
                
                <div class='highlight'>
                    <p style='margin: 0; color: #f57f17;'><strong>🚀 Prêt à faire la différence ?</strong></p>
                    <p style='margin: 10px 0 0 0; color: #666;'>Découvrez comment vous pouvez participer à des initiatives citoyennes et construire un avenir meilleur.</p>
                </div>

                <ul class='feature-list'>
                    <li>Créer et publier vos propositions citoyennes</li>
                    <li>Participer aux initiatives qui vous inspirent</li>
                    <li>Échanger avec la communauté sur le forum</li>
                    <li>Tester vos connaissances avec nos quiz interactifs</li>
                </ul>

                <div style='text-align: center; margin: 30px 0;'>
                    <a href='http://localhost/monta/index.php?action=login' class='btn'>
                        🔑 Accéder à mon compte
                    </a>
                </div>
            </div>";
        $body .= self::getEmailFooter();
        
        return self::send($toEmail, $subject, $body);
    }

    /**
     * 🔒 PASSWORD CHANGED - Enhanced
     */
    public static function sendPasswordChanged($toEmail, $userName) {
        $subject = "🔒 Mot de passe modifié - WeConnect";
        $date = date('d/m/Y à H:i');
        
        $body = self::getEmailHeader('Mot de passe modifié', '🔒');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>$userName</strong>,</p>
                <p style='color: #555; line-height: 1.8;'>Votre mot de passe WeConnect a été modifié avec succès le <strong>$date</strong>.</p>
                
                <div style='background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%); border-left: 4px solid #4caf50; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <div style='display: flex; align-items: center; gap: 15px;'>
                        <div style='font-size: 32px;'>✅</div>
                        <div>
                            <p style='margin: 0; font-weight: 600; color: #2e7d32;'>Modification confirmée</p>
                            <p style='margin: 5px 0 0 0; color: #388e3c; font-size: 14px;'>Votre compte est sécurisé</p>
                        </div>
                    </div>
                </div>

                <div style='background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%); border-left: 4px solid #ff9800; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <p style='margin: 0 0 10px 0; color: #e65100; font-weight: 600;'>⚠️ Ce n'était pas vous ?</p>
                    <p style='margin: 0; color: #ef6c00;'>Si vous n'êtes pas à l'origine de cette modification, contactez-nous immédiatement à <a href='mailto:joujoumimou870@gmail.com' style='color: #e65100;'>joujoumimou870@gmail.com</a></p>
                </div>
            </div>";
        $body .= self::getEmailFooter();
        
        return self::send($toEmail, $subject, $body);
    }

    /**
     * 🚫 ACCOUNT BLOCKED - Enhanced
     */
    public static function sendAccountBlocked($toEmail, $userName) {
        $subject = "🚫 Compte suspendu - WeConnect";
        
        $body = self::getEmailHeader('Compte Suspendu', '🚫');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>$userName</strong>,</p>
                
                <div style='background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%); border-left: 4px solid #f44336; padding: 25px; border-radius: 8px; margin: 20px 0;'>
                    <div style='text-align: center;'>
                        <div style='font-size: 48px; margin-bottom: 15px;'>🔒</div>
                        <h3 style='color: #c62828; margin: 0 0 10px 0;'>Votre compte a été suspendu</h3>
                        <p style='margin: 0; color: #d32f2f;'>Un administrateur a temporairement désactivé votre accès</p>
                    </div>
                </div>

                <p style='color: #555; line-height: 1.8; margin: 20px 0;'>Cette suspension peut résulter d'une violation de nos conditions d'utilisation ou d'une activité suspecte détectée sur votre compte.</p>

                <div style='background: #f5f5f5; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <p style='margin: 0 0 10px 0; font-weight: 600; color: #333;'>💬 Besoin d'assistance ?</p>
                    <p style='margin: 0; color: #666;'>Si vous pensez qu'il s'agit d'une erreur, contactez notre équipe support pour résoudre ce problème.</p>
                </div>

                <div style='text-align: center; margin: 30px 0;'>
                    <a href='mailto:joujoumimou870@gmail.com' class='btn' style='background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);'>
                        📧 Contacter le support
                    </a>
                </div>
            </div>";
        $body .= self::getEmailFooter();
        
        return self::send($toEmail, $subject, $body);
    }

    /**
     * ✅ ACCOUNT UNBLOCKED - Enhanced
     */
    public static function sendAccountUnblocked($toEmail, $userName) {
        $subject = "✅ Compte réactivé - WeConnect";
        
        $body = self::getEmailHeader('Compte Réactivé !', '✅');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>$userName</strong>,</p>
                
                <div style='background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%); border-radius: 12px; padding: 30px; text-align: center; margin: 20px 0;'>
                    <div style='font-size: 64px; margin-bottom: 15px;'>🎉</div>
                    <h2 style='color: #2e7d32; margin: 0 0 10px 0;'>Bonne nouvelle !</h2>
                    <p style='color: #388e3c; font-size: 18px; margin: 0;'>Votre compte a été réactivé avec succès</p>
                </div>

                <p style='color: #555; line-height: 1.8;'>Vous pouvez à nouveau vous connecter et profiter de tous les services WeConnect.</p>

                <div style='text-align: center; margin: 30px 0;'>
                    <a href='http://localhost/monta/index.php?action=login' class='btn' style='background: linear-gradient(135deg, #4caf50 0%, #388e3c 100%);'>
                        🚀 Accéder à mon compte
                    </a>
                </div>
                
                <p style='color: #777; font-size: 14px; text-align: center; margin: 20px 0 0 0;'>Merci de faire partie de notre communauté !</p>
            </div>";
        $body .= self::getEmailFooter();
        
        return self::send($toEmail, $subject, $body);
    }

    /**
     * 🔐 2FA CODE - Enhanced
     */
    public static function send2FACode($to, $userName, $code) {
        $subject = "🔐 Code de vérification WeConnect";
        
        $body = self::getEmailHeader('Vérification 2FA', '🔐');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>" . htmlspecialchars($userName) . "</strong>,</p>
                <p style='color: #555; line-height: 1.8;'>Nous avons détecté une tentative de connexion à votre compte WeConnect.</p>
                
                <div style='background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%); border-radius: 12px; padding: 30px; text-align: center; margin: 25px 0;'>
                    <p style='margin: 0 0 15px 0; color: #1565c0; font-weight: 600;'>Votre code de vérification</p>
                    <div style='background: white; border: 3px solid #2196f3; border-radius: 12px; padding: 20px; font-size: 42px; font-weight: bold; letter-spacing: 8px; color: #1976d2; font-family: monospace;'>
                        " . htmlspecialchars($code) . "
                    </div>
                    <p style='margin: 15px 0 0 0; color: #1976d2;'>⏱️ <strong>Expire dans 10 minutes</strong></p>
                </div>

                <div style='background: #fff3e0; border-left: 4px solid #ff9800; padding: 15px; border-radius: 6px;'>
                    <p style='margin: 0; color: #e65100; font-size: 14px;'><strong>⚠️ Important :</strong> Si vous n'avez pas initié cette connexion, ignorez cet email et sécurisez votre compte.</p>
                </div>
            </div>";
        $body .= self::getEmailFooter();

        return self::send($to, $subject, $body);
    }

    /**
     * 📢 NEW PROPOSITION PUBLISHED - Enhanced  
     */
    public static function sendNewPropositionPublished($toEmail, $userName, $propositionTitle, $propositionId) {
        $subject = "🎯 Nouvelle proposition : $propositionTitle";
        
        $body = self::getEmailHeader('Nouvelle Initiative !', '🎯');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>$userName</strong>,</p>
                <p style='color: #555; line-height: 1.8;'>Une nouvelle proposition vient d'être publiée sur WeConnect et pourrait vous intéresser !</p>
                
                <div style='background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%); border-radius: 12px; padding: 25px; margin: 25px 0;'>
                    <div style='display: flex; align-items: center; gap: 15px;'>
                        <div style='font-size: 48px;'>💡</div>
                        <div>
                            <p style='margin: 0 0 5px 0; color: #666; font-size: 13px;'>NOUVELLE PROPOSITION</p>
                            <h2 style='margin: 0; color: #2e7d32; font-size: 22px;'>$propositionTitle</h2>
                        </div>
                    </div>
                </div>

                <p style='color: #555; line-height: 1.8;'>Découvrez cette initiative et participez si elle résonne avec vos valeurs !</p>

                <div style='text-align: center; margin: 30px 0;'>
                    <a href='http://localhost/monta/index.php?action=details_proposition&id=$propositionId' class='btn'>
                        👀 Découvrir la proposition
                    </a>
                </div>

                <p style='color: #777; font-size: 13px; text-align: center; margin: 25px 0 0 0;'>
                    Vous recevez cet email car vous êtes abonné aux notifications WeConnect. 
                    <a href='#' style='color: #93C572;'>Se désabonner</a>
                </p>
            </div>";
        $body .= self::getEmailFooter();
        
        return self::send($toEmail, $subject, $body);
    }

    /**
     * 📝 PROPOSITION CREATED - Enhanced
     */
    public static function sendPropositionCreated($toEmail, $userName, $propositionTitle) {
        $subject = "✅ Proposition reçue : $propositionTitle";
        
        $body = self::getEmailHeader('Proposition Reçue', '✅');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>$userName</strong>,</p>
                <p style='color: #555; line-height: 1.8;'>Nous avons bien reçu votre proposition !</p>
                
                <div class='highlight'>
                    <p style='margin: 0 0 5px 0; font-weight: 600; color: #f57f17;'>Votre proposition :</p>
                    <p style='margin: 0; font-size: 18px; color: #333;'><strong>$propositionTitle</strong></p>
                </div>

                <div style='background: #f5f5f5; border-radius: 8px; padding: 20px; margin: 20px 0;'>
                    <p style='margin: 0 0 10px 0; font-weight: 600; color: #333;'>📋 Prochaines étapes :</p>
                    <ul style='margin: 0; color: #666; line-height: 1.8;'>
                        <li>Votre proposition est <strong style='color: #ff9800;'>en cours de validation</strong></li>
                        <li>Nos administrateurs vont la réviser sous 48h</li>
                        <li>Vous recevrez une notification dès sa publication</li>
                    </ul>
                </div>

                <div style='text-align: center; margin: 30px 0;'>
                    <a href='http://localhost/monta/index.php?action=my_impact' class='btn'>
                        📊 Suivre ma proposition
                    </a>
                </div>
            </div>";
        $body .= self::getEmailFooter();
        
        return self::send($toEmail, $subject, $body);
    }

    /**
     * 🗑️ PROPOSITION DELETED - Enhanced
     */
    public static function sendPropositionDeleted($toEmail, $userName, $propositionTitle) {
        $subject = "🗑️ Proposition supprimée : $propositionTitle";
        
        $body = self::getEmailHeader('Proposition Supprimée', '🗑️');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>$userName</strong>,</p>
                
                <div style='background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%); border-left: 4px solid #f44336; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <p style='margin: 0 0 10px 0; color: #c62828; font-weight: 600;'>Proposition supprimée</p>
                    <p style='margin: 0; color: #d32f2f; font-size: 16px;'><strong>$propositionTitle</strong></p>
                </div>

                <p style='color: #555; line-height: 1.8;'>Cette proposition a été supprimée par son créateur. Si vous aviez participé, votre participation a été automatiquement retirée.</p>

                <div style='background: #e8f5e9; border-radius: 8px; padding: 20px; margin: 20px 0; text-align: center;'>
                    <p style='margin: 0 0 10px 0; color: #2e7d32; font-weight: 600;'>🌟 Ne vous arrêtez pas là !</p>
                    <p style='margin: 0; color: #388e3c;'>Découvrez d'autres initiatives passionnantes sur WeConnect</p>
                </div>

                <div style='text-align: center; margin: 30px 0;'>
                    <a href='http://localhost/monta/index.php?action=propositions' class='btn'>
                        🔍 Explorer les propositions
                    </a>
                </div>
            </div>";
        $body .= self::getEmailFooter();
        
        return self::send($toEmail, $subject, $body);
    }

    /**
     * 🎓 NEW QUIZ AVAILABLE - NEW!
     */
    public static function sendQuizCreated($toEmail, $userName, $quizTitle, $quizId) {
        $subject = "🎓 Nouveau quiz disponible : $quizTitle";
        
        $body = self::getEmailHeader('Nouveau Quiz !', '🎓');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>$userName</strong>,</p>
                <p style='color: #555; line-height: 1.8;'>Un nouveau quiz vient d'être ajouté sur WeConnect !</p>
                
                <div style='background: linear-gradient(135deg, #e1f5fe 0%, #b3e5fc 100%); border-radius: 12px; padding: 25px; margin: 25px 0;'>
                    <div style='text-align: center;'>
                        <div style='font-size: 64px; margin-bottom: 10px;'>🧠</div>
                        <h2 style='margin: 0 0 10px 0; color: #0277bd; font-size: 24px;'>$quizTitle</h2>
                        <p style='margin: 0; color: #01579b; font-weight: 600;'>Testez vos connaissances maintenant !</p>
                    </div>
                </div>

                <ul class='feature-list'>
                    <li>Questions interactives et engageantes</li>
                    <li>Apprenez en vous amusant</li>
                    <li>Gagnez des points et comparez vos scores</li>
                </ul>

                <div style='text-align: center; margin: 30px 0;'>
                    <a href='http://localhost/monta/index.php?action=quiz_details&id=$quizId' class='btn' style='background: linear-gradient(135deg, #2196f3 0%, #1976d2 100%);'>
                        🚀 Commencer le quiz
                    </a>
                </div>

                <p style='color: #777; font-size: 13px; text-align: center; margin: 25px 0 0 0;'>
                    Bonne chance ! 🍀
                </p>
            </div>";
        $body .= self::getEmailFooter();
        
        return self::send($toEmail, $subject, $body);
    }

    /**
     * 💬 NEW FORUM TOPIC - NEW!
     */
    public static function sendForumTopicCreated($toEmail, $userName, $topicTitle, $topicId, $authorName) {
        $subject = "💬 Nouveau sujet : $topicTitle";
        
        $body = self::getEmailHeader('Nouveau Sujet Forum', '💬');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>$userName</strong>,</p>
                <p style='color: #555; line-height: 1.8;'>Un nouveau sujet a été créé sur le forum WeConnect !</p>
                
                <div style='background: linear-gradient(135deg, #f3e5f5 0%, #e1bee7 100%); border-radius: 12px; padding: 25px; margin: 25px 0;'>
                    <div style='display: flex; align-items: start; gap: 15px;'>
                        <div style='font-size: 36px;'>💭</div>
                        <div style='flex: 1;'>
                            <p style='margin: 0 0 5px 0; color: #6a1b9a; font-size: 13px; font-weight: 600;'>NOUVEAU SUJET</p>
                            <h3 style='margin: 0 0 10px 0; color: #4a148c; font-size: 20px;'>$topicTitle</h3>
                            <p style='margin: 0; color: #7b1fa2; font-size: 14px;'>Par <strong>$authorName</strong></p>
                        </div>
                    </div>
                </div>

                <p style='color: #555; line-height: 1.8;'>Rejoignez la discussion et partagez votre point de vue !</p>

                <div style='text-align: center; margin: 30px 0;'>
                    <a href='http://localhost/monta/index.php?action=forum_topic&id=$topicId' class='btn' style='background: linear-gradient(135deg, #9c27b0 0%, #7b1fa2 100%);'>
                        💬 Participer à la discussion
                    </a>
                </div>
            </div>";
        $body .= self::getEmailFooter();
        
        return self::send($toEmail, $subject, $body);
    }

    /**
     * 📨 FORUM REPLY - NEW!
     */
    public static function sendForumReply($toEmail, $userName, $topicTitle, $replyAuthor, $topicId) {
        $subject = "📨 Nouvelle réponse sur : $topicTitle";
        
        $body = self::getEmailHeader('Nouvelle Réponse', '📨');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>$userName</strong>,</p>
                
                <div style='background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%); border-left: 4px solid #ff9800; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <p style='margin: 0 0 15px 0; color: #e65100; font-weight: 600;'>💬 Vous avez une nouvelle réponse !</p>
                    <p style='margin: 0 0 5px 0; color: #666; font-size: 13px;'>Sur le sujet :</p>
                    <p style='margin: 0; color: #ef6c00; font-size: 18px; font-weight: 600;'>$topicTitle</p>
                </div>

                <div style='background: #f5f5f5; border-radius: 8px; padding: 20px; margin: 20px 0;'>
                    <p style='margin: 0; color: #555;'><strong style='color: #ff9800;'>$replyAuthor</strong> a répondu à votre sujet</p>
                </div>

                <div style='text-align: center; margin: 30px 0;'>
                    <a href='http://localhost/monta/index.php?action=forum_topic&id=$topicId' class='btn' style='background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);'>
                        👀 Voir la réponse
                    </a>
                </div>
            </div>";
        $body .= self::getEmailFooter();
        
        return self::send($toEmail, $subject, $body);
    }

    /**
     * 🎯 NEW PROJECT NOTIFICATION - Enhanced
     */
    public static function sendNewProjectNotification($toEmail, $userName, $projectTitle, $projectDescription, $creatorName) {
        $subject = "🎯 Nouveau projet : $projectTitle";
        
        $body = self::getEmailHeader('Nouveau Projet !', '🎯');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>$userName</strong>,</p>
                <p style='color: #555; line-height: 1.8;'>Un nouveau projet vient d'être créé sur WeConnect et pourrait vous intéresser !</p>
                
                <div style='background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%); border-radius: 12px; padding: 25px; margin: 25px 0;'>
                    <div style='display: flex; align-items: center; gap: 15px;'>
                        <div style='font-size: 48px;'>📁</div>
                        <div>
                            <p style='margin: 0 0 5px 0; color: #666; font-size: 13px;'>NOUVEAU PROJET</p>
                            <h2 style='margin: 0; color: #2e7d32; font-size: 22px;'>$projectTitle</h2>
                            <p style='margin: 10px 0 0 0; color: #388e3c; font-size: 14px;'>Par <strong>$creatorName</strong></p>
                        </div>
                    </div>
                </div>

                <div class='highlight'>
                    <p style='margin: 0; color: #666; line-height: 1.6;'>$projectDescription</p>
                </div>

                <div style='text-align: center; margin: 30px 0;'>
                    <a href='http://localhost/monta/index.php?action=projects' class='btn'>
                        🔍 Découvrir ce projet
                    </a>
                </div>
            </div>";
        $body .= self::getEmailFooter();
        
        return self::send($toEmail, $subject, $body);
    }

    /**
     * 🎉 PARTICIPATION WELCOME EMAIL - Enhanced
     */
    public static function sendParticipationWelcomeEmail($toEmail, $userName, $projectTitle, $projectDescription, $creatorName) {
        $subject = "🎉 Bienvenue dans le projet : $projectTitle";
        
        $body = self::getEmailHeader('Bienvenue dans le projet !', '🎉');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>$userName</strong>,</p>
                
                <div style='background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%); border-radius: 12px; padding: 30px; text-align: center; margin: 25px 0;'>
                    <div style='font-size: 64px; margin-bottom: 15px;'>🎊</div>
                    <h2 style='color: #2e7d32; margin: 0 0 10px 0;'>Félicitations !</h2>
                    <p style='color: #388e3c; font-size: 18px; margin: 0;'>Vous participez maintenant au projet</p>
                    <p style='color: #2e7d32; font-size: 22px; font-weight: 600; margin: 10px 0 0 0;'>$projectTitle</p>
                </div>

                <div style='background: white; border-left: 4px solid #93C572; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <h3 style='color: #7AB356; margin: 0 0 10px 0;'>À propos du projet :</h3>
                    <p style='color: #666; margin: 0; line-height: 1.6;'>$projectDescription</p>
                    <p style='color: #666; margin: 15px 0 0 0;'><strong>Créé par :</strong> $creatorName</p>
                </div>

                <ul class='feature-list'>
                    <li>Vous recevrez des mises à jour sur ce projet</li>
                    <li>Vous pourrez collaborer avec les autres participants</li>
                    <li>Votre impact sera visible dans votre profil</li>
                </ul>

                <div style='text-align: center; margin: 30px 0;'>
                    <a href='http://localhost/monta/index.php?action=projects' class='btn'>
                        📊 Voir tous mes projets
                    </a>
                </div>

                <p style='text-align: center; color: #777; font-size: 14px; margin: 25px 0 0 0;'>
                    Merci de faire partie de WeConnect ! 🌍<br>
                    Ensemble, changeons le monde
                </p>
            </div>";
        $body .= self::getEmailFooter();
        
        return self::send($toEmail, $subject, $body);
    }

    /**
     * 📚 COURS PUBLISHED TO AUTHOR - Enhanced
     */
    public static function notifyCoursPublished($coursTitre, $authorName = '') {
        $demoEmail = 'joujoumimou870@gmail.com';
        $subject = "✅ Votre cours a été publié - WeConnect";
        
        $body = self::getEmailHeader('Cours Publié !', '📚');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>" . htmlspecialchars($authorName ?: 'Utilisateur') . "</strong>,</p>
                
                <div style='background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%); border-radius: 12px; padding: 30px; text-align: center; margin: 25px 0;'>
                    <div style='font-size: 64px; margin-bottom: 15px;'>🎉</div>
                    <h2 style='color: #2e7d32; margin: 0 0 10px 0;'>Félicitations !</h2>
                    <p style='color: #388e3c; font-size: 18px; margin: 0;'>Votre cours a été validé et publié</p>
                </div>

                <div style='background: white; border-left: 5px solid #8BC34A; padding: 25px; border-radius: 8px; margin: 20px 0; box-shadow: 0 3px 10px rgba(0,0,0,0.08);'>
                    <h3 style='color: #7AB356; margin: 0 0 10px 0;'>📖 " . htmlspecialchars($coursTitre) . "</h3>
                    <p style='color: #666; margin: 0; font-size: 14px;'>📅 Publié le " . date('d/m/Y à H:i') . "</p>
                </div>

                <div class='highlight'>
                    <p style='margin: 0 0 10px 0; font-weight: 600; color: #f57f17;'>🌟 Votre cours est maintenant visible par toute la communauté !</p>
                    <p style='margin: 0; color: #666;'>Les utilisateurs peuvent désormais accéder à votre contenu éducatif et en bénéficier.</p>
                </div>

                <div style='text-align: center; margin: 30px 0;'>
                    <a href='http://localhost/monta/index.php?action=liste_cours' class='btn'>
                        👀 Voir mon cours
                    </a>
                </div>
            </div>";
        $body .= self::getEmailFooter();
        
        return self::send($demoEmail, $subject, $body);
    }

    /**
     * 🎓 NEW COURS PUBLISHED TO ALL USERS - Enhanced
     */
    public static function notifyAllUsersNewCours($coursTitre, $authorName = '', $coursDescription = '') {
        $demoEmail = 'joujoumimou870@gmail.com';
        $subject = "🎓 Nouveau cours disponible : $coursTitre";
        
        $body = self::getEmailHeader('Nouveau Cours !', '🎓');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour,</p>
                <p style='color: #555; line-height: 1.8;'>Un nouveau cours vient d'être publié sur WeConnect et pourrait vous intéresser !</p>
                
                <div style='background: linear-gradient(135deg, #e1f5fe 0%, #b3e5fc 100%); border-radius: 16px; padding: 30px; margin: 25px 0; box-shadow: 0 4px 15px rgba(33, 150, 243, 0.15);'>
                    <div style='text-align: center;'>
                        <div style='font-size: 72px; margin-bottom: 15px;'>📚</div>
                        <p style='margin: 0 0 5px 0; color: #0277bd; font-size: 13px; font-weight: 600; letter-spacing: 1px;'>NOUVEAU COURS</p>
                        <h2 style='margin: 0 0 15px 0; color: #01579b; font-size: 26px;'>" . htmlspecialchars($coursTitre) . "</h2>
                        " . ($authorName ? "<p style='margin: 0; color: #0288d1; font-size: 16px;'>👤 Par <strong>" . htmlspecialchars($authorName) . "</strong></p>" : "") . "
                    </div>
                </div>

                " . ($coursDescription ? "
                <div style='background: #f5f5f5; border-radius: 10px; padding: 20px; margin: 20px 0;'>
                    <p style='margin: 0; color: #555; line-height: 1.7;'>" . htmlspecialchars(substr($coursDescription, 0, 200)) . (strlen($coursDescription) > 200 ? '...' : '') . "</p>
                </div>
                " : "") . "

                <div class='accent-box' style='margin: 25px 0;'>
                    <div style='text-align: center;'>
                        <p style='margin: 0 0 8px 0; font-size: 18px; font-weight: 700;'>💡 Enrichissez vos connaissances</p>
                        <p style='margin: 0; font-size: 15px; opacity: 0.95;'>Profitez de ce nouveau contenu éducatif dès maintenant</p>
                    </div>
                </div>

                <ul class='feature-list' style='margin: 25px 0;'>
                    <li>Contenu pédagogique de qualité</li>
                    <li>Accessible à tous les membres</li>
                    <li>Partagez et discutez avec la communauté</li>
                </ul>

                <div style='text-align: center; margin: 35px 0 25px 0;'>
                    <a href='http://localhost/monta/index.php?action=liste_cours' class='btn' style='background: linear-gradient(135deg, #2196f3 0%, #1976d2 100%); padding: 18px 45px; font-size: 17px;'>
                        📖 Découvrir le cours
                    </a>
                </div>

                <p style='color: #999; font-size: 13px; text-align: center; margin: 25px 0 0 0; line-height: 1.6;'>
                    Vous recevez cet email car vous êtes membre de WeConnect.<br>
                    <a href='#' style='color: #93C572; text-decoration: none;'>Gérer mes préférences</a>
                </p>
            </div>";
        $body .= self::getEmailFooter();
        
        return self::send($demoEmail, $subject, $body);
    }

    /**
     * ✅ SPONSOR REQUEST APPROVED - Enhanced
     */
    public static function notifySponsorApproved($coursTitre, $sponsorName = '') {
        $demoEmail = 'joujoumimou870@gmail.com';
        $subject = "✅ Demande de sponsoring approuvée - WeConnect";
        
        $body = self::getEmailHeader('Sponsoring Approuvé !', '✅');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>" . htmlspecialchars($sponsorName ?: 'Sponsor') . "</strong>,</p>
                
                <div style='background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%); border-radius: 16px; padding: 35px; text-align: center; margin: 25px 0; box-shadow: 0 5px 20px rgba(76, 175, 80, 0.2);'>
                    <div style='font-size: 80px; margin-bottom: 15px;'>🎉</div>
                    <h2 style='color: #2e7d32; margin: 0 0 12px 0; font-size: 28px;'>Excellente nouvelle !</h2>
                    <p style='color: #388e3c; font-size: 18px; margin: 0; font-weight: 500;'>Votre demande de sponsoring a été approuvée</p>
                </div>

                <div style='background: white; border-left: 5px solid #4caf50; padding: 25px; border-radius: 10px; margin: 25px 0; box-shadow: 0 3px 12px rgba(0,0,0,0.08);'>
                    <p style='margin: 0 0 8px 0; color: #999; font-size: 12px; text-transform: uppercase; letter-spacing: 1px;'>Cours sponsorisé</p>
                    <h3 style='color: #2e7d32; margin: 0 0 12px 0; font-size: 22px;'>📚 " . htmlspecialchars($coursTitre) . "</h3>
                    <p style='color: #666; margin: 0; font-size: 14px;'>📅 Approuvé le " . date('d/m/Y à H:i') . "</p>
                </div>

                <div class='accent-box' style='background: linear-gradient(135deg, #4caf50 0%, #388e3c 100%); margin: 25px 0;'>
                    <div style='text-align: center;'>
                        <div style='font-size: 48px; margin-bottom: 12px;'>✅</div>
                        <p style='margin: 0 0 8px 0; font-size: 17px; font-weight: 600;'>Le cours affiche maintenant votre badge sponsor</p>
                        <p style='margin: 0; font-size: 15px; opacity: 0.95;'>Visible par tous les visiteurs de WeConnect</p>
                    </div>
                </div>

                <div class='highlight'>
                    <p style='margin: 0 0 10px 0; font-weight: 600; color: #2e7d32;'>🌟 Avantages de votre sponsoring :</p>
                    <ul style='margin: 10px 0 0 0; color: #666; line-height: 1.8;'>
                        <li>Badge de vérification distinctive sur le cours</li>
                        <li>Visibilité auprès de la communauté</li>
                        <li>Soutien à l'éducation et au partage de connaissances</li>
                        <li>Contribution reconnue publiquement</li>
                    </ul>
                </div>

                <div style='text-align: center; margin: 35px 0 25px 0;'>
                    <a href='http://localhost/monta/index.php?action=liste_cours' class='btn' style='background: linear-gradient(135deg, #4caf50 0%, #388e3c 100%); padding: 16px 40px;'>
                        👀 Voir le cours sponsorisé
                    </a>
                </div>

                <div style='background: #f9fdf7; border: 2px solid #c8e6c9; border-radius: 10px; padding: 20px; margin: 25px 0; text-align: center;'>
                    <p style='margin: 0; color: #2e7d32; font-size: 16px; line-height: 1.6;'>
                        <strong>Merci pour votre soutien ! 💚</strong><br>
                        <span style='color: #666; font-size: 14px;'>Vous contribuez à rendre l'éducation accessible à tous</span>
                    </p>
                </div>
            </div>";
        $body .= self::getEmailFooter();
        
        return self::send($demoEmail, $subject, $body);
    }

    /**
     * 🗑️ COURS DELETED - Notification
     */
    public static function notifyCoursDeleted($coursTitre, $authorName = '') {
        $demoEmail = 'joujoumimou870@gmail.com';
        $subject = "🗑️ Suppression de cours - WeConnect";
        
        $body = self::getEmailHeader('Cours Supprimé', '🗑️');
        $body .= "
            <div class='card'>
                <p style='font-size: 18px; color: #2c3e50; margin: 0 0 20px 0;'>Bonjour <strong>" . htmlspecialchars($authorName ?: 'Utilisateur') . "</strong>,</p>
                
                <div style='background: #ffebee; border-radius: 12px; padding: 25px; text-align: center; margin: 25px 0;'>
                    <h2 style='color: #d32f2f; margin: 0 0 10px 0;'>Cours supprimé</h2>
                    <p style='color: #c62828; margin: 0;'>Le cours suivant a été supprimé de la plateforme :</p>
                </div>

                <div style='background: white; border-left: 5px solid #d32f2f; padding: 20px; border-radius: 8px; margin: 20px 0; box-shadow: 0 2px 8px rgba(0,0,0,0.05);'>
                    <h3 style='color: #2c3e50; margin: 0 0 5px 0;'>" . htmlspecialchars($coursTitre) . "</h3>
                    <p style='color: #7f8c8d; font-size: 13px; margin: 0;'>Action effectuée le " . date('d/m/Y à H:i') . "</p>
                </div>
                
                <div class='footer'>
                    <p>Si vous pensez qu'il s'agit d'une erreur, veuillez contacter l'administrateur.</p>
                </div>
            </div>";
        $body .= self::getEmailFooter();

        try {
            return self::send($demoEmail, $subject, $body);
        } catch (Exception $e) {
            error_log("Email error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Méthode principale d'envoi d'email
     */
    private static function send($toEmail, $subject, $body) {
        $mail = new PHPMailer(true);
        
        try {
            // Configuration du serveur SMTP
            $mail->isSMTP();
            $mail->Host       = self::$smtpHost;
            $mail->SMTPAuth   = true;
            $mail->Username   = self::$smtpUsername;
            $mail->Password   = self::$smtpPassword;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            $mail->CharSet    = 'UTF-8';
            
            // Destinataires
            $mail->setFrom(self::$fromEmail, self::$fromName);
            $mail->addAddress($toEmail);
            
            // Contenu
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;
            $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $body));
            
            $mail->send();
            return true;
            
        } catch (Exception $e) {
            error_log("Erreur envoi email: " . $mail->ErrorInfo);
            return false;
        }
    }
}
?>