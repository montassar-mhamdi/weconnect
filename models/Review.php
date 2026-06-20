<?php

require_once 'config/database.php';

class Review
{
    private $db;

    public function __construct()
    {
        $this->db = Config::getConnexion();
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * Crée la table de reviews si elle n'existe pas
     */
    public function createTable()
    {
        // On ne catch pas l'exception ici pour qu'elle remonte au contrôleur en cas d'erreur
        $sql = "CREATE TABLE IF NOT EXISTS user_reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            reviewer_id INT NOT NULL,
            target_user_id INT NOT NULL,
            proposition_id INT NOT NULL,
            rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
            comment TEXT,
            date_review DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (proposition_id) REFERENCES propositions(id) ON DELETE CASCADE,
            UNIQUE KEY unique_review (reviewer_id, proposition_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        $this->db->exec($sql);
        return true;
    }

    /**
     * Ajouter un avis
     */
    public function addReview($reviewerId, $targetUserId, $propositionId, $rating, $comment)
    {
        try {
            $this->createTable(); // Ensure table exists

            $sql = "INSERT INTO user_reviews (reviewer_id, target_user_id, proposition_id, rating, comment, date_review)
                    VALUES (?, ?, ?, ?, ?, NOW())";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$reviewerId, $targetUserId, $propositionId, $rating, $comment]);
        } catch (PDOException $e) {
            // Rethrow specific errors with user-friendly messages if possible, or just the message
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                throw new Exception("Vous avez déjà noté cette proposition.");
            }
            throw $e;
        }
    }

    /**
     * Vérifier si l'utilisateur a déjà donné un avis pour cette proposition
     */
    public function hasReviewed($reviewerId, $propositionId)
    {
        try {
            if (!$this->tableExists('user_reviews')) return false;

            $sql = "SELECT COUNT(*) FROM user_reviews WHERE reviewer_id = ? AND proposition_id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$reviewerId, $propositionId]);
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Récupérer les avis pour un utilisateur cible (le proposeur)
     */
    public function getReviewsForUser($targetUserId)
    {
        try {
            if (!$this->tableExists('user_reviews')) return [];

            $sql = "SELECT r.*, u.first_name, u.last_name, p.titre as proposition_titre
                    FROM user_reviews r
                    JOIN users u ON r.reviewer_id = u.id
                    JOIN propositions p ON r.proposition_id = p.id
                    WHERE r.target_user_id = ?
                    ORDER BY r.date_review DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$targetUserId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Récupérer tous les avis (Admin)
     */
    public function getAllReviews()
    {
        try {
            if (!$this->tableExists('user_reviews')) return [];

            $sql = "SELECT r.*, 
                           reviewer.first_name as reviewer_first_name, 
                           reviewer.last_name as reviewer_last_name, 
                           target.first_name as target_first_name, 
                           target.last_name as target_last_name,
                           p.titre as proposition_titre
                    FROM user_reviews r
                    JOIN users reviewer ON r.reviewer_id = reviewer.id
                    JOIN users target ON r.target_user_id = target.id
                    JOIN propositions p ON r.proposition_id = p.id
                    ORDER BY r.date_review DESC";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting all reviews: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtenir des statistiques globales
     */
    public function getGlobalStats()
    {
        try {
            if (!$this->tableExists('user_reviews')) return ['avg_rating' => 0, 'total_reviews' => 0];

            $sql = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM user_reviews";
            $stmt = $this->db->query($sql);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return [
                'avg_rating' => round((float)($result['avg_rating'] ?? 0), 1),
                'total_reviews' => (int)($result['total_reviews'] ?? 0)
            ];
        } catch (PDOException $e) {
            return ['avg_rating' => 0, 'total_reviews' => 0];
        }
    }

    /**
     * Calculer la note moyenne
     */
    public function getAverageRating($targetUserId)
    {
        try {
            if (!$this->tableExists('user_reviews')) return 0;

            $sql = "SELECT AVG(rating) FROM user_reviews WHERE target_user_id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$targetUserId]);
            return round((float)$stmt->fetchColumn(), 1);
        } catch (PDOException $e) {
            return 0;
        }
    }
    
    /**
     * Compter le nombre total d'avis
     */
    public function countReviews($targetUserId)
    {
        try {
            if (!$this->tableExists('user_reviews')) return 0;

            $sql = "SELECT COUNT(*) FROM user_reviews WHERE target_user_id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$targetUserId]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }

    /**
     * Calculer le taux de participation moyen pour les propositions de cet utilisateur
     */
    public function getAverageParticipationRate($userId)
    {
        try {
            // Nécessite la table proposition_participants
            if (!$this->tableExists('proposition_participants')) return 0;

            // Sélectionne toutes les propositions de l'utilisateur
            // Compte les participants pour chaque proposition
            // Fait la moyenne
            // (Note: This is "Average number of participants per proposition")
            $sql = "SELECT AVG(participant_count) as avg_participants
                    FROM (
                        SELECT p.id, COUNT(pp.user_id) as participant_count
                        FROM propositions p
                        LEFT JOIN proposition_participants pp ON p.id = pp.proposition_id
                        WHERE p.user_id = ? AND p.etat = 'publie'
                        GROUP BY p.id
                    ) as subquery";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            return round((float)$stmt->fetchColumn(), 1);
        } catch (PDOException $e) {
            error_log("Error getting participation rate: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Calculer le taux de réussite (Propositions publiées / Total propositions)
     */
    public function getSuccessRate($userId)
    {
        try {
            // Count total propositions
            $sqlTotal = "SELECT COUNT(*) FROM propositions WHERE user_id = ?";
            $stmtTotal = $this->db->prepare($sqlTotal);
            $stmtTotal->execute([$userId]);
            $total = (int)$stmtTotal->fetchColumn();

            if ($total === 0) return 0;

            // Count published propositions
            $sqlPublished = "SELECT COUNT(*) FROM propositions WHERE user_id = ? AND etat = 'publie'";
            $stmtPublished = $this->db->prepare($sqlPublished);
            $stmtPublished->execute([$userId]);
            $published = (int)$stmtPublished->fetchColumn();

            return round(($published / $total) * 100);
        } catch (PDOException $e) {
            error_log("Error calculating success rate: " . $e->getMessage());
            return 0;
        }
    }

    private function tableExists($tableName)
    {
        try {
            $sql = "SHOW TABLES LIKE ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$tableName]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }
}
