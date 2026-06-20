<?php
require_once 'config/database.php';
require_once 'models/Proposition.php';

class RecommendationEngine
{
    private $db;

    public function __construct()
    {
        $this->db = Config::getConnexion();
    }

    // ============================================
    // LEVEL 1: FAVORITES
    // ============================================

    public function addFavorite($userId, $propositionId)
    {
        try {
            $sql = "INSERT IGNORE INTO user_favorites (user_id, proposition_id) VALUES (?, ?)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$userId, $propositionId]);
        } catch (PDOException $e) {
            error_log("Error adding favorite: " . $e->getMessage());
            return false;
        }
    }

    public function removeFavorite($userId, $propositionId)
    {
        try {
            $sql = "DELETE FROM user_favorites WHERE user_id = ? AND proposition_id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$userId, $propositionId]);
        } catch (PDOException $e) {
            error_log("Error removing favorite: " . $e->getMessage());
            return false;
        }
    }

    public function isFavorite($userId, $propositionId)
    {
        try {
            $sql = "SELECT COUNT(*) FROM user_favorites WHERE user_id = ? AND proposition_id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId, $propositionId]);
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getUserFavorites($userId)
    {
        try {
            $sql = "SELECT p.*, u.first_name, u.last_name 
                    FROM propositions p
                    INNER JOIN user_favorites uf ON p.id = uf.proposition_id
                    LEFT JOIN users u ON p.user_id = u.id
                    WHERE uf.user_id = ?
                    ORDER BY uf.created_at DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting favorites: " . $e->getMessage());
            return [];
        }
    }

    public function getAllFavorites()
    {
        try {
            $sql = "SELECT p.titre, p.id as proposition_id, u.first_name, u.last_name, u.email, uf.created_at
                    FROM user_favorites uf
                    INNER JOIN propositions p ON uf.proposition_id = p.id
                    INNER JOIN users u ON uf.user_id = u.id
                    ORDER BY uf.created_at DESC";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting all favorites: " . $e->getMessage());
            return [];
        }
    }

    // ============================================
    // LEVEL 2: TRACKING
    // ============================================

    public function trackInteraction($userId, $propositionId, $type, $value = 0)
    {
        try {
            $sql = "INSERT INTO user_interactions (user_id, proposition_id, interaction_type, interaction_value) VALUES (?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            // Assuming userId can be null if not logged in, but database schema allows null
            return $stmt->execute([$userId, $propositionId, $type, $value]);
        } catch (PDOException $e) {
            error_log("Error tracking interaction: " . $e->getMessage());
            return false;
        }
    }

    // ============================================
    // LEVEL 3: RECOMMENDATIONS
    // ============================================

    public function getUserPreferences($userId) {
        $prefs = ['category' => null, 'location' => null, 'top_author_id' => null];
        
        try {
            // Top Category (from Interactions + Favorites weighted)
            // Weight: View=1, Favorite=5
            $sql = "SELECT p.category, SUM(weight) as score FROM (
                        SELECT proposition_id, 1 as weight FROM user_interactions WHERE user_id = :uid1
                        UNION ALL
                        SELECT proposition_id, 5 as weight FROM user_favorites WHERE user_id = :uid2
                    ) as combined
                    JOIN propositions p ON combined.proposition_id = p.id
                    GROUP BY p.category
                    ORDER BY score DESC
                    LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':uid1' => $userId, ':uid2' => $userId]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($res) $prefs['category'] = $res['category'];

            // Top Location
            $sql = "SELECT p.location, SUM(weight) as score FROM (
                        SELECT proposition_id, 1 as weight FROM user_interactions WHERE user_id = :uid1
                        UNION ALL
                        SELECT proposition_id, 5 as weight FROM user_favorites WHERE user_id = :uid2
                    ) as combined
                    JOIN propositions p ON combined.proposition_id = p.id
                    GROUP BY p.location
                    ORDER BY score DESC
                    LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':uid1' => $userId, ':uid2' => $userId]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($res) $prefs['location'] = $res['location'];

        } catch (Exception $e) {
            error_log("Error getting prefs: " . $e->getMessage());
        }
        return $prefs;
    }

    public function getRecommendations($userId, $limit = 5) {
         try {
            $prefs = $this->getUserPreferences($userId);
            $topCategory = $prefs['category'] ?? '';
            $topLocation = $prefs['location'] ?? '';

            if (empty($topCategory) && empty($topLocation)) {
                // Return most popular generic items if no preferences
                return $this->getTrendingPropositions($limit);
            }

            // Scoring:
            // Category match: +5
            // Location match: +4
            // Author match (if you favorited their other posts): +3
            
            $sql = "SELECT p.*, u.first_name, u.last_name,
                    (
                        (CASE WHEN p.category = :cat THEN 5 ELSE 0 END) +
                        (CASE WHEN p.location = :loc THEN 4 ELSE 0 END) +
                        (CASE WHEN EXISTS (SELECT 1 FROM user_favorites uf JOIN propositions fp ON uf.proposition_id = fp.id WHERE uf.user_id = :uid1 AND fp.user_id = p.user_id) THEN 2 ELSE 0 END)
                    ) as score
                    FROM propositions p
                    LEFT JOIN users u ON p.user_id = u.id
                    WHERE p.etat = 'publie'
                    AND p.id NOT IN (SELECT proposition_id FROM user_favorites WHERE user_id = :uid2)
                    HAVING score > 0
                    ORDER BY score DESC, p.date_creation DESC
                    LIMIT :limit";
                    
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':cat', $topCategory);
            $stmt->bindValue(':loc', $topLocation);
            $stmt->bindValue(':uid1', $userId);
            $stmt->bindValue(':uid2', $userId);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // If strictly recommendation didn't return enough, fill with trending
            if (count($results) < $limit) {
                // ... logic to fill ...
            }
            
            return $results;

         } catch (Exception $e) {
             error_log("Rec error: " . $e->getMessage());
             return [];
         }
    }

    public function getCollaborativeRecommendations($userId, $limit = 3) {
        try {
            $sql = "SELECT p.*, u.first_name, u.last_name, COUNT(uf_other.user_id) as popularity
                    FROM propositions p
                    JOIN user_favorites uf_other ON p.id = uf_other.proposition_id
                    LEFT JOIN users u ON p.user_id = u.id
                    WHERE uf_other.user_id IN (
                        SELECT DISTINCT uf.user_id
                        FROM user_favorites uf
                        WHERE uf.proposition_id IN (
                            SELECT proposition_id FROM user_favorites WHERE user_id = :uid1
                        )
                        AND uf.user_id != :uid2
                    )
                    AND p.id NOT IN (SELECT proposition_id FROM user_favorites WHERE user_id = :uid3)
                    AND p.etat = 'publie'
                    GROUP BY p.id
                    ORDER BY popularity DESC
                    LIMIT :limit";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':uid1', $userId);
            $stmt->bindValue(':uid2', $userId);
            $stmt->bindValue(':uid3', $userId);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Collab rec error: " . $e->getMessage());
            return [];
        }
    }

    public function getTrendingPropositions($limit = 5) {
        try {
             $sql = "SELECT p.*, u.first_name, u.last_name, COUNT(ui.id) as views
                     FROM propositions p
                     LEFT JOIN user_interactions ui ON p.id = ui.proposition_id AND ui.interaction_type = 'view'
                     LEFT JOIN users u ON p.user_id = u.id
                     WHERE p.etat = 'publie'
                     GROUP BY p.id
                     ORDER BY views DESC
                     LIMIT :limit";
             $stmt = $this->db->prepare($sql);
             $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
             $stmt->execute();
             return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }
    
    // ============================================
    // LEVEL 4: DASHBOARD STATS
    // ============================================
    
    public function getInterestStats($userId) {
        try {
            // Categories distribution
             $sql = "SELECT p.category, SUM(weight) as score FROM (
                        SELECT proposition_id, 1 as weight FROM user_interactions WHERE user_id = ?
                        UNION ALL
                        SELECT proposition_id, 5 as weight FROM user_favorites WHERE user_id = ?
                    ) as combined
                    JOIN propositions p ON combined.proposition_id = p.id
                    GROUP BY p.category
                    ORDER BY score DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId, $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }
}
?>
