<?php
require_once 'config/database.php';
require_once 'models/User.php';
require_once 'models/LoginHistory.php';
require_once 'services/MailService.php';

class AuthController {
    private $db;
    private $user;
    private $loginHistory;

    public function __construct() {
        $database = new Config();
        $this->db = $database->getConnexion();
        $this->user = new User($this->db);
        $this->loginHistory = new LoginHistory($this->db);
    }

    public function acceuil() {
        // Fetch real statistics from database
        require_once 'controllers/ProjectController.php';
        $projectController = new ProjectController();
        
        // Get statistics
        $totalProjects = $projectController->getProjectsCount();
        $availableProjects = $projectController->getAvailableProjectsCount();
        
        // Get user statistics
        $sql = "SELECT 
                    COUNT(CASE WHEN user_type = 'benevole' THEN 1 END) as total_benevoles,
                    COUNT(CASE WHEN user_type = 'association' THEN 1 END) as total_associations
                FROM users 
                WHERE status = 'active'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $userStats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get recent projects for the homepage
        $recentProjects = $projectController->getAllProjects();
        $recentProjects = array_slice($recentProjects, 0, 3); // Get only 3 most recent
        
        include 'views/FrontOffice/acceuil.php';
    }
    
    public function register() {
        if($_SERVER['REQUEST_METHOD'] == 'POST') {
            
            // ========================================
            // VÉRIFICATION DU CAPTCHA
            // ========================================
            if(!$this->verifyCaptcha($_POST['captcha'])) {
                $_SESSION['error'] = "Invalid captcha code!";
                header("Location: index.php?action=register");
                exit();
            }

            $this->user->user_type = $_POST['user_type'];
            $this->user->first_name = $_POST['first_name'];
            
            // Handle last_name based on user_type
            if($_POST['user_type'] === 'association') {
                $this->user->last_name = 'Association';
            } else {
                $this->user->last_name = $_POST['last_name'];
            }
            
            $this->user->email = $_POST['email'];
            $this->user->phone = $_POST['phone'];
            $this->user->password = $_POST['password'];
            $this->user->profile_picture = null;
            $this->user->status = 'active';

            // Handle profile picture upload
            if(isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $filename = $_FILES['profile_picture']['name'];
                $filetype = pathinfo($filename, PATHINFO_EXTENSION);
                
                if(in_array(strtolower($filetype), $allowed)) {
                    $newname = uniqid() . '.' . $filetype;
                    $upload_path = 'uploads/profile_pictures/' . $newname;
                    
                    if(move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                        $this->user->profile_picture = $upload_path;
                    }
                }
            }

            // Check if email already exists
            if($this->user->emailExists()) {
                $_SESSION['error'] = "Email already exists!";
                header("Location: index.php?action=register");
                exit();
            }

            if($this->user->create()) {
                // Envoyer l'email de bienvenue
                $userName = $this->user->first_name . ' ' . $this->user->last_name;
                MailService::sendWelcome($this->user->email, $userName);
                
                $_SESSION['success'] = "Registration successful! A welcome email has been sent.";
                header("Location: index.php?action=login");
                exit();
            } else {
                $_SESSION['error'] = "Registration failed!";
                header("Location: index.php?action=register");
                exit();
            }
        } else {
            include 'views/auth/register.php';
        }
    }

