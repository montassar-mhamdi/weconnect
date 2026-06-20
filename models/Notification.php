<?php

require_once 'config/database.php';

class Notification
{
    public const TYPE_SUCCESS = 'success';
    public const TYPE_INFO = 'info';
    public const TYPE_WARNING = 'warning';
    public const TYPE_ERROR = 'error';

    private $db;

    public function __construct()
    {
        $this->db = Config::getConnexion();
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * Créer une notification
     */
    public function create($userId, $userEmail, $type, $title, $message, $propositionId = null): int
    {
        try {
            if (!$this->tableExists('notifications')) {
                error_log("Table notifications does not exist");
                return 0;
            }

            $sql = "INSERT INTO notifications (user_id, user_email, type, title, message, proposition_id, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $userId ?: null,
                $userEmail ?: null,
                $type,
                $title,
                $message,
                $propositionId ?: null
            ]);
            return (int)$this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error creating notification: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Créer une notification pour tous les utilisateurs (nouvelle proposition)
     */
    public function createGlobal($type, $title, $message, $propositionId = null): int
    {
        try {
            if (!$this->tableExists('notifications')) {
                return 0;
            }

            $sql = "INSERT INTO notifications (user_id, user_email, type, title, message, proposition_id, created_at)
                    VALUES (NULL, NULL, ?, ?, ?, ?, NOW())";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $type,
                $title,
                $message,
                $propositionId ?: null
            ]);
            return (int)$this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error creating global notification: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtenir les notifications d'un utilisateur
     * CORRECTION : Requête simplifiée pour récupérer TOUTES les notifications pertinentes
     */
    public function getUserNotifications($userId = null, $userEmail = null, $limit = 50, $unreadOnly = false): array
    {
        try {
            if (!$this->tableExists('notifications')) {
                error_log("Table notifications does not exist");
                return [];
            }

            // Construire la requête de base
            $sql = "SELECT n.*, p.titre as proposition_titre
                    FROM notifications n
                    LEFT JOIN propositions p ON n.proposition_id = p.id
                    WHERE 1=1";
            
            $params = [];
            
            // Filtrer les notifications non lues si demandé
            if ($unreadOnly) {
                $sql .= " AND n.is_read = 0";
            }
            
            // CORRECTION : Récupérer les notifications globales ET les notifications de l'utilisateur
            // Sans condition stricte sur user_id/user_email
            $hasUserFilter = false;
            
            if (!empty($userId) || !empty($userEmail)) {
                $sql .= " AND (";
                $conditions = [];
                
                // Toujours inclure les notifications globales
                $conditions[] = "(n.user_id IS NULL AND n.user_email IS NULL)";
                
                // Ajouter les notifications spécifiques à l'utilisateur
                if (!empty($userId)) {
                    $conditions[] = "n.user_id = :user_id";
                    $params[':user_id'] = $userId;
                    $hasUserFilter = true;
                }
                
                if (!empty($userEmail)) {
                    $conditions[] = "n.user_email = :user_email";
                    $params[':user_email'] = $userEmail;
                    $hasUserFilter = true;
                }
                
                $sql .= implode(" OR ", $conditions);
                $sql .= ")";
            } else {
                // Si pas d'utilisateur, récupérer uniquement les notifications globales
                $sql .= " AND n.user_id IS NULL AND n.user_email IS NULL";
            }

            $sql .= " ORDER BY n.created_at DESC LIMIT :limit";
            $params[':limit'] = (int)$limit;

            error_log("SQL Notifications: " . $sql);
            error_log("Params: " . print_r($params, true));

            $stmt = $this->db->prepare($sql);
            
            // Bind des paramètres
            foreach ($params as $key => $value) {
                if ($key === ':limit') {
                    $stmt->bindValue($key, $value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }
            
            $stmt->execute();
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            error_log("Notifications trouvées: " . count($results));
            
            return $results;
        } catch (PDOException $e) {
            error_log("Error fetching notifications: " . $e->getMessage());
            error_log("SQL: " . ($sql ?? 'N/A'));
            error_log("Stack trace: " . $e->getTraceAsString());
            return [];
        }
    }

    /**
     * Compter les notifications non lues
     * CORRECTION : Même logique simplifiée
     */
    public function countUnread($userId = null, $userEmail = null): int
    {
        try {
            if (!$this->tableExists('notifications')) {
                return 0;
            }

            $sql = "SELECT COUNT(*) as count FROM notifications WHERE is_read = 0";
            $params = [];
            
            if (!empty($userId) || !empty($userEmail)) {
                $sql .= " AND (";
                $conditions = [];
                
                // Toujours inclure les notifications globales
                $conditions[] = "(user_id IS NULL AND user_email IS NULL)";
                
                if (!empty($userId)) {
                    $conditions[] = "user_id = :user_id";
                    $params[':user_id'] = $userId;
                }
                
                if (!empty($userEmail)) {
                    $conditions[] = "user_email = :user_email";
                    $params[':user_email'] = $userEmail;
                }
                
                $sql .= implode(" OR ", $conditions);
                $sql .= ")";
            } else {
                $sql .= " AND user_id IS NULL AND user_email IS NULL";
            }

            error_log("SQL countUnread: " . $sql);
            error_log("Params: " . print_r($params, true));

            $stmt = $this->db->prepare($sql);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $count = (int)($result['count'] ?? 0);
            
            error_log("Count unread result: " . $count);
            
            return $count;
        } catch (PDOException $e) {
            error_log("Error counting unread notifications: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Marquer une notification comme lue
     */
    public function markAsRead($notificationId, $userId = null, $userEmail = null): bool
    {
        try {
            if (!$this->tableExists('notifications')) {
                return false;
            }

            // Permettre de marquer n'importe quelle notification visible par l'utilisateur
            $sql = "UPDATE notifications SET is_read = 1 WHERE id = :id";
            $params = [':id' => $notificationId];

            // Vérifier que l'utilisateur a le droit de marquer cette notification
            if (!empty($userId) || !empty($userEmail)) {
                $sql .= " AND (user_id IS NULL OR user_email IS NULL";
                
                if (!empty($userId)) {
                    $sql .= " OR user_id = :user_id";
                    $params[':user_id'] = $userId;
                }
                
                if (!empty($userEmail)) {
                    $sql .= " OR user_email = :user_email";
                    $params[':user_email'] = $userEmail;
                }
                
                $sql .= ")";
            }

            $stmt = $this->db->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error marking notification as read: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Marquer toutes les notifications comme lues
     */
    public function markAllAsRead($userId = null, $userEmail = null): bool
    {
        try {
            if (!$this->tableExists('notifications')) {
                return false;
            }

            $sql = "UPDATE notifications SET is_read = 1 WHERE is_read = 0";
            $params = [];

            if (!empty($userId) || !empty($userEmail)) {
                $sql .= " AND (";
                $conditions = [];
                
                $conditions[] = "(user_id IS NULL AND user_email IS NULL)";
                
                if (!empty($userId)) {
                    $conditions[] = "user_id = :user_id";
                    $params[':user_id'] = $userId;
                }
                
                if (!empty($userEmail)) {
                    $conditions[] = "user_email = :user_email";
                    $params[':user_email'] = $userEmail;
                }
                
                $sql .= implode(" OR ", $conditions);
                $sql .= ")";
            } else {
                $sql .= " AND user_id IS NULL AND user_email IS NULL";
            }

            $stmt = $this->db->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error marking all notifications as read: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Vérifier si une table existe
     */
    private function tableExists($tableName): bool
    {
        try {
            $sql = "SHOW TABLES LIKE ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$tableName]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error checking table existence: " . $e->getMessage());
            return false;
        }
    }
}
?>