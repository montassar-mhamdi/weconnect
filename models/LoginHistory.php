<?php
/**
 * LoginHistory Model
 * Gère l'historique des tentatives de connexion
 * et le système de blocage après échecs multiples
 */

class LoginHistory {
    private $conn;
    private $table_name = "login_history";

    public $id;
    public $user_id;
    public $email;
    public $ip_address;
    public $user_agent;
    public $status;
    public $attempt_time;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Enregistrer une tentative de connexion
     */
    public function recordAttempt($email, $user_id = null, $status = 'failed') {
        $query = "INSERT INTO " . $this->table_name . " 
                  (user_id, email, ip_address, user_agent, status) 
                  VALUES (:user_id, :email, :ip_address, :user_agent, :status)";

        $stmt = $this->conn->prepare($query);

        // Nettoyer les données
        $email = htmlspecialchars(strip_tags($email));
        $ip_address = $this->getClientIP();
        $user_agent = $_SERVER['HTTP_USER_AGENT'];

        // Lier les données
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':ip_address', $ip_address);
        $stmt->bindParam(':user_agent', $user_agent);
        $stmt->bindParam(':status', $status);

        return $stmt->execute();
    }

    /**
     * Vérifier si l'email/IP est bloqué (5 échecs en 10 minutes)
     */
    public function isBlocked($email) {
        $query = "SELECT COUNT(*) as failed_attempts 
                  FROM " . $this->table_name . " 
                  WHERE email = :email 
                  AND status = 'failed' 
                  AND attempt_time > DATE_SUB(NOW(), INTERVAL 10 MINUTE)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Si 5 échecs ou plus dans les 10 dernières minutes = bloqué
        return ($row['failed_attempts'] >= 5);
    }

    /**
     * Obtenir le nombre d'échecs récents
     */
    public function getRecentFailures($email) {
        $query = "SELECT COUNT(*) as failed_attempts 
                  FROM " . $this->table_name . " 
                  WHERE email = :email 
                  AND status = 'failed' 
                  AND attempt_time > DATE_SUB(NOW(), INTERVAL 10 MINUTE)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['failed_attempts'];
    }

    /**
     * Réinitialiser les échecs après connexion réussie
     */
    public function resetFailures($email) {
        // On ne supprime pas l'historique, on enregistre juste un succès
        // Les échecs expireront automatiquement après 10 minutes
        return true;
    }

    /**
     * Obtenir l'adresse IP du client (supporte les proxies)
     */
    private function getClientIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        return $ip;
    }

    /**
     * Obtenir l'historique des connexions d'un utilisateur
     */
    public function getUserHistory($user_id, $limit = 10) {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE user_id = :user_id 
                  ORDER BY attempt_time DESC 
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtenir toutes les tentatives (pour admin)
     */
    public function getAllHistory($limit = 50) {
        $query = "SELECT lh.*, u.first_name, u.last_name 
                  FROM " . $this->table_name . " lh 
                  LEFT JOIN users u ON lh.user_id = u.id 
                  ORDER BY lh.attempt_time DESC 
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