    public function login() {
        if($_SERVER['REQUEST_METHOD'] == 'POST') {
            $email = $_POST['email'];
            $password = $_POST['password'];

            // ========================================
            // VÉRIFICATION DU CAPTCHA
            // ========================================
            if(!$this->verifyCaptcha($_POST['captcha'])) {
                $_SESSION['error'] = "Invalid captcha code!";
                // Enregistrer l'échec
                $this->loginHistory->recordAttempt($email, null, 'failed');
                header("Location: index.php?action=login");
                exit();
            }

            // ========================================
            // VÉRIFICATION DU BLOCAGE (5 échecs)
            // ========================================
            if($this->loginHistory->isBlocked($email)) {
                $_SESSION['error'] = "Too many failed attempts! Your account is blocked for 10 minutes.";
                header("Location: index.php?action=login");
                exit();
            }

            $this->user->email = $email;
            $this->user->password = $password;

            // ========================================
            // TENTATIVE DE CONNEXION
            // ========================================
            if($this->user->login()) {
                
                // Enregistrer la connexion réussie
                $this->loginHistory->recordAttempt($email, $this->user->id, 'success');

                // ========================================
                // GÉNÉRATION DU CODE 2FA
                // ========================================
                $code_2fa = $this->generate2FACode();
                
                // Stocker le code en base de données (expire dans 10 minutes)
                $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                $this->user->store2FACode($code_2fa, $expiry);

                // Envoyer le code par email
                $userName = $this->user->first_name . ' ' . $this->user->last_name;
                MailService::send2FACode($this->user->email, $userName, $code_2fa);

                // Stocker les infos temporaires en session (pas encore connecté)
                $_SESSION['temp_user_id'] = $this->user->id;
                $_SESSION['temp_user_type'] = $this->user->user_type;
                $_SESSION['temp_user_name'] = $userName;
                $_SESSION['temp_user_email'] = $this->user->email;
                $_SESSION['temp_first_name'] = $this->user->first_name;
                $_SESSION['temp_last_name'] = $this->user->last_name;
                $_SESSION['awaiting_2fa'] = true;

                // Rediriger vers la page de vérification 2FA
                header("Location: index.php?action=verify_2fa");
                exit();

            } else {
                // Enregistrer l'échec de connexion
                $this->loginHistory->recordAttempt($email, null, 'failed');
                
                // Vérifier combien d'échecs restants avant blocage
                $failures = $this->loginHistory->getRecentFailures($email);
                $remaining = 5 - $failures;
                
                if($remaining > 0) {
                    $_SESSION['error'] = "Invalid credentials or account banned! ($remaining attempts remaining)";
                } else {
                    $_SESSION['error'] = "Too many failed attempts! Your account is blocked for 10 minutes.";
                }
                
                header("Location: index.php?action=login");
                exit();
            }
        } else {
            include 'views/auth/login.php';
        }
    }

    // ========================================
    // VÉRIFICATION DU CODE 2FA
    // ========================================
    public function verify2FA() {
        // Vérifier que l'utilisateur est en attente de 2FA
        if(!isset($_SESSION['awaiting_2fa']) || !isset($_SESSION['temp_user_id'])) {
            header("Location: index.php?action=login");
            exit();
        }

        if($_SERVER['REQUEST_METHOD'] == 'POST') {
            $code_entered = $_POST['code_2fa'];
            
            // Récupérer l'utilisateur temporaire
            $this->user->id = $_SESSION['temp_user_id'];
            $this->user->readOne();

            // Vérifier le code
            if($this->user->verify2FACode($code_entered)) {
                // Code correct ! Connecter l'utilisateur
                $_SESSION['user_id'] = $_SESSION['temp_user_id'];
                $_SESSION['user_type'] = $_SESSION['temp_user_type'];
                $_SESSION['user_name'] = $_SESSION['temp_user_name'];
                $_SESSION['user_email'] = $_SESSION['temp_user_email'];
                $_SESSION['first_name'] = $_SESSION['temp_first_name'];
                $_SESSION['last_name'] = $_SESSION['temp_last_name'];

                // Nettoyer les variables temporaires
                unset($_SESSION['temp_user_id']);
                unset($_SESSION['temp_user_type']);
                unset($_SESSION['temp_user_name']);
                unset($_SESSION['temp_user_email']);
                unset($_SESSION['temp_first_name']);
                unset($_SESSION['temp_last_name']);
                unset($_SESSION['awaiting_2fa']);

                // Supprimer le code 2FA de la base de données
                $this->user->clear2FACode();

                // Rediriger selon le type d'utilisateur
                if($this->user->user_type == 'admin') {
                    header("Location: index.php?action=admin_dashboard");
                } else {
                    header("Location: index.php?action=acceuil");
                }
                exit();

            } else {
                $_SESSION['error'] = "Invalid or expired 2FA code!";
                header("Location: index.php?action=verify_2fa");
                exit();
            }
        } else {
            include 'views/auth/verify_2fa.php';
        }
    }

    // ========================================
    // FONCTION : VÉRIFIER LE CAPTCHA
    // ========================================
    private function verifyCaptcha($captcha_input) {
        if(!isset($_SESSION['captcha_code']) || !isset($_SESSION['captcha_time'])) {
            return false;
        }

        // Vérifier l'expiration (5 minutes)
        if(time() - $_SESSION['captcha_time'] > 300) {
            unset($_SESSION['captcha_code']);
            unset($_SESSION['captcha_time']);
            return false;
        }

        // Vérifier le code (insensible à la casse)
        $valid = (strtoupper($captcha_input) === $_SESSION['captcha_code']);

        // Supprimer le captcha après vérification (usage unique)
        unset($_SESSION['captcha_code']);
        unset($_SESSION['captcha_time']);

        return $valid;
    }

    // ========================================
    // FONCTION : GÉNÉRER CODE 2FA (6 chiffres)
    // ========================================
    private function generate2FACode() {
        return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function logout() {
        session_destroy();
        header("Location: index.php?action=login");
        exit();
    }
}
?>