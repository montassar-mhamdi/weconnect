<?php

require_once 'config/database.php';

class Proposition
{
    public const STATUS_PENDING = 'en_attente';
    public const STATUS_PUBLISHED = 'publie';
    public const STATUS_MODIFICATION = 'modification_attente';
    public const STATUS_REFUSED = 'refuse';

    private $db;

    public function __construct()
    {
        $this->db = Config::getConnexion();
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function create($projectId, $userId, $titre, $contenu, $startDate = null, $endDate = null, $etat = self::STATUS_PENDING)
    {
        try {
            $this->db->exec("SET FOREIGN_KEY_CHECKS=0");

            $sql = "INSERT INTO propositions (project_id, user_id, titre, contenu, start_date, end_date, etat, date_creation, date_modification)
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$projectId, $userId, $titre, $contenu, $startDate, $endDate, $etat]);
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error creating proposition: " . $e->getMessage());
            return false;
        } finally {
            $this->db->exec("SET FOREIGN_KEY_CHECKS=1");
        }
    }

    public function update($id, $titre, $contenu, $etat)
    {
        try {
            $sql = "UPDATE propositions 
                    SET titre = ?, contenu = ?, etat = ?, date_modification = NOW()
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$titre, $contenu, $etat, $id]);
        } catch (PDOException $e) {
            error_log("Error updating proposition: " . $e->getMessage());
            return false;
        }
    }

    public function updateStatus($id, $etat, $adminId = null)
    {
        try {
            $sql = "UPDATE propositions 
                    SET etat = ?, date_modification = NOW(), admin_id = ?
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$etat, $adminId, $id]);
        } catch (PDOException $e) {
            error_log("Error updating proposition status: " . $e->getMessage());
            return false;
        }
    }

    public function delete($id)
    {
        try {
            $sql = "DELETE FROM propositions WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Error deleting proposition: " . $e->getMessage());
            return false;
        }
    }

    public function findById($id)
    {
        try {
            $sql = "SELECT p.*, 
                           u.first_name, u.last_name, u.email,
                           pr.titre AS project_titre
                    FROM propositions p
                    LEFT JOIN users u ON p.user_id = u.id
                    LEFT JOIN projets pr ON p.project_id = pr.id
                    WHERE p.id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching proposition: " . $e->getMessage());
            return null;
        }
    }

    public function findAllPublished()
    {
        try {
            $sql = "SELECT p.*, u.first_name, u.last_name
                    FROM propositions p
                    LEFT JOIN users u ON p.user_id = u.id
                    WHERE p.etat = ?
                    ORDER BY p.date_creation DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([self::STATUS_PUBLISHED]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching published propositions: " . $e->getMessage());
            return [];
        }
    }


    public function findAll($filters = [])
    {
        try {
            $sql = "SELECT p.*, 
                           u.first_name, u.last_name, 
                           pr.titre AS project_titre,
                           pr.id AS id_projet
                    FROM propositions p
                    LEFT JOIN users u ON p.user_id = u.id
                    LEFT JOIN projets pr ON p.project_id = pr.id
                    WHERE 1 = 1";
            $params = [];

            if (!empty($filters['etat'])) {
                $sql .= " AND p.etat = ?";
                $params[] = $filters['etat'];
            }

            if (!empty($filters['project_id'])) {
                $sql .= " AND p.project_id = ?";
                $params[] = $filters['project_id'];
            }

            if (!empty($filters['search'])) {
                // Recherche uniquement par titre (nom) de proposition
                $sql .= " AND p.titre LIKE ?";
                $pattern = "%" . $filters['search'] . "%";
                $params[] = $pattern;
            }

            $sql .= " ORDER BY p.date_creation DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching propositions: " . $e->getMessage());
            return [];
        }
    }

    public function countByStatus()
    {
        try {
            $sql = "SELECT 
                        COUNT(*) AS total,
                        COUNT(CASE WHEN etat = :published THEN 1 END) AS published,
                        COUNT(CASE WHEN etat = :pending THEN 1 END) AS pending,
                        COUNT(CASE WHEN etat = :refused THEN 1 END) AS refused
                    FROM propositions";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':published' => self::STATUS_PUBLISHED,
                ':pending' => self::STATUS_PENDING,
                ':refused' => self::STATUS_REFUSED
            ]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ?: [
                'total' => 0,
                'published' => 0,
                'pending' => 0,
                'refused' => 0
            ];
        } catch (PDOException $e) {
            error_log("Error counting propositions: " . $e->getMessage());
            return [
                'total' => 0,
                'published' => 0,
                'pending' => 0,
                'refused' => 0
            ];
        }
    }

    // ============================================
    // MÉTHODES DE PARTICIPATION
    // ============================================

    /**
     * Rejoindre une proposition (ajouter un participant)
     * @param int $propositionId ID de la proposition
     * @param array $participantData Données du participant (nom, prenom, email, telephone, lieu, age)
     * @param int|null $userId ID de l'utilisateur connecté (optionnel)
     */
    public function joinProposition($propositionId, $participantData, $userId = null)
    {
        try {
            // Vérifier si la table existe
            if (!$this->tableExists('proposition_participants')) {
                return ['success' => false, 'message' => 'Le système de participation n\'est pas encore configuré. Veuillez créer la table proposition_participants.'];
            }

            // Valider les données requises
            $nom = trim($participantData['nom'] ?? '');
            $prenom = trim($participantData['prenom'] ?? '');
            $email = trim($participantData['email'] ?? '');
            $telephone = trim($participantData['telephone'] ?? '');
            $lieu = trim($participantData['lieu'] ?? '');
            $age = isset($participantData['age']) ? (int)$participantData['age'] : null;

            if (empty($nom) || empty($prenom) || empty($email)) {
                return ['success' => false, 'message' => 'Les champs nom, prénom et email sont obligatoires.'];
            }

            // Valider l'email
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'L\'adresse email n\'est pas valide.'];
            }

            // Vérifier si cet email participe déjà à cette proposition
            if ($this->isEmailParticipating($propositionId, $email)) {
                return ['success' => false, 'message' => 'Cette adresse email participe déjà à cette proposition.'];
            }

            // Vérifier que la proposition est publiée
            $proposition = $this->findById($propositionId);
            if (!$proposition || $proposition['etat'] !== self::STATUS_PUBLISHED) {
                return ['success' => false, 'message' => 'Cette proposition n\'est pas disponible pour participation.'];
            }

            // Insérer la participation
            $sql = "INSERT INTO proposition_participants 
                    (proposition_id, user_id, nom, prenom, email, telephone, lieu, age, date_participation)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                $propositionId,
                $userId,
                $nom,
                $prenom,
                $email,
                $telephone ?: null,
                $lieu ?: null,
                $age
            ]);

            if ($result) {
                return ['success' => true, 'message' => 'Votre participation a été enregistrée avec succès. Merci !'];
            }

            return ['success' => false, 'message' => 'Erreur lors de l\'enregistrement de la participation.'];
        } catch (PDOException $e) {
            error_log("Error joining proposition: " . $e->getMessage());
            
            // Vérifier si c'est une erreur de colonne manquante
            if (strpos($e->getMessage(), "Column not found") !== false || 
                strpos($e->getMessage(), "Unknown column") !== false ||
                strpos($e->getMessage(), "42S22") !== false) {
                return ['success' => false, 'message' => 'La table proposition_participants n\'a pas été mise à jour. Veuillez exécuter le script SQL de migration (database/fix_participants_table.sql)'];
            }
            
            // Vérifier si c'est une erreur de contrainte UNIQUE
            if (strpos($e->getMessage(), 'Duplicate entry') !== false || strpos($e->getMessage(), 'unique_participation') !== false) {
                return ['success' => false, 'message' => 'Cette adresse email participe déjà à cette proposition.'];
            }
            
            return ['success' => false, 'message' => 'Erreur lors de la participation: ' . $e->getMessage()];
        }
    }

    /**
     * Vérifier si un email participe déjà à une proposition
     */
    public function isEmailParticipating($propositionId, $email)
    {
        try {
            if (!$this->tableExists('proposition_participants')) {
                return false;
            }

            $sql = "SELECT COUNT(*) as count 
                    FROM proposition_participants 
                    WHERE proposition_id = ? AND email = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$propositionId, $email]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return ($result && $result['count'] > 0);
        } catch (PDOException $e) {
            error_log("Error checking email participation: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Se retirer d'une proposition (retirer un participant)
     */
    public function leaveProposition($propositionId, $userId)
    {
        try {
            if (!$this->tableExists('proposition_participants')) {
                return ['success' => false, 'message' => 'Le système de participation n\'est pas encore configuré.'];
            }

            // Vérifier si l'utilisateur participe
            if (!$this->isParticipating($propositionId, $userId)) {
                return ['success' => false, 'message' => 'Vous ne participez pas à cette proposition.'];
            }

            $sql = "DELETE FROM proposition_participants 
                    WHERE proposition_id = ? AND user_id = ?";
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([$propositionId, $userId]);

            if ($result) {
                return ['success' => true, 'message' => 'Vous vous êtes retiré de cette proposition.'];
            }

            return ['success' => false, 'message' => 'Erreur lors du retrait.'];
        } catch (PDOException $e) {
            error_log("Error leaving proposition: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors du retrait: ' . $e->getMessage()];
        }
    }

    /**
     * Vérifier si un utilisateur participe à une proposition
     */
    public function isParticipating($propositionId, $userId)
    {
        try {
            if (!$this->tableExists('proposition_participants')) {
                return false;
            }

            $sql = "SELECT COUNT(*) as count 
                    FROM proposition_participants 
                    WHERE proposition_id = ? AND user_id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$propositionId, $userId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return ($result && $result['count'] > 0);
        } catch (PDOException $e) {
            error_log("Error checking participation: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtenir la liste des participants d'une proposition
     */
    public function getParticipants($propositionId)
    {
        try {
            if (!$this->tableExists('proposition_participants')) {
                return [];
            }

            $sql = "SELECT pp.*, 
                           u.id as user_account_id, 
                           u.first_name as user_first_name, 
                           u.last_name as user_last_name
                    FROM proposition_participants pp
                    LEFT JOIN users u ON pp.user_id = u.id
                    WHERE pp.proposition_id = ?
                    ORDER BY pp.date_participation DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$propositionId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching participants: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Compter le nombre de participants d'une proposition
     */
    public function countParticipants($propositionId)
    {
        try {
            if (!$this->tableExists('proposition_participants')) {
                return 0;
            }

            $sql = "SELECT COUNT(*) as count 
                    FROM proposition_participants 
                    WHERE proposition_id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$propositionId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)($result['count'] ?? 0);
        } catch (PDOException $e) {
            error_log("Error counting participants: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Vérifier si une table existe dans la base de données
     */
    private function tableExists($tableName)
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

    /**
     * Obtenir les propositions avec le nombre de participants
     */
    /**
     * Obtenir les propositions publiées avec le nombre de participants
     */
    public function findAllPublishedWithParticipants()
    {
        try {
            // Vérifier si la table proposition_participants existe
            $tableExists = $this->tableExists('proposition_participants');

            if ($tableExists) {
                // Utilisation d'une sous-requête pour le comptage, plus robuste que GROUP BY
                $sql = "SELECT p.*, 
                               u.first_name, u.last_name,
                               (SELECT COUNT(*) FROM proposition_participants pp WHERE pp.proposition_id = p.id) as participants_count
                        FROM propositions p
                        LEFT JOIN users u ON p.user_id = u.id
                        WHERE p.etat = ?
                        ORDER BY p.date_creation DESC";
            } else {
                // Fallback sans la table de participation
                $sql = "SELECT p.*, 
                               u.first_name, u.last_name,
                               0 as participants_count
                        FROM propositions p
                        LEFT JOIN users u ON p.user_id = u.id
                        WHERE p.etat = ?
                        ORDER BY p.date_creation DESC";
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([self::STATUS_PUBLISHED]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error fetching published propositions with participants: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtenir toutes les participations d'un utilisateur (par user_id ou email)
     */
    public function findUserParticipations($userId = null, $email = null): array
    {
        try {
            if (!$this->tableExists('proposition_participants')) {
                return [];
            }

            $sql = "SELECT pp.*, 
                           p.id as proposition_id,
                           p.titre as proposition_titre,
                           p.contenu as proposition_contenu,
                           p.date_creation as proposition_date_creation,
                           p.etat as proposition_etat,
                           u.first_name as author_first_name,
                           u.last_name as author_last_name
                    FROM proposition_participants pp
                    INNER JOIN propositions p ON pp.proposition_id = p.id
                    LEFT JOIN users u ON p.user_id = u.id
                    WHERE 1=1";
            $params = [];

            if (!empty($userId)) {
                $sql .= " AND pp.user_id = ?";
                $params[] = $userId;
            } elseif (!empty($email)) {
                $sql .= " AND pp.email = ?";
                $params[] = $email;
            } else {
                return [];
            }

            $sql .= " ORDER BY pp.date_participation DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching user participations: " . $e->getMessage());
            return [];
        }
    }
    /**
     * Obtenir les propositions d'un utilisateur spécifique
     */
    public function findByUserId($userId)
    {
        try {
            $sql = "SELECT p.*, 
                           pr.titre AS project_titre,
                           (SELECT COUNT(*) FROM proposition_participants pp WHERE pp.proposition_id = p.id) as participant_count
                    FROM propositions p
                    LEFT JOIN projets pr ON p.project_id = pr.id
                    WHERE p.user_id = ?
                    ORDER BY p.date_creation DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching user propositions: " . $e->getMessage());
            return [];
        }
    }
    // ============================================
    // GESTION DES JALONS (MILESTONES)
    // ============================================

    public function addMilestone($propositionId, $title, $dueDate)
    {
        try {
            $sql = "INSERT INTO proposition_milestones (proposition_id, title, due_date) VALUES (?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$propositionId, $title, $dueDate]);
        } catch (PDOException $e) {
            error_log("Error adding milestone: " . $e->getMessage());
            return false;
        }
    }

    public function getMilestones($propositionId)
    {
        try {
            if (!$this->tableExists('proposition_milestones')) {
                return [];
            }
            $sql = "SELECT * FROM proposition_milestones WHERE proposition_id = ? ORDER BY due_date ASC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$propositionId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching milestones: " . $e->getMessage());
            return [];
        }
    }
}
?>

